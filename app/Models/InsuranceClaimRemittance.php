<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceClaimRemittance extends Model
{
    protected $fillable = [
        'insurance_claim_id',
        'remittance_reference',
        'remittance_date',
        'remitted_amount',
        'bank_account_id',
        'journal_entry_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'remitted_amount' => 'decimal:2',
        'remittance_date' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(InsuranceClaim::class, 'insurance_claim_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(Account::class, 'bank_account_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
