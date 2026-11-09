<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubCustomer extends Model
{
    protected $table = 'sub_customers';

    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'registration_number',
        'status',
        'user_id',
        'notes',
        'created_by',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function linkedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Multiple linked HMS user accounts for "My Subscription" self-service view.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sub_customer_users', 'customer_id', 'user_id')->withTimestamps();
    }

    /**
     * Check if a specific user is authorized to view this customer's subscription.
     */
    public function isUserLinked(int $userId): bool
    {
        if ($this->user_id && (int) $this->user_id === $userId) {
            return true;
        }

        if ($this->relationLoaded('users')) {
            return $this->users->contains('id', $userId);
        }

        return $this->users()->where('users.id', $userId)->exists();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * All subscription periods (history included).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(SubSubscription::class, 'customer_id');
    }

    /**
     * The current active subscription period.
     */
    public function currentSubscription(): HasOne
    {
        return $this->hasOne(SubSubscription::class, 'customer_id')
                    ->where('is_current', true)
                    ->latest();
    }

    /**
     * All payment records for this customer across all subscription periods.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubPayment::class, 'customer_id');
    }

    // ── Computed Attributes ───────────────────────────────────────────────────

    /**
     * Total amount paid across all subscription periods.
     */
    public function getTotalPaidAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('amount');
        }
        return (float) $this->payments()->sum('amount');
    }

    /**
     * Calculate the overall outstanding balance across all subscription periods for this customer.
     *
     * Financial Correctness:
     * For each subscription period:
     *   period_outstanding = max(0, agreed_price - sum(valid payments for that period))
     * For the customer's overall outstanding balance:
     *   customer_outstanding = sum(period_outstanding for all applicable subscription periods)
     */
    public function getOutstandingBalanceAttribute(): float
    {
        $subscriptions = $this->relationLoaded('subscriptions')
            ? $this->subscriptions
            : $this->subscriptions()->with(['payments', 'allocations'])->get();

        return (float) round($subscriptions->sum(fn($sub) => $sub->outstanding_balance), 2);
    }

    /**
     * Count active operational users associated with this customer organization.
     * In this single-hospital installation:
     * - Counts active users (status = 1)
     * - Excludes root_admin (global system/developer maintenance account)
     * - Excludes patient (patient portal records, not operational system users)
     * - Excludes disabled accounts (status = 0)
     */
    public function getActiveUserCountAttribute(): int
    {
        return User::where('status', 1)
            ->whereNotIn('role', ['root_admin', 'patient'])
            ->count();
    }

    /**
     * Derive the current subscription status label.
     * Uses date-based logic; stored_status = 'suspended' overrides all.
     */
    public function getSubscriptionStatusAttribute(): string
    {
        $sub = $this->currentSubscription;
        if (!$sub) {
            return 'none';
        }
        return $sub->derived_status;
    }
}
