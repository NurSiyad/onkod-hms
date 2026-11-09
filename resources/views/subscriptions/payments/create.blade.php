@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-receipt text-danger me-2"></i>Record Subscription Payment</h2>
            <small class="text-muted">Customer: <strong>{{ $customer->name }}</strong> &nbsp;|&nbsp; Total Outstanding Balance: <strong class="{{ $customer->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($customer->outstanding_balance, 2) }}</strong></small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7">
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

                    <form action="{{ route('subscriptions.payments.store', $customer) }}" method="POST">
                        @csrf

                        {{-- Allocation Mode Selector --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Allocation Workflow <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3 p-3 bg-light rounded-3 border">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="allocation_mode" id="mode_specific" value="specific"
                                           @checked(old('allocation_mode', 'specific') === 'specific' && old('subscription_id') !== 'auto')>
                                    <label class="form-check-label fw-semibold" for="mode_specific">
                                        Specific Subscription Period
                                    </label>
                                    <small class="text-muted d-block">Manually select a single period to apply this payment to.</small>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="allocation_mode" id="mode_auto" value="auto"
                                           @checked(old('allocation_mode') === 'auto' || old('subscription_id') === 'auto')>
                                    <label class="form-check-label fw-semibold text-primary" for="mode_auto">
                                        <i class="fa-solid fa-bolt me-1"></i>Automatic Allocation (Oldest First)
                                    </label>
                                    <small class="text-muted d-block">Automatically allocate across oldest outstanding periods until fully applied.</small>
                                </div>
                            </div>
                        </div>

                        {{-- Subscription Period Selector --}}
                        <div class="mb-3" id="period_selector_container">
                            <label class="form-label fw-semibold">Subscription Period <span class="text-danger">*</span></label>
                            <select name="subscription_id" id="subscription_id" class="form-select select2 @error('subscription_id') is-invalid @enderror" data-placeholder="Select a subscription period">
                                <option value="">Select a subscription period</option>
                                <option value="auto" @selected(old('subscription_id') === 'auto' || old('allocation_mode') === 'auto')>
                                    ⚡ Automatic Allocation — Oldest Outstanding Periods First (Total Due: ${{ number_format($customer->outstanding_balance, 2) }})
                                </option>
                                @foreach($subscriptions as $sub)
                                    @php
                                        $isFullyPaid = $sub->outstanding_balance <= 0;
                                    @endphp
                                    <option value="{{ $sub->id }}"
                                            data-balance="{{ $sub->outstanding_balance }}"
                                            @selected(old('subscription_id') == $sub->id)>
                                        {{ $sub->plan->name ?? 'Plan' }} ({{ $sub->start_date->format('d M Y') }} – {{ $sub->expiry_date->format('d M Y') }})
                                        — Agreed: ${{ number_format($sub->agreed_price, 2) }}
                                        | Paid: ${{ number_format($sub->total_paid, 2) }}
                                        | Bal: ${{ number_format($sub->outstanding_balance, 2) }}
                                        {{ $isFullyPaid ? ' [FULLY PAID - $0.00 Outstanding]' : ($sub->is_current ? ' [CURRENT]' : '') }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Search by plan name, dates, or balance. Fully paid periods cannot receive additional payments.</div>
                            @error('subscription_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control @error('payment_date') is-invalid @enderror"
                                       value="{{ old('payment_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                                @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Amount Received <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="amount" id="amount" step="0.01" min="0.01"
                                           class="form-control @error('amount') is-invalid @enderror"
                                           value="{{ old('amount') }}" placeholder="0.00" required>
                                </div>
                                <div class="form-text">Must be greater than 0. Cannot exceed eligible outstanding balance.</div>
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                    <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                                    <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                                    <option value="cheque" @selected(old('payment_method') === 'cheque')>Cheque</option>
                                    <option value="mobile_money" @selected(old('payment_method') === 'mobile_money')>Mobile Money</option>
                                    <option value="other" @selected(old('payment_method') === 'other')>Other</option>
                                </select>
                                @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Receipt / Reference Number</label>
                                <input type="text" name="reference_number" class="form-control @error('reference_number') is-invalid @enderror"
                                       value="{{ old('reference_number') }}" placeholder="e.g. TXN-100293 or RCPT-004">
                                <div class="form-text">System checks for duplicate reference entries.</div>
                                @error('reference_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Payment Notes / Remarks</label>
                            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2"
                                      placeholder="Bank details, payer name, or manual receipt details...">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-danger-custom shadow-sm">
                                <i class="fa-solid fa-check me-1"></i>Record Payment
                            </button>
                            <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modeAuto = document.getElementById('mode_auto');
    const modeSpecific = document.getElementById('mode_specific');
    const subSelect = jQuery('#subscription_id');

    function syncMode() {
        if (modeAuto && modeAuto.checked) {
            subSelect.val('auto').trigger('change');
        } else if (subSelect.val() === 'auto') {
            subSelect.val('').trigger('change');
        }
    }

    modeAuto?.addEventListener('change', syncMode);
    modeSpecific?.addEventListener('change', syncMode);

    subSelect.on('change', function() {
        if (this.value === 'auto' && modeAuto) {
            modeAuto.checked = true;
        } else if (this.value && modeSpecific) {
            modeSpecific.checked = true;
        }
    });
});
</script>
@endpush
