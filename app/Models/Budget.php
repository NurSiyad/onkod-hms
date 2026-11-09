<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use HasFactory;

    protected $table = 'fin_budgets';

    protected $fillable = [
        'budget_number', 'name', 'budget_type', 'fiscal_year_id', 'cost_center_id',
        'start_date', 'end_date', 'total_amount', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'total_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->budget_number)) {
                $year = date('Y');
                $prefix = 'BDG-' . $year . '-';
                $last = static::where('budget_number', 'like', $prefix . '%')
                    ->orderBy('id', 'desc')->first();
                $seq = 1;
                if ($last && preg_match('/BDG-\d+-(\\d+)/', $last->budget_number, $m)) {
                    $seq = (int) $m[1] + 1;
                }
                $model->budget_number = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
            }

            // Auto-calculate total from lines when saved
            $model->total_amount = $model->total_amount ?? 0;
        });
    }

    public function fiscalYear()
    {
        return $this->belongsTo(ErpFiscalYear::class, 'fiscal_year_id');
    }

    public function costCenter()
    {
        return $this->belongsTo(CostCenter::class, 'cost_center_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines()
    {
        return $this->hasMany(BudgetLine::class, 'budget_id');
    }

    /**
     * Calculate the total budgeted amount from lines.
     */
    public function recalculateTotal(): void
    {
        $total = $this->lines()->sum('budgeted_amount');
        $this->update(['total_amount' => $total]);
    }

    /**
     * Get total actual spending from journal lines within the budget's date range.
     */
    public function getActualAmountAttribute(): float
    {
        $accountIds = $this->lines()->pluck('account_id');
        if ($accountIds->isEmpty()) return 0.0;

        return (float) \App\Models\ErpJournalLine::withoutGlobalScope('payment_methods_only')
            ->whereIn('account_id', $accountIds)
            ->when($this->cost_center_id, fn($q) => $q->where('cost_center_id', $this->cost_center_id))
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [$this->start_date->format('Y-m-d'), $this->end_date->format('Y-m-d')]))
            ->sum('debit');
    }

    /**
     * Get budget variance (positive = under-budget, negative = over-budget).
     */
    public function getVarianceAttribute(): float
    {
        return $this->total_amount - $this->actual_amount;
    }

    /**
     * Get budget utilization as a percentage.
     */
    public function getUtilizationPercentAttribute(): float
    {
        if ($this->total_amount <= 0) return 0.0;
        return round(($this->actual_amount / $this->total_amount) * 100, 1);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'active'    => 'success',
            'draft'     => 'secondary',
            'closed'    => 'dark',
            'cancelled' => 'danger',
            default     => 'secondary',
        };
    }

    public function getTypeBadgeAttribute(): string
    {
        return match($this->budget_type) {
            'annual'     => 'primary',
            'quarterly'  => 'info',
            'monthly'    => 'warning',
            'project'    => 'success',
            'department' => 'danger',
            default      => 'secondary',
        };
    }
}
