@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-plus-circle text-danger me-2"></i> Record Expense</h2>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Expenses
                </a>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <form action="{{ route('expenses.store') }}" method="POST" id="expense-form">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Expense Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" required placeholder="e.g., Medical Supplies">
                                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Amount ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required placeholder="0.00">
                                </div>
                                @error('amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date</label>
                                <input type="date" name="expense_date" class="form-control @error('expense_date') is-invalid @enderror" value="{{ old('expense_date', date('Y-m-d')) }}" required>
                                @error('expense_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Source Account <span class="text-danger">*</span></label>
                                <select name="account_id" id="account_id" class="form-select @error('account_id') is-invalid @enderror" required>
                                    <option value="">Select Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" data-balance="{{ $acc->balance }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Debit Account (Chart of Accounts) <span class="text-danger">*</span></label>
                                <select name="expense_account_id" id="expense_account_id" class="form-select @error('expense_account_id') is-invalid @enderror" required>
                                    <option value="">Select Account...</option>
                                    @foreach($coaAccounts as $coa)
                                        <option value="{{ $coa->id }}" {{ old('expense_account_id') == $coa->id ? 'selected' : '' }}>
                                            {{ $coa->code }} - {{ $coa->name }} ({{ ucfirst($coa->type) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('expense_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Description / Notes</label>
                                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="Additional details...">{{ old('description') }}</textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <button type="submit" class="btn btn-danger-custom px-4">
                                <i class="fa-solid fa-save me-1"></i> Record Expense
                            </button>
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
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('#expense_account_id').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select Account...',
            allowClear: true,
            width: '100%'
        });
    }

    const form = document.getElementById('expense-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const accountSelect = document.getElementById('account_id');
            const amountInput = document.getElementById('amount');
            
            if (accountSelect && amountInput) {
                const selectedOption = accountSelect.options[accountSelect.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    const balance = parseFloat(selectedOption.getAttribute('data-balance') || 0);
                    const amount = parseFloat(amountInput.value || 0);
                    
                    if (amount > balance) {
                        e.preventDefault();
                        Swal.fire({
                            title: 'Insufficient Funds!',
                            text: `The selected account balance ($${balance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}) is less than the expense amount ($${amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}).`,
                            icon: 'warning',
                            confirmButtonColor: '#dc3545',
                            confirmButtonText: 'OK'
                        });
                    }
                }
            }
        });
    }
});
</script>
@endpush
