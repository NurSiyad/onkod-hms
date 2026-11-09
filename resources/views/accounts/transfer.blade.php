@extends('layouts.app')

@section('title', 'Transfer Funds')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('accounts.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-money-bill-transfer text-danger me-2"></i> Transfer Funds</h2>
            <p class="text-muted mb-0">Move funds between different financial accounts.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body">
                    <form action="{{ route('accounts.processTransfer') }}" method="POST">
                        @csrf
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="from_account_id" class="form-label fw-semibold">Source Account (Transfer From) <span class="text-danger">*</span></label>
                                <select name="from_account_id" id="from_account_id" class="form-select select2 @error('from_account_id') is-invalid @enderror" required>
                                    <option value="">Select Source Account</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('from_account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('from_account_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="to_account_id" class="form-label fw-semibold">Destination Account (Transfer To) <span class="text-danger">*</span></label>
                                <select name="to_account_id" id="to_account_id" class="form-select select2 @error('to_account_id') is-invalid @enderror" required>
                                    <option value="">Select Destination Account</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('to_account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('to_account_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="amount" class="form-label fw-semibold">Amount to Transfer ($) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="amount" class="form-control form-control-lg @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" min="0.01" step="0.01" required>
                            @error('amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">Description / Remarks</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="Enter transfer remarks (e.g. transfer to savings, petty cash replenishment...)"></textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-exchange me-1"></i> Transfer Funds</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
