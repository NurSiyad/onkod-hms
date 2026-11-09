<?php

namespace App\Http\Controllers;

use App\Models\SubCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer-facing "My Subscription" controller.
 *
 * Read-only. Accessible to any HMS user account linked to a SubCustomer
 * organisation via the sub_customer_users pivot table or sub_customers.user_id.
 *
 * Customers cannot see other organisations' data; access is validated
 * server-side by checking that the user is explicitly linked to the customer.
 */
class MySubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();

        // Find all customer IDs linked to the authenticated user (via pivot or legacy user_id)
        $pivotCustomerIds = DB::table('sub_customer_users')
            ->where('user_id', $userId)
            ->pluck('customer_id')
            ->toArray();

        $legacyCustomerIds = SubCustomer::where('user_id', $userId)
            ->pluck('id')
            ->toArray();

        $linkedCustomerIds = array_values(array_unique(array_merge($pivotCustomerIds, $legacyCustomerIds)));

        $hasGlobalAccess = auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.my_subscription');

        if (empty($linkedCustomerIds) && !$hasGlobalAccess) {
            abort(403, 'You do not have access to subscription details.');
        }

        // Determine which customer to display:
        // If a customer_id is requested via query parameter, enforce strict authorization
        $requestedCustomerId = $request->get('customer_id');
        if ($requestedCustomerId) {
            if (!in_array((int) $requestedCustomerId, $linkedCustomerIds, true) && !$hasGlobalAccess) {
                abort(403, 'You are not authorized to view subscription information for this customer organisation.');
            }
            $customer = SubCustomer::find($requestedCustomerId);
            if (!$customer) {
                abort(404, 'Customer organisation not found.');
            }
        } else {
            // Default to the first linked customer, or first active customer if admin with global access
            $customer = SubCustomer::whereIn('id', $linkedCustomerIds)->first();
            if (!$customer && $hasGlobalAccess) {
                $customer = SubCustomer::first();
            }
        }

        if (!$customer) {
            return view('subscriptions.my_subscription.not_linked');
        }

        // Fetch all organisations linked to this user for multi-org switcher
        $linkedCustomers = SubCustomer::whereIn('id', $linkedCustomerIds)->orderBy('name')->get();

        $customer->load([
            'currentSubscription.plan',
            'subscriptions.plan',
            'subscriptions.payments',
            'payments.recorder',
            'payments.subscription.plan',
        ]);

        // Only expose the current subscription's payments on the primary view
        $currentSubscription = $customer->currentSubscription;
        $allPayments = $customer->payments()
                                ->with(['subscription.plan', 'recorder'])
                                ->orderByDesc('payment_date')
                                ->get();

        $totalPaid          = $customer->total_paid;
        $outstandingBalance = $customer->outstanding_balance;

        // Plan User Limits & Current Hospital User Counts
        $planUserLimit   = $currentSubscription?->plan?->user_limit ?? 0;
        $activeUserCount = $customer->active_user_count;
        $remainingSlots  = $planUserLimit ? ($planUserLimit - $activeUserCount) : 0;
        $isOverLimit     = $planUserLimit > 0 && ($activeUserCount > $planUserLimit);

        return view('subscriptions.my_subscription.index', compact(
            'customer',
            'linkedCustomers',
            'currentSubscription',
            'allPayments',
            'totalPaid',
            'outstandingBalance',
            'planUserLimit',
            'activeUserCount',
            'remainingSlots',
            'isOverLimit'
        ));
    }
}
