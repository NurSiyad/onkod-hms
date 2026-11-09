@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('advances.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Advances
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-plus text-danger me-2"></i> Request Salary Advance</h2>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body">
                    <form action="{{ route('advances.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label for="staff_id" class="form-label fw-semibold">Staff Member <span class="text-danger">*</span></label>
                            <select name="staff_id" id="staff_id" class="form-select select2 @error('staff_id') is-invalid @enderror" required>
                                <option value="">Select Staff Member</option>
                                @foreach($staffList as $staff)
                                    <option value="{{ $staff->id }}" {{ old('staff_id') == $staff->id ? 'selected' : '' }}>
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
                                <input type="number" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" min="1" step="0.01" required>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="repayment_months" class="form-label fw-semibold">Repayment Period (Months) <span class="text-danger">*</span></label>
                                <input type="number" name="repayment_months" id="repayment_months" class="form-control @error('repayment_months') is-invalid @enderror" value="{{ old('repayment_months', 1) }}" min="1" max="24" required>
                                @error('repayment_months')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="request_date" class="form-label fw-semibold">Request Date <span class="text-danger">*</span></label>
                            <input type="date" name="request_date" id="request_date" class="form-control @error('request_date') is-invalid @enderror" value="{{ old('request_date', date('Y-m-d')) }}" required>
                            @error('request_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="reason" class="form-label fw-semibold">Reason for Advance <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" class="form-control @error('reason') is-invalid @enderror" rows="4" placeholder="Describe the reason for requesting advance..." required minlength="5">{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('advances.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-paper-plane me-1"></i> Submit Request</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
