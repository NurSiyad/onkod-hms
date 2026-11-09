<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CostCenter extends Model
{
    use HasFactory;

    protected $table = 'fin_cost_centers';

    protected $fillable = [
        'code', 'name', 'type', 'parent_id', 'department_id',
        'description', 'is_active', 'is_system', 'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(CostCenter::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(CostCenter::class, 'parent_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function journalLines()
    {
        return $this->hasMany(ErpJournalLine::class, 'cost_center_id');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'cost_center_id');
    }

    /**
     * Get total actual spending (debits on expense accounts) for a date range.
     */
    public function actualExpense(string $from, string $to): float
    {
        return (float) $this->journalLines()
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'expense'))
            ->sum('debit');
    }

    /**
     * Get total revenue (credits on revenue accounts) for a date range.
     */
    public function actualRevenue(string $from, string $to): float
    {
        return (float) $this->journalLines()
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$from, $to]))
            ->whereHas('account', fn($q) => $q->withoutGlobalScope('payment_methods_only')->where('type', 'revenue'))
            ->sum('credit');
    }

    public function getTypeBadgeAttribute(): string
    {
        return match($this->type) {
            'department' => 'primary',
            'project'    => 'success',
            'service'    => 'info',
            default      => 'secondary',
        };
    }
}
