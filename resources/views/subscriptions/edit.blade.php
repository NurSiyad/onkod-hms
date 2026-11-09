@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.history', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-edit text-warning me-2"></i>Edit Subscription Period</h2>
            <small class="text-muted">Customer: <strong>{{ $customer->name }}</strong> &nbsp;|&nbsp; Period: {{ $subscription->start_date->format('d M Y') }} – {{ $subscription->expiry_date->format('d M Y') }}</small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7">

            {{-- Period Financial Status --}}
            <div class="card shadow-sm border-0 rounded-3 mb-4 bg-light">
                <div class="card-body p-3">
                    <div class="row text-center">
                        <div class="col-4 border-end">
                            <span class="text-muted small d-block">Current Agreed Price</span>
                            <span class="fw-bold fs-6">${{ number_format($subscription->agreed_price, 2) }}</span>
                        </div>
                        <div class="col-4 border-end">
                            <span class="text-muted small d-block">Total Paid</span>
                            <span class="fw-bold fs-6 text-success">${{ number_format($subscription->total_paid, 2) }}</span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted small d-block">Outstanding Balance</span>
                            <span class="fw-bold fs-6 {{ $subscription->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format($subscription->outstanding_balance, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4">

                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form action="{{ route('subscriptions.update', [$customer, $subscription]) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Subscription Plan <span class="text-danger">*</span></label>
                                <select name="plan_id" id="plan_id" class="form-select select2 @error('plan_id') is-invalid @enderror" required>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}"
                                                data-price="{{ $plan->default_price }}"
                                                data-period="{{ $plan->billing_period }}"
                                                @selected(old('plan_id', $subscription->plan_id) == $plan->id)>
                                            {{ $plan->name }} — {{ $plan->billing_period_label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Agreed Price <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="agreed_price" id="agreed_price" step="0.01" min="0"
                                           class="form-control @error('agreed_price') is-invalid @enderror"
                                           value="{{ old('agreed_price', $subscription->agreed_price) }}" required>
                                </div>
                                <div class="form-text">Cannot be less than the total already paid (${{ number_format($subscription->total_paid, 2) }}).</div>
                                @error('agreed_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Billing Period <span class="text-danger">*</span></label>
                                <select name="billing_period" id="billing_period" class="form-select @error('billing_period') is-invalid @enderror" required>
                                    @foreach(['monthly' => 'Monthly', 'quarterly' => 'Quarterly (3 months)', 'semi_annual' => 'Semi-Annual (6 months)', 'annual' => 'Annual (12 months)', 'custom' => 'Custom'] as $val => $lbl)
                                        <option value="{{ $val }}" @selected(old('billing_period', $subscription->billing_period) === $val)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                                @error('billing_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                                       value="{{ old('start_date', $subscription->start_date->toDateString()) }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Expiry Date <span class="text-danger">*</span></label>
                                <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror"
                                       value="{{ old('expiry_date', $subscription->expiry_date->toDateString()) }}" required>
                                @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="stored_status" class="form-select @error('stored_status') is-invalid @enderror" required>
                                    <option value="active" @selected(old('stored_status', $subscription->stored_status) === 'active')>Active</option>
                                    <option value="suspended" @selected(old('stored_status', $subscription->stored_status) === 'suspended')>Suspended</option>
                                </select>
                                @error('stored_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Notes</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2"
                                          placeholder="Notes for this subscription period…">{{ old('notes', $subscription->notes) }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-warning"><i class="fa-solid fa-check me-1"></i>Update Subscription</button>
                            <a href="{{ route('subscriptions.history', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
