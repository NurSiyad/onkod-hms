@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('bills.show', $bill) }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Edit Payment Transaction</h2>
            <p class="text-muted small mb-0">Bill: <strong>{{ $bill->bill_number }}</strong> — Patient: <strong>{{ $bill->patient->first_name }} {{ $bill->patient->last_name ?? '' }}</strong></p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning text-dark rounded-top-3 py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-hand-holding-dollar me-2"></i>Update Payment Details</h5>
                </div>
                <div class="card-body p-4">
                    @if(session('error'))
                        <div class="alert alert-danger mb-3 py-2 small">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger mb-3 py-2 small">
                            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form action="{{ route('bills.payments.update', [$bill, $transaction]) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- Bill Total Summary --}}
                        <div class="alert alert-light border mb-4">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Total Bill Amount:</span>
                                <strong class="text-dark">${{ number_format($bill->total, 2) }}</strong>
                            </div>
                            @if($bill->is_insured)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Patient Copay (Allocated Share):</span>
                                <strong class="text-primary">${{ number_format($bill->patient_copay, 2) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Insurer Share (Separate AR):</span>
                                <strong class="text-muted">${{ number_format($bill->insurer_share, 2) }}</strong>
                            </div>
                            @endif
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Max Allowed for this Payment:</span>
                                <strong class="text-danger">${{ number_format($maxAllowed, 2) }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">RV Number <span class="text-danger">*</span></label>
                            <input type="text" name="rv_number" class="form-control @error('rv_number') is-invalid @enderror"
                                   value="{{ old('rv_number', $transaction->rv_number) }}" required placeholder="e.g. RV-001 or 10025">
                            <div class="form-text">Unique Receipt Voucher (RV) number for this payment.</div>
                            @error('rv_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control @error('payment_date') is-invalid @enderror"
                                   value="{{ old('payment_date', $transaction->created_at ? $transaction->created_at->format('Y-m-d') : date('Y-m-d')) }}" required>
                            @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="amount" step="0.01" min="0.01" max="{{ $maxAllowed }}"
                                       class="form-control @error('amount') is-invalid @enderror"
                                       value="{{ old('amount', number_format($transaction->amount, 2, '.', '')) }}" required>
                            </div>
                            <div class="form-text">Maximum allowed for this transaction: <strong>${{ number_format($maxAllowed, 2) }}</strong></div>
                            @error('amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Destination Account <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select select2 @error('account_id') is-invalid @enderror" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id', $transaction->account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description / Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional payment reference or notes...">{{ old('notes', $notes) }}</textarea>
                        </div>

                        <hr class="my-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning px-4 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Update Payment & Sync Ledger
                            </button>
                            <a href="{{ route('bills.show', $bill) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection