<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubPayment extends Model
{
    protected $table = 'sub_payments';

    protected $fillable = [
        'customer_id',
        'subscription_id',
        'amount',
        'payment_date',
        'payment_method',
        'reference_number',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function customer(): BelongsTo
    {
        return $this->belongsTo(SubCustomer::class, 'customer_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SubSubscription::class, 'subscription_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SubPaymentAllocation::class, 'payment_id');
    }

    public function isMultiAllocated(): bool
    {
        if ($this->relationLoaded('allocations')) {
            return $this->allocations->count() > 1;
        }
        return $this->allocations()->count() > 1;
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function methodLabel(string $method): string
    {
        return match ($method) {
            'cash'          => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            'mobile_money'  => 'Mobile Money',
            'other'         => 'Other',
            default         => ucfirst($method),
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return self::methodLabel($this->payment_method);
    }
}
