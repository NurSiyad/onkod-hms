<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SubCustomer;
use App\Models\SubPayment;
use App\Models\SubPaymentAllocation;
use App\Models\SubSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPaymentController extends Controller
{
    // ── Create (record payment form) ──────────────────────────────────────────

    public function create(SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.payments.create')) {
            abort(403);
        }

        $subscriptions = $customer->subscriptions()
                                  ->with(['plan', 'allocations'])
                                  ->orderByDesc('start_date')
                                  ->get();

        return view('subscriptions.payments.create', compact('customer', 'subscriptions'));
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function store(Request $request, SubCustomer $customer)
    {
        if (!auth()->user()->hasPermission('subscriptions.payments.create')) {
            abort(403);
        }

        // Determine if automatic allocation mode is requested
        $isAutoAllocate = $request->input('allocation_mode') === 'auto'
            || $request->input('subscription_id') === 'auto'
            || ($request->boolean('auto_allocate') && empty($request->input('subscription_id')));

        $rules = [
            'amount'           => 'required|numeric|min:0.01',
            'payment_date'     => 'required|date|before_or_equal:today',
            'payment_method'   => 'required|in:cash,bank_transfer,cheque,mobile_money,other',
            'reference_number' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ];

        if ($isAutoAllocate) {
            $validated = $request->validate($rules);
            $selectedSub = null;
        } else {
            $rules['subscription_id'] = [
                'required',
                'exists:sub_subscriptions,id',
                function ($attr, $value, $fail) use ($customer) {
                    $sub = SubSubscription::find($value);
                    if (!$sub || $sub->customer_id !== $customer->id) {
                        $fail('The selected subscription does not belong to this customer.');
                    }
                },
            ];
            $messages = [
                'subscription_id.required' => 'Please select a subscription period or choose automatic allocation across oldest periods.',
            ];
            $validated = $request->validate($rules, $messages);
            $selectedSub = SubSubscription::find($validated['subscription_id']);
        }

        // Duplicate reference prevention across customer payments
        if (!empty($validated['reference_number'])) {
            $exists = SubPayment::where('customer_id', $customer->id)
                                ->where('reference_number', $validated['reference_number'])
                                ->exists();
            if ($exists) {
                return back()
                    ->withInput()
                    ->withErrors(['reference_number' => 'A payment with this reference number already exists for this customer.']);
            }
        }

        $amount = round((float) $validated['amount'], 2);

        // ── Branch A: Automatic Allocation (Oldest Outstanding Periods First) ──
        if ($isAutoAllocate) {
            DB::transaction(function () use ($customer, $validated, $amount) {
                $subscriptions = SubSubscription::where('customer_id', $customer->id)
                    ->orderBy('start_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalOutstanding = round($subscriptions->sum(fn($s) => $s->outstanding_balance), 2);

                if ($totalOutstanding <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'This customer currently has no outstanding subscription balances to allocate payments to.',
                    ]);
                }

                if ($amount > $totalOutstanding) {
                    throw ValidationException::withMessages([
                        'amount' => "The amount received (\$" . number_format($amount, 2) . ") exceeds the total eligible outstanding balance (\$" . number_format($totalOutstanding, 2) . ") across all subscription periods.",
                    ]);
                }

                $remaining = $amount;
                $allocations = [];

                foreach ($subscriptions as $sub) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $subBal = $sub->outstanding_balance;
                    if ($subBal <= 0) {
                        continue; // Do not allocate to fully paid periods
                    }

                    $alloc = min($subBal, $remaining);
                    $alloc = round($alloc, 2);

                    $allocations[] = [
                        'subscription_id' => $sub->id,
                        'amount'          => $alloc,
                    ];

                    $remaining = round($remaining - $alloc, 2);
                }

                $payment = SubPayment::create([
                    'customer_id'      => $customer->id,
                    'subscription_id'  => count($allocations) === 1 ? $allocations[0]['subscription_id'] : null,
                    'amount'           => $amount,
                    'payment_date'     => $validated['payment_date'],
                    'payment_method'   => $validated['payment_method'],
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes'            => $validated['notes'] ?? null,
                    'recorded_by'      => auth()->id(),
                ]);

                foreach ($allocations as $item) {
                    SubPaymentAllocation::create([
                        'payment_id'      => $payment->id,
                        'subscription_id' => $item['subscription_id'],
                        'amount'          => $item['amount'],
                    ]);
                }

                AuditLog::create([
                    'user_id'     => auth()->id(),
                    'event_type'  => 'payment_created',
                    'module'      => 'Subscription Management',
                    'description' => "Recorded auto-allocated payment #{$payment->id} of \${$amount} across " . count($allocations) . " period(s) for customer '{$customer->name}'.",
                    'old_values'  => null,
                    'new_values'  => [
                        'payment'     => $payment->toArray(),
                        'allocations' => $allocations,
                    ],
                    'ip_address'  => request()->ip(),
                    'user_agent'  => request()->userAgent(),
                    'created_at'  => now(),
                ]);
            });

            return redirect()->route('subscriptions.customers.show', $customer)
                             ->with('success', "Payment of \${$amount} recorded and automatically allocated across oldest outstanding periods.");
        }

        // ── Branch B: Specific Period Selected ──
        $subBalance = $selectedSub->outstanding_balance;
        if ($subBalance <= 0) {
            return back()->withInput()->withErrors([
                'subscription_id' => 'The selected subscription period has already been fully paid ($0.00 outstanding balance).',
            ]);
        }

        if ($amount > $subBalance) {
            return back()->withInput()->withErrors([
                'amount' => "The payment amount (\$" . number_format($amount, 2) . ") exceeds the outstanding balance (\$" . number_format($subBalance, 2) . ") for the selected period. To distribute payments across multiple periods, choose automatic allocation.",
            ]);
        }

        DB::transaction(function () use ($customer, $selectedSub, $validated, $amount) {
            $payment = SubPayment::create([
                'customer_id'      => $customer->id,
                'subscription_id'  => $selectedSub->id,
                'amount'           => $amount,
                'payment_date'     => $validated['payment_date'],
                'payment_method'   => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes'            => $validated['notes'] ?? null,
                'recorded_by'      => auth()->id(),
            ]);

            SubPaymentAllocation::create([
                'payment_id'      => $payment->id,
                'subscription_id' => $selectedSub->id,
                'amount'          => $amount,
            ]);

            AuditLog::create([
                'user_id'     => auth()->id(),
                'event_type'  => 'payment_created',
                'module'      => 'Subscription Management',
                'description' => "Recorded subscription payment #{$payment->id} of \${$amount} for period {$selectedSub->start_date->format('d M Y')}–{$selectedSub->expiry_date->format('d M Y')} for customer '{$customer->name}'.",
                'old_values'  => null,
                'new_values'  => $payment->toArray(),
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'created_at'  => now(),
            ]);
        });

        return redirect()->route('subscriptions.customers.show', $customer)
                         ->with('success', 'Payment recorded successfully.');
    }

    // ── Index (all payments across all customers) ─────────────────────────────

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('subscriptions.payments.view')) {
            abort(403);
        }

        $query = SubPayment::with(['customer', 'subscription.plan', 'allocations.subscription.plan', 'recorder'])
                           ->latest('payment_date')
                           ->latest('id');

        if ($customerId = $request->get('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($method = $request->get('method')) {
            $query->where('payment_method', $method);
        }

        $payments   = $query->get();
        $customers  = SubCustomer::orderBy('name')->get();
        $total      = $payments->sum('amount');

        return view('subscriptions.payments.index', compact('payments', 'customers', 'total', 'request'));
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(SubCustomer $customer, SubPayment $payment)
    {
        if (!auth()->user()->hasPermission('subscriptions.payments.view')) {
            abort(403);
        }

        if ($payment->customer_id !== $customer->id) {
            abort(404);
        }

        $payment->load(['customer', 'subscription.plan', 'allocations.subscription.plan', 'recorder']);

        return view('subscriptions.payments.show', compact('customer', 'payment'));
    }

    // ── Edit ──────────────────────────────────────────────────────────────────

    public function edit(SubCustomer $customer, SubPayment $payment)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.payments.edit') && !auth()->user()->hasPermission('subscriptions.payments.create')) {
            abort(403);
        }

        if ($payment->customer_id !== $customer->id) {
            abort(404, 'Payment record does not belong to this customer organisation.');
        }

        $subscriptions = $customer->subscriptions()
                                  ->with(['plan', 'allocations'])
                                  ->orderByDesc('start_date')
                                  ->get();

        $payment->load('allocations.subscription.plan');

        return view('subscriptions.payments.edit', compact('customer', 'payment', 'subscriptions'));
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function update(Request $request, SubCustomer $customer, SubPayment $payment)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.payments.edit') && !auth()->user()->hasPermission('subscriptions.payments.create')) {
            abort(403);
        }

        if ($payment->customer_id !== $customer->id) {
            abort(404, 'Payment record does not belong to this customer organisation.');
        }

        $isAutoAllocate = $request->input('allocation_mode') === 'auto'
            || $request->input('subscription_id') === 'auto'
            || ($request->boolean('auto_allocate') && empty($request->input('subscription_id')));

        $rules = [
            'amount'           => 'required|numeric|min:0.01',
            'payment_date'     => 'required|date|before_or_equal:today',
            'payment_method'   => 'required|in:cash,bank_transfer,cheque,mobile_money,other',
            'reference_number' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:1000',
        ];

        if ($isAutoAllocate) {
            $validated = $request->validate($rules);
            $selectedSub = null;
        } else {
            $rules['subscription_id'] = [
                'required',
                'exists:sub_subscriptions,id',
                function ($attr, $value, $fail) use ($customer) {
                    $sub = SubSubscription::find($value);
                    if (!$sub || $sub->customer_id !== $customer->id) {
                        $fail('The selected subscription does not belong to this customer.');
                    }
                },
            ];
            $validated = $request->validate($rules);
            $selectedSub = SubSubscription::find($validated['subscription_id']);
        }

        // Duplicate reference prevention excluding this payment
        if (!empty($validated['reference_number'])) {
            $exists = SubPayment::where('customer_id', $customer->id)
                                ->where('reference_number', $validated['reference_number'])
                                ->where('id', '!=', $payment->id)
                                ->exists();
            if ($exists) {
                return back()
                    ->withInput()
                    ->withErrors(['reference_number' => 'Another payment with this reference number already exists for this customer.']);
            }
        }

        $amount = round((float) $validated['amount'], 2);

        $oldValues = [
            'payment'     => $payment->only(['subscription_id', 'amount', 'payment_date', 'payment_method', 'reference_number', 'notes']),
            'allocations' => $payment->allocations()->get(['subscription_id', 'amount'])->toArray(),
        ];

        DB::transaction(function () use ($payment, $customer, $validated, $amount, $isAutoAllocate, $selectedSub, $oldValues) {
            // Temporarily remove existing allocations to accurately calculate balances
            $payment->allocations()->delete();

            if ($isAutoAllocate) {
                $subscriptions = SubSubscription::where('customer_id', $customer->id)
                    ->orderBy('start_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalOutstanding = round($subscriptions->sum(fn($s) => $s->outstanding_balance), 2);

                if ($amount > $totalOutstanding) {
                    throw ValidationException::withMessages([
                        'amount' => "The amount received (\$" . number_format($amount, 2) . ") exceeds the total eligible outstanding balance (\$" . number_format($totalOutstanding, 2) . ") across all subscription periods.",
                    ]);
                }

                $remaining = $amount;
                $allocations = [];

                foreach ($subscriptions as $sub) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $subBal = $sub->outstanding_balance;
                    if ($subBal <= 0) {
                        continue;
                    }

                    $alloc = min($subBal, $remaining);
                    $alloc = round($alloc, 2);

                    $allocations[] = [
                        'subscription_id' => $sub->id,
                        'amount'          => $alloc,
                    ];

                    $remaining = round($remaining - $alloc, 2);
                }

                $payment->update([
                    'subscription_id'  => count($allocations) === 1 ? $allocations[0]['subscription_id'] : null,
                    'amount'           => $amount,
                    'payment_date'     => $validated['payment_date'],
                    'payment_method'   => $validated['payment_method'],
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes'            => $validated['notes'] ?? null,
                ]);

                foreach ($allocations as $item) {
                    SubPaymentAllocation::create([
                        'payment_id'      => $payment->id,
                        'subscription_id' => $item['subscription_id'],
                        'amount'          => $item['amount'],
                    ]);
                }
            } else {
                // After deleting old allocations, re-derive balance: agreed_price - other allocations on that sub
                $otherAllocationsOnSub = SubPaymentAllocation::where('subscription_id', $selectedSub->id)->sum('amount');
                $subBalanceAfterRemoval = max(0.0, round((float) $selectedSub->agreed_price - (float) $otherAllocationsOnSub, 2));

                if ($amount > $subBalanceAfterRemoval) {
                    throw ValidationException::withMessages([
                        'amount' => "The payment amount (\$" . number_format($amount, 2) . ") exceeds the available balance (\$" . number_format($subBalanceAfterRemoval, 2) . ") for the selected period after accounting for other recorded payments.",
                    ]);
                }

                $payment->update([
                    'subscription_id'  => $selectedSub->id,
                    'amount'           => $amount,
                    'payment_date'     => $validated['payment_date'],
                    'payment_method'   => $validated['payment_method'],
                    'reference_number' => $validated['reference_number'] ?? null,
                    'notes'            => $validated['notes'] ?? null,
                ]);

                SubPaymentAllocation::create([
                    'payment_id'      => $payment->id,
                    'subscription_id' => $selectedSub->id,
                    'amount'          => $amount,
                ]);
            }

            AuditLog::create([
                'user_id'     => auth()->id(),
                'event_type'  => 'payment_edited',
                'module'      => 'Subscription Management',
                'description' => "Updated subscription payment #{$payment->id} for customer '{$customer->name}' (Amount: \${$payment->amount}).",
                'old_values'  => $oldValues,
                'new_values'  => [
                    'payment'     => $payment->only(['subscription_id', 'amount', 'payment_date', 'payment_method', 'reference_number', 'notes']),
                    'allocations' => $payment->allocations()->get(['subscription_id', 'amount'])->toArray(),
                ],
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'created_at'  => now(),
            ]);
        });

        return redirect()->route('subscriptions.customers.show', $customer)
                         ->with('success', 'Subscription payment updated successfully. Balances have been recalculated.');
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(SubCustomer $customer, SubPayment $payment)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('subscriptions.payments.delete')) {
            abort(403);
        }

        if ($payment->customer_id !== $customer->id) {
            abort(404, 'Payment record does not belong to this customer organisation.');
        }

        $deletedDetails = [
            'payment_id'       => $payment->id,
            'customer_id'      => $customer->id,
            'customer_name'    => $customer->name,
            'subscription_id'  => $payment->subscription_id,
            'amount'           => (float) $payment->amount,
            'payment_date'     => $payment->payment_date->toDateString(),
            'payment_method'   => $payment->payment_method,
            'reference_number' => $payment->reference_number,
            'notes'            => $payment->notes,
            'allocations'      => $payment->allocations()->get(['subscription_id', 'amount'])->toArray(),
            'deleted_by'       => auth()->id(),
        ];

        DB::transaction(function () use ($payment, $customer, $deletedDetails) {
            $payment->allocations()->delete();
            $payment->delete();

            AuditLog::create([
                'user_id'     => auth()->id(),
                'event_type'  => 'payment_deleted',
                'module'      => 'Subscription Management',
                'description' => "Deleted subscription payment #{$deletedDetails['payment_id']} of \${$deletedDetails['amount']} for customer '{$customer->name}'.",
                'old_values'  => $deletedDetails,
                'new_values'  => null,
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'created_at'  => now(),
            ]);
        });

        return back()->with('success', 'Subscription payment deleted successfully. Outstanding balances have been recalculated.');
    }
}
