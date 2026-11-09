@extends('layouts.app')

@section('title', 'Deposit Funds - ' . $account->name)

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('accounts.show', $account) }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Account
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-plus text-success me-2"></i> Deposit Funds</h2>
            <p class="text-muted mb-0">Deposit to: <strong>{{ $account->name }}</strong> (Current Bal: ${{ number_format($account->balance, 2) }})</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body">
                    <form action="{{ route('accounts.processDeposit', $account) }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label for="amount" class="form-label fw-semibold">Amount ($) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="amount" class="form-control form-control-lg @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" min="0.01" step="0.01" required>
                            @error('amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label fw-semibold">Category</label>
                            <select name="category" id="category" class="form-select @error('category') is-invalid @enderror">
                                <option value="deposit">Direct Deposit</option>
                                <option value="capital">Capital Investment</option>
                                <option value="refund">Refund / Rebate</option>
                                <option value="adjustment">Balance Adjustment</option>
                                <option value="other">Other Income</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="credit_account_id" class="form-label fw-semibold">Credit Account (Chart of Accounts Offset) <span class="text-danger">*</span></label>
                            <select name="credit_account_id" id="credit_account_id" class="form-select select2 @error('credit_account_id') is-invalid @enderror" required>
                                <option value="">Select Account...</option>
                                @foreach($coaAccounts as $coa)
                                    <option value="{{ $coa->id }}" {{ (old('credit_account_id') == $coa->id || ($coa->code == '408000' && !old('credit_account_id'))) ? 'selected' : '' }}>
                                        {{ $coa->code }} - {{ $coa->name }} ({{ ucfirst($coa->type) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('credit_account_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">Description / Reference</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="Enter transaction details (cheque #, source of funds, etc.)"></textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('accounts.show', $account) }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-1"></i> Process Deposit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
