<?php

namespace App\Http\Controllers;

use App\Models\SubCustomer;
use App\Models\SubPlan;
use App\Models\SubSubscription;
use App\Models\SubPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionCustomerController extends Controller
{
    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.view')) {
            abort(403);
        }

        $query = SubCustomer::with(['currentSubscription.plan', 'subscriptions.payments']);

        // Search / filter
        if ($search = $request->get('search')) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%");
        }

        if ($status = $request->get('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($plan_id = $request->get('plan_id')) {
            $query->whereHas('subscriptions', fn($q) =>
                $q->where('plan_id', $plan_id)->where('is_current', true)
            );
        }

        // Sub-status filter (active/expiring_soon/expired/suspended) — derived
        if ($sub_status = $request->get('sub_status')) {
            if ($sub_status !== 'all') {
                $today = now()->toDateString();
                $in30  = now()->addDays(30)->toDateString();
                match ($sub_status) {
                    'suspended'     => $query->whereHas('currentSubscription',
                                            fn($q) => $q->where('stored_status', 'suspended')),
                    'expired'       => $query->whereHas('currentSubscription',
                                            fn($q) => $q->where('stored_status', 'active')
                                                        ->where('expiry_date', '<', $today)),
                    'expiring_soon' => $query->whereHas('currentSubscription',
                                            fn($q) => $q->where('stored_status', 'active')
                                                        ->whereBetween('expiry_date', [$today, $in30])),
                    'active'        => $query->whereHas('currentSubscription',
                                            fn($q) => $q->where('stored_status', 'active')
                                                        ->where('expiry_date', '>', $in30)),
                    'none'          => $query->doesntHave('currentSubscription'),
                    default         => null,
                };
            }
        }

        $customers = $query->orderBy('name')->get();
        $plans     = SubPlan::where('is_active', true)->orderBy('name')->get();

        // Stats
        $today = now()->toDateString();
        $in30  = now()->addDays(30)->toDateString();
        $stats = [
            'total'         => SubCustomer::count(),
            'active'        => SubCustomer::whereHas('currentSubscription',
                                fn($q) => $q->where('stored_status', 'active')
                                            ->where('expiry_date', '>', $in30))->count(),
            'expiring_soon' => SubCustomer::whereHas('currentSubscription',
                                fn($q) => $q->where('stored_status', 'active')
                                            ->whereBetween('expiry_date', [$today, $in30]))->count(),
            'expired'       => SubCustomer::whereHas('currentSubscription',
                                fn($q) => $q->where('stored_status', 'active')
                                            ->where('expiry_date', '<', $today))->count(),
            'suspended'     => SubCustomer::whereHas('currentSubscription',
                                fn($q) => $q->where('stored_status', 'suspended'))->count(),
        ];

        return view('subscriptions.customers.index', compact('customers', 'plans', 'stats', 'request'));
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function create()
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.create')) {
            abort(403);
        }

        // Fetch all HMS users for multiple linked account selection
        $users = \App\Models\User::orderBy('name')->get();

        return view('subscriptions.customers.create', compact('users'));
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.create')) {
            abort(403);
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'contact_person'      => 'nullable|string|max:255',
            'email'               => 'nullable|email|max:255',
            'phone'               => 'nullable|string|max:50',
            'address'             => 'nullable|string|max:500',
            'registration_number' => 'nullable|string|max:100',
            'status'              => 'required|in:active,inactive',
            'user_ids'            => 'nullable|array',
            'user_ids.*'          => 'exists:users,id',
            'user_id'             => 'nullable|exists:users,id',
            'notes'               => 'nullable|string|max:1000',
        ]);

        $userIds = $request->input('user_ids', []);
        if (empty($userIds) && $request->filled('user_id')) {
            $userIds = [$request->input('user_id')];
        }
        $userIds = array_values(array_unique(array_filter($userIds)));

        $validated['user_id'] = $userIds[0] ?? null;
        $validated['created_by'] = auth()->id();

        $customer = SubCustomer::create($validated);
        $customer->users()->sync($userIds);

        return redirect()->route('subscriptions.customers.index')
                         ->with('success', 'Customer organisation registered successfully.');
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.view')) {
            abort(403);
        }

        $customer->load([
            'currentSubscription.plan',
            'subscriptions.plan',
            'subscriptions.payments.recorder',
            'payments.recorder',
            'payments.subscription.plan',
            'linkedUser',
            'users',
        ]);

        return view('subscriptions.customers.show', compact('customer'));
    }

    // ── Edit ──────────────────────────────────────────────────────────────────

    public function edit(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.edit')) {
            abort(403);
        }

        $customer->load('users');
        $users = \App\Models\User::orderBy('name')->get();

        return view('subscriptions.customers.edit', compact('customer', 'users'));
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function update(Request $request, SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.edit')) {
            abort(403);
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'contact_person'      => 'nullable|string|max:255',
            'email'               => 'nullable|email|max:255',
            'phone'               => 'nullable|string|max:50',
            'address'             => 'nullable|string|max:500',
            'registration_number' => 'nullable|string|max:100',
            'status'              => 'required|in:active,inactive',
            'user_ids'            => 'nullable|array',
            'user_ids.*'          => 'exists:users,id',
            'user_id'             => 'nullable|exists:users,id',
            'notes'               => 'nullable|string|max:1000',
        ]);

        $userIds = $request->input('user_ids', []);
        if (empty($userIds) && $request->filled('user_id')) {
            $userIds = [$request->input('user_id')];
        }
        $userIds = array_values(array_unique(array_filter($userIds)));

        $validated['user_id'] = $userIds[0] ?? null;

        $customer->update($validated);
        $customer->users()->sync($userIds);

        return redirect()->route('subscriptions.customers.show', $customer)
                         ->with('success', 'Customer details updated.');
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.customers.delete')) {
            abort(403);
        }

        // Prevent deletion if payments exist
        if ($customer->payments()->count() > 0) {
            return back()->with('error', 'Cannot delete customer — payment records exist. Deactivate instead.');
        }

        DB::transaction(function () use ($customer) {
            // Cascade handled by FK, but explicit for clarity
            $customer->subscriptions()->delete();
            $customer->delete();
        });

        return redirect()->route('subscriptions.customers.index')
                         ->with('success', 'Customer organisation deleted.');
    }
}
