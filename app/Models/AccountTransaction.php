<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasTransactionDetails;

class AccountTransaction extends Model
{
    use HasFactory, HasTransactionDetails;

    protected $fillable = [
        'account_id',
        'type',
        'amount',
        'balance_after',
        'transfer_to_account_id',
        'linked_transfer_tx_id',
        'category',
        'reference_type',
        'reference_id',
        'rv_number',
        'journal_entry_id',
        'description',
        'created_by'
    ];

    // NOTE: No boot() balance-save hooks needed.
    // Account->balance is a dynamic accessor that computes live from transactions/journal lines.
    // No stored balance update is required after AccountTransaction events.

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The paired transaction on the other side of a fund transfer.
     */
    public function linkedTransfer()
    {
        return $this->belongsTo(AccountTransaction::class, 'linked_transfer_tx_id');
    }

    /**
     * The associated General Ledger journal entry, if posted.
     */
    public function journalEntry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }
}
