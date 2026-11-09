<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_id',
        'transaction_number',
        'payment_date',
        'payment_amount',
        'remaining_balance',
        'payment_method',
        'account_id',
        'expense_account_id',
        'created_by',
        'notes',
        'pv_serial_number',  // Payment Voucher serial number — independent from transaction_number
    ];

    protected $casts = [
        'payment_date' => 'date',
        'payment_amount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::deleting(function ($payment) {
            // Automatically clean up associated AccountTransaction and ErpJournalEntry on deletion
            AccountTransaction::where(function($q) use ($payment) {
                $q->where('reference_type', self::class)
                  ->orWhere('reference_type', 'App\\Models\\PayrollPayment');
            })->where('reference_id', $payment->id)->delete();

            ErpJournalEntry::deleteSourceEntries('payroll_payment', $payment->id);
        });
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function expenseAccount()
    {
        return $this->belongsTo(Account::class, 'expense_account_id')->withoutGlobalScope('payment_methods_only');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
