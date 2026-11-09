<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasTransactionDetails;

class ErpJournalLine extends Model
{
    use HasFactory, HasTransactionDetails;

    protected $fillable = [
        'journal_entry_id', 'account_id', 'debit', 'credit', 'description', 'cost_center_id'
    ];

    protected $casts = [
        'debit'  => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    public static function boot()
    {
        parent::boot();

        static::saved(function ($line) {
            $line->syncAccountTransaction();
            // Balance is derived live — no stored balance write needed.
        });

        static::deleted(function ($line) {
            $line->deleteAccountTransaction();
            // Balance is derived live — no stored balance write needed.
        });
    }

    public function entry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function journal()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function account()
    {
        // Must search without global scope since COA accounts are filtered out by default
        return $this->belongsTo(Account::class, 'account_id')->withoutGlobalScope('payment_methods_only');
    }

    public function costCenter()
    {
        return $this->belongsTo(CostCenter::class, 'cost_center_id');
    }

    public function syncAccountTransaction()
    {
        $account = $this->account;
        if (!$account) return;

        $entry = $this->entry;
        // Only sync AccountTransaction for PURE manual journal entries (is_manual = true).
        // All other source modules (financial_account_deposit, financial_account_withdrawal,
        // payroll, expense, billing, etc.) already create their own AccountTransaction directly
        // BEFORE calling the FinancialPostingEngine. Creating another one here would result
        // in duplicate transactions and a doubled account balance.
        if ($entry && $entry->is_manual && !$account->is_coa_only) {
            $deb  = (float) $this->debit;
            $cred = (float) $this->credit;
            $isDebitIncrease = in_array(strtolower($account->type), ['asset', 'expense']);

            $amount = 0;
            $txType = null;

            if ($deb > 0) {
                $amount = $deb;
                $txType = $isDebitIncrease ? 'income' : 'expense';
            } elseif ($cred > 0) {
                $amount = $cred;
                $txType = $isDebitIncrease ? 'expense' : 'income';
            }

            if ($amount > 0 && $txType) {
                $entryDesc = $entry->description ?? 'Journal Entry';
                $lineDesc  = $this->description ? " - {$this->description}" : '';

                AccountTransaction::updateOrCreate(
                    [
                        'reference_type' => self::class,
                        'reference_id'   => $this->id,
                    ],
                    [
                        'account_id'    => $this->account_id,
                        'type'          => $txType,
                        'amount'        => $amount,
                        'description'   => "Journal Entry ({$entry->entry_number}): {$entryDesc}{$lineDesc}",
                        'created_by'    => $entry->created_by ?? (auth()->id() ?? 1),
                    ]
                );
            }
        }
    }

    public function deleteAccountTransaction()
    {
        AccountTransaction::where('reference_type', self::class)
            ->where('reference_id', $this->id)
            ->delete();
    }

    // Balance is now a live computed accessor on Account — no DB write needed.
    public function updateAccountBalance(): void
    {
        // Intentionally no-op: Account->balance is derived dynamically from journal lines.
    }
}
