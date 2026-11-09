<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAssetDepreciation extends Model
{
    protected $table = 'fixed_asset_depreciations';

    protected $fillable = [
        'fixed_asset_id', 'period_id', 'depreciation_date',
        'amount', 'journal_entry_id', 'created_by',
    ];

    protected $casts = [
        'depreciation_date' => 'date',
        'amount'            => 'decimal:2',
    ];

    public function asset()
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function period()
    {
        return $this->belongsTo(ErpAccountingPeriod::class, 'period_id');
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
