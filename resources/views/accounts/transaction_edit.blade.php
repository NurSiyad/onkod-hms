@extends('layouts.app')

@section('title', 'Edit Transaction')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('accounts.show', $account) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to {{ $account->name }}
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-3" style="max-width:600px;">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Transaction</h5>
        </div>
        <div class="card-body">
            @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif

            <form action="{{ route('accounts.transactions.update', [$account, $transaction]) }}" method="POST">
                @csrf @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-bold">Account</label>
                    <input type="text" class="form-control bg-light" value="{{ $account->name }}" disabled readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Type</label>
                    <input type="text" class="form-control bg-light text-capitalize" value="{{ $transaction->type === 'income' ? 'Debit (Inflow)' : 'Credit (Outflow)' }}" disabled readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Description <span class="text-danger">*</span></label>
                    <input type="text" name="description" class="form-control" value="{{ old('description', $transaction->description) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Amount ($) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" class="form-control" value="{{ old('amount', $transaction->amount) }}" step="0.01" min="0.01" required>
                </div>

                @if($transaction->type === 'income' && !$isOpeningBalance)
                <div class="mb-3">
                    <label for="credit_account_id" class="form-label fw-bold">Credit Account (Chart of Accounts Offset) <span class="text-danger">*</span></label>
                    <select name="credit_account_id" id="credit_account_id" class="form-select @error('credit_account_id') is-invalid @enderror" required>
                        <option value="">Select Account...</option>
                        @foreach($coaAccounts as $coa)
                            <option value="{{ $coa->id }}" {{ (old('credit_account_id', $currentCreditAccountId) == $coa->id) ? 'selected' : '' }}>
                                {{ $coa->code }} - {{ $coa->name }} ({{ ucfirst($coa->type) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                    <a href="{{ route('accounts.show', $account) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
