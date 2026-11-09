<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAssetDisposal extends Model
{
    protected $table = 'fixed_asset_disposals';

    protected $fillable = [
        'fixed_asset_id', 'disposal_method', 'disposal_date',
        'proceeds', 'net_book_value', 'gain_loss',
        'payment_account_id', 'journal_entry_id', 'notes', 'approved_by',
    ];

    protected $casts = [
        'disposal_date'  => 'date',
        'proceeds'       => 'decimal:2',
        'net_book_value' => 'decimal:2',
        'gain_loss'      => 'decimal:2',
    ];

    public function asset()
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->disposal_method) {
            'sale'      => 'Sale',
            'scrap'     => 'Scrap',
            'donation'  => 'Donation',
            'write_off' => 'Write-off',
            default     => ucfirst($this->disposal_method),
        };
    }

    public function getGainLossLabelAttribute(): string
    {
        if ($this->gain_loss > 0) return 'Gain';
        if ($this->gain_loss < 0) return 'Loss';
        return 'Break-even';
    }
}
