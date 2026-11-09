<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportingService;
use App\Models\ErpFiscalYear;
use App\Models\Account;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\PharmacySale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FinReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function service(): FinancialReportingService
    {
        return app(FinancialReportingService::class);
    }

    private function activeFiscalYear(): ?ErpFiscalYear
    {
        return ErpFiscalYear::where('status', 'open')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->first()
            ?? ErpFiscalYear::where('status', 'open')->orderByDesc('start_date')->first()
            ?? ErpFiscalYear::orderByDesc('start_date')->first();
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

    /**
     * Financial reports index / menu page.
     */
    public function index()
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);
        return view('finance.reports.index');
    }

    /**
     * Trial Balance Report.
     */
    public function trialBalance(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $data = $this->service()->trialBalance($from, $to);

        return view('finance.reports.trial_balance', compact('data', 'from', 'to', 'is_all'));
    }

    /**
     * Balance Sheet Report.
     */
    public function balanceSheet(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $asOf   = $request->get('as_of');
        $is_all = false;

        if ($request->has('all') || $asOf === 'all' || ($request->has('as_of') && $asOf === '')) {
            $asOf   = '2099-12-31';
            $is_all = true;
        } elseif (is_null($asOf)) {
            $fy   = $this->defaultFiscalYearRange();
            $asOf = $fy['to'];
        }

        $data = $this->service()->balanceSheet($asOf);

        return view('finance.reports.balance_sheet', compact('data', 'asOf', 'is_all'));
    }

    /**
     * Profit & Loss Statement.
     */
    public function profitAndLoss(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $data = $this->service()->profitAndLoss($from, $to);

        return view('finance.reports.profit_loss', compact('data', 'from', 'to', 'is_all'));
    }

    /**
     * General Ledger Report.
     */
    public function generalLedger(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period     = $this->resolveReportDates($request);
        $from       = $period['from'];
        $to         = $period['to'];
        $is_all     = $period['is_all'];
        $accountId  = $request->get('account_id');

        $data     = $this->service()->generalLedger($accountId ? (int) $accountId : null, $from, $to);
        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_active', true)->orderBy('code')->get();

        return view('finance.reports.general_ledger', compact('data', 'from', 'to', 'is_all', 'accounts', 'accountId'));
    }

    /**
     * Journal Entries Report.
     */
    public function journalReport(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period         = $this->resolveReportDates($request);
        $from           = $period['from'];
        $to             = $period['to'];
        $is_all         = $period['is_all'];
        $module         = $request->get('module');
        $cost_center_id = $request->get('cost_center_id');

        $data = $this->service()->journalReport($from, $to, $module, $cost_center_id ? (int) $cost_center_id : null);

        $modules = \App\Models\ErpJournalEntry::selectRaw('DISTINCT source_module')
            ->whereNotNull('source_module')
            ->pluck('source_module')
            ->sort()
            ->values();

        $cost_centers = \App\Models\CostCenter::where('is_active', true)->orderBy('name')->get();

        return view('finance.reports.journal', compact('data', 'from', 'to', 'is_all', 'module', 'modules', 'cost_centers', 'cost_center_id'));
    }

    /**
     * Cash Flow Statement.
     */
    public function cashFlow(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $data = $this->service()->cashFlow($from, $to);

        return view('finance.reports.cash_flow', compact('data', 'from', 'to', 'is_all'));
    }

    /**
     * Financial Summary — combined KPI snapshot.
     */
    public function financialSummary(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $period = $this->resolveReportDates($request);
        $from   = $period['from'];
        $to     = $period['to'];
        $is_all = $period['is_all'];

        $data = $this->service()->financialSummary($from, $to);

        return view('finance.reports.summary', compact('data', 'from', 'to', 'is_all'));
    }

    /**
     * Account Ledger — movements for a specific account.
     */
    public function accountLedger(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.reports.view')) abort(403);

        $accountId = $request->get('account_id');
        $period    = $this->resolveReportDates($request);
        $from      = $period['from'];
        $to        = $period['to'];
        $is_all    = $period['is_all'];

        $account = null;
        $lines   = collect();
        $openingBalance = 0.0;

        if ($accountId) {
            $account = Account::withoutGlobalScope('payment_methods_only')->findOrFail($accountId);

            $isDebit = in_array(strtolower($account->type), ['asset', 'expense']);
            $prevMv = \App\Models\ErpJournalLine::where('account_id', $accountId)
                ->whereHas('entry', fn($q) => $q->where('entry_date', '<', $from))
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();

            $opBal  = (float) $account->opening_balance;
            $prevDr = (float) optional($prevMv)->total_debit;
            $prevCr = (float) optional($prevMv)->total_credit;

            $openingBalance = $isDebit
                ? ($opBal + $prevDr - $prevCr)
                : ($opBal + $prevCr - $prevDr);

            $rawLines = \App\Models\ErpJournalLine::with(['entry', 'costCenter'])
                ->where('account_id', $accountId)
                ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
                ->get()
                ->sortBy([
                    fn($a, $b) => ($a->entry?->entry_date?->timestamp ?? 0) <=> ($b->entry?->entry_date?->timestamp ?? 0),
                    fn($a, $b) => ($a->entry?->created_at?->timestamp ?? 0) <=> ($b->entry?->created_at?->timestamp ?? 0),
                    fn($a, $b) => $a->id <=> $b->id,
                ]);

            $running = $openingBalance;
            foreach ($rawLines as $line) {
                if ($isDebit) {
                    $running += ((float)$line->debit - (float)$line->credit);
                } else {
                    $running += ((float)$line->credit - (float)$line->debit);
                }
                $line->running_balance = $running;
            }

            // Sort lines LATEST TRANSACTION FIRST (entry_date desc, created_at desc, id desc)
            $lines = $rawLines->sortBy([
                fn($a, $b) => ($b->entry?->entry_date?->timestamp ?? 0) <=> ($a->entry?->entry_date?->timestamp ?? 0),
                fn($a, $b) => ($b->entry?->created_at?->timestamp ?? 0) <=> ($a->entry?->created_at?->timestamp ?? 0),
                fn($a, $b) => $b->id <=> $a->id,
            ])->values();
        }

        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_active', true)->orderBy('code')->get();

        return view('finance.reports.account_ledger', compact('account', 'lines', 'accounts', 'from', 'to', 'is_all', 'accountId', 'openingBalance'));
    }
}
