<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SubCustomer;
use App\Models\SubPlan;
use App\Models\SubSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    // ── Assign (create new subscription for a customer) ───────────────────────

    public function create(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.assign')) {
            abort(403);
        }

        $plans = SubPlan::where('is_active', true)->orderBy('name')->get();

        return view('subscriptions.assign', compact('customer', 'plans'));
    }

    public function store(Request $request, SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.assign')) {
            abort(403);
        }

        $validated = $request->validate([
            'plan_id'        => 'required|exists:sub_plans,id',
            'agreed_price'   => 'required|numeric|min:0',
            'billing_period' => 'required|in:monthly,quarterly,semi_annual,annual,custom',
            'start_date'     => 'required|date',
            'expiry_date'    => 'required|date|after:start_date',
            'notes'          => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $customer) {
            // Mark previous current subscriptions as non-current (but preserve records)
            SubSubscription::where('customer_id', $customer->id)
                           ->where('is_current', true)
                           ->update(['is_current' => false]);

            SubSubscription::create(array_merge($validated, [
                'customer_id'   => $customer->id,
                'stored_status' => 'active',
                'is_current'    => true,
                'created_by'    => auth()->id(),
            ]));
        });

        return redirect()->route('subscriptions.customers.show', $customer)
                         ->with('success', 'Subscription assigned successfully.');
    }

    // ── Renew (creates a fresh subscription period, keeps history) ────────────

    public function renew(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.renew')) {
            abort(403);
        }

        $current = $customer->currentSubscription()->with('plan')->first();
        $plans   = SubPlan::where('is_active', true)->orderBy('name')->get();

        return view('subscriptions.renew', compact('customer', 'current', 'plans'));
    }

    public function storeRenewal(Request $request, SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.renew')) {
            abort(403);
        }

        $validated = $request->validate([
            'plan_id'        => 'required|exists:sub_plans,id',
            'agreed_price'   => 'required|numeric|min:0',
            'billing_period' => 'required|in:monthly,quarterly,semi_annual,annual,custom',
            'start_date'     => 'required|date',
            'expiry_date'    => 'required|date|after:start_date',
            'notes'          => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $customer) {
            // Archive previous current subscription (do NOT delete it)
            SubSubscription::where('customer_id', $customer->id)
                           ->where('is_current', true)
                           ->update(['is_current' => false]);

            SubSubscription::create(array_merge($validated, [
                'customer_id'   => $customer->id,
                'stored_status' => 'active',
                'is_current'    => true,
                'created_by'    => auth()->id(),
                'renewed_by'    => auth()->id(),
                'renewed_at'    => now(),
            ]));
        });

        return redirect()->route('subscriptions.customers.show', $customer)
                         ->with('success', 'Subscription renewed. Previous period preserved in history.');
    }

    // ── Suspend / Reactivate ──────────────────────────────────────────────────

    public function suspend(Request $request, SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.suspend')) {
            abort(403);
        }

        $sub = $customer->currentSubscription;
        if (!$sub) {
            return back()->with('error', 'No current subscription to suspend.');
        }

        $newStatus = ($sub->stored_status === 'suspended') ? 'active' : 'suspended';
        $sub->update(['stored_status' => $newStatus]);

        $label = $newStatus === 'suspended' ? 'suspended' : 'reactivated';
        return back()->with('success', "Subscription {$label}.");
    }

    // ── History (all subscription periods for a customer) ─────────────────────

    public function history(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.view')) {
            abort(403);
        }

        $subscriptions = $customer->subscriptions()
                                  ->with(['plan', 'payments.recorder', 'allocations', 'creator', 'renewer'])
                                  ->orderByDesc('start_date')
                                  ->get();

        return view('subscriptions.history', compact('customer', 'subscriptions'));
    }

    // ── Edit Subscription History Record ──────────────────────────────────────

    public function edit(SubCustomer $customer, SubSubscription $subscription)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.edit') && !auth()->user()->hasPermission('subscriptions.assign')) {
            abort(403);
        }

        if ($subscription->customer_id !== $customer->id) {
            abort(404, 'Subscription record does not belong to this customer organization.');
        }

        $plans = SubPlan::where('is_active', true)
            ->orWhere('id', $subscription->plan_id)
            ->orderBy('name')
            ->get();

        return view('subscriptions.edit', compact('customer', 'subscription', 'plans'));
    }

    // ── Update Subscription History Record ────────────────────────────────────

    public function update(Request $request, SubCustomer $customer, SubSubscription $subscription)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.edit') && !auth()->user()->hasPermission('subscriptions.assign')) {
            abort(403);
        }

        if ($subscription->customer_id !== $customer->id) {
            abort(404, 'Subscription record does not belong to this customer organization.');
        }

        $validated = $request->validate([
            'plan_id'        => 'required|exists:sub_plans,id',
            'agreed_price'   => 'required|numeric|min:0',
            'billing_period' => 'required|in:monthly,quarterly,semi_annual,annual,custom',
            'start_date'     => 'required|date',
            'expiry_date'    => 'required|date|after:start_date',
            'stored_status'  => 'required|in:active,suspended',
            'notes'          => 'nullable|string|max:1000',
        ]);

        // Financial integrity: prevent setting agreed_price below already paid amount
        if ((float) $validated['agreed_price'] < $subscription->total_paid) {
            return back()->withInput()->withErrors([
                'agreed_price' => "Agreed price cannot be less than the total amount already paid for this period ($" . number_format($subscription->total_paid, 2) . ").",
            ]);
        }

        $oldValues = $subscription->only([
            'plan_id', 'agreed_price', 'billing_period', 'start_date', 'expiry_date', 'stored_status', 'notes'
        ]);

        DB::transaction(function () use ($subscription, $validated, $oldValues, $customer) {
            $subscription->update($validated);

            AuditLog::create([
                'user_id'     => auth()->id(),
                'event_type'  => 'subscription_edited',
                'module'      => 'Subscription Management',
                'description' => "Updated subscription period #{$subscription->id} for customer '{$customer->name}'.",
                'old_values'  => $oldValues,
                'new_values'  => $subscription->only([
                    'plan_id', 'agreed_price', 'billing_period', 'start_date', 'expiry_date', 'stored_status', 'notes'
                ]),
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'created_at'  => now(),
            ]);
        });

        return redirect()->route('subscriptions.history', $customer)
                         ->with('success', 'Subscription period updated successfully. Balances have been recalculated.');
    }

    // ── Delete Subscription History Record ────────────────────────────────────

    public function destroy(SubCustomer $customer, SubSubscription $subscription)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.delete')) {
            abort(403);
        }

        if ($subscription->customer_id !== $customer->id) {
            abort(404, 'Subscription record does not belong to this customer organization.');
        }

        // Integrity check: block deletion if any payments or allocations exist
        if ($subscription->total_paid > 0 || $subscription->payments()->exists() || $subscription->allocations()->exists()) {
            return back()->with('error', "Cannot delete subscription period from {$subscription->start_date->format('d M Y')} to {$subscription->expiry_date->format('d M Y')} because it has associated payment records ($" . number_format($subscription->total_paid, 2) . " paid). Delete or reallocate the associated payments first to preserve financial integrity.");
        }

        $deletedDetails = [
            'subscription_id' => $subscription->id,
            'customer_id'     => $customer->id,
            'customer_name'   => $customer->name,
            'plan_id'         => $subscription->plan_id,
            'plan_name'       => $subscription->plan->name ?? 'Unknown Plan',
            'agreed_price'    => (float) $subscription->agreed_price,
            'start_date'      => $subscription->start_date->toDateString(),
            'expiry_date'     => $subscription->expiry_date->toDateString(),
            'is_current'      => $subscription->is_current,
            'deleted_by'      => auth()->id(),
        ];

        DB::transaction(function () use ($subscription, $customer, $deletedDetails) {
            $wasCurrent = $subscription->is_current;
            $subId = $subscription->id;

            $subscription->delete();

            // If the deleted subscription was current, promote the most recent remaining subscription
            if ($wasCurrent) {
                $nextSub = SubSubscription::where('customer_id', $customer->id)
                    ->where('id', '!=', $subId)
                    ->orderByDesc('start_date')
                    ->first();
                if ($nextSub) {
                    $nextSub->update(['is_current' => true]);
                }
            }

            AuditLog::create([
                'user_id'     => auth()->id(),
                'event_type'  => 'subscription_deleted',
                'module'      => 'Subscription Management',
                'description' => "Deleted subscription period #{$deletedDetails['subscription_id']} for customer '{$customer->name}'.",
                'old_values'  => $deletedDetails,
                'new_values'  => null,
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'created_at'  => now(),
            ]);
        });

        return back()->with('success', 'Subscription period deleted successfully.');
    }
}
