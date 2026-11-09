@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <a href="{{ route('payroll.index', ['month' => $payroll->pay_period_month, 'year' => $payroll->pay_period_year]) }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Payroll
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Staff Payslip</h2>
        </div>
        <div>
            <a href="{{ route('payroll.edit', $payroll) }}" class="btn btn-warning me-2"><i class="fa-solid fa-pen-to-square me-1"></i> Edit Payslip</a>
            <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print me-1"></i> Print Payslip</button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-print-none" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Payslip Document -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 p-4 bg-white">
                <!-- Header -->
                @include('partials.print_header', [
                    'title' => 'PAYSLIP',
                    'subtitle' => "Employee: " . $payroll->staff->first_name . ' ' . $payroll->staff->last_name . "\nPeriod: " . date('F Y', mktime(0, 0, 0, $payroll->pay_period_month, 1, $payroll->pay_period_year)) . "\nStatus: " . strtoupper($payroll->status)
                ])

                <!-- Staff Details -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-muted text-uppercase mb-2" style="font-size: 0.75rem;">Employee Details</h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <td class="fw-semibold text-muted py-1" style="width: 120px;">Name:</td>
                                <td class="fw-bold py-1 text-dark">{{ $payroll->staff->first_name }} {{ $payroll->staff->last_name }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted py-1">Designation:</td>
                                <td class="py-1">{{ $payroll->staff->designation }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted py-1">Department:</td>
                                <td class="py-1">{{ $payroll->staff->department->name ?? 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <h6 class="fw-bold text-muted text-uppercase mb-2" style="font-size: 0.75rem;">Payroll Details</h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <td class="fw-semibold text-muted py-1 text-md-end" style="width: 120px;">Payslip No:</td>
                                <td class="fw-bold py-1 text-dark text-md-end">#PS-{{ $payroll->id }}-{{ sprintf('%02d', $payroll->pay_period_month) }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted py-1 text-md-end">Processed Date:</td>
                                <td class="py-1 text-md-end">{{ \Carbon\Carbon::parse($payroll->processed_at)->format('d M Y') }}</td>
                            </tr>
                            @if($payroll->status === 'paid')
                            <tr>
                                <td class="fw-semibold text-muted py-1 text-md-end">Paid Date:</td>
                                <td class="py-1 text-md-end text-success fw-bold">{{ \Carbon\Carbon::parse($payroll->paid_at)->format('d M Y') }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <!-- Earnings vs Deductions Table -->
                <div class="row g-4 mb-4">
                    <!-- Earnings -->
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <h6 class="fw-bold text-success border-bottom pb-2 mb-3"><i class="fa-solid fa-circle-plus"></i> Earnings</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Basic Salary</span>
                                <span class="fw-bold">${{ number_format($payroll->basic_salary, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Allowances</span>
                                <span class="fw-bold">${{ number_format($payroll->allowances, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Overtime Pay ({{ $payroll->overtime_hours }} hrs)</span>
                                <span class="fw-bold">${{ number_format($payroll->overtime_pay, 2) }}</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold text-dark fs-6">
                                <span>Gross Salary</span>
                                <span>${{ number_format($payroll->gross_salary, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Deductions -->
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fa-solid fa-circle-minus"></i> Deductions</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Income Tax (PAYE)</span>
                                <span class="fw-bold">${{ number_format($payroll->tax_deduction, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">NSSF Contribution</span>
                                <span class="fw-bold">${{ number_format($payroll->nssf_deduction, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">NHIF Contribution</span>
                                <span class="fw-bold">${{ number_format($payroll->nhif_deduction, 2) }}</span>
                            </div>
                            @if($payroll->advance_deduction > 0)
                            <div class="d-flex justify-content-between mb-2 text-danger fw-semibold">
                                <span class="small text-danger">Salary Advance Rec.</span>
                                <span>-${{ number_format($payroll->advance_deduction, 2) }}</span>
                            </div>
                            @endif
                            @if($payroll->late_deduction > 0)
                            <div class="d-flex justify-content-between mb-2 text-danger fw-semibold">
                                <span class="small text-danger">Late Deduction</span>
                                <span>-${{ number_format($payroll->late_deduction, 2) }}</span>
                            </div>
                            @endif
                            @if($payroll->other_deductions > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small text-muted">Other Deductions</span>
                                <span class="fw-bold">-${{ number_format($payroll->other_deductions, 2) }}</span>
                            </div>
                            @endif
                            <hr>
                            @php
                                $totalDeductions = $payroll->tax_deduction + $payroll->nssf_deduction + $payroll->nhif_deduction + $payroll->advance_deduction + $payroll->late_deduction + $payroll->other_deductions;
                            @endphp
                            <div class="d-flex justify-content-between fw-bold text-dark fs-6">
                                <span>Total Deductions</span>
                                <span>${{ number_format($totalDeductions, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Net Salary Block -->
                <div class="border rounded-3 p-3 bg-danger bg-opacity-10 text-danger mb-4 text-center">
                    <span class="text-uppercase small fw-bold d-block mb-1">Net Take Home Pay</span>
                    <h2 class="fw-bold mb-0">${{ number_format($payroll->net_salary, 2) }}</h2>
                </div>

                @if($payroll->notes)
                <div class="mb-4">
                    <span class="text-muted small d-block mb-1">Remarks / Notes:</span>
                    <p class="text-dark small border rounded-3 p-3">{{ $payroll->notes }}</p>
                </div>
                @endif

                <!-- Footer Signatures -->
                <div class="row mt-5 pt-4 border-top mb-4">
                    <div class="col-6">
                        <div style="height: 50px;"></div>
                        <div class="border-top text-center pt-2 small text-muted">Employee Signature</div>
                    </div>
                    <div class="col-6 text-end">
                        <div style="height: 50px;"></div>
                        <div class="border-top text-center pt-2 small text-muted">Authorized Signatory</div>
                    </div>
                </div>

                @include('partials.print_footer')
            </div>
        </div>

        <!-- Payment Processor Sidebar (d-print-none) -->
        @php
            $outstanding = max(0, (float)$payroll->net_salary - (float)$payroll->paid_amount);
        @endphp
        @if($outstanding > 0.001)
        <div class="col-lg-4 d-print-none">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hand-holding-dollar text-success me-2"></i>Record Payment</h5>
                    @if($payroll->paid_amount > 0)
                        <p class="text-muted small mb-0 mt-1">Partial payments recorded: <strong class="text-success">${{ number_format($payroll->paid_amount, 2) }}</strong></p>
                    @endif
                </div>
                <div class="card-body">
                    <form action="{{ route('payroll.markPaid', $payroll) }}" method="POST">
                        @csrf

                        {{-- Outstanding Balance (display) --}}
                        <div class="mb-3 p-3 bg-warning bg-opacity-10 border border-warning rounded-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-muted">Outstanding Balance</span>
                                <span class="fw-bold text-danger fs-5">${{ number_format($outstanding, 2) }}</span>
                            </div>
                            @if($payroll->net_salary != $outstanding)
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="small text-muted">Total Net Salary</span>
                                <span class="small text-muted">${{ number_format($payroll->net_salary, 2) }}</span>
                            </div>
                            @endif
                        </div>

                        {{-- Payment Amount --}}
                        <div class="mb-3">
                            <label for="payment_amount" class="form-label fw-semibold">Payment Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="payment_amount" id="payment_amount"
                                       class="form-control @error('payment_amount') is-invalid @enderror"
                                       value="{{ old('payment_amount', number_format($outstanding, 2, '.', '')) }}"
                                       min="0.01" max="{{ $outstanding }}" step="0.01" required>
                            </div>
                            @error('payment_amount')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Enter partial or full outstanding amount.</div>
                        </div>

                        {{-- Payment Date --}}
                        <div class="mb-3">
                            <label for="payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                        </div>

                        {{-- Payment Method --}}
                        <div class="mb-3">
                            <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-select" required>
                                <option value="">Select Method</option>
                                <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="cash"          {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="cheque"        {{ old('payment_method') == 'cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="mobile_money"  {{ old('payment_method') == 'mobile_money' ? 'selected' : '' }}>Mobile Money</option>
                            </select>
                        </div>

                        {{-- Source Account (Cash/Bank) --}}
                        <div class="mb-3">
                            <label for="account_id" class="form-label fw-semibold">Source Account <span class="text-danger">*</span>
                                <span class="badge bg-info text-dark ms-1" style="font-size:0.65rem;">Cash / Bank</span>
                            </label>
                            <select name="account_id" id="account_id" class="form-select select2" required>
                                <option value="">Select Source Account</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id', $payroll->account_id) == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Account from which the salary will be disbursed.</div>
                        </div>

                        {{-- Salary Expense Account --}}
                        <div class="mb-3">
                            <label for="expense_account_id" class="form-label fw-semibold">Salary Expense Account <span class="text-danger">*</span>
                                <span class="badge bg-secondary ms-1" style="font-size:0.65rem;">GL Debit</span>
                            </label>
                            <select name="expense_account_id" id="expense_account_id" class="form-select select2" required>
                                <option value="">Select Expense Account</option>
                                @foreach($expenseAccounts as $acc)
                                    @php
                                        $resolvedExpenseId = old('expense_account_id',
                                            $payroll->expense_account_id
                                            ?? ($defaultExpenseAccount->id ?? null)
                                        );
                                    @endphp
                                    <option value="{{ $acc->id }}" {{ $resolvedExpenseId == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code ? $acc->code . ' - ' : '' }}{{ $acc->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">GL account to post the salary expense (Chart of Accounts).</div>
                        </div>

                        {{-- PV Serial Number (Payment Voucher Serial) --}}
                        <div class="mb-3">
                            <label for="pv_serial_number" class="form-label fw-semibold">PV Serial Number
                                <span class="badge bg-light text-dark border ms-1" style="font-size:0.65rem;">Payment Voucher #</span>
                            </label>
                            <input type="text" name="pv_serial_number" id="pv_serial_number"
                                   class="form-control @error('pv_serial_number') is-invalid @enderror"
                                   value="{{ old('pv_serial_number') }}"
                                   placeholder="e.g. PV-2026-00123" maxlength="100">
                            @error('pv_serial_number')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Optional unique Payment Voucher serial reference.</div>
                        </div>

                        {{-- Payment Description / Notes --}}
                        <div class="mb-4">
                            <label for="payment_description" class="form-label fw-semibold">Description</label>
                            <textarea name="description" id="payment_description" class="form-control @error('description') is-invalid @enderror" rows="2" placeholder="e.g. Salary payment for August, Bank transfer reference, etc.">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Optional notes/description related to this salary payment.</div>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger small py-2">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fa-solid fa-hand-holding-dollar me-2"></i> Record Payment
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @elseif($payroll->status === 'paid')
        <div class="col-lg-4 d-print-none">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center py-5">
                    <div class="text-success mb-3"><i class="fa-solid fa-circle-check fa-3x"></i></div>
                    <h5 class="fw-bold text-success">Paid in Full</h5>
                    <p class="text-muted small mb-1">Total Paid: <strong>${{ number_format($payroll->paid_amount ?: $payroll->net_salary, 2) }}</strong></p>
                    @if($payroll->paid_at)
                        <p class="text-muted small mb-0">On: {{ \Carbon\Carbon::parse($payroll->paid_at)->format('d M Y') }}</p>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Staff Payment Transactions History -->
    <div class="row mt-4 d-print-none">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Staff Payment Transactions
                    </h5>
                    <span class="badge bg-light text-dark border">{{ $payroll->payments->count() }} Transaction(s)</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Transaction No.</th>
                                    <th>PV Serial No.</th>
                                    <th>Date</th>
                                    <th>Staff Name</th>
                                    <th>Payroll Period</th>
                                    <th>Amount Paid</th>
                                    <th>Remaining Bal.</th>
                                    <th>Source Account</th>
                                    <th>Expense Account</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payroll->payments as $pmt)
                                <tr>
                                    <td class="ps-4" style="font-size: 0.85rem;">
                                        <div class="fw-semibold text-primary">{{ $pmt->transaction_number }}</div>
                                        @if($pmt->notes)
                                            <div class="text-muted small" style="font-size: 0.75rem;"><i class="fa-regular fa-note-sticky me-1"></i>{{ $pmt->notes }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($pmt->pv_serial_number)
                                            <span class="badge bg-light text-dark border fw-semibold"><i class="fa-solid fa-receipt text-primary me-1"></i>{{ $pmt->pv_serial_number }}</span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ \Carbon\Carbon::parse($pmt->payment_date)->format('d M Y') }}</td>
                                    <td class="fw-bold text-dark">{{ $payroll->staff->first_name }} {{ $payroll->staff->last_name }}</td>
                                    <td class="small text-muted">{{ date('F Y', mktime(0, 0, 0, $payroll->pay_period_month, 1, $payroll->pay_period_year)) }}</td>
                                    <td class="fw-bold text-success">${{ number_format($pmt->payment_amount, 2) }}</td>
                                    <td class="fw-semibold text-danger">${{ number_format($pmt->remaining_balance, 2) }}</td>
                                    <td class="small">{{ $pmt->account->name ?? 'N/A' }}</td>
                                    <td class="small">{{ $pmt->expenseAccount->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($pmt->remaining_balance <= 0.001)
                                            <span class="badge bg-success">Full</span>
                                        @else
                                            <span class="badge text-white" style="background-color: #6f42c1;">Partial</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $pmt->createdBy->name ?? 'System' }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('payroll-payments.edit', $pmt) }}" class="btn btn-sm btn-light border text-warning" title="Edit Transaction"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form action="{{ route('payroll-payments.destroy', $pmt) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this payment transaction? This will safely reverse accounting entries.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger ms-1" title="Delete Transaction"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="12" class="text-center py-4 text-muted small">
                                        No payment transactions recorded yet for this payslip.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body {
        background: white !important;
        color: black !important;
    }
    .card {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
    }
    .container-fluid {
        padding: 0 !important;
    }
    .d-print-none {
        display: none !important;
    }
}
</style>
@endsection


