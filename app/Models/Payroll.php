<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id', 'pay_period_month', 'pay_period_year',
        'basic_salary', 'allowances', 'overtime_hours', 'overtime_rate', 'overtime_pay',
        'gross_salary', 'tax_deduction', 'nssf_deduction', 'nhif_deduction',
        'advance_deduction', 'late_deduction', 'other_deductions', 'net_salary',
        'notes', 'status', 'payment_method', 'account_id',
        'expense_account_id', 'paid_amount', 'balance_due',
        'processed_by', 'processed_at', 'paid_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'paid_at'      => 'datetime',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function expenseAccount()
    {
        return $this->belongsTo(Account::class, 'expense_account_id')->withoutGlobalScope('payment_methods_only');
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function payments()
    {
        return $this->hasMany(PayrollPayment::class)->orderBy('created_at', 'desc');
    }

    public function getPayPeriodLabelAttribute(): string
    {
        return date('F Y', mktime(0, 0, 0, $this->pay_period_month, 1, $this->pay_period_year));
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge bg-secondary">Draft</span>',
            'processed' => '<span class="badge bg-info text-dark">Processed</span>',
            'paid'      => '<span class="badge bg-success">Paid</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public function scopeForPeriod($query, int $month, int $year)
    {
        return $query->where('pay_period_month', $month)->where('pay_period_year', $year);
    }
}
