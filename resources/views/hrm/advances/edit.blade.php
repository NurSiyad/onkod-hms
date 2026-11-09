@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('advances.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Advances
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i>
                @isset($isApprovedEdit)
                    Amend Approved Salary Advance
                @else
                    Edit Salary Advance Request
                @endisset
            </h2>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">

            {{-- ── APPROVED ADVANCE EDIT PATH (Item 25) ──────────────────────── --}}
            @isset($isApprovedEdit)

            {{-- Warning banner --}}
            <div class="alert alert-warning border-warning mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Accounting Amendment:</strong> You are amending an <strong>approved</strong> salary advance
                with no repayments recorded. Saving will <strong>replace all accounting records</strong>
                (journal entry and payment transaction) for this advance. This action cannot be undone.
            </div>

            {{-- Read-only context panel --}}
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-light fw-semibold text-muted small py-2">
                    <i class="fa-solid fa-circle-info me-1"></i> Advance Details (read-only)
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Staff Member</label>
                            <div class="fw-semibold">
                                {{ $advance->staff->first_name ?? '—' }} {{ $advance->staff->last_name ?? '' }}
                                @if($advance->staff?->designation)
                                    <span class="text-muted small">({{ $advance->staff->designation }})</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1">Request Date</label>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($advance->request_date)->format('d M Y') }}</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small mb-1">Status</label>
                            <div><span class="badge bg-success">Approved</span></div>
                        </div>
                        @if($advance->approved_at)
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Approved At</label>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($advance->approved_at)->format('d M Y H:i') }}</div>
                        </div>
                        @endif
                        <div class="col-12">
                            <label class="form-label text-muted small mb-1">Reason</label>
                            <div class="text-secondary">{{ $advance->reason }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Editable accounting fields form --}}
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body">
                    <form action="{{ route('advances.update', $advance) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Advance Amount ($)
                                </label>
                                {{-- Locked: amount cannot be changed on approved advances (#7) --}}
                                <input type="text" class="form-control bg-light text-muted"
                                       value="{{ number_format($advance->amount, 2) }}" readonly>
                                <input type="hidden" name="amount" value="{{ $advance->amount }}">
                                <div class="form-text text-muted small">
                                    <i class="fa-solid fa-lock me-1"></i>Amount is locked on approved advances.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Repayment Period (Months)
                                </label>
                                {{-- Locked: repayment period cannot be changed on approved advances (#7) --}}
                                <input type="text" class="form-control bg-light text-muted"
                                       value="{{ $advance->repayment_months }}" readonly>
                                <input type="hidden" name="repayment_months" value="{{ $advance->repayment_months }}">
                                <div class="form-text text-muted small">
                                    <i class="fa-solid fa-lock me-1"></i>Repayment period is locked on approved advances.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="account_id" class="form-label fw-semibold">
                                Source Account (Cash / Bank — Credit) <span class="text-danger">*</span>
                            </label>
                            <select name="account_id" id="account_id"
                                class="form-select select2 @error('account_id') is-invalid @enderror" required>
                                <option value="">Select Payment Account…</option>
                                @foreach($sourceAccounts as $acc)
                                    <option value="{{ $acc->id }}"
                                        {{ old('account_id', $advance->account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code ? '[' . $acc->code . '] ' : '' }}{{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted">The cash or bank account the advance was paid from.</div>
                            @error('account_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="advance_account_id" class="form-label fw-semibold">
                                Advance Asset Account (Debit / Receivable) <span class="text-danger">*</span>
                            </label>
                            <select name="advance_account_id" id="advance_account_id"
                                class="form-select select2 @error('advance_account_id') is-invalid @enderror" required>
                                <option value="">Select Advance Asset Account…</option>
                                @foreach($assetAccounts as $acc)
                                    <option value="{{ $acc->id }}"
                                        {{ old('advance_account_id', $advance->advance_account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code ? '[' . $acc->code . '] ' : '' }}{{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted">The general ledger receivable account debited when the advance is issued.</div>
                            @error('advance_account_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('advances.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-warning text-dark fw-semibold">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Save Accounting Correction
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ── PENDING ADVANCE EDIT PATH (existing behavior) ──────────────── --}}
            @else

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body">
                    <form action="{{ route('advances.update', $advance) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-3">
                            <label for="staff_id" class="form-label fw-semibold">Staff Member <span class="text-danger">*</span></label>
                            <select name="staff_id" id="staff_id" class="form-select select2 @error('staff_id') is-invalid @enderror" required>
                                <option value="">Select Staff Member</option>
                                @foreach($staffList as $staff)
                                    <option value="{{ $staff->id }}" {{ old('staff_id', $advance->staff_id) == $staff->id ? 'selected' : '' }}>
                                        {{ $staff->first_name }} {{ $staff->last_name }} ({{ $staff->designation }})
                                    </option>
                                @endforeach
                            </select>
                            @error('staff_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-semibold">Advance Amount ($) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $advance->amount) }}" placeholder="0.00" min="1" step="0.01" required>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="repayment_months" class="form-label fw-semibold">Repayment Period (Months) <span class="text-danger">*</span></label>
                                <input type="number" name="repayment_months" id="repayment_months" class="form-control @error('repayment_months') is-invalid @enderror" value="{{ old('repayment_months', $advance->repayment_months) }}" min="1" max="24" required>
                                @error('repayment_months')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="request_date" class="form-label fw-semibold">Request Date <span class="text-danger">*</span></label>
                            <input type="date" name="request_date" id="request_date" class="form-control @error('request_date') is-invalid @enderror" value="{{ old('request_date', \Carbon\Carbon::parse($advance->request_date)->format('Y-m-d')) }}" required>
                            @error('request_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="reason" class="form-label fw-semibold">Reason for Advance <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" class="form-control @error('reason') is-invalid @enderror" rows="4" placeholder="Describe the reason for requesting advance..." required minlength="5">{{ old('reason', $advance->reason) }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('advances.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-save me-1"></i> Update Advance Request</button>
                        </div>
                    </form>
                </div>
            </div>

            @endisset
        </div>
    </div>
</div>
@endsection
