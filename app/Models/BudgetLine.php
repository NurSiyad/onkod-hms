<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetLine extends Model
{
    use HasFactory;

    protected $table = 'fin_budget_lines';

    protected $fillable = [
        'budget_id', 'account_id', 'description', 'budgeted_amount', 'month', 'quarter',
    ];

    protected $casts = [
        'budgeted_amount' => 'decimal:2',
    ];

    public function budget()
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id')->withoutGlobalScope('payment_methods_only');
    }

    /**
     * Get the actual amount posted to this account within the budget's date range.
     */
    public function getActualAmountAttribute(): float
    {
        $budget = $this->budget;
        if (!$budget) return 0.0;

        $query = ErpJournalLine::where('account_id', $this->account_id)
            ->when($budget->cost_center_id, fn($q) => $q->where('cost_center_id', $budget->cost_center_id))
            ->whereHas('entry', fn($q) => $q->whereBetween('entry_date', [
                $budget->start_date->format('Y-m-d'),
                $budget->end_date->format('Y-m-d'),
            ]));

        $account = $this->account;
        if ($account && in_array(strtolower($account->type), ['asset', 'expense'])) {
            return (float) $query->sum('debit');
        }
        return (float) $query->sum('credit');
    }

    public function getVarianceAttribute(): float
    {
        return $this->budgeted_amount - $this->actual_amount;
    }
}
