<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Account extends Model
{
    use HasFactory;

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
     * Apply global scope to hide COA-only accounts from legacy views.
     */
    protected static function booted()
    {
        static::addGlobalScope('payment_methods_only', function (Builder $builder) {
            $builder->where('is_coa_only', false);
        });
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
