<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ErpAccountingPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'fiscal_year_id', 'name', 'start_date', 'end_date', 'status'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function fiscalYear()
    {
        return $this->belongsTo(ErpFiscalYear::class, 'fiscal_year_id');
    }

    public function journalEntries()
    {
        return $this->hasMany(ErpJournalEntry::class, 'fiscal_period_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open' && $this->fiscalYear->status === 'open';
    }
}
