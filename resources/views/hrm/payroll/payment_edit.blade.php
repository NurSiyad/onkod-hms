@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Edit Payment Transaction</h2>
            <p class="text-muted small mb-0">Transaction No: <strong>{{ $payment->transaction_number }}</strong> — Staff: <strong>{{ $payroll->staff->first_name }} {{ $payroll->staff->last_name }}</strong></p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning text-dark rounded-top-3 py-3">
                    <h5 class="mb-0"><i class="fa-solid fa-hand-holding-dollar me-2"></i>Update Payment Details</h5>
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

                    <form action="{{ route('payroll-payments.update', $payment) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control @error('payment_date') is-invalid @enderror"
                                   value="{{ old('payment_date', $payment->payment_date ? $payment->payment_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
                            @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="payment_amount" step="0.01" min="0.01" max="{{ $maxAllowed }}"
                                       class="form-control @error('payment_amount') is-invalid @enderror"
                                       value="{{ old('payment_amount', number_format($payment->payment_amount, 2, '.', '')) }}" required>
                            </div>
                            <div class="form-text">Maximum allowed for this slip: <strong>${{ number_format($maxAllowed, 2) }}</strong></div>
                            @error('payment_amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                <option value="bank_transfer" {{ old('payment_method', $payment->payment_method) === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="cash"          {{ old('payment_method', $payment->payment_method) === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="cheque"        {{ old('payment_method', $payment->payment_method) === 'cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="mobile_money"  {{ old('payment_method', $payment->payment_method) === 'mobile_money' ? 'selected' : '' }}>Mobile Money</option>
                            </select>
                            @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Source Account (Disbursement Account) <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select select2 @error('account_id') is-invalid @enderror" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id', $payment->account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Salary Expense Account <span class="text-danger">*</span></label>
                            <select name="expense_account_id" class="form-select select2 @error('expense_account_id') is-invalid @enderror" required>
                                @foreach($expenseAccounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('expense_account_id', $payment->expense_account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code ? $acc->code . ' - ' : '' }}{{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('expense_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- PV Serial Number (Payment Voucher Serial) --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">PV Serial Number
                                <span class="badge bg-light text-dark border ms-1" style="font-size:0.65rem;">Payment Voucher #</span>
                            </label>
                            <input type="text" name="pv_serial_number" class="form-control @error('pv_serial_number') is-invalid @enderror"
                                   value="{{ old('pv_serial_number', $payment->pv_serial_number) }}"
                                   placeholder="e.g. PV-2026-00123" maxlength="100">
                            @error('pv_serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Optional unique Payment Voucher serial reference.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description / Notes</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $payment->notes) }}</textarea>
                        </div>

                        <hr class="my-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Update Payment & Sync Accounting
                            </button>
                            <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


