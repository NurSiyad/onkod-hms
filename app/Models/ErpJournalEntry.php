<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;
use App\Traits\HasTransactionDetails;

class ErpJournalEntry extends Model
{
    use HasFactory, Archivable, HasTransactionDetails;

    protected $fillable = [
        'entry_number', 'entry_date', 'fiscal_period_id', 'description',
        'source_module', 'source_id', 'reference_number', 'is_manual', 'created_by'
    ];

    protected $casts = [
        'entry_date' => 'date',
        'is_manual'  => 'boolean'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->entry_number)) {
                $year = date('Y', strtotime($model->entry_date ?? now()));
                $prefix = 'JV-' . $year . '-';
                
                $last = static::where('entry_number', 'like', $prefix . '%')
                    ->orderBy('id', 'desc')
                    ->first();
                
                $seq = 1;
                if ($last && preg_match('/JV-\d+-(\d+)/', $last->entry_number, $m)) {
                    $seq = (int) $m[1] + 1;
                }
                
                $model->entry_number = $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
            }
        });

        static::deleting(function ($entry) {
            // Collect all account IDs affected by this journal entry before lines are removed
            // (kept for possible future use or audit; no stored balance update needed
            // since Account->balance is now a live computed accessor).
            $accountIds = $entry->lines()->pluck('account_id')->filter()->unique()->all();
            $entry->temp_affected_account_ids = $accountIds;
        });

        static::deleted(function ($entry) {
            // Balance is derived live from journal lines — no stored balance update needed.
        });
    }

    /**
     * Safely delete all journal entries for a source module and recalculate affected account balances.
     *
     * @param string|array $sourceModule
     * @param int $sourceId
     */
    public static function deleteSourceEntries(string|array $sourceModule, int $sourceId): void
    {
        $query = static::where('source_id', $sourceId);
        if (is_array($sourceModule)) {
            $query->whereIn('source_module', $sourceModule);
        } else {
            $query->where('source_module', $sourceModule);
        }

        $entries = $query->with('lines')->get();
        if ($entries->isEmpty()) {
            return;
        }

        $affectedAccountIds = [];
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                if ($line->account_id) {
                    $affectedAccountIds[] = $line->account_id;
                }
            }
        }

        foreach ($entries as $entry) {
            $entry->lines()->delete();
            $entry->delete();
        }
        // Balance is derived live — no stored balance update needed after deletion.
    }

    public function lines()
    {
        return $this->hasMany(ErpJournalLine::class, 'journal_entry_id');
    }

    public function period()
    {
        return $this->belongsTo(ErpAccountingPeriod::class, 'fiscal_period_id');
    }

    public function accountTransactions()
    {
        return $this->hasMany(AccountTransaction::class, 'journal_entry_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Exclude legacy 'billing'-tagged insurance bad-debt write-off entries so invoice checks
     * and deletions never misclassify or delete write-offs.
     */
    public function scopeExcludingLegacyWriteOffs($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('reference_number')
              ->orWhere('reference_number', 'NOT LIKE', 'WRITEOFF-%');
        })->where(function ($q) {
            $q->whereNull('description')
              ->orWhere('description', 'NOT LIKE', 'Insurance Claim Bad Debt Write-Off%');
        });
    }

    /**
     * Match legacy 'billing'-tagged insurance bad-debt write-off entries.
     */
    public function scopeLegacyWriteOffs($query)
    {
        return $query->where('source_module', 'billing')
            ->where(function ($q) {
                $q->where('reference_number', 'LIKE', 'WRITEOFF-%')
                  ->orWhere('description', 'LIKE', 'Insurance Claim Bad Debt Write-Off%');
            });
    }

    /**
     * Checks if the journal entry debits equal credits.
     */
    public function isBalanced(): bool
    {
        $debits = $this->lines->sum('debit');
        $credits = $this->lines->sum('credit');
        return abs($debits - $credits) < 0.001;
    }
}
