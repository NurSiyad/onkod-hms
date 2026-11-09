<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SubPlan extends Model
{
    protected $table = 'sub_plans';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'features',
        'billing_period',
        'default_price',
        'user_limit',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'default_price' => 'decimal:2',
        'user_limit'    => 'integer',
    ];

    // ── Boot ──────────────────────────────────────────────────────────────────

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (self $plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SubSubscription::class, 'plan_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function billingPeriodLabel(string $period): string
    {
        return match ($period) {
            'monthly'     => 'Monthly',
            'quarterly'   => 'Quarterly (3 months)',
            'semi_annual' => 'Semi-Annual (6 months)',
            'annual'      => 'Annual (12 months)',
            'custom'      => 'Custom',
            default       => ucfirst($period),
        };
    }

    public function getBillingPeriodLabelAttribute(): string
    {
        return self::billingPeriodLabel($this->billing_period);
    }
}
