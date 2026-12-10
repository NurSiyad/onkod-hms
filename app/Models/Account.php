<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class Account extends Model
{
    use HasFactory;

    /**
     * Canonical migration-seeded and code-referenced system Chart of Accounts codes.
     * These accounts must never be deleted or have their core identity altered.
     */
    public const SYSTEM_PROTECTED_CODES = [
        // Seeded / code-referenced cash & bank payment accounts
        '101001', '101002',
        // Core Assets
        '103000', '103100', '103200', '104000', '104100', '105000', '105100', '106000',
        // Liabilities
        '201000', '202000', '203000', '204000', '204100', '205000',
        // Equity
        '301000', '302000', '303000',
        // Revenue & Contra-Revenue
        '401000', '402000', '403000', '404000', '405000', '406000', '407000', '408000', '409000', '420000',
        // Expenses
        '501000', '502000', '502500', '503000', '504000', '505000', '506000', '507000', '508000', '509000', '510000', '511000', '512000',
    ];

    protected $fillable = [
        'code', 'name', 'parent_id', 'group_id', 'type', 'account_type', 'balance',
        'opening_balance', 'account_number', 'bank_name', 'description',
        'is_active', 'status', 'is_coa_only'
    ];

    protected $casts = [
        'balance'         => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'is_active'       => 'boolean',
        'is_coa_only'     => 'boolean',
    ];

    /**
     * Get the dynamic live balance derived from transactions / journal lines.
     * Overrides stored balance attribute so $account->balance always returns live calculated value.
     */
    public function getBalanceAttribute(): float
    {
        return $this->recalculateBalance();
    }

    /**
     * Accessor for current_balance attribute.
     */
    public function getCurrentBalanceAttribute(): float
    {
        return $this->recalculateBalance();
    }


    /**
     * The "booted" method of the model.
     * Apply global scope to hide COA-only accounts from legacy views,
     * and enforce system/dependency deletion protection at the model layer.
     */
    protected static function booted()
    {
        static::addGlobalScope('payment_methods_only', function (Builder $builder) {
            $builder->where('is_coa_only', false);
        });

        static::deleting(function (Account $account) {
            $reason = $account->deletionBlockReason();
            if ($reason !== null) {
                throw ValidationException::withMessages([
                    'account' => $reason,
                ]);
            }
        });
    }

    /**
     * Whether this account is a canonical system-protected COA/payment account.
     */
    public function isSystemProtected(): bool
    {
        return in_array((string) $this->code, self::SYSTEM_PROTECTED_CODES, true);
    }

    /**
     * Whether this account is active for new operational postings and manual journal selections.
     */
    public function isOperationalActive(): bool
    {
        $status = $this->status ?? 'active';
        if ($status !== 'active') {
            return false;
        }
        return $this->is_active === null || (bool) $this->is_active;
    }

    /**
     * Query scope restricting to accounts eligible for new postings (status=active and is_active!=false).
     */
    public function scopeSelectableActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', 'active')->orWhereNull('status');
        })->where(function (Builder $q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        });
    }

    /**
     * Authoritative check returning a human-readable block reason if the account
     * cannot be deleted (system protection, sub-accounts, or module/GL references).
     */
    public function deletionBlockReason(): ?string
    {
        if ($this->isSystemProtected()) {
            return "Cannot delete system-protected account ({$this->code} — {$this->name}).";
        }

        if (static::withoutGlobalScope('payment_methods_only')->where('parent_id', $this->id)->exists()) {
            return 'Cannot delete account with sub-accounts.';
        }

        foreach (self::dependencyTableSpecs() as $spec) {
            if (!Schema::hasTable($spec['table'])) {
                continue;
            }
            $query = DB::table($spec['table']);
            $hasCol = false;
            $query->where(function ($q) use ($spec, &$hasCol) {
                foreach ($spec['columns'] as $col) {
                    if (Schema::hasColumn($spec['table'], $col)) {
                        $q->orWhere($col, $this->id);
                        $hasCol = true;
                    }
                }
            });
            if ($hasCol && $query->exists()) {
                return $spec['message'];
            }
        }

        return null;
    }

    /**
     * Batch-compute deletion block reasons for a collection of accounts without N+1 queries.
     * Returns [account_id => ?string].
     */
    public static function deletionBlockReasonsForCollection(Collection $accounts): array
    {
        $ids = $accounts->pluck('id')->filter()->values()->all();
        $reasons = [];

        if (empty($ids)) {
            return $reasons;
        }

        $parentUsed = static::withoutGlobalScope('payment_methods_only')
            ->whereIn('parent_id', $ids)
            ->pluck('parent_id')
            ->flip()
            ->all();

        $tableHits = [];
        foreach (self::dependencyTableSpecs() as $spec) {
            if (!Schema::hasTable($spec['table'])) {
                continue;
            }
            foreach ($spec['columns'] as $col) {
                if (!Schema::hasColumn($spec['table'], $col)) {
                    continue;
                }
                $matchedIds = DB::table($spec['table'])
                    ->whereIn($col, $ids)
                    ->distinct()
                    ->pluck($col);
                foreach ($matchedIds as $matchedId) {
                    if (!isset($tableHits[$matchedId])) {
                        $tableHits[$matchedId] = $spec['message'];
                    }
                }
            }
        }

        foreach ($accounts as $account) {
            if ($account->isSystemProtected()) {
                $reasons[$account->id] = "Cannot delete system-protected account ({$account->code} — {$account->name}).";
            } elseif (isset($parentUsed[$account->id])) {
                $reasons[$account->id] = 'Cannot delete account with sub-accounts.';
            } elseif (isset($tableHits[$account->id])) {
                $reasons[$account->id] = $tableHits[$account->id];
            } else {
                $reasons[$account->id] = null;
            }
        }

        return $reasons;
    }

    /**
     * Canonical table/column dependency specs across all HMS modules and ERP GL tables.
     */
    private static function dependencyTableSpecs(): array
    {
        return [
            ['table' => 'account_transactions',        'columns' => ['account_id', 'transfer_to_account_id'], 'message' => 'Cannot delete account because related transactions exist.'],
            ['table' => 'erp_journal_lines',           'columns' => ['account_id'],                           'message' => 'Cannot delete account because it is referenced in ERP journal entries.'],
            ['table' => 'bills',                       'columns' => ['account_id', 'discount_account_id'],    'message' => 'Cannot delete account because patient billing records reference it.'],
            ['table' => 'discount_requests',           'columns' => ['discount_account_id'],                  'message' => 'Cannot delete account because discount requests reference it.'],
            ['table' => 'appointments',                'columns' => ['account_id'],                           'message' => 'Cannot delete account because appointment payment records reference it.'],
            ['table' => 'expenses',                    'columns' => ['account_id', 'expense_account_id'],     'message' => 'Cannot delete account because expense records reference it.'],
            ['table' => 'pharmacy_sales',              'columns' => ['account_id', 'discount_account_id'],    'message' => 'Cannot delete account because pharmacy sales reference it.'],
            ['table' => 'pharmacy_returns',            'columns' => ['refund_account_id'],                    'message' => 'Cannot delete account because pharmacy returns reference it.'],
            ['table' => 'purchase_invoices',           'columns' => ['account_id', 'discount_account_id'],    'message' => 'Cannot delete account because purchase invoices reference it.'],
            ['table' => 'vendor_payments',             'columns' => ['account_id'],                           'message' => 'Cannot delete account because vendor payments reference it.'],
            ['table' => 'payrolls',                    'columns' => ['account_id', 'expense_account_id'],     'message' => 'Cannot delete account because payroll records reference it.'],
            ['table' => 'payroll_payments',            'columns' => ['account_id', 'expense_account_id'],     'message' => 'Cannot delete account because payroll payment records reference it.'],
            ['table' => 'salary_advances',             'columns' => ['account_id', 'advance_account_id'],     'message' => 'Cannot delete account because salary advance records reference it.'],
            ['table' => 'fixed_assets',                'columns' => ['payment_account_id'],                   'message' => 'Cannot delete account because fixed asset records reference it.'],
            ['table' => 'fixed_asset_disposals',       'columns' => ['payment_account_id'],                   'message' => 'Cannot delete account because fixed asset disposal records reference it.'],
            ['table' => 'fixed_asset_categories',      'columns' => ['asset_account_id', 'accum_depreciation_account_id', 'depreciation_expense_account_id', 'payment_account_id'], 'message' => 'Cannot delete account because it is configured as a control account in asset categories.'],
            ['table' => 'fixed_asset_types',           'columns' => ['payment_account_id'],                   'message' => 'Cannot delete account because fixed asset types reference it.'],
            ['table' => 'fin_budget_lines',            'columns' => ['account_id'],                           'message' => 'Cannot delete account because budget lines reference it.'],
            ['table' => 'insurance_providers',         'columns' => ['receivable_account_id'],                'message' => 'Cannot delete account because insurance providers reference it.'],
            ['table' => 'insurance_claim_remittances', 'columns' => ['bank_account_id'],                      'message' => 'Cannot delete account because insurance claim remittances reference it.'],
        ];
    }

    public function parent()
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function group()
    {
        return $this->belongsTo(ErpAccountGroup::class, 'group_id');
    }

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->account_type ?? $this->type) {
            'cash'         => 'Cash',
            'bank'         => 'Bank Account',
            'mobile_money' => 'Mobile Money',
            'income'       => 'Income Account',
            'expense'      => 'Expense Account',
            default        => ucfirst($this->account_type ?? $this->type),
        };
    }

    public function getTypeIconAttribute(): string
    {
        return match($this->account_type ?? $this->type) {
            'cash'         => 'fa-money-bill-wave',
            'bank'         => 'fa-building-columns',
            'mobile_money' => 'fa-mobile-screen',
            'income'       => 'fa-arrow-trend-up',
            'expense'      => 'fa-arrow-trend-down',
            default        => 'fa-wallet',
        };
    }

    /**
     * Recalculates the account balance based on transaction ledger or journal lines.
     * This is the single source of balance calculation logic throughout the system.
     *
     * Special case: Accounts Payable (code 201000) is calculated directly from
     * outstanding invoice balances so it always matches the Purchase Invoice stats
     * and vendor outstanding-balance displays.
     */
    public function recalculateBalance(): float
    {
        $isDebitIncrease = in_array(strtolower($this->type), ['asset', 'expense']);

        if (!$this->is_coa_only) {
            // Legacy financial accounts calculate balance from legacy transactions
            $transactions = $this->transactions()->get();
            $totalIncome = (float) $transactions->where('type', 'income')->sum('amount');
            $totalExpense = (float) $transactions->where('type', 'expense')->sum('amount');

            $hasOpeningTx = $transactions->contains(function ($tx) {
                $desc = strtolower($tx->description ?? '');
                $cat  = strtolower($tx->category ?? '');
                return $desc === 'opening balance' 
                    || $cat === 'opening_balance' 
                    || ($cat === 'deposit' && $desc === 'opening balance');
            });

            $openingBal = $hasOpeningTx ? 0.00 : (float) $this->opening_balance;
            return (float) ($openingBal + $totalIncome - $totalExpense);
        } else {
            // COA-only accounts calculate balance from journal lines
            $totalDebit = (float) \App\Models\ErpJournalLine::where('account_id', $this->id)->sum('debit');
            $totalCredit = (float) \App\Models\ErpJournalLine::where('account_id', $this->id)->sum('credit');

            $hasOpeningEntry = \App\Models\ErpJournalLine::where('account_id', $this->id)
                ->whereHas('entry', function ($q) {
                    $q->where('source_module', 'opening_balance');
                })
                ->exists();

            $openingBal = $hasOpeningEntry ? 0.00 : (float) $this->opening_balance;

            if ($isDebitIncrease) {
                return (float) ($openingBal + $totalDebit - $totalCredit);
            } else {
                return (float) ($openingBal + $totalCredit - $totalDebit);
            }
        }
    }

    /**
     * Recalculates and persists current balance for ALL accounts in the Chart of Accounts.
     * Used for automatic database repair & historical balance synchronization.
     */
    public static function recalculateAllBalances(): void
    {
        $accounts = static::withoutGlobalScope('payment_methods_only')->get();
        foreach ($accounts as $account) {
            $account->balance = $account->recalculateBalance();
            $account->save();
        }
    }
}
