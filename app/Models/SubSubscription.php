<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class SubSubscription extends Model
{
    protected $table = 'sub_subscriptions';

    protected $fillable = [
        'customer_id',
        'plan_id',
        'agreed_price',
        'billing_period',
        'start_date',
        'expiry_date',
        'stored_status',
        'is_current',
        'notes',
        'created_by',
        'renewed_by',
        'renewed_at',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'expiry_date'  => 'date',
        'is_current'   => 'boolean',
        'agreed_price' => 'decimal:2',
        'renewed_at'   => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function customer(): BelongsTo
    {
        return $this->belongsTo(SubCustomer::class, 'customer_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubPlan::class, 'plan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function renewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renewed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubPayment::class, 'subscription_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SubPaymentAllocation::class, 'subscription_id');
    }

    // ── Computed Attributes ───────────────────────────────────────────────────

    /**
     * Total amount paid against this subscription period.
     * Checks sub_payment_allocations first, falling back to direct payments for legacy records.
     */
    public function getTotalPaidAttribute(): float
    {
        if ($this->relationLoaded('allocations') && $this->allocations->isNotEmpty()) {
            return (float) round((float) $this->allocations->sum('amount'), 2);
        }

        $allocSum = (float) $this->allocations()->sum('amount');
        if ($allocSum > 0 || SubPaymentAllocation::where('subscription_id', $this->id)->exists()) {
            return (float) round($allocSum, 2);
        }

        if ($this->relationLoaded('payments')) {
            return (float) round((float) $this->payments->sum('amount'), 2);
        }
        return (float) round((float) $this->payments()->sum('amount'), 2);
    }

    /**
     * Outstanding balance for this period:
     * period_outstanding = max(0, agreed_price - sum(valid payments for that period))
     */
    public function getOutstandingBalanceAttribute(): float
    {
        return (float) max(0.0, round((float) $this->agreed_price - $this->total_paid, 2));
    }

    /**
     * Derive status from stored_status + dates.
     *
     * Rules:
     *   1. stored_status === 'suspended'  → 'suspended'
     *   2. expiry_date < today            → 'expired'
     *   3. expiry_date <= today + 30 days → 'expiring_soon'
     *   4. Otherwise                      → 'active'
     */
    public function getDerivedStatusAttribute(): string
    {
        if ($this->stored_status === 'suspended') {
            return 'suspended';
        }

        $today = Carbon::today();

        if ($this->expiry_date->lt($today)) {
            return 'expired';
        }

        if ($this->expiry_date->lte($today->addDays(30))) {
            return 'expiring_soon';
        }

        return 'active';
    }

    /**
     * Human-readable status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->derived_status) {
            'active'        => 'Active',
            'expiring_soon' => 'Expiring Soon',
            'expired'       => 'Expired',
            'suspended'     => 'Suspended',
            default         => ucfirst($this->derived_status),
        };
    }

    /**
     * Bootstrap badge class for status.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->derived_status) {
            'active'        => 'bg-success',
            'expiring_soon' => 'bg-warning text-dark',
            'expired'       => 'bg-danger',
            'suspended'     => 'bg-secondary',
            default         => 'bg-light text-dark',
        };
    }

    public function getBillingPeriodLabelAttribute(): string
    {
        return SubPlan::billingPeriodLabel($this->billing_period);
    }
}
