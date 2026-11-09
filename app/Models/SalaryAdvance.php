<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryAdvance extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id', 'amount', 'request_date', 'reason',
        'status', 'approved_by', 'approved_at',
        'repayment_months', 'recovered_amount', 'notes',
        'account_id', 'advance_account_id',
    ];

    protected $casts = [
        'request_date' => 'date',
        'approved_at'  => 'datetime',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getRemainingAttribute(): float
    {
        return max(0, $this->amount - $this->recovered_amount);
    }

    public function getRecoveredMonthsAttribute(): int
    {
        if ($this->repayment_months <= 0 || $this->amount <= 0) {
            return 0;
        }
        if ($this->status === 'recovered' || (float)$this->recovered_amount >= (float)$this->amount) {
            return (int) $this->repayment_months;
        }
        $monthlyInstallment = (float)$this->amount / (int)$this->repayment_months;
        if ($monthlyInstallment <= 0) {
            return 0;
        }
        $count = (int) round((float)$this->recovered_amount / $monthlyInstallment);
        return min((int)$this->repayment_months, max(0, $count));
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending'   => '<span class="badge bg-warning text-dark">Pending</span>',
            'approved'  => '<span class="badge bg-success">Approved</span>',
            'rejected'  => '<span class="badge bg-danger">Rejected</span>',
            'recovered' => '<span class="badge bg-secondary">Recovered</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
