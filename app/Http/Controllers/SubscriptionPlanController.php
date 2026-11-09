<?php

namespace App\Http\Controllers;

use App\Models\SubPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionPlanController extends Controller
{
    // ── Index ─────────────────────────────────────────────────────────────────

    public function index()
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        $plans = SubPlan::withCount('subscriptions')
                        ->orderBy('name')
                        ->get();

        return view('subscriptions.plans.index', compact('plans'));
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function create()
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        return view('subscriptions.plans.create');
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string|max:2000',
            'features'       => 'nullable|string|max:5000',
            'billing_period' => 'required|in:monthly,quarterly,semi_annual,annual,custom',
            'default_price'  => 'required|numeric|min:0',
            'user_limit'     => 'required|integer|min:1',
            'is_active'      => 'nullable|boolean',
        ]);

        // Ensure slug is unique
        $slug = Str::slug($validated['name']);
        $original = $slug;
        $i = 1;
        while (SubPlan::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        SubPlan::create(array_merge($validated, [
            'slug'       => $slug,
            'is_active'  => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]));

        return redirect()->route('subscriptions.plans.index')
                         ->with('success', 'Subscription plan created.');
    }

    // ── Edit ──────────────────────────────────────────────────────────────────

    public function edit(SubPlan $plan)
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        return view('subscriptions.plans.edit', compact('plan'));
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function update(Request $request, SubPlan $plan)
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string|max:2000',
            'features'       => 'nullable|string|max:5000',
            'billing_period' => 'required|in:monthly,quarterly,semi_annual,annual,custom',
            'default_price'  => 'required|numeric|min:0',
            'user_limit'     => 'required|integer|min:1',
            'is_active'      => 'nullable|boolean',
        ]);

        $plan->update(array_merge($validated, [
            'is_active' => $request->boolean('is_active'),
        ]));

        return redirect()->route('subscriptions.plans.index')
                         ->with('success', 'Plan updated successfully.');
    }

    // ── Toggle active ─────────────────────────────────────────────────────────

    public function toggle(SubPlan $plan)
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        $plan->update(['is_active' => !$plan->is_active]);
        $label = $plan->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Plan \"{$plan->name}\" {$label}.");
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(SubPlan $plan)
    {
        if (!auth()->user()->hasPermission('subscriptions.plans.manage')) {
            abort(403);
        }

        if ($plan->subscriptions()->count() > 0) {
            return back()->with('error', 'Cannot delete plan — subscriptions are attached. Deactivate it instead.');
        }

        $plan->delete();

        return redirect()->route('subscriptions.plans.index')
                         ->with('success', 'Plan deleted.');
    }
}
