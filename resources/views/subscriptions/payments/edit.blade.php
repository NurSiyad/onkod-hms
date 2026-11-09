@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-edit text-warning me-2"></i>Edit Subscription Payment</h2>
            <small class="text-muted">Customer: <strong>{{ $customer->name }}</strong> | Payment #{{ $payment->reference_number ?? $payment->id }}</small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7">

            @if($payment->isMultiAllocated())
            <div class="alert alert-info mb-3 rounded-3 shadow-sm">
                <div class="fw-semibold"><i class="fa-solid fa-layer-group me-1"></i>Multi-Period Payment Breakdown:</div>
                <div class="small text-muted mb-2">This payment of ${{ number_format($payment->amount, 2) }} is currently allocated across {{ $payment->allocations->count() }} subscription periods:</div>
                <ul class="mb-0 small">
                    @foreach($payment->allocations as $alloc)
                        <li>{{ $alloc->subscription->plan->name ?? 'Plan' }} ({{ $alloc->subscription->start_date->format('d M Y') }} – {{ $alloc->subscription->expiry_date->format('d M Y') }}): <strong>${{ number_format($alloc->amount, 2) }}</strong></li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4">

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('subscriptions.payments.update', [$customer, $payment]) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Subscription Period Allocation <span class="text-danger">*</span></label>
                            <select name="subscription_id" id="subscription_id" class="form-select select2 @error('subscription_id') is-invalid @enderror" data-placeholder="Select a subscription period" required>
                                <option value="auto" @selected(old('subscription_id', $payment->isMultiAllocated() ? 'auto' : $payment->subscription_id) === 'auto')>
                                    ⚡ Automatic Allocation — Oldest Outstanding Periods First
                                </option>
                                @foreach($subscriptions as $sub)
                                    @php
                                        $isFullyPaid = $sub->outstanding_balance <= 0;
                                    @endphp
                                    <option value="{{ $sub->id }}"
                                            data-balance="{{ $sub->outstanding_balance }}"
                                            @selected(old('subscription_id', $payment->subscription_id) == $sub->id)>
                                        {{ $sub->plan->name ?? 'Plan' }} ({{ $sub->start_date->format('d M Y') }} – {{ $sub->expiry_date->format('d M Y') }})
                                        — Agreed: ${{ number_format($sub->agreed_price, 2) }}
                                        | Bal: ${{ number_format($sub->outstanding_balance, 2) }}
                                        {{ $isFullyPaid ? ' [FULLY PAID]' : ($sub->is_current ? ' [CURRENT]' : '') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('subscription_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control @error('payment_date') is-invalid @enderror"
                                       value="{{ old('payment_date', $payment->payment_date->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                                @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Amount Received <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="amount" id="amount" step="0.01" min="0.01"
                                           class="form-control @error('amount') is-invalid @enderror"
                                           value="{{ old('amount', $payment->amount) }}" required>
                                </div>
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                    @foreach(['cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'cheque' => 'Cheque', 'mobile_money' => 'Mobile Money', 'other' => 'Other'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(old('payment_method', $payment->payment_method) === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Receipt / Reference #</label>
                                <input type="text" name="reference_number" class="form-control @error('reference_number') is-invalid @enderror"
                                       value="{{ old('reference_number', $payment->reference_number) }}" placeholder="e.g. REC-2026-0042">
                                @error('reference_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Notes / Remarks</label>
                            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3"
                                      placeholder="Correction reason or remarks…">{{ old('notes', $payment->notes) }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning"><i class="fa-solid fa-save me-1"></i> Update Payment</button>
                                <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
