<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\PharmacySale;
use Carbon\Carbon;

class FinanceReportController extends Controller
{
    public function dashboard()
    {
        $now        = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd   = $now->copy()->endOfMonth();

        $balanceService = app(\App\Services\FinancialBalanceService::class);

        // Fix 4: Deposits & withdrawals are NOT counted as income/expense (restored original behavior)
        // Fix 1: Partial payments recognized immediately as revenue
        $totalIncome   = $balanceService->getBillIncome();
        $totalExpenses = $balanceService->getTotalExpenses();
        $netProfit     = $totalIncome - $totalExpenses;

        $todayRevenue    = $balanceService->getBillIncome(today()->toDateString(), today()->toDateString());

        $monthlyRevenue  = $balanceService->getBillIncome($monthStart->toDateString(), $monthEnd->toDateString());

        $outstanding     = $balanceService->getAccountsReceivable();

        // Liquidity: Bank = account_type 'bank'; Cash = all other non-COA financial asset accounts
        $cashBalance = $balanceService->getCashBalance();
        $bankBalance = $balanceService->getBankBalance();

        $recentBills    = Bill::with('patient')->whereIn('payment_status', ['paid', 'partial'])
                             ->latest()->limit(10)->get();

        $monthlyExpenses = Expense::whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount');

        // Fix 3: Recent expenses for new dashboard widget
        $recentExpenses = \App\Models\Expense::with(['user', 'account'])
                            ->latest('expense_date')->limit(10)->get();

        return view('finance.dashboard', compact(
            'totalIncome', 'totalExpenses', 'netProfit', 'todayRevenue',
            'monthlyRevenue', 'outstanding', 'cashBalance', 'bankBalance',
            'recentBills', 'monthlyExpenses', 'recentExpenses'
        ));
    }

    private function activeFiscalYear(): ?\App\Models\ErpFiscalYear
    {
        return \App\Models\ErpFiscalYear::where('status', 'open')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->first()
            ?? \App\Models\ErpFiscalYear::where('status', 'open')->orderByDesc('start_date')->first()
            ?? \App\Models\ErpFiscalYear::orderByDesc('start_date')->first();
    }

    private function defaultFiscalYearRange(): array
    {
        $fy = $this->activeFiscalYear();
        if ($fy) {
            return [
                'from' => $fy->start_date->format('Y-m-d'),
                'to'   => $fy->end_date->format('Y-m-d'),
            ];
        }
        return [
            'from' => now()->startOfYear()->format('Y-m-d'),
            'to'   => now()->endOfYear()->format('Y-m-d'),
        ];
    }

    private function resolveReportDates(Request $request): array
    {
        $all  = $request->has('all') || $request->get('is_all');
        $from = $request->get('from');
        $to   = $request->get('to');

        // Case 1: ALL explicitly requested or both date fields cleared (?from=&to=)
        if ($all || $from === 'all' || $to === 'all' || ($request->has('from') && $request->has('to') && $from === '' && $to === '')) {
            return [
                'from'   => '1970-01-01',
                'to'     => '2099-12-31',
                'is_all' => true,
            ];
        }

        // Case 2: Fresh page load (no from/to parameters in request)
        if (is_null($from) && is_null($to)) {
            $fy = $this->defaultFiscalYearRange();
            return [
                'from'   => $fy['from'],
                'to'     => $fy['to'],
                'is_all' => false,
            ];
        }

        // Case 3: Custom / partial dates provided
        $fy = $this->defaultFiscalYearRange();
        $resolvedFrom = !empty($from) ? $from : '1970-01-01';
        $resolvedTo   = !empty($to)   ? $to   : $fy['to'];

        return [
            'from'   => $resolvedFrom,
            'to'     => $resolvedTo,
            'is_all' => false,
        ];
    }

    public function income(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $bills = Bill::with('patient')
            ->whereIn('payment_status', ['paid', 'partial'])
            ->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->latest()->get();

        $pharmacySales = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                                      ->sum('total_amount');

        $totalBillIncome  = $bills->sum('paid_amount');
        $totalIncome      = $totalBillIncome + $pharmacySales;

        return view('finance.reports.income', compact('bills', 'from', 'to', 'is_all', 'totalIncome', 'pharmacySales', 'totalBillIncome'));
    }

    public function expense(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $expenses = Expense::with(['user', 'account'])
            ->whereBetween('expense_date', [$from, $to])
            ->latest('expense_date')->get();

        $totalExpenses = $expenses->sum('amount');

        return view('finance.reports.expense', compact('expenses', 'from', 'to', 'is_all', 'totalExpenses'));
    }

    public function profitLoss(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $income       = Bill::whereIn('payment_status', ['paid', 'partial'])
                            ->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                            ->sum('paid_amount');
        $pharmIncome  = PharmacySale::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])->sum('total_amount');
        
        $totalIncome  = $income + $pharmIncome;

        $expenseAmount = Expense::whereBetween('expense_date', [$from, $to])->sum('amount');
        
        $totalExpense = $expenseAmount;
        $netProfit    = $totalIncome - $totalExpense;

        // Monthly breakdown
        $months = [];
        $start  = Carbon::parse($from)->startOfMonth();
        $end    = Carbon::parse($to)->startOfMonth();
        while ($start <= $end) {
            $mStart = $start->copy()->startOfMonth()->toDateTimeString();
            $mEnd   = $start->copy()->endOfMonth()->toDateTimeString();
            $mInc   = Bill::whereIn('payment_status', ['paid', 'partial'])->whereBetween('updated_at', [$mStart, $mEnd])->sum('paid_amount')
                    + PharmacySale::whereBetween('created_at', [$mStart, $mEnd])->sum('total_amount');
            $mExp   = Expense::whereBetween('expense_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->sum('amount');
            $months[] = [
                'label'   => $start->format('M Y'),
                'income'  => $mInc,
                'expense' => $mExp,
                'profit'  => $mInc - $mExp,
            ];
            $start->addMonth();
        }

        // Group expenses by category
        $groupedExpenses = Expense::whereBetween('expense_date', [$from, $to])
            ->selectRaw('title, SUM(amount) as total')
            ->groupBy('title')
            ->get();

        $expenseRows = [];
        $idx = 1;
        foreach ($groupedExpenses as $exp) {
            $expenseRows[] = [
                'code'    => 'EXP-' . str_pad($idx++, 3, '0', STR_PAD_LEFT),
                'name'    => $exp->title ?? 'General Expense',
                'group'   => 'Operating Expenses',
                'balance' => (float)$exp->total,
            ];
        }

        $data = [
            'revenue' => [
                [
                    'code'    => 'REV-BILL',
                    'name'    => 'Patient Billing Income',
                    'group'   => 'Operating Revenue',
                    'balance' => (float)$income,
                ],
                [
                    'code'    => 'REV-PHR',
                    'name'    => 'Pharmacy POS Sales',
                    'group'   => 'Operating Revenue',
                    'balance' => (float)$pharmIncome,
                ],
            ],
            'expense'       => $expenseRows,
            'total_revenue' => (float)$totalIncome,
            'total_expense' => (float)$totalExpense,
            'net_income'    => (float)$netProfit,
            'months'        => $months,
        ];

        return view('finance.reports.profit_loss', compact('data', 'from', 'to', 'is_all'));
    }

    public function cashFlow(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $inflows  = Bill::whereIn('payment_status', ['paid', 'partial'])
                       ->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                       ->selectRaw('DATE(updated_at) as date, SUM(paid_amount) as amount')
                       ->groupBy('date')->orderBy('date')->get();

        $outflows = Expense::whereBetween('expense_date', [$from, $to])
                           ->selectRaw('expense_date as date, SUM(amount) as amount')
                           ->groupBy('date')->orderBy('date')->get();

        $totalIn  = $inflows->sum('amount');
        $totalOut = $outflows->sum('amount');

        $operatingCash = [
            [
                'name'    => 'Patient Billing Receipts',
                'code'    => 'IN-BILL',
                'balance' => (float)$totalIn,
            ],
            [
                'name'    => 'Operational Expenses Paid',
                'code'    => 'OUT-EXP',
                'balance' => -(float)$totalOut,
            ],
        ];

        $data = [
            'operating'     => $operatingCash,
            'investing'     => [],
            'financing'     => [],
            'net_operating' => (float)($totalIn - $totalOut),
            'net_investing' => 0.0,
            'net_financing' => 0.0,
            'net_change'    => (float)($totalIn - $totalOut),
            'opening_cash'  => 0.0,
            'closing_cash'  => (float)($totalIn - $totalOut),
        ];

        return view('finance.reports.cash_flow', compact('data', 'from', 'to', 'is_all'));
    }

    public function dailyCollection(Request $request)
    {
        $is_all = false;
        $date   = $request->get('date');
        if ($request->has('all') || $date === 'all' || ($request->has('date') && $date === '')) {
            $is_all   = true;
            $bills    = Bill::with('patient')
                            ->whereIn('payment_status', ['paid', 'partial'])
                            ->latest()->get();
            $pharmacy = PharmacySale::all();
            $date     = '';
        } else {
            $date     = !empty($date) ? $date : today()->toDateString();
            $bills    = Bill::with('patient')
                            ->whereDate('updated_at', $date)
                            ->whereIn('payment_status', ['paid', 'partial'])
                            ->latest()->get();
            $pharmacy = PharmacySale::whereDate('created_at', $date)->get();
        }

        $totalBills      = $bills->sum('paid_amount');
        $totalPharmacy   = $pharmacy->sum('total_amount');
        $totalCollection = $totalBills + $totalPharmacy;

        return view('finance.reports.daily_collection', compact('date', 'is_all', 'bills', 'pharmacy', 'totalBills', 'totalPharmacy', 'totalCollection'));
    }

    public function outstandingBills(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = Bill::with('patient')->whereIn('payment_status', ['unpaid', 'pending', 'partial'])->latest();

        if ($status === 'unpaid' || $status === 'pending') {
            $query->whereIn('payment_status', ['unpaid', 'pending']);
        }
        if ($status === 'partial') {
            $query->where('payment_status', 'partial');
        }

        $bills         = $query->get();
        $totalOutstanding = $bills->sum(fn($b) => $b->total - $b->paid_amount);

        return view('finance.reports.outstanding_bills', compact('bills', 'status', 'totalOutstanding'));
    }

    public function opdRevenue(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $bills = Bill::with('patient')
            ->whereNull('admission_id')
            ->whereIn('payment_status', ['paid', 'partial'])
            ->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->latest()->get();

        $total = $bills->sum('paid_amount');

        return view('finance.reports.opd_revenue', compact('bills', 'from', 'to', 'is_all', 'total'));
    }

    public function ipdRevenue(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $bills = Bill::with(['patient', 'admission'])
            ->whereNotNull('admission_id')
            ->whereIn('payment_status', ['paid', 'partial'])
            ->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->latest()->get();

        $total = $bills->sum('paid_amount');

        return view('finance.reports.ipd_revenue', compact('bills', 'from', 'to', 'is_all', 'total'));
    }

    public function pharmacyRevenue(Request $request)
    {
        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $sales = PharmacySale::with('patient')
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->latest()->get();

        $total = $sales->sum('total_amount');

        return view('finance.reports.pharmacy_revenue', compact('sales', 'from', 'to', 'is_all', 'total'));
    }
}
