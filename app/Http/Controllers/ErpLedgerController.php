<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\ErpAccountGroup;
use App\Models\ErpAccountingPeriod;
use App\Models\ErpJournalLine;
use App\Services\FinancialReportingService;
use Illuminate\Http\Request;

class ErpLedgerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->with('group')
            ->orderBy('code')
            ->get();

        $groups = ErpAccountGroup::orderBy('name')->get();
        $periods = ErpAccountingPeriod::with('fiscalYear')->orderBy('start_date', 'desc')->get();

        $ledgerLines  = collect();
        $account      = null;
        $openingBalance = 0;
        $runningBalance = 0;
        $totals = ['debit' => 0, 'credit' => 0];

        if ($request->filled('account_id')) {
            $account = Account::withoutGlobalScope('payment_methods_only')
                ->with('group')
                ->findOrFail($request->account_id);

            $query = ErpJournalLine::with(['entry.period.fiscalYear', 'entry.creator'])
                ->where('account_id', $account->id)
                ->join('erp_journal_entries', 'erp_journal_lines.journal_entry_id', '=', 'erp_journal_entries.id')
                ->select('erp_journal_lines.*');

            if ($request->filled('date_from')) {
                $query->whereDate('erp_journal_entries.entry_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('erp_journal_entries.entry_date', '<=', $request->date_to);
            }

            $ledgerLines = $query->orderBy('erp_journal_entries.entry_date')
                ->orderBy('erp_journal_entries.id')
                ->get();

            $openingBalance = (float) $account->opening_balance;

            // Calculate running balance
            $isDebitIncrease = in_array(strtolower($account->type), ['asset', 'expense']);
            $runningBalance = $openingBalance;

            $ledgerLines = $ledgerLines->map(function ($line) use (&$runningBalance, $isDebitIncrease) {
                if ($isDebitIncrease) {
                    $runningBalance += (float)$line->debit - (float)$line->credit;
                } else {
                    $runningBalance += (float)$line->credit - (float)$line->debit;
                }
                $line->running_balance = $runningBalance;
                return $line;
            });

            $totals = [
                'debit'  => $ledgerLines->sum('debit'),
                'credit' => $ledgerLines->sum('credit'),
            ];
        }

        // Trial Balance data — delegate to FinancialReportingService for consistency
        // with the Finance Reports page and Chart of Accounts.
        $trialBalanceData = null;
        if ($request->filled('trial_balance')) {
            $tbFrom = $request->date_from ?? now()->startOfYear()->format('Y-m-d');
            $tbTo   = $request->date_to   ?? now()->format('Y-m-d');
            $trialBalanceData = app(FinancialReportingService::class)->trialBalance($tbFrom, $tbTo);
        }

        return view('erp.ledger.index', compact(
            'accounts', 'groups', 'periods',
            'ledgerLines', 'account', 'openingBalance',
            'runningBalance', 'totals', 'trialBalanceData'
        ));
    }
}
