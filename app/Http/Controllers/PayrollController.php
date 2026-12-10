<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payroll;
use App\Models\Staff;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\SalaryAdvance;
use App\Models\Attendance;
use App\Observers\AccountingObserver;
use App\Services\FinancialBalanceService;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year  = $request->get('year', Carbon::now()->year);

        $payrolls = Payroll::with('staff.department')
            ->forPeriod($month, $year)
            ->latest()
            ->get();

        $months = range(1, 12);

        $paidPayrolls        = $payrolls->where('status', 'paid');
        $partialPayrolls     = $payrolls->filter(fn($p) => (float)$p->paid_amount > 0 && $p->status !== 'paid');
        $unprocessedPayrolls = $payrolls->filter(fn($p) => (float)$p->paid_amount <= 0 && $p->status !== 'paid');

        $stats = [
            'total_gross'       => $payrolls->sum('gross_salary'),
            'total_net'         => $payrolls->sum('net_salary'),
            'total_paid'        => $paidPayrolls->count(),
            'paid_amount'       => $paidPayrolls->sum('net_salary'),
            'total_partial'     => $partialPayrolls->count(),
            'partial_amount'    => $partialPayrolls->sum('paid_amount'),
            'total_unprocessed' => $unprocessedPayrolls->count(),
            'pending_amount'    => $unprocessedPayrolls->sum('net_salary') + $partialPayrolls->sum('balance_due'),
        ];

        return view('hrm.payroll.index', compact('payrolls', 'month', 'year', 'months', 'stats'));
    }

    public function generate(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year  = $request->get('year', Carbon::now()->year);

        $staffList = Staff::where('status', 1)->with(['department', 'shift'])->orderBy('first_name')->get();
        $accounts  = Account::selectableActive()->get();

        // ── Advance monthly installment per staff ────────────────────────────────
        // Instead of total advance balance, calculate the scheduled monthly installment
        $advanceRecords = SalaryAdvance::where('status', 'approved')
            ->whereRaw('recovered_amount < amount')
            ->get()
            ->keyBy('staff_id');

        $advances = $advanceRecords->map(function ($adv) {
            $totalAmount      = (float) $adv->amount;
            $repaymentMonths  = max(1, (int) $adv->repayment_months);
            $fixedInstallment = round($totalAmount / $repaymentMonths, 2);
            $remaining        = max(0, $totalAmount - (float) $adv->recovered_amount);
            return min($fixedInstallment, $remaining);
        })->all();

        // ── Automatic attendance-based OT & late calculation ─────────────────────
        $staffIds       = $staffList->pluck('id')->all();
        $attendanceData = Attendance::whereIn('staff_id', $staffIds)
            ->forMonth($month, $year)
            ->get()
            ->groupBy('staff_id');

        $workingDaysPerMonth = 22; // Standard working days constant

        $autoCalc = $staffList->mapWithKeys(function ($staff) use ($attendanceData, $workingDaysPerMonth) {
            $records = $attendanceData->get($staff->id, collect());

            $scheduledIn    = Carbon::parse($staff->schedule_clock_in);
            $scheduledOut   = Carbon::parse($staff->schedule_clock_out);
            $scheduledHours = max(0.5, $scheduledIn->diffInMinutes($scheduledOut) / 60);

            $hourlyRate = $scheduledHours > 0
                ? round((float)$staff->basic_salary / ($workingDaysPerMonth * $scheduledHours), 4)
                : 0;

            $overtimeMinutes = 0;
            $lateMinutes     = 0;

            foreach ($records as $att) {
                if (!$att->clock_in) continue;

                $cin  = Carbon::parse($att->clock_in);
                $cout = $att->clock_out ? Carbon::parse($att->clock_out) : null;

                // Late: actual clock-in after scheduled clock-in (beyond employee's grace period)
                $lateGrace   = max(0, (int)($staff->late_grace_period ?? 15)); // minutes
                $lateSeconds = $cin->diffInSeconds($scheduledIn, false); // negative = late
                if ($lateSeconds < -($lateGrace * 60)) {
                    // Only deduct the minutes BEYOND the allowed grace period
                    $rawLateMinutes = abs($lateSeconds) / 60;
                    $lateMinutes += max(0, $rawLateMinutes - $lateGrace);
                }

                // Overtime: time worked past scheduled shift end time (clock_out > scheduled_clock_out)
                if ($cout && $cout->gt($scheduledOut)) {
                    $overtimeMinutes += $scheduledOut->diffInMinutes($cout);
                }
            }

            $deductibleLateMinutes = round($lateMinutes, 2);
            $lateDeduction  = round(($deductibleLateMinutes / 60) * $hourlyRate, 2);
            $overtimeHours  = round($overtimeMinutes / 60, 2);
            $overtimeRate   = round($hourlyRate, 2); // hourly rate used for OT rate too

            return [$staff->id => [
                'overtime_hours'         => $overtimeHours,
                'overtime_rate'          => $overtimeRate,
                'late_deduction'         => $lateDeduction,
                'deductible_late_minutes' => $deductibleLateMinutes,
                'hourly_rate'            => $overtimeRate,
            ]];
        })->all();

        return view('hrm.payroll.generate', compact(
            'staffList', 'accounts', 'month', 'year', 'advances', 'autoCalc'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'month'   => 'required|integer|between:1,12',
            'year'    => 'required|integer|min:2020',
            'payroll' => 'required|array',
        ]);

        $month = $request->month;
        $year  = $request->year;

        foreach ($request->payroll as $staffId => $data) {
            if (empty($data['include'])) continue;

            // If a payroll already exists for this staff member in this period, clean up old payment records first
            $existing = Payroll::where('staff_id', $staffId)
                ->where('pay_period_month', $month)
                ->where('pay_period_year', $year)
                ->first();

            if ($existing) {
                foreach ($existing->payments as $oldPmt) {
                    $oldPmt->delete();
                }
            }

            $basic    = (float) ($data['basic_salary']    ?? 0);
            $allow    = (float) ($data['allowances']      ?? 0);
            $otHours  = (float) ($data['overtime_hours']  ?? 0);
            $otRate   = (float) ($data['overtime_rate']   ?? 0);
            $otPay    = $otHours * $otRate;
            $gross    = $basic + $allow + $otPay;
            $tax      = (float) ($data['tax_deduction']   ?? 0);
            $nssf     = (float) ($data['nssf_deduction']  ?? 0);
            $nhif     = (float) ($data['nhif_deduction']  ?? 0);
            $advDed   = (float) ($data['advance_deduction'] ?? 0);
            $lateDed  = (float) ($data['late_deduction']  ?? 0);
            $otherDed = (float) ($data['other_deductions'] ?? 0);
            $net      = max(0, $gross - $tax - $nssf - $nhif - $advDed - $lateDed - $otherDed);

            $payroll = Payroll::updateOrCreate(
                ['staff_id' => $staffId, 'pay_period_month' => $month, 'pay_period_year' => $year],
                [
                    'basic_salary'      => $basic,
                    'allowances'        => $allow,
                    'overtime_hours'    => $otHours,
                    'overtime_rate'     => $otRate,
                    'overtime_pay'      => $otPay,
                    'gross_salary'      => $gross,
                    'tax_deduction'     => $tax,
                    'nssf_deduction'    => $nssf,
                    'nhif_deduction'    => $nhif,
                    'advance_deduction' => $advDed,
                    'late_deduction'    => $lateDed,
                    'other_deductions'  => $otherDed,
                    'net_salary'        => $net,
                    'balance_due'       => $net,   // new: outstanding amount
                    'paid_amount'       => 0,      // new: nothing paid yet
                    'status'            => 'processed',
                    'processed_by'      => auth()->id(),
                    'processed_at'      => now(),
                    'notes'             => $data['notes'] ?? null,
                ]
            );

            self::syncPayrollAccounting($payroll);
        }

        return redirect()->route('payroll.index', ['month' => $month, 'year' => $year])
                         ->with('success', 'Payroll generated successfully for ' . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . '.');
    }

    public function show(Payroll $payroll)
    {
        $payroll->load(['staff.department', 'processedBy', 'account', 'expenseAccount', 'payments.createdBy', 'payments.account', 'payments.expenseAccount']);

        // 1. Source Accounts (Cash / Bank / Payment Methods)
        $accounts = Account::selectableActive()->orderBy('name')->get();

        // Fallback: If no payment-methods-scoped accounts found, load cash/bank/mobile_money/asset accounts bypassing the scope
        if ($accounts->isEmpty()) {
            $accounts = Account::withoutGlobalScope('payment_methods_only')
                ->where(function ($q) {
                    $q->whereIn('account_type', ['cash', 'bank', 'mobile_money', 'asset'])
                      ->orWhereIn('type', ['cash', 'bank', 'mobile_money', 'asset']);
                })
                ->selectableActive()
                ->orderBy('name')
                ->get();
        }

        // Fallback 2: If still empty, load all active accounts
        if ($accounts->isEmpty()) {
            $accounts = Account::withoutGlobalScope('payment_methods_only')
                ->selectableActive()
                ->orderBy('name')
                ->get();
        }

        // 2. Expense Accounts: bypass the payment_methods_only global scope so COA-only expense
        // accounts (is_coa_only = true) are included — ALL expense accounts live in the COA.
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where(function ($q) {
                $q->where('account_type', 'expense')
                  ->orWhere('type', 'expense');
            })
            ->selectableActive()
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        // Outstanding balance = net_salary - paid_amount (for display)
        $outstanding = max(0, (float)$payroll->net_salary - (float)$payroll->paid_amount);

        // Default expense account (e.g. 501000 Staff Salaries Expense) if not already assigned
        $defaultExpenseAccount = $payroll->expense_account_id 
            ? null 
            : ($expenseAccounts->firstWhere('code', '501000') ?? $expenseAccounts->firstWhere('code', '513000') ?? $expenseAccounts->first());

        return view('hrm.payroll.show', compact('payroll', 'accounts', 'expenseAccounts', 'outstanding', 'defaultExpenseAccount'));
    }

    public function edit(Payroll $payroll)
    {
        $payroll->load(['staff.department', 'account']);
        $accounts = Account::selectableActive()->get();
        return view('hrm.payroll.edit', compact('payroll', 'accounts'));
    }

    public function update(Request $request, Payroll $payroll)
    {
        $request->validate([
            'basic_salary'      => 'required|numeric|min:0',
            'allowances'        => 'nullable|numeric|min:0',
            'overtime_hours'    => 'nullable|numeric|min:0',
            'overtime_rate'     => 'nullable|numeric|min:0',
            'tax_deduction'     => 'nullable|numeric|min:0',
            'nssf_deduction'    => 'nullable|numeric|min:0',
            'nhif_deduction'    => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'late_deduction'    => 'nullable|numeric|min:0',
            'other_deductions'  => 'nullable|numeric|min:0',
            'status'            => 'required|string|in:processed,paid',
            'payment_method'    => 'nullable|string',
            'account_id'        => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot be used.");
                        }
                    }
                },
            ],
            'notes'             => 'nullable|string',
        ]);

        $basic    = (float) $request->basic_salary;
        $allow    = (float) ($request->allowances ?? 0);
        $otHours  = (float) ($request->overtime_hours ?? 0);
        $otRate   = (float) ($request->overtime_rate ?? 0);
        $otPay    = $otHours * $otRate;
        $gross    = $basic + $allow + $otPay;
        $tax      = (float) ($request->tax_deduction ?? 0);
        $nssf     = (float) ($request->nssf_deduction ?? 0);
        $nhif     = (float) ($request->nhif_deduction ?? 0);
        $advDed   = (float) ($request->advance_deduction ?? 0);
        $lateDed  = (float) ($request->late_deduction ?? $payroll->late_deduction ?? 0);
        $otherDed = (float) ($request->other_deductions ?? 0);
        $net      = max(0, $gross - $tax - $nssf - $nhif - $advDed - $lateDed - $otherDed);

        $newStatus = $request->status;
        $paidAt    = ($newStatus === 'paid' && !$payroll->paid_at) ? now() : ($newStatus === 'processed' ? null : $payroll->paid_at);

        // Recalculate balance_due and paid_amount based on status change
        $currentPaid = (float)$payroll->paid_amount;
        $balanceDue  = max(0, $net - $currentPaid);

        try {
            \DB::transaction(function () use ($request, $payroll, $basic, $allow, $otHours, $otRate, $otPay, $gross, $tax, $nssf, $nhif, $advDed, $lateDed, $otherDed, $net, $newStatus, $paidAt) {
                // If status is changed to paid, validate sufficient funds on the source account
                if ($newStatus === 'paid' && $payroll->payments()->count() === 0 && $net > 0) {
                    $sourceAccountId = (int)($request->account_id ?? $payroll->account_id);
                    if (!$sourceAccountId) {
                        throw new \InvalidArgumentException("A source payment account must be selected to mark payroll as paid.");
                    }
                    FinancialBalanceService::assertSufficientFunds($sourceAccountId, (float)$net);
                }

                $payroll->update([
                    'basic_salary'      => $basic,
                    'allowances'        => $allow,
                    'overtime_hours'    => $otHours,
                    'overtime_rate'     => $otRate,
                    'overtime_pay'      => $otPay,
                    'gross_salary'      => $gross,
                    'tax_deduction'     => $tax,
                    'nssf_deduction'    => $nssf,
                    'nhif_deduction'    => $nhif,
                    'advance_deduction' => $advDed,
                    'late_deduction'    => $lateDed,
                    'other_deductions'  => $otherDed,
                    'net_salary'        => $net,
                    'status'            => $newStatus,
                    'paid_at'           => $paidAt,
                    'notes'             => $request->notes,
                ]);

                // If status was changed to paid and no payment transactions exist, create a single payment for Net Salary
                if ($newStatus === 'paid' && $payroll->payments()->count() === 0) {
                    $txNumber = 'TRX-PAY-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
                    \App\Models\PayrollPayment::create([
                        'payroll_id'         => $payroll->id,
                        'transaction_number' => $txNumber,
                        'payment_date'       => $payroll->paid_at ? $payroll->paid_at->toDateString() : now()->toDateString(),
                        'payment_amount'     => $net,
                        'remaining_balance'  => 0.00,
                        'payment_method'     => $request->payment_method ?? 'bank_transfer',
                        'account_id'         => $request->account_id ?? $payroll->account_id,
                        'expense_account_id' => $payroll->expense_account_id,
                        'created_by'         => auth()->id(),
                        'notes'              => $request->notes ?? 'Paid in full',
                    ]);
                } elseif ($newStatus === 'processed' && $payroll->payments()->count() > 0) {
                    // Reset to unpaid: remove payment records
                    $payroll->payments()->delete();
                }

                // Always use reSyncPayrollPaymentState to keep paid_amount, balance_due, and status consistent
                self::reSyncPayrollPaymentState($payroll);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update payroll: ' . $e->getMessage());
        }

        return redirect()->route('payroll.show', $payroll)
            ->with('success', 'Payroll updated and financial records synchronized successfully.');
    }

    /**
     * Record a payment (partial or full) against a payroll slip.
     */
    public function markPaid(Request $request, Payroll $payroll)
    {
        $outstanding = max(0, (float)$payroll->net_salary - (float)$payroll->paid_amount);

        $request->validate([
            'payment_date'       => 'nullable|date',
            'payment_method'     => 'required|string',
            'account_id'         => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'expense_account_id' => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected expense account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'payment_amount'     => ['required', 'numeric', 'min:0.01', 'max:' . $outstanding],
            'pv_serial_number'   => 'nullable|string|max:100|unique:payroll_payments,pv_serial_number',
            'notes'              => 'nullable|string',
            'description'        => 'nullable|string',
        ]);

        $paymentAmount  = (float) $request->payment_amount;
        $paymentDate    = $request->payment_date ?? now()->toDateString();
        $description    = $request->description ?? $request->notes ?? null;
        $pvSerialNumber = !empty(trim($request->pv_serial_number ?? '')) ? trim($request->pv_serial_number) : null;

        $remainingAfter = max(0, $outstanding - $paymentAmount);

        // Generate unique transaction number
        $txNumber = 'TRX-PAY-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));

        try {
            $message = \DB::transaction(function() use ($payroll, $request, $paymentAmount, $paymentDate, $remainingAfter, $txNumber, $description, $pvSerialNumber) {
                // Item 21: Validate sufficient funds on payment account with pessimistic row lock
                FinancialBalanceService::assertSufficientFunds((int)$request->account_id, $paymentAmount);

                // Record individual payment transaction
                \App\Models\PayrollPayment::create([
                    'payroll_id'         => $payroll->id,
                    'transaction_number' => $txNumber,
                    'payment_date'       => $paymentDate,
                    'payment_amount'     => $paymentAmount,
                    'remaining_balance'  => $remainingAfter,
                    'payment_method'     => $request->payment_method,
                    'account_id'         => $request->account_id,
                    'expense_account_id' => $request->expense_account_id,
                    'created_by'         => auth()->id(),
                    'notes'              => $description,
                    'pv_serial_number'   => $pvSerialNumber,
                ]);

                // Re-sync payroll aggregate totals & accounting (creates AccountTransaction & updates balances atomically)
                self::reSyncPayrollPaymentState($payroll);

                $payroll->refresh();

                return $payroll->status === 'paid'
                    ? 'Payroll fully paid and financial records synchronized.'
                    : 'Partial payment of $' . number_format($paymentAmount, 2) . ' recorded. Outstanding balance: $' . number_format($payroll->balance_due, 2);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to process payroll payment: ' . $e->getMessage());
        }

        return redirect()->route('payroll.show', $payroll)->with('success', $message);
    }

    /**
     * Recalculate aggregate payment state from payroll_payments table and sync accounting.
     */
    public static function reSyncPayrollPaymentState(Payroll $payroll): void
    {
        $totalPaid   = (float) \App\Models\PayrollPayment::where('payroll_id', $payroll->id)->sum('payment_amount');
        $lastPayment = \App\Models\PayrollPayment::where('payroll_id', $payroll->id)->latest('id')->first();

        $net        = (float) $payroll->net_salary;
        $balanceDue = max(0, $net - $totalPaid);
        $status     = ($balanceDue <= 0.001) ? 'paid' : 'processed';
        $paidAt     = ($status === 'paid') ? ($payroll->paid_at ?? now()) : null;

        $payroll->update([
            'paid_amount'        => $totalPaid,
            'balance_due'        => $balanceDue,
            'status'             => $status,
            'paid_at'            => $paidAt,
            'payment_method'     => $lastPayment ? $lastPayment->payment_method : $payroll->payment_method,
            'account_id'         => $lastPayment ? $lastPayment->account_id : $payroll->account_id,
            'expense_account_id' => $lastPayment ? $lastPayment->expense_account_id : $payroll->expense_account_id,
        ]);

        self::syncPayrollAccounting($payroll, $totalPaid);
    }

    /**
     * Synchronize all financial & accounting records for a given Payroll instance.
     *
     * @param float|null $paymentAmount  The amount being paid in this transaction (null = recalculate from payroll)
     * @param int|null   $sourceAccountId   The cash/bank account to debit from
     * @param int|null   $expenseAccountId  The salary expense GL account to debit
     */
    public static function syncPayrollAccounting(Payroll $payroll, ?float $paymentAmount = null, ?int $sourceAccountId = null, ?int $expenseAccountId = null): void
    {
        \DB::transaction(function () use ($payroll, $paymentAmount, $sourceAccountId, $expenseAccountId) {
            $payroll->refresh();

            // 1. Recalculate salary figures to ensure precision
            $basic    = (float) $payroll->basic_salary;
            $allow    = (float) $payroll->allowances;
            $otHours  = (float) $payroll->overtime_hours;
            $otRate   = (float) $payroll->overtime_rate;
            $otPay    = $otHours * $otRate;
            $gross    = $basic + $allow + $otPay;
            $tax      = (float) $payroll->tax_deduction;
            $nssf     = (float) $payroll->nssf_deduction;
            $nhif     = (float) $payroll->nhif_deduction;
            $advDed   = (float) $payroll->advance_deduction;
            $lateDed  = (float) $payroll->late_deduction;
            $otherDed = (float) $payroll->other_deductions;
            $net      = max(0, $gross - $tax - $nssf - $nhif - $advDed - $lateDed - $otherDed);

            $payroll->overtime_pay = $otPay;
            $payroll->gross_salary = $gross;
            $payroll->net_salary   = $net;
            $payroll->saveQuietly();

            // 2. Determine what amount to record as the account transaction
            // When paid_amount > 0 or status is paid: use actual paid amount
            $paidSoFar = (float) $payroll->paid_amount;
            $txAmount  = $paymentAmount ?? ($paidSoFar > 0 ? $paidSoFar : ($payroll->status === 'paid' ? $net : 0));
            $acctId    = $sourceAccountId ?? $payroll->account_id;
            $expAcctId = $expenseAccountId ?? $payroll->expense_account_id;

            // 3. Account & AccountTransaction Synchronization (per payment transaction)
            $payments = \App\Models\PayrollPayment::where('payroll_id', $payroll->id)->get();

            // If paid amount exists but no payment record, create a default PayrollPayment record
            if ($payments->isEmpty() && $paidSoFar > 0 && $acctId) {
                $txNumber = 'TRX-PAY-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
                $pmt = \App\Models\PayrollPayment::create([
                    'payroll_id'         => $payroll->id,
                    'transaction_number' => $txNumber,
                    'payment_date'       => $payroll->paid_at ? $payroll->paid_at->toDateString() : now()->toDateString(),
                    'payment_amount'     => $paidSoFar,
                    'remaining_balance'  => max(0, $net - $paidSoFar),
                    'payment_method'     => $payroll->payment_method ?? 'bank_transfer',
                    'account_id'         => $acctId,
                    'expense_account_id' => $expAcctId,
                    'created_by'         => auth()->id() ?? (\App\Models\User::first()->id ?? null),
                    'notes'              => 'Payment recorded',
                ]);
                $payments = collect([$pmt]);
            }

            // Remove legacy aggregated transaction for this payroll to prevent duplicate entries
            AccountTransaction::where(function($q) {
                $q->where('reference_type', Payroll::class)
                  ->orWhere('reference_type', 'App\\Models\\Payroll');
            })->where('reference_id', $payroll->id)->delete();

            if ($payments->isNotEmpty()) {
                $staffName = $payroll->staff ? ($payroll->staff->first_name . ' ' . $payroll->staff->last_name) : 'Staff';
                $periodStr = date('F Y', mktime(0, 0, 0, $payroll->pay_period_month, 1, $payroll->pay_period_year));

                foreach ($payments as $pmt) {
                    $pmtAccId = $pmt->account_id ?? $acctId;
                    if (!$pmtAccId) continue;

                    $isPartial = (float)$pmt->remaining_balance > 0.001;
                    $txDesc = $isPartial
                        ? "Bank Payment – Partial Salary Payment"
                        : "Bank Payment – Salary Payment";

                    $existingPmtTx = AccountTransaction::where(function($q) {
                        $q->where('reference_type', \App\Models\PayrollPayment::class)
                          ->orWhere('reference_type', 'App\\Models\\PayrollPayment');
                    })->where('reference_id', $pmt->id)->first();

                    if ($existingPmtTx) {
                        $existingPmtTx->account_id  = $pmtAccId;
                        $existingPmtTx->amount      = (float) $pmt->payment_amount;
                        $existingPmtTx->description = $txDesc;
                        $existingPmtTx->save();
                    } else {
                        $newTx = new AccountTransaction([
                            'account_id'     => $pmtAccId,
                            'type'           => 'expense',
                            'amount'         => (float) $pmt->payment_amount,
                            'balance_after'  => 0.00,
                            'reference_type' => \App\Models\PayrollPayment::class,
                            'reference_id'   => $pmt->id,
                            'description'    => $txDesc,
                            'created_by'     => $pmt->created_by ?? auth()->id() ?? (\App\Models\User::first()->id ?? null),
                        ]);
                        if ($pmt->created_at) {
                            $newTx->created_at = $pmt->created_at;
                        }
                        $newTx->save();
                    }
                }
            }

            // Always clean up any AccountTransactions for PayrollPayments that no longer exist
            AccountTransaction::whereIn('reference_type', [\App\Models\PayrollPayment::class, 'App\\Models\\PayrollPayment'])
                ->whereNotIn('reference_id', \App\Models\PayrollPayment::pluck('id'))
                ->delete();

            // 4. General Ledger Journal Entry Synchronization (per payment transaction)
            \App\Models\ErpJournalEntry::deleteSourceEntries('payroll', $payroll->id);

            $postingEngine = new \App\Services\FinancialPostingEngine();

            $getAccId = function(string $code) {
                return Account::withoutGlobalScope('payment_methods_only')->where('code', $code)->value('id');
            };

            $defaultExpId   = $getAccId('501000');
            $arAccount      = $getAccId('103100');
            $taxPayableAcc  = $getAccId('203000');
            $nhifPayableAcc = $getAccId('204000');
            $nssfPayableAcc = $getAccId('204100');
            $accruedPayroll = $getAccId('202000');
            $incomeAccount  = $getAccId('408000');

            if ($payments->isNotEmpty()) {
                $gross    = (float) $payroll->gross_salary;
                $net      = (float) $payroll->net_salary;
                $tax      = (float) $payroll->tax_deduction;
                $nssf     = (float) $payroll->nssf_deduction;
                $nhif     = (float) $payroll->nhif_deduction;
                $advDed   = (float) $payroll->advance_deduction;
                $lateDed  = (float) $payroll->late_deduction;
                $otherDed = (float) $payroll->other_deductions;

                foreach ($payments as $pmt) {
                    $pmtAccId = $pmt->account_id ?? $acctId;
                    $pmtExpId = $pmt->expense_account_id ?? $expAcctId ?? $defaultExpId;

                    if (!$pmtAccId || !$pmtExpId) continue;

                    $pmtAmount = (float) $pmt->payment_amount;
                    $ratio     = ($net > 0) ? ($pmtAmount / $net) : 1.0;

                    $pmtTax   = round($tax * $ratio, 2);
                    $pmtNssf  = round($nssf * $ratio, 2);
                    $pmtNhif  = round($nhif * $ratio, 2);
                    $pmtAdv   = round($advDed * $ratio, 2);
                    $pmtLate  = round($lateDed * $ratio, 2);
                    $pmtOther = round($otherDed * $ratio, 2);

                    // Gross Expense = Net Cash Payout + Deductions
                    $pmtGross = $pmtAmount + $pmtTax + $pmtNssf + $pmtNhif + $pmtAdv + $pmtLate + $pmtOther;

                    $isPartial = (float)$pmt->remaining_balance > 0.001;
                    $glDesc = $isPartial
                        ? "Bank Payment – Partial Salary Payment – {$staffName}"
                        : "Bank Payment – Salary Payment – {$staffName}";

                    // Delete existing entry for this payment to keep it idempotent
                    \App\Models\ErpJournalEntry::deleteSourceEntries('payroll_payment', $pmt->id);

                    $lines = [];

                    // 1. Debit Staff Salaries Expense with (proportional) Gross Salary
                    $lines[] = [
                        'account_id'  => $pmtExpId,
                        'debit'       => $pmtGross,
                        'credit'      => 0.00,
                        'description' => "Staff Salaries Expense (Gross) – {$staffName}"
                    ];

                    // 2. Credit Cash/Bank for Net Salary paid out to employee
                    $lines[] = [
                        'account_id'  => $pmtAccId,
                        'debit'       => 0.00,
                        'credit'      => $pmtAmount,
                        'description' => "Bank Payment – Net salary payout to {$staffName}"
                    ];

                    // 3. Credit Salary Advance Recovery (Asset)
                    if ($pmtAdv > 0 && $arAccount) {
                        $lines[] = [
                            'account_id'  => $arAccount,
                            'debit'       => 0.00,
                            'credit'      => $pmtAdv,
                            'description' => "Employee Salary Advance asset recovery – {$staffName}"
                        ];
                    }

                    // 4. Credit Tax Payable (Liability)
                    if ($pmtTax > 0) {
                        $targetTaxAcc = ($taxPayableAcc && $taxPayableAcc != 1) ? $taxPayableAcc : $accruedPayroll;
                        if ($targetTaxAcc) {
                            $lines[] = [
                                'account_id'  => $targetTaxAcc,
                                'debit'       => 0.00,
                                'credit'      => $pmtTax,
                                'description' => "Payroll Tax Payable liability – {$staffName}"
                            ];
                        }
                    }

                    // 5. Credit NSSF Payable (Liability)
                    if ($pmtNssf > 0) {
                        $targetNssfAcc = ($nssfPayableAcc && $nssfPayableAcc != 1) ? $nssfPayableAcc : $accruedPayroll;
                        if ($targetNssfAcc) {
                            $lines[] = [
                                'account_id'  => $targetNssfAcc,
                                'debit'       => 0.00,
                                'credit'      => $pmtNssf,
                                'description' => "NSSF Payable statutory liability – {$staffName}"
                            ];
                        }
                    }

                    // 6. Credit NHIF Payable (Liability)
                    if ($pmtNhif > 0) {
                        $targetNhifAcc = ($nhifPayableAcc && $nhifPayableAcc != 1) ? $nhifPayableAcc : $accruedPayroll;
                        if ($targetNhifAcc) {
                            $lines[] = [
                                'account_id'  => $targetNhifAcc,
                                'debit'       => 0.00,
                                'credit'      => $pmtNhif,
                                'description' => "NHIF Payable statutory liability – {$staffName}"
                            ];
                        }
                    }

                    // 7. Credit Other Statutory / Accrued Deductions
                    if ($pmtOther > 0 && $accruedPayroll) {
                        $lines[] = [
                            'account_id'  => $accruedPayroll,
                            'debit'       => 0.00,
                            'credit'      => $pmtOther,
                            'description' => "Other accrued payroll liabilities – {$staffName}"
                        ];
                    }

                    // 8. Credit Payroll Recovery Income (Revenue) for Late Deductions
                    if ($pmtLate > 0 && $incomeAccount) {
                        $lines[] = [
                            'account_id'  => $incomeAccount,
                            'debit'       => 0.00,
                            'credit'      => $pmtLate,
                            'description' => "Payroll Recovery Income – Late deduction – {$staffName}"
                        ];
                    }

                    $postingEngine->post(
                        date: $pmt->payment_date ? \Carbon\Carbon::parse($pmt->payment_date)->format('Y-m-d') : now()->format('Y-m-d'),
                        description: $glDesc,
                        sourceModule: 'payroll_payment',
                        sourceId: $pmt->id,
                        referenceNumber: $pmt->transaction_number,
                        lines: $lines,
                        createdBy: $pmt->created_by ?? auth()->id() ?? (\App\Models\User::first()->id ?? null)
                    );
                }
            }

            // Always clean up any ErpJournalEntries for PayrollPayments that no longer exist
            \App\Models\ErpJournalEntry::where('source_module', 'payroll_payment')
                ->whereNotIn('source_id', \App\Models\PayrollPayment::pluck('id'))
                ->delete();

            // Recalculate all balances dynamically
            Account::recalculateAllBalances();

            // 5. Synchronize Salary Advance Recovery
            $totalAdvDeductions = (float) Payroll::where('staff_id', $payroll->staff_id)->sum('advance_deduction');
            $advances = SalaryAdvance::where('staff_id', $payroll->staff_id)
                ->whereIn('status', ['approved', 'recovered'])
                ->orderBy('id', 'asc')
                ->get();

            $remainingToRecover = $totalAdvDeductions;
            foreach ($advances as $adv) {
                if ($remainingToRecover <= 0) {
                    $adv->update(['recovered_amount' => 0.00, 'status' => 'approved']);
                } elseif ($remainingToRecover >= (float)$adv->amount) {
                    $adv->update(['recovered_amount' => $adv->amount, 'status' => 'recovered']);
                    $remainingToRecover -= (float)$adv->amount;
                } else {
                    $adv->update(['recovered_amount' => $remainingToRecover, 'status' => 'approved']);
                    $remainingToRecover = 0;
                }
            }
        });
    }
}
