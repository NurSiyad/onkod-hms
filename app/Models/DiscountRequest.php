<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountRequest extends Model
{
    protected $fillable = [
        'request_number',
        'bill_id',
        'pharmacy_sale_id',
        'requested_by',
        'approved_by',
        'discount_amount',
        'discount_percent',
        'discount_account_id',
        'reason',
        'rejection_reason',
        'approval_reason',
        'status',
        'applied_at',
    ];

    protected $casts = [
        'discount_amount'  => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'applied_at'       => 'datetime',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function pharmacySale()
    {
        return $this->belongsTo(PharmacySale::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function discountAccount()
    {
        return $this->belongsTo(Account::class, 'discount_account_id')
            ->withoutGlobalScope('payment_methods_only');
    }

    /**
     * Non-mutating display sequence for UI tables (e.g. DRQ-20261130-0001 -> 0001).
     */
    public function getDisplayNumberAttribute(): string
    {
        $raw = (string) ($this->request_number ?? '');
        if (preg_match('/^DRQ-\d{8}-(.+)$/', $raw, $matches)) {
            return $matches[1];
        }
        return $raw;
    }

    public static function generateRequestNumber(): string
    {
        $date = date('Ymd');
        $count = self::whereDate('created_at', today())->count() + 1;
        return 'DRQ-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
