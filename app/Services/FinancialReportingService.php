<?php

namespace App\Services;

use App\Models\Account;
use App\Models\ErpJournalLine;
use App\Models\ErpJournalEntry;
use App\Models\ErpFiscalYear;
use App\Models\ErpAccountGroup;
use Illuminate\Support\Facades\DB;

/**
 * FinancialReportingService
 *
 * Generates all financial statements directly from posted journal entries.
 * Never modifies existing data. Read-only service.
 */
class FinancialReportingService
{
    /**
     * Fetch all accounts without the payment_methods_only global scope.
     */
    private function allAccounts()
    {
        return Account::withoutGlobalScope('payment_methods_only');
    }

    /**
     * Get the debit and credit totals for an account in a date range.
     */
    /**
     * Normalize date inputs safely (handles null, empty string, and 'all').
     */
    private function normalizeDates(?string &$from, ?string &$to, ?string &$asOf = null): void
    {
        if (empty($from) || $from === 'all') {
            $from = '1970-01-01';
        }
        if (empty($to) || $to === 'all') {
            $to = '2099-12-31';
        }
        if ($asOf !== null && (empty($asOf) || $asOf === 'all')) {
            $asOf = '2099-12-31';
        }
    }

    /**
     * Get the authoritative net balance of an account as of a given date,
     * fully synchronized with Chart of Accounts (Account::recalculateBalance()).
     */
    public function getAccountBalanceAsOf(Account $account, ?string $asOf = null): float
    {
        $dummyFrom = null;
        $this->normalizeDates($dummyFrom, $dummyFrom, $asOf);

        // 1. Legacy non-COA accounts (is_coa_only == false)
        if (!$account->is_coa_only) {
            $transactions = $account->transactions()
                ->where('created_at', '<=', $asOf . ' 23:59:59')
                ->get();
            $totalIncome  = (float) $transactions->where('type', 'income')->sum('amount');
            $totalExpense = (float) $transactions->where('type', 'expense')->sum('amount');

            $hasOpeningTx = $transactions->contains(function ($tx) {
                $desc = strtolower($tx->description ?? '');
                $cat  = strtolower($tx->category ?? '');
                return $desc === 'opening balance' || $cat === 'opening_balance' || ($cat === 'deposit' && $desc === 'opening balance');
            });

            $opBal = $hasOpeningTx ? 0.00 : (float) $account->opening_balance;
            return (float) ($opBal + $totalIncome - $totalExpense);
        }

        // 3. COA accounts (is_coa_only == true)
        $lines = ErpJournalLine::where('account_id', $account->id)
            ->whereHas('entry', fn($q) => $q->where('entry_date', '<=', $asOf))
            ->get();

        $totalDebit  = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');

        $hasOpeningEntry = ErpJournalLine::where('account_id', $account->id)
            ->whereHas('entry', fn($q) => $q->where('source_module', 'opening_balance'))
            ->exists();

        $opBal = $hasOpeningEntry ? 0.00 : (float) $account->opening_balance;

        $isDebit = in_array(strtolower($account->type), ['asset', 'expense']);
        if ($isDebit) {
            return (float) ($opBal + $totalDebit - $totalCredit);
        } else {
            return (float) ($opBal + $totalCredit - $totalDebit);
        }
    }

    /**
     * Get the debit and credit totals for an account in a date range.
     */
    public function getAccountMovement(int $accountId, ?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);

        $result = ErpJournalLine::where('account_id', $accountId)
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        return [
            'debit'  => (float) ($result->total_debit ?? 0),
            'credit' => (float) ($result->total_credit ?? 0),
        ];
    }

    /**
     * Build the Trial Balance for a given date range.
     * Derived cleanly from standard ledger closing balances to ensure DR = CR.
     */
    public function trialBalance(?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);
        $accounts = $this->allAccounts()
            ->where('is_active', true)
            ->with(['group'])
            ->orderBy('code')
            ->get();

        $rows = [];
        $totalDebit  = 0;
        $totalCredit = 0;

        foreach ($accounts as $account) {
            $balance = $this->getAccountBalanceAsOf($account, $to);

            $linesExist = ErpJournalLine::where('account_id', $account->id)
                ->whereHas('entry', fn($q) => $q->where('entry_date', '<=', $to))
                ->exists();

            if ($balance == 0 && (float)$account->opening_balance == 0 && !$linesExist) {
                continue;
            }

            $isDebit = in_array(strtolower($account->type), ['asset', 'expense']);
            $debitVal  = null;
            $creditVal = null;

            if ($isDebit) {
                if ($balance >= 0) {
                    $debitVal = $balance;
                } else {
                    $creditVal = abs($balance);
                }
            } else {
                if ($balance >= 0) {
                    $creditVal = $balance;
                } else {
                    $debitVal = abs($balance);
                }
            }

            $rows[] = [
                'id'     => $account->id,
                'code'   => $account->code,
                'name'   => $account->name,
                'type'   => $account->type,
                'group'  => optional($account->group)->name,
                'debit'  => $debitVal,
                'credit' => $creditVal,
            ];

            if ($debitVal !== null)  $totalDebit  += $debitVal;
            if ($creditVal !== null) $totalCredit += $creditVal;
        }

        return [
            'rows'         => $rows,
            'total_debit'  => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced'  => abs($totalDebit - $totalCredit) < 0.01,
        ];
    }

    /**
     * Build the Balance Sheet (Assets, Liabilities, Equity) as of a given date.
     */
    public function balanceSheet(?string $asOf = null): array
    {
        $dummyFrom = null;
        $this->normalizeDates($dummyFrom, $dummyFrom, $asOf);

        $accounts = $this->allAccounts()
            ->where('is_active', true)
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->with(['group'])
            ->orderBy('code')
            ->get();

        $result = ['asset' => [], 'liability' => [], 'equity' => []];
        $totals = ['asset' => 0, 'liability' => 0, 'equity' => 0];

        foreach ($accounts as $account) {
            $balance = $this->getAccountBalanceAsOf($account, $asOf);

            if ($balance == 0 && (float)$account->opening_balance == 0) continue;

            // Exclude COA equity account if named "Retained Earnings" to avoid duplicate rendering on view
            if ($account->type === 'equity' && in_array(strtolower(trim($account->name)), ['retained earnings', 'retained earnings (p&l current period)'])) {
                continue;
            }

            $result[$account->type][] = [
                'id'      => $account->id,
                'code'    => $account->code,
                'name'    => $account->name,
                'group'   => optional($account->group)->name,
                'balance' => $balance,
            ];
            $totals[$account->type] += $balance;
        }

        // Calculate Retained Earnings = cumulative Net Income up to asOf (Revenue minus Expenses)
        $revAccounts = $this->allAccounts()
            ->where('is_active', true)->where('type', 'revenue')->get();
        $expAccounts = $this->allAccounts()
            ->where('is_active', true)->where('type', 'expense')->get();

        $totalRevenue = 0;
        foreach ($revAccounts as $a) {
            $totalRevenue += $this->getAccountBalanceAsOf($a, $asOf);
        }
        $totalExpense = 0;
        foreach ($expAccounts as $a) {
            $totalExpense += $this->getAccountBalanceAsOf($a, $asOf);
        }

        $retainedEarnings = $totalRevenue - $totalExpense;
        $totalLiab = $totals['liability'];
        $totalEq   = $totals['equity'] + $retainedEarnings;
        $isBalanced = abs($totals['asset'] - ($totalLiab + $totalEq)) < 0.01;

        return [
            'assets'            => $result['asset'],
            'liabilities'       => $result['liability'],
            'equity'            => $result['equity'],
            'total_assets'      => $totals['asset'],
            'total_liab'        => $totalLiab,
            'total_liabilities' => $totalLiab,
            'total_equity'      => $totals['equity'],
            'retained_earnings' => $retainedEarnings,
            'is_balanced'       => $isBalanced,
            'as_of'             => $asOf,
        ];
    }

    /**
     * Build the Profit & Loss / Income Statement for a date range.
     */
    public function profitAndLoss(?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);

        $accounts = $this->allAccounts()
            ->where('is_active', true)
            ->whereIn('type', ['revenue', 'expense'])
            ->with(['group'])
            ->orderBy('code')
            ->get();

        $revenues = [];
        $expenses = [];
        $totalRevenue = 0;
        $totalExpense = 0;

        $movements = ErpJournalLine::whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->selectRaw('account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        foreach ($accounts as $account) {
            $mv = $movements->get($account->id);
            $debit  = (float) optional($mv)->total_debit;
            $credit = (float) optional($mv)->total_credit;

            $amount = $account->type === 'revenue'
                ? ($credit - $debit)   // Revenue net = credits minus any debit reversals
                : ($debit - $credit);  // Expense net = debits minus any credit reversals

            if ($amount == 0) continue;

            $row = [
                'id'      => $account->id,
                'code'    => $account->code,
                'name'    => $account->name,
                'group'   => optional($account->group)->name,
                'balance' => $amount,
            ];

            if ($account->type === 'revenue') {
                $revenues[] = $row;
                $totalRevenue += $amount;
            } else {
                $expenses[] = $row;
                $totalExpense += $amount;
            }
        }

        return [
            'revenue'       => $revenues,
            'expense'       => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'net_income'    => $totalRevenue - $totalExpense,
            'from'          => $from,
            'to'            => $to,
        ];
    }

    /**
     * Build the General Ledger for a specific account or all accounts, within a date range.
     * Returns a flat array keyed by account ID — each entry has account, opening_balance,
     * closing_balance, lines (with date/voucher_no/running_balance decorated), total_dr, total_cr.
     */
    public function generalLedger(?int $accountId = null, ?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);

        $accountsQuery = $this->allAccounts()->where('is_active', true);
        if ($accountId) {
            $accountsQuery->where('id', $accountId);
        }
        $accounts = $accountsQuery->orderBy('code')->get();

        $grouped = [];

        foreach ($accounts as $account) {
            // Determine normal balance side
            $isDebit = in_array(strtolower($account->type), ['asset', 'expense']);

            // Opening balance = account opening + all movements BEFORE $from
            $prevMv = ErpJournalLine::where('account_id', $account->id)
                ->whereHas('entry', fn($q) => $q->where('entry_date', '<', $from))
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();

            $opBal  = (float) $account->opening_balance;
            $prevDr = (float) optional($prevMv)->total_debit;
            $prevCr = (float) optional($prevMv)->total_credit;

            $openingBalance = $isDebit
                ? $opBal + $prevDr - $prevCr
                : $opBal + $prevCr - $prevDr;

            // Journal lines within the period
            $lines = ErpJournalLine::with(['entry', 'account'])
                ->where('account_id', $account->id)
                ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
                ->orderBy('id')
                ->get();

            // Skip accounts with no movement and zero opening balance
            if ($lines->isEmpty() && $openingBalance == 0) {
                continue;
            }

            $runningBalance = $openingBalance;

            foreach ($lines as $line) {
                $runningBalance += $isDebit
                    ? ((float)$line->debit - (float)$line->credit)
                    : ((float)$line->credit - (float)$line->debit);

                // Decorate with view-friendly attributes
                $line->date            = $line->entry ? $line->entry->entry_date?->toDateString() : '';
                $line->voucher_no      = $line->entry ? ($line->entry->entry_number ?? $line->entry->voucher_no ?? '') : '';
                $line->running_balance = $runningBalance;
            }

            // Sort lines LATEST TRANSACTION FIRST for display (running_balance already set chronologically above)
            $lines = $lines->sortBy([
                fn($a, $b) => ($b->entry?->entry_date?->timestamp ?? 0) <=> ($a->entry?->entry_date?->timestamp ?? 0),
                fn($a, $b) => ($b->entry?->created_at?->timestamp ?? 0) <=> ($a->entry?->created_at?->timestamp ?? 0),
                fn($a, $b) => $b->id <=> $a->id,
            ])->values();

            $grouped[$account->id] = [
                'account'         => $account,
                'opening_balance' => $openingBalance,
                'closing_balance' => $runningBalance,
                'lines'           => $lines,
                'total_dr'        => $lines->sum('debit'),
                'total_cr'        => $lines->sum('credit'),
            ];
        }

        return $grouped;
    }

    public function journalReport(?string $from = null, ?string $to = null, ?string $module = null, ?int $costCenterId = null)
    {
        $this->normalizeDates($from, $to);

        $query = ErpJournalLine::with(['entry', 'account', 'costCenter'])
            ->whereHas('entry', function($q) use ($from, $to, $module) {
                $q->whereBetween('entry_date', [$from, $to]);
                if ($module) {
                    $q->where('source_module', $module);
                }
            });

        if ($costCenterId) {
            $query->where('cost_center_id', $costCenterId);
        }

        // Sort newest entries first, then by line ID descending
        return $query
            ->join('erp_journal_entries', 'erp_journal_lines.journal_entry_id', '=', 'erp_journal_entries.id')
            ->orderByDesc('erp_journal_entries.entry_date')
            ->orderByDesc('erp_journal_entries.id')
            ->orderByDesc('erp_journal_lines.id')
            ->select('erp_journal_lines.*')
            ->get();
    }

    /**
     * Cash Flow Statement — Operating, Investing, Financing activities.
     * Simplified: uses cash/bank accounts as proxy for cash movements.
     */
    public function cashFlow(?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);
        // Get all cash and bank accounts (by account_type or group membership)
        $cashGroupIds = \App\Models\ErpAccountGroup::whereIn('name', ['Cash', 'Banks'])->pluck('id');
        $cashAccounts = $this->allAccounts()
            ->where('is_active', true)
            ->where(function($q) use ($cashGroupIds) {
                $q->whereIn('account_type', ['cash', 'bank', 'mobile_money'])
                  ->orWhereIn('group_id', $cashGroupIds);
            })
            ->pluck('id');

        // Calculate Cash at Beginning of Period
        $openingCash = 0.0;
        $accounts = $this->allAccounts()
            ->whereIn('id', $cashAccounts)
            ->get();
        foreach ($accounts as $account) {
            $prevMovement = ErpJournalLine::where('account_id', $account->id)
                ->whereHas('entry', fn($q) => $q->where('entry_date', '<', $from))
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();
            $openingCash += (float)$account->opening_balance + (float)($prevMovement->total_debit ?? 0) - (float)($prevMovement->total_credit ?? 0);
        }

        // Get cash movements in the period
        $lines = ErpJournalLine::whereIn('account_id', $cashAccounts)
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->get();

        $operating = [];
        $investing = [];
        $financing = [];

        $netOperating = 0.0;
        $netInvesting = 0.0;
        $netFinancing = 0.0;
        $totalInflow = 0.0;
        $totalOutflow = 0.0;

        foreach ($lines as $line) {
            $totalInflow += (float)$line->debit;
            $totalOutflow += (float)$line->credit;

            $entryId = $line->journal_entry_id;
            
            // Find the offset lines in the same journal entry
            $offsetLines = ErpJournalLine::where('journal_entry_id', $entryId)
                ->where('id', '!=', $line->id)
                ->with(['account'])
                ->get();

            foreach ($offsetLines as $ol) {
                $offsetAccount = $ol->account;
                if (!$offsetAccount || in_array($offsetAccount->id, $cashAccounts->toArray())) {
                    continue;
                }

                $amount = (float)($line->debit - $line->credit); // net cash change for this cash line
                if ($amount == 0) continue;

                $type = strtolower($offsetAccount->type);
                
                $row = [
                    'id'      => $offsetAccount->id,
                    'name'    => $offsetAccount->name,
                    'code'    => $offsetAccount->code,
                    'balance' => $amount,
                ];

                if (in_array($type, ['revenue', 'expense', 'income'])) {
                    $operating[] = $row;
                    $netOperating += $amount;
                } elseif ($type === 'asset') {
                    $investing[] = $row;
                    $netInvesting += $amount;
                } elseif (in_array($type, ['liability', 'equity'])) {
                    $financing[] = $row;
                    $netFinancing += $amount;
                }
            }
        }

        // Group rows with same code/name
        $groupByCode = function(array $items) {
            $grouped = [];
            foreach ($items as $item) {
                $code = $item['code'];
                if (!isset($grouped[$code])) {
                    $grouped[$code] = [
                        'id'      => $item['id'] ?? null,
                        'name'    => $item['name'],
                        'code'    => $item['code'],
                        'balance' => 0.0,
                    ];
                }
                $grouped[$code]['balance'] += $item['balance'];
            }
            return array_values($grouped);
        };

        $operating = $groupByCode($operating);
        $investing = $groupByCode($investing);
        $financing = $groupByCode($financing);

        $netChange = $netOperating + $netInvesting + $netFinancing;
        $closingCash = $openingCash + $netChange;

        return [
            'operating'     => $operating,
            'investing'     => $investing,
            'financing'     => $financing,
            'net_operating' => $netOperating,
            'net_investing' => $netInvesting,
            'net_financing' => $netFinancing,
            'net_change'    => $netChange,
            'opening_cash'  => $openingCash,
            'closing_cash'  => $closingCash,
            'total_inflow'  => $totalInflow,
            'total_outflow' => $totalOutflow,
            'from'          => $from,
            'to'            => $to,
        ];
    }

    /**
     * Financial Summary — high-level KPI snapshot.
     */
    public function financialSummary(?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);

        $pl = $this->profitAndLoss($from, $to);
        $cf = $this->cashFlow($from, $to);
        $bs = $this->balanceSheet($to);

        // Outstanding receivables: debit balance on receivable accounts (from journal lines)
        $receivableAccounts = $this->allAccounts()
            ->where('is_active', true)
            ->where('type', 'asset')
            ->where('account_type', 'receivable')
            ->get();
        $receivables = $receivableAccounts->sum(function($acct) use ($to) {
            $mv = \App\Models\ErpJournalLine::whereHas('entry', fn($q) => $q->where('entry_date', '<=', $to))
                ->where('account_id', $acct->id)
                ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
                ->first();
            return max(0, (float)($mv->bal ?? 0) + (float)$acct->opening_balance);
        });

        // Outstanding payables: credit balance on payable accounts (from journal lines)
        $payableAccounts = $this->allAccounts()
            ->where('is_active', true)
            ->where('type', 'liability')
            ->where('account_type', 'payable')
            ->get();
        $payables = $payableAccounts->sum(function($acct) use ($to) {
            $mv = \App\Models\ErpJournalLine::whereHas('entry', fn($q) => $q->where('entry_date', '<=', $to))
                ->where('account_id', $acct->id)
                ->selectRaw('COALESCE(SUM(credit),0) - COALESCE(SUM(debit),0) as bal')
                ->first();
            return max(0, (float)($mv->bal ?? 0) + (float)$acct->opening_balance);
        });

        // Safe counts for module indicators
        $costCentersCount   = class_exists('\App\Models\CostCenter') ? \App\Models\CostCenter::where('is_active', true)->count() : 0;
        $activeBudgetsCount = class_exists('\App\Models\Budget')     ? \App\Models\Budget::where('status', 'active')->count() : 0;

        $revVal    = (float) ($pl['total_revenue'] ?? 0);
        $expVal    = (float) ($pl['total_expense'] ?? 0);
        $netIncome = (float) ($pl['net_income'] ?? 0);
        $profMargin= $revVal > 0 ? round(($netIncome / $revVal) * 100, 2) : 0;

        $opCash    = (float) ($cf['net_operating'] ?? 0);
        $invCash   = (float) ($cf['net_investing'] ?? 0);
        $finCash   = (float) ($cf['net_financing'] ?? 0);

        $totAssets = (float) ($bs['total_assets'] ?? 0);
        $totLiab   = (float) ($bs['total_liabilities'] ?? $bs['total_liab'] ?? 0);
        $totEq     = (float) ($bs['total_equity'] ?? 0);

        $kpis = [
            [
                'name'        => 'Net Profit Margin',
                'description' => 'Percentage of revenue remaining after all operational expenses.',
                'value'       => $profMargin,
            ],
            [
                'name'        => 'Operating Cash Flow',
                'description' => 'Net cash generated from primary hospital operations.',
                'value'       => $opCash,
            ],
            [
                'name'        => 'Total Assets',
                'description' => 'Valuation of all hospital cash, bank, and fixed asset accounts.',
                'value'       => $totAssets,
            ],
            [
                'name'        => 'Total Liabilities',
                'description' => 'Current outstanding payables and debt obligations.',
                'value'       => $totLiab,
            ],
            [
                'name'        => 'Net Equity / Retained Earnings',
                'description' => 'Net worth and cumulative retained earnings of the hospital.',
                'value'       => $totEq + (float)($bs['retained_earnings'] ?? 0),
            ],
            [
                'name'        => 'Accounts Receivable',
                'description' => 'Total pending patient billings and insurance claims.',
                'value'       => (float) $receivables,
            ],
            [
                'name'        => 'Accounts Payable',
                'description' => 'Total outstanding supplier and vendor payables.',
                'value'       => (float) $payables,
            ],
        ];

        return [
            // Revenue & Expense Metrics
            'revenue'                => $revVal,
            'total_revenue'          => $revVal,
            'expense'                => $expVal,
            'expenses'               => $expVal,
            'total_expense'          => $expVal,
            'net_income'             => $netIncome,
            'net_profit'             => $netIncome,
            'profit_margin'          => $profMargin,
            'operating_margin'       => $profMargin,

            // Cash Flow Metrics
            'operating_cash_flow'    => $opCash,
            'investing_cash_flow'    => $invCash,
            'financing_cash_flow'    => $finCash,
            'operating_cash_inflow'  => (float) ($cf['total_inflow'] ?? 0),
            'operating_cash_outflow' => (float) ($cf['total_outflow'] ?? 0),
            'net_cash_flow'          => (float) ($cf['net_change'] ?? 0),
            'cash_inflow'            => (float) ($cf['total_inflow'] ?? 0),
            'cash_outflow'           => (float) ($cf['total_outflow'] ?? 0),
            'opening_cash'           => (float) ($cf['opening_cash'] ?? 0),
            'closing_cash'           => (float) ($cf['closing_cash'] ?? 0),

            // Balance Sheet Metrics
            'total_assets'           => $totAssets,
            'total_liab'             => $totLiab,
            'total_liabilities'      => $totLiab,
            'total_equity'           => $totEq,
            'equity'                 => $totEq,
            'retained_earnings'      => (float) ($bs['retained_earnings'] ?? 0),
            'receivables'            => (float) $receivables,
            'payables'               => (float) $payables,

            // Summary View KPIs & Coverage Counts
            'kpis'                   => $kpis,
            'cost_centers_count'     => $costCentersCount,
            'active_budgets_count'   => $activeBudgetsCount,

            // Period
            'from'                   => $from,
            'to'                     => $to,
        ];
    }

    /**
     * Get revenue by source module (for BI department breakdown).
     */
    public function revenueByModule(?string $from = null, ?string $to = null): array
    {
        $this->normalizeDates($from, $to);

        return ErpJournalLine::whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'revenue'))
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->join('erp_journal_entries', 'erp_journal_lines.journal_entry_id', '=', 'erp_journal_entries.id')
            ->selectRaw('erp_journal_entries.source_module as module, SUM(erp_journal_lines.credit) as total')
            ->groupBy('erp_journal_entries.source_module')
            ->orderByDesc('total')
            ->get()
            ->toArray();
    }

    /**
     * Get monthly revenue and expense trend for a fiscal year.
     */
    public function monthlyTrend(int $year): array
    {
        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $from = sprintf('%04d-%02d-01', $year, $m);
            $to   = date('Y-m-t', strtotime($from));

            $rev = ErpJournalLine::whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'revenue'))
                ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
                ->sum('credit');

            $exp = ErpJournalLine::whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'expense'))
                ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
                ->sum('debit');

            $result[] = [
                'month'   => date('M', mktime(0, 0, 0, $m, 1, $year)),
                'year'    => $year,
                'revenue' => (float) $rev,
                'expense' => (float) $exp,
                'profit'  => (float) $rev - (float) $exp,
            ];
        }

        return $result;
    }

    /**
     * Get revenue trend for the last N days.
     */
    public function dailyRevenueTrend(int $days = 30): array
    {
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));

            $rev = ErpJournalLine::whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'revenue'))
                ->whereHas('entry', fn($q) => $q->where('entry_date', $date))
                ->sum('credit');

            $result[] = [
                'date'    => $date,
                'label'   => date('d M', strtotime($date)),
                'revenue' => (float) $rev,
            ];
        }

        return $result;
    }

    /**
     * Cost Center P&L analysis.
     */
    public function costCenterAnalysis(?string $from = null, ?string $to = null, ?int $costCenterId = null): array
    {
        $this->normalizeDates($from, $to);

        $query = ErpJournalLine::with(['account', 'costCenter', 'entry'])
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->whereNotNull('cost_center_id');

        if ($costCenterId) {
            $query->where('cost_center_id', $costCenterId);
        }

        $lines = $query->get();

        $grouped = [];
        foreach ($lines as $line) {
            $ccId = $line->cost_center_id;
            if (!isset($grouped[$ccId])) {
                $grouped[$ccId] = [
                    'cost_center' => $line->costCenter,
                    'revenue'     => 0,
                    'expense'     => 0,
                ];
            }

            $account = $line->account;
            if (!$account) continue;

            if (strtolower($account->type) === 'revenue') {
                $grouped[$ccId]['revenue'] += $line->credit;
            } elseif (strtolower($account->type) === 'expense') {
                $grouped[$ccId]['expense'] += $line->debit;
            }
        }

        foreach ($grouped as &$g) {
            $g['profit'] = $g['revenue'] - $g['expense'];
        }

        return array_values($grouped);
    }
}
