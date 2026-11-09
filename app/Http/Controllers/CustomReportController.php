<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportingService;
use App\Models\Account;
use App\Models\CostCenter;
use App\Models\ErpFiscalYear;
use App\Models\Department;
use Illuminate\Http\Request;

class CustomReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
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

    /**
     * Show the custom report builder interface.
     */
    public function builder(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.custom_report.view')) abort(403);

        $accounts    = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_active', true)->orderBy('code')->get();
        $costCenters = CostCenter::where('is_active', true)->orderBy('name')->get();
        $fiscalYears = ErpFiscalYear::orderByDesc('start_date')->get();
        $departments = Department::orderBy('name')->get();

        $fyDefaults = $this->defaultFiscalYearRange();

        $reportTypes = [
            'trial_balance'     => 'Trial Balance',
            'profit_loss'       => 'Profit & Loss',
            'balance_sheet'     => 'Balance Sheet',
            'cash_flow'         => 'Cash Flow Statement',
            'general_ledger'    => 'General Ledger',
            'journal_report'    => 'Journal Entries',
            'account_ledger'    => 'Account Ledger',
            'cost_center_pl'    => 'Cost Center P&L',
            'financial_summary' => 'Financial Summary',
        ];

        return view('finance.custom_report.builder', compact(
            'accounts', 'costCenters', 'fiscalYears', 'departments', 'reportTypes', 'fyDefaults'
        ));
    }

    /**
     * Generate and display the custom report based on the builder inputs.
     */
    public function generate(Request $request)
    {
        if (!auth()->user()->hasPermission('finance.custom_report.view')) abort(403);

        $request->validate([
            'report_type' => 'required|in:trial_balance,profit_loss,balance_sheet,cash_flow,general_ledger,journal_report,account_ledger,cost_center_pl,financial_summary',
            'from'        => 'nullable|string',
            'to'          => 'nullable|string',
            'as_of'       => 'nullable|string',
        ]);

        $reportType   = $request->report_type;
        $fromInput    = $request->from;
        $toInput      = $request->to;
        $asOfInput    = $request->as_of;
        $isAll        = $request->has('all') || $request->get('is_all') || $fromInput === 'all' || $toInput === 'all' || $asOfInput === 'all' || ($fromInput === '' && $toInput === '');

        $fyDefaults = $this->defaultFiscalYearRange();

        if ($isAll) {
            $from = '1970-01-01';
            $to   = '2099-12-31';
            $asOf = '2099-12-31';
        } else {
            $from = !empty($fromInput) ? $fromInput : $fyDefaults['from'];
            $to   = !empty($toInput)   ? $toInput   : $fyDefaults['to'];
            $asOf = !empty($asOfInput) ? $asOfInput : $to;
        }

        $accountId    = $request->account_id;
        $costCenterId = $request->cost_center_id;

        $service = app(FinancialReportingService::class);

        $data = match($reportType) {
            'trial_balance'     => $service->trialBalance($from, $to),
            'profit_loss'       => $service->profitAndLoss($from, $to),
            'balance_sheet'     => $service->balanceSheet($asOf),
            'cash_flow'         => $service->cashFlow($from, $to),
            'general_ledger'    => $service->generalLedger($accountId ? (int)$accountId : null, $from, $to),
            'journal_report'    => $service->journalReport($from, $to, null, $costCenterId ? (int)$costCenterId : null),
            'account_ledger'    => $service->generalLedger($accountId ? (int)$accountId : null, $from, $to),
            'cost_center_pl'    => ['rows' => $service->costCenterAnalysis($from, $to, $costCenterId ? (int)$costCenterId : null)],
            'financial_summary' => $service->financialSummary($from, $to),
        };

        // Optionally filter by account
        if ($accountId && isset($data['accounts'])) {
            $data['accounts'] = array_filter($data['accounts'], fn($a) => $a['account']?->id == $accountId);
        }

        // Filter by cost center (applied in service already)
        $filters = [
            'report_type'    => $reportType,
            'from'           => $from,
            'to'             => $to,
            'as_of'          => $asOf,
            'is_all'         => $isAll,
            'account_id'     => $accountId,
            'cost_center_id' => $costCenterId,
        ];

        $reportTypeLabel = [
            'trial_balance'     => 'Trial Balance',
            'profit_loss'       => 'Profit & Loss Statement',
            'balance_sheet'     => 'Balance Sheet',
            'cash_flow'         => 'Cash Flow Statement',
            'general_ledger'    => 'General Ledger',
            'journal_report'    => 'Journal Entries Report',
            'account_ledger'    => 'Account Ledger',
            'cost_center_pl'    => 'Cost Center P&L Analysis',
            'financial_summary' => 'Financial Summary',
        ][$reportType];

        return view('finance.custom_report.result', compact(
            'data', 'filters', 'reportType', 'reportTypeLabel'
        ));
    }
}
