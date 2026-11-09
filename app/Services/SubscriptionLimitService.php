<?php

namespace App\Services;

use App\Models\SubCustomer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SubscriptionLimitService
{
    /**
     * Check if creating a user with the given role exceeds the organization's subscription user limit.
     *
     * Rules:
     * - 'root_admin' is excluded (system/developer maintenance account).
     * - 'patient' is excluded (patient portal accounts, not operational staff).
     * - If no customer organization or no active subscription with a plan limit exists, creation is allowed.
     * - Operational accounts are counted using the established active operational user definition
     *   (status = 1, role NOT in ['root_admin', 'patient']).
     *
     * @param string|null $role Target user role slug
     * @return string|null Error message if limit reached/exceeded; null if permitted.
     */
    public static function checkUserCreationLimit(?string $role = null): ?string
    {
        // 1. Excluded roles bypass user limits
        if ($role && in_array($role, ['root_admin', 'patient'], true)) {
            return null;
        }

        // 2. Find the active customer organization in this single-hospital installation
        $customer = SubCustomer::where('status', 'active')
            ->whereHas('currentSubscription')
            ->latest('id')
            ->first() ?? SubCustomer::where('status', 'active')->latest('id')->first();

        if (!$customer) {
            return null;
        }

        // 3. Check current subscription and plan
        $subscription = $customer->currentSubscription;
        if (!$subscription || !$subscription->plan) {
            return null;
        }

        $plan = $subscription->plan;
        if (empty($plan->user_limit) || (int) $plan->user_limit <= 0) {
            return null;
        }

        $limit = (int) $plan->user_limit;

        // 4. Count active operational users matching SubCustomer::getActiveUserCountAttribute()
        $activeCount = User::where('status', 1)
            ->whereNotIn('role', ['root_admin', 'patient'])
            ->count();

        // 5. Enforce limit: if activeCount has reached or exceeded limit, block creation
        if ($activeCount >= $limit) {
            return "Your subscription allows a maximum of {$limit} active users, and your organization has already reached this limit. Upgrade your plan or increase your user limit to add another user.";
        }

        return null;
    }

    /**
     * Authorize user creation or throw a ValidationException.
     *
     * @param string|null $role
     * @throws ValidationException
     */
    public static function authorizeUserCreation(?string $role = null): void
    {
        $error = self::checkUserCreationLimit($role);

        if ($error) {
            throw ValidationException::withMessages([
                'subscription' => $error,
            ]);
        }
    }
}
