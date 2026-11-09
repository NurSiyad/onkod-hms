@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Payslip
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Staff Payroll</h2>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <form action="{{ route('payroll.update', $payroll) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white border-bottom pt-3 pb-2">
                        <h5 class="fw-bold text-dark mb-0">
                            Employee: <span class="text-danger">{{ $payroll->staff->first_name }} {{ $payroll->staff->last_name }}</span>
                            <span class="text-muted fs-6">({{ date('F Y', mktime(0,0,0,$payroll->pay_period_month, 1, $payroll->pay_period_year)) }})</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Earnings Section -->
                        <h6 class="fw-bold text-success border-bottom pb-2 mb-3"><i class="fa-solid fa-circle-plus"></i> Earnings</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="basic_salary" class="form-label fw-semibold">Basic Salary ($)</label>
                                <input type="number" name="basic_salary" id="basic_salary" class="form-control calc-input" value="{{ old('basic_salary', $payroll->basic_salary) }}" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-4">
                                <label for="allowances" class="form-label fw-semibold">Allowances ($)</label>
                                <input type="number" name="allowances" id="allowances" class="form-control calc-input" value="{{ old('allowances', $payroll->allowances) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-2">
                                <label for="overtime_hours" class="form-label fw-semibold">Overtime (Hrs)</label>
                                <input type="number" name="overtime_hours" id="overtime_hours" class="form-control calc-input" value="{{ old('overtime_hours', $payroll->overtime_hours) }}" step="0.5" min="0">
                            </div>
                            <div class="col-md-2">
                                <label for="overtime_rate" class="form-label fw-semibold">OT Rate ($/hr)</label>
                                <input type="number" name="overtime_rate" id="overtime_rate" class="form-control calc-input" value="{{ old('overtime_rate', $payroll->overtime_rate) }}" step="0.01" min="0">
                            </div>
                        </div>

                        <!-- Deductions Section -->
                        <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fa-solid fa-circle-minus"></i> Deductions</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label for="tax_deduction" class="form-label fw-semibold">Tax / PAYE ($)</label>
                                <input type="number" name="tax_deduction" id="tax_deduction" class="form-control calc-input" value="{{ old('tax_deduction', $payroll->tax_deduction) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label for="nssf_deduction" class="form-label fw-semibold">NSSF ($)</label>
                                <input type="number" name="nssf_deduction" id="nssf_deduction" class="form-control calc-input" value="{{ old('nssf_deduction', $payroll->nssf_deduction) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label for="nhif_deduction" class="form-label fw-semibold">NHIF ($)</label>
                                <input type="number" name="nhif_deduction" id="nhif_deduction" class="form-control calc-input" value="{{ old('nhif_deduction', $payroll->nhif_deduction) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label for="advance_deduction" class="form-label fw-semibold">Salary Advance Rec ($)</label>
                                <input type="number" name="advance_deduction" id="advance_deduction" class="form-control calc-input" value="{{ old('advance_deduction', $payroll->advance_deduction) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label for="late_deduction" class="form-label fw-semibold">Late Deduction ($)</label>
                                <input type="number" name="late_deduction" id="late_deduction" class="form-control calc-input" value="{{ old('late_deduction', $payroll->late_deduction) }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label for="other_deductions" class="form-label fw-semibold">Other Deductions ($)</label>
                                <input type="number" name="other_deductions" id="other_deductions" class="form-control calc-input" value="{{ old('other_deductions', $payroll->other_deductions) }}" step="0.01" min="0">
                            </div>
                        </div>

                        <!-- Status & Payment Info -->
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fa-solid fa-money-bill-transfer"></i> Payment &amp; Status Info</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">Status</label>
                                <select name="status" id="status" class="form-select">
                                    <option value="processed" {{ old('status', $payroll->status) === 'processed' ? 'selected' : '' }}>Unpaid / Processed</option>
                                    <option value="paid" {{ old('status', $payroll->status) === 'paid' ? 'selected' : '' }}>Paid</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="payment_method" class="form-label fw-semibold">Payment Method</label>
                                <select name="payment_method" id="payment_method" class="form-select">
                                    <option value="bank_transfer" {{ old('payment_method', $payroll->payment_method) === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                    <option value="cash" {{ old('payment_method', $payroll->payment_method) === 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="cheque" {{ old('payment_method', $payroll->payment_method) === 'cheque' ? 'selected' : '' }}>Cheque</option>
                                    <option value="mobile_money" {{ old('payment_method', $payroll->payment_method) === 'mobile_money' ? 'selected' : '' }}>Mobile Money</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="account_id" class="form-label fw-semibold">Disbursement Account</label>
                                <select name="account_id" id="account_id" class="form-select">
                                    <option value="">Select Account (Optional)</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id', $payroll->account_id) == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label fw-semibold">Notes / Remarks</label>
                                <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes', $payroll->notes) }}" placeholder="Optional notes...">
                            </div>
                        </div>

                        <!-- Live Summary Box -->
                        <div class="p-3 bg-light border rounded-3 d-flex justify-content-around text-center">
                            <div>
                                <small class="text-muted d-block">Gross Salary</small>
                                <span id="summary_gross" class="fw-bold text-dark fs-5">${{ number_format($payroll->gross_salary, 2) }}</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Total Deductions</small>
                                <span id="summary_deductions" class="fw-bold text-danger fs-5">${{ number_format($payroll->tax_deduction + $payroll->nssf_deduction + $payroll->nhif_deduction + $payroll->advance_deduction + $payroll->other_deductions, 2) }}</span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Net Salary</small>
                                <span id="summary_net" class="fw-bold text-success fs-4">${{ number_format($payroll->net_salary, 2) }}</span>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer bg-white border-top-0 d-flex justify-content-between py-3">
                        <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="fa-solid fa-arrows-rotate me-1"></i> Update &amp; Synchronize Accounting</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function recalc() {
        const basic = parseFloat(document.getElementById('basic_salary').value) || 0;
        const allow = parseFloat(document.getElementById('allowances').value) || 0;
        const otHrs = parseFloat(document.getElementById('overtime_hours').value) || 0;
        const otRate = parseFloat(document.getElementById('overtime_rate').value) || 0;
        const tax = parseFloat(document.getElementById('tax_deduction').value) || 0;
        const nssf = parseFloat(document.getElementById('nssf_deduction').value) || 0;
        const nhif = parseFloat(document.getElementById('nhif_deduction').value) || 0;
        const adv = parseFloat(document.getElementById('advance_deduction').value) || 0;
        const late = parseFloat(document.getElementById('late_deduction').value) || 0;
        const other = parseFloat(document.getElementById('other_deductions').value) || 0;

        const gross = basic + allow + (otHrs * otRate);
        const deductions = tax + nssf + nhif + adv + late + other;
        const net = Math.max(0, gross - deductions);

        document.getElementById('summary_gross').textContent = '$' + gross.toFixed(2);
        document.getElementById('summary_deductions').textContent = '$' + deductions.toFixed(2);
        document.getElementById('summary_net').textContent = '$' + net.toFixed(2);
    }

    document.querySelectorAll('.calc-input').forEach(input => {
        input.addEventListener('input', recalc);
    });
});
</script>
@endsection
