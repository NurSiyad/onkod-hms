<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\Payroll;
use App\Models\PayrollPayment;
use App\Models\SalaryAdvance;
use App\Models\Department;
use Illuminate\Support\Facades\DB;

class EmployeeBalanceController extends Controller
{
    /**
     * REPORT 1 – Employee Balance Summary
     * One row per employee showing total net salary generated, total paid, and outstanding balance.
     * Outstanding = SUM(payrolls.net_salary) - SUM(payrolls.paid_amount)
     * READ-ONLY — no records created or modified.
     */
    public function summary(Request $request)
    {
        $dateFrom     = $request->get('date_from');
        $dateTo       = $request->get('date_to');
        $departmentId = $request->get('department_id');
        $search       = $request->get('search');

        $query = DB::table('staff')
            ->leftJoin('departments', 'departments.id', '=', 'staff.department_id')
            ->leftJoin('payrolls', function ($join) use ($dateFrom, $dateTo) {
                $join->on('payrolls.staff_id', '=', 'staff.id');
                if ($dateFrom) {
                    $join->whereDate(DB::raw('COALESCE(payrolls.processed_at, payrolls.created_at)'), '>=', $dateFrom);
                }
                if ($dateTo) {
                    $join->whereDate(DB::raw('COALESCE(payrolls.processed_at, payrolls.created_at)'), '<=', $dateTo);
                }
            })
            ->select([
                'staff.id',
                'staff.first_name',
                'staff.last_name',
                'staff.designation',
                'staff.phone',
                'staff.basic_salary',
                'departments.name as department_name',
                DB::raw('COUNT(payrolls.id) as total_payrolls'),
                DB::raw('COALESCE(SUM(payrolls.net_salary), 0) as total_net_salary'),
                DB::raw('COALESCE(SUM(payrolls.paid_amount), 0) as total_paid'),
                DB::raw('COALESCE(SUM(payrolls.net_salary - payrolls.paid_amount), 0) as outstanding'),
            ])
            ->groupBy(
                'staff.id',
                'staff.first_name',
                'staff.last_name',
                'staff.designation',
                'staff.phone',
                'staff.basic_salary',
                'departments.name'
            );

        // Optional department filter
        if ($departmentId) {
            $query->where('staff.department_id', '=', $departmentId);
        }

        // Search by ID, Staff Code, Name, Designation, or Phone
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('staff.id',          'like', "%{$search}%")
                  ->orWhere('staff.first_name',  'like', "%{$search}%")
                  ->orWhere('staff.last_name',   'like', "%{$search}%")
                  ->orWhere('staff.designation', 'like', "%{$search}%")
                  ->orWhere('staff.phone',       'like', "%{$search}%");

                // Handle EMP-0005 style ID search
                if (preg_match('/EMP-?0*(\d+)/i', $search, $matches)) {
                    $q->orWhere('staff.id', '=', (int)$matches[1]);
                }
            });
        }

        $employees = $query->orderByDesc('outstanding')->get();

        // Get departments for filter dropdown
        $departments = Department::orderBy('name')->get();

        $totals = [
            'employee_count'     => $employees->count(),
            'total_net_salary'   => $employees->sum('total_net_salary'),
            'total_paid'         => $employees->sum('total_paid'),
            'total_outstanding'  => $employees->sum('outstanding'),
        ];

        return view('employee_balance.summary', compact(
            'employees', 'totals', 'departments', 'departmentId', 'search', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * REPORT 2 – Employee Balance Detail
     * Full payroll & staff payment ledger for a single employee.
     * Opened via drill-down from Summary.
     * Newest transactions displayed first (LATEST FIRST).
     * READ-ONLY — no records created or modified.
     */
    public function detail(Request $request, $staffId)
    {
        $staff    = Staff::with('department')->findOrFail($staffId);
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        // Fetch all payroll records for this staff member
        $payrolls = Payroll::where('staff_id', $staffId)
            ->orderBy('pay_period_year')
            ->orderBy('pay_period_month')
            ->orderBy('created_at')
            ->get();

        $payrollIds = $payrolls->pluck('id')->toArray();

        // Fetch all individual payments (including partial staff payments)
        $payments = PayrollPayment::whereIn('payroll_id', $payrollIds)
            ->orderBy('payment_date')
            ->orderBy('created_at')
            ->get();

        // Fetch salary advances for this staff member
        $advances = SalaryAdvance::where('staff_id', $staffId)
            ->orderBy('request_date')
            ->orderBy('created_at')
            ->get();

        // Build unified chronological ledger
        $ledger = collect();

        // 1. Payroll / Payslip rows — Debit (Salary liability owed to employee)
        foreach ($payrolls as $payroll) {
            $periodLabel = date('F Y', mktime(0, 0, 0, $payroll->pay_period_month, 1, $payroll->pay_period_year));
            $ledger->push([
                'date'        => $payroll->processed_at ?? $payroll->created_at,
                'type'        => 'Generated Payroll',
                'reference'   => 'PAY-' . $payroll->pay_period_year . str_pad($payroll->pay_period_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($payroll->id, 4, '0', STR_PAD_LEFT),
                'description' => 'Payroll for ' . $periodLabel . ' (Gross: $' . number_format($payroll->gross_salary, 2) . ', Net: $' . number_format($payroll->net_salary, 2) . ')',
                'debit'       => (float) $payroll->net_salary,
                'credit'      => 0.00,
                'source_id'   => $payroll->id,
                'source_type' => 'payroll',
                'drill_url'   => route('payroll.show', $payroll->id),
            ]);
        }

        // 2. Staff Payment rows (including Partial Staff Payments) — Credit (Salary paid to employee)
        foreach ($payments as $payment) {
            $payroll = $payrolls->firstWhere('id', $payment->payroll_id);
            $periodLabel = $payroll ? date('F Y', mktime(0, 0, 0, $payroll->pay_period_month, 1, $payroll->pay_period_year)) : '';

            $isPartial = $payroll && (float)$payment->payment_amount < (float)$payroll->net_salary;
            $typeLabel = $isPartial ? 'Partial Staff Payment' : 'Staff Payment';

            $ledger->push([
                'date'        => $payment->payment_date ?? $payment->created_at,
                'type'        => $typeLabel,
                'reference'   => $payment->transaction_number ?? ('TRX-PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT)),
                'description' => 'Payment' . ($periodLabel ? ' for ' . $periodLabel : '') . ($payment->payment_method ? ' via ' . str_replace('_', ' ', ucfirst($payment->payment_method)) : ''),
                'debit'       => 0.00,
                'credit'      => (float) $payment->payment_amount,
                'source_id'   => $payment->id,
                'source_type' => 'staff_payment',
                'drill_url'   => route('payroll.show', $payment->payroll_id),
            ]);
        }

        // 3. Salary Advances (Informational / Drill-down enabled to advances module)
        foreach ($advances as $advance) {
            if ($advance->status === 'approved' || $advance->status === 'recovered') {
                $ledger->push([
                    'date'        => $advance->approved_at ?? $advance->request_date ?? $advance->created_at,
                    'type'        => 'Salary Advance',
                    'reference'   => 'ADV-' . str_pad($advance->id, 5, '0', STR_PAD_LEFT),
                    'description' => 'Salary Advance (' . ($advance->repayment_months ? $advance->repayment_months . ' mos repayment' : 'Approved') . ')' . ($advance->reason ? ' – ' . \Illuminate\Support\Str::limit($advance->reason, 40) : ''),
                    'debit'       => 0.00,
                    'credit'      => 0.00,  // Informational; advance recovery is already deducted from net_salary
                    'source_id'   => $advance->id,
                    'source_type' => 'salary_advance',
                    'drill_url'   => route('advances.index'),
                ]);
            }
        }

        // Sort chronologically (ASC) to calculate accurate historical running balance
        $ledger = $ledger->sortBy(fn($r) => $r['date'])->values();

        $runningBalance = 0.00;
        $ledgerWithBalance = $ledger->map(function ($row) use (&$runningBalance) {
            $runningBalance += $row['debit'] - $row['credit'];
            $row['running_balance'] = $runningBalance;
            return $row;
        });

        // Apply Date Filtering on Detail if requested
        if ($dateFrom) {
            $ledgerWithBalance = $ledgerWithBalance->filter(function ($row) use ($dateFrom) {
                return \Carbon\Carbon::parse($row['date'])->format('Y-m-d') >= $dateFrom;
            });
        }
        if ($dateTo) {
            $ledgerWithBalance = $ledgerWithBalance->filter(function ($row) use ($dateTo) {
                return \Carbon\Carbon::parse($row['date'])->format('Y-m-d') <= $dateTo;
            });
        }

        // Sort DESCENDING so LATEST TRANSACTION APPEARS FIRST
        $ledgerWithBalance = $ledgerWithBalance->sortByDesc(fn($r) => $r['date'])->values();

        // Calculate totals from date-scoped ledger
        $totalDebit   = $ledgerWithBalance->sum('debit');
        $totalCredit  = $ledgerWithBalance->sum('credit');
        $finalBalance = $totalDebit - $totalCredit;

        // Staff header summary scoped to date filter
        if ($dateFrom || $dateTo) {
            $totalNetSalary = $ledgerWithBalance->where('source_type', 'payroll')->sum('debit');
            $totalPaid      = $ledgerWithBalance->where('source_type', 'staff_payment')->sum('credit');
            $staffSummary   = [
                'basic_salary'     => (float) $staff->basic_salary,
                'total_net_salary' => $totalNetSalary,
                'total_paid'       => $totalPaid,
                'outstanding'      => $finalBalance,
            ];
        } else {
            $staffSummary = [
                'basic_salary'     => (float) $staff->basic_salary,
                'total_net_salary' => $payrolls->sum('net_salary'),
                'total_paid'       => $payments->sum('payment_amount'),
                'outstanding'      => $finalBalance,
            ];
        }

        return view('employee_balance.detail', compact(
            'staff', 'ledgerWithBalance', 'totalDebit', 'totalCredit',
            'finalBalance', 'staffSummary', 'dateFrom', 'dateTo'
        ));
    }
}
