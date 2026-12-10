@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Generate New Bill</h2>
        <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Billing
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('bills.store') }}" method="POST" id="billForm" data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}">
                @csrf
                <input type="hidden" name="redirect_to" id="bill_redirect_to" value="show">
                <input type="hidden" name="confirm_discount_approval" id="bill_confirm_discount_approval" value="0">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror" required>
                            <option value="">Select Patient...</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ (old('patient_id') ?? request('patient_id') ?? ($preselectedPatientId ?? '')) == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Linked Appointment <span class="text-muted">(Optional)</span></label>
                        <select name="appointment_id" id="appointment_id" class="form-select select2 @error('appointment_id') is-invalid @enderror">
                            <option value="" data-patient-id="">All Eligible Appointments & Direct Services (Patient-Wide)</option>
                            {{-- D1 Fix: Appointment options are loaded dynamically via AJAX (bills.patient_appointments)
                                 when a patient is selected. No cross-patient appointment data is pre-rendered in HTML. --}}
                        </select>
                        <small class="text-muted">Select an appointment to isolate services to that appointment, or leave blank to discover all eligible services across all appointments.</small>
                        @error('appointment_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <!-- Patient Insurance Card Selector (FIX 4) -->
                    <div class="col-md-12">
                        <div class="card border border-primary border-opacity-25 rounded-3 bg-light shadow-sm">
                            <div class="card-body p-3">
                                <div class="row align-items-center g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-shield-halved text-primary me-1"></i> Patient Insurance Card / Policy
                                        </label>
                                        <select name="patient_insurance_id" id="patient_insurance_id" class="form-select @error('patient_insurance_id') is-invalid @enderror" onchange="calculateInsuranceCoverage()">
                                            <option value="" data-patient-id="">Self-Pay (Uninsured)</option>
                                            @if(isset($patientInsurances))
                                                @foreach($patientInsurances as $pi)
                                                    <option value="{{ $pi->id }}"
                                                            data-patient-id="{{ $pi->patient_id }}"
                                                            data-provider="{{ $pi->provider ? $pi->provider->name : 'Insurance' }}"
                                                            data-plan="{{ $pi->plan ? $pi->plan->plan_name : 'Policy' }}"
                                                            data-coverage-type="{{ $pi->plan ? $pi->plan->coverage_type : 'partial' }}"
                                                            data-coverage-percent="{{ $pi->plan ? $pi->plan->default_coverage_percent : 80 }}"
                                                            data-copay-amount="{{ $pi->plan ? $pi->plan->default_copay_amount : 0 }}"
                                                            data-remaining-benefit="{{ $pi->remainingBenefit() }}"
                                                            {{ old('patient_insurance_id') == $pi->id ? 'selected' : '' }}>
                                                        {{ $pi->provider ? $pi->provider->name : 'Insurance' }} — {{ $pi->plan ? $pi->plan->plan_name : 'Policy' }} (Card/Policy: {{ $pi->policy_number }})
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                        @error('patient_insurance_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <small class="text-muted d-block mt-1" id="insurance_help_text">Select an active insurance card to automatically calculate insurer coverage and patient copay.</small>
                                    </div>
                                    <div class="col-md-6">
                                        <div id="insurance_breakdown_card" class="p-3 bg-white border border-primary border-opacity-25 rounded-3 shadow-sm d-none">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small fw-semibold text-muted">Coverage Agreement:</span>
                                                <span class="small fw-bold text-primary" id="disp_plan_name">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small fw-semibold text-muted">Insurer Share (Claim):</span>
                                                <span class="fw-bold text-success fs-6" id="disp_insurer_share">$0.00</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="small fw-semibold text-muted">Patient Copay:</span>
                                                <span class="fw-bold text-danger fs-6" id="disp_patient_copay">$0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billable Services Checklist (Organized by Department / Service Category) -->
                    <div class="col-12 d-none" id="billable_services_section">
                        <div class="card border-0 shadow-sm bg-light">
                            <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list-check text-danger me-2"></i> Billable Services for Appointment / Patient</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="checkbox" id="check_all_services" checked>
                                        <label class="form-check-label small fw-bold text-dark" for="check_all_services">Select All</label>
                                    </div>
                                    <span class="badge bg-secondary" id="billable_services_count">0 services available</span>
                                </div>
                            </div>
                            <div class="card-body p-3" id="billable_services_body">
                                <!-- Dynamic Department / Service Category Tables -->
                            </div>
                        </div>
                    </div>

                    <!-- Hidden inputs container for submitted service breakdown -->
                    <div id="service_hidden_inputs"></div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Serial Number <span class="text-muted small fw-normal">(Optional / Starting No.)</span></label>
                        <input type="text" name="serial_number" id="serial_number"
                               class="form-control @error('serial_number') is-invalid @enderror"
                               value="{{ old('serial_number', $nextSerial ?? '') }}"
                               placeholder="e.g. 1001 or BIL-2026-001">
                        @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Bill Date <span class="text-danger">*</span></label>
                        <input type="date" name="bill_date" id="bill_date"
                               class="form-control @error('bill_date') is-invalid @enderror"
                               value="{{ old('bill_date', date('Y-m-d')) }}" required>
                        @error('bill_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Charges / Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', 0) }}" required oninput="calcTotal()">
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Discount ($)</label>
                        <input type="number" step="0.01" name="discount" id="discount" class="form-control" value="{{ old('discount', 0) }}" oninput="calcTotal()">
                    </div>
                    <div class="col-md-3" id="discount_account_group" style="display: none;">
                        <label class="form-label fw-bold" id="discount_account_label">Discount Expense Account <span class="text-danger">*</span></label>
                        <select name="discount_account_id" id="discount_account_id" class="form-select select2 @error('discount_account_id') is-invalid @enderror">
                            <option value="">Select Expense Account...</option>
                            @foreach($expenseAccounts as $eAcc)
                                <option value="{{ $eAcc->id }}" {{ old('discount_account_id') == $eAcc->id ? 'selected' : '' }}>
                                    {{ $eAcc->name }} ({{ $eAcc->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('discount_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-label fw-bold mb-0">Tax (%)</label>
                            <div class="form-check form-switch p-0 m-0">
                                <input class="form-check-input" type="checkbox" id="tax_toggle" style="margin-left: 0;">
                            </div>
                        </div>
                        <input type="number" step="0.01" name="tax_percent" id="tax_percent" class="form-control mt-1" value="0.00" min="0" disabled oninput="calcTotal()">
                        <input type="hidden" name="tax" id="tax" value="0.00">
                    </div>

                    <!-- Total Display -->
                    <div class="col-md-12">
                        <div class="alert alert-dark d-flex justify-content-between align-items-center py-2 px-4 mb-0">
                            <span class="fw-semibold fs-5">Total Payable:</span>
                            <span class="fw-bold fs-4 text-danger" id="totalDisplay">$0.00</span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Payment Status <span class="text-danger">*</span></label>
                        <select name="payment_status" id="payment_status" class="form-select" required onchange="togglePaymentStatus()">
                            <option value="unpaid" {{ old('payment_status', 'unpaid') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="partial" {{ old('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="paid" {{ old('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Paid Amount ($)</label>
                        <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control" value="{{ old('paid_amount', 0) }}" oninput="checkPaidAmount()">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select name="payment_method" id="payment_method" class="form-select">
                            <option value="">N/A</option>
                            <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ old('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                            <option value="insurance" {{ old('payment_method') == 'insurance' ? 'selected' : '' }}>Insurance</option>
                            <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold" id="accountLabel">Destination Account</label>
                        <select name="account_id" id="account_id" class="form-select select2 @error('account_id') is-invalid @enderror">
                            <option value="">Select Account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Any additional billing notes...">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('bills.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-outline-dark px-4 shadow-sm"
                            onclick="document.getElementById('bill_redirect_to').value='show'">
                        <i class="fa-solid fa-file-invoice me-1"></i> Generate Bill
                    </button>
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm"
                            onclick="document.getElementById('bill_redirect_to').value='print'">
                        <i class="fa-solid fa-print me-1"></i> Generate &amp; Print Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calcTotal() {
    const amount   = parseFloat(document.getElementById('amount').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const subtotal = Math.max(amount - discount, 0);

    const taxToggle = document.getElementById('tax_toggle');
    const taxPercentInput = document.getElementById('tax_percent');
    const taxHidden = document.getElementById('tax');

    let taxPct = 0;
    if (taxToggle && taxToggle.checked) {
        taxPct = parseFloat(taxPercentInput.value) || 0;
    }
    const taxAmt = subtotal * (taxPct / 100);
    if (taxHidden) {
        taxHidden.value = taxAmt.toFixed(2);
    }

    const total    = subtotal + taxAmt;
    document.getElementById('totalDisplay').textContent = '$' + total.toFixed(2);
    
    // Toggle Discount Expense Account dropdown based on discount value
    const discountGroup = document.getElementById('discount_account_group');
    const discountAccountSelect = document.getElementById('discount_account_id');
    if (discountGroup) {
        if (discount > 0) {
            discountGroup.style.display = 'block';
            if (discountAccountSelect) discountAccountSelect.required = true;
        } else {
            discountGroup.style.display = 'none';
            if (discountAccountSelect) {
                discountAccountSelect.required = false;
                discountAccountSelect.value = '';
            }
        }
    }

    // Auto-update paid amount if status is Paid
    const status = document.getElementById('payment_status').value;
    if (status === 'paid' && !window.isBillInsured) {
        document.getElementById('paid_amount').value = total.toFixed(2);
    }

    // Update insurance coverage calculation
    calculateInsuranceCoverage();
}

window.isBillInsured = false;
window.currentPatientCopay = 0;

function calculateInsuranceCoverage() {
    const sel = document.getElementById('patient_insurance_id');
    const breakdown = document.getElementById('insurance_breakdown_card');
    if (!sel || !breakdown) return;

    const opt = sel.options[sel.selectedIndex];
    const policyId = opt ? opt.value : '';

    if (!policyId) {
        window.isBillInsured = false;
        window.currentPatientCopay = 0;
        breakdown.classList.add('d-none');
        const amount   = parseFloat(document.getElementById('amount').value) || 0;
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const taxToggle = document.getElementById('tax_toggle');
        const taxPercentInput = document.getElementById('tax_percent');
        let taxPct = (taxToggle && taxToggle.checked) ? (parseFloat(taxPercentInput.value) || 0) : 0;
        const grossTotal = Math.max(amount - discount, 0) * (1 + (taxPct / 100));
        if (document.getElementById('payment_status').value === 'paid') {
            document.getElementById('paid_amount').value = grossTotal.toFixed(2);
        }
        return;
    }

    const coverageType = opt.getAttribute('data-coverage-type') || 'partial';
    const coveragePercent = parseFloat(opt.getAttribute('data-coverage-percent')) || 80;
    const copayAmount = parseFloat(opt.getAttribute('data-copay-amount')) || 0;
    const remainingBenefit = parseFloat(opt.getAttribute('data-remaining-benefit')) || 999999999;
    const planName = opt.getAttribute('data-plan') || '';
    const providerName = opt.getAttribute('data-provider') || '';

    // Calculate current bill total
    const amount   = parseFloat(document.getElementById('amount').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const taxToggle = document.getElementById('tax_toggle');
    const taxPercentInput = document.getElementById('tax_percent');
    let taxPct = 0;
    if (taxToggle && taxToggle.checked) {
        taxPct = parseFloat(taxPercentInput.value) || 0;
    }
    const subtotal = Math.max(amount - discount, 0);
    const taxAmt = subtotal * (taxPct / 100);
    const grossTotal = subtotal + taxAmt;

    let insurerShare = 0;
    let patientCopay = grossTotal;

    if (coverageType === 'full') {
        insurerShare = grossTotal;
        patientCopay = 0;
    } else if (coverageType === 'zero') {
        insurerShare = 0;
        patientCopay = grossTotal;
    } else {
        // Partial coverage
        let calculated = grossTotal * (coveragePercent / 100);
        insurerShare = Math.max(0, calculated - copayAmount);
        patientCopay = Math.max(0, grossTotal - insurerShare);
    }

    if (insurerShare > remainingBenefit) {
        const excess = insurerShare - remainingBenefit;
        insurerShare = remainingBenefit;
        patientCopay += excess;
    }

    window.isBillInsured = true;
    window.currentPatientCopay = patientCopay;

    breakdown.classList.remove('d-none');
    document.getElementById('disp_plan_name').textContent = `${providerName} (${planName} - ${coveragePercent}%)`;
    document.getElementById('disp_insurer_share').textContent = '$' + insurerShare.toFixed(2);
    document.getElementById('disp_patient_copay').textContent = '$' + patientCopay.toFixed(2);

    // If payment status is 'paid', prefill paid_amount with patient copay
    const status = document.getElementById('payment_status').value;
    if (status === 'paid') {
        document.getElementById('paid_amount').value = patientCopay.toFixed(2);
    } else if (status === 'partial') {
        checkPaidAmount();
    }
}

function filterInsuranceCards() {
    const patientSelect = document.querySelector('select[name="patient_id"]');
    const insuranceSelect = document.getElementById('patient_insurance_id');
    if (!patientSelect || !insuranceSelect) return;

    const selectedPatientId = patientSelect.value;
    let hasAvailable = false;

    for (let i = 0; i < insuranceSelect.options.length; i++) {
        const opt = insuranceSelect.options[i];
        const cardPatientId = opt.getAttribute('data-patient-id');
        if (!opt.value) {
            opt.style.display = '';
        } else if (selectedPatientId && cardPatientId == selectedPatientId) {
            opt.style.display = '';
            hasAvailable = true;
        } else {
            opt.style.display = 'none';
        }
    }

    const currentOpt = insuranceSelect.options[insuranceSelect.selectedIndex];
    if (currentOpt && currentOpt.value && currentOpt.getAttribute('data-patient-id') != selectedPatientId) {
        insuranceSelect.value = '';
    }

    const helpText = document.getElementById('insurance_help_text');
    if (helpText) {
        if (selectedPatientId && hasAvailable) {
            helpText.textContent = "Eligible insurance policy found for this patient. Select to apply coverage.";
            helpText.className = "text-success small fw-semibold d-block mt-1";
        } else if (selectedPatientId) {
            helpText.textContent = "No active insurance policies registered for this patient (Self-Pay).";
            helpText.className = "text-muted small d-block mt-1";
        } else {
            helpText.textContent = "Select an active insurance card to automatically calculate insurer coverage and patient copay.";
            helpText.className = "text-muted small d-block mt-1";
        }
    }

    calculateInsuranceCoverage();
}

function checkPaidAmount() {
    const amount   = parseFloat(document.getElementById('amount').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    
    const taxToggle = document.getElementById('tax_toggle');
    const taxPercentInput = document.getElementById('tax_percent');
    let taxPct = 0;
    if (taxToggle && taxToggle.checked) {
        taxPct = parseFloat(taxPercentInput.value) || 0;
    }
    const subtotal = Math.max(amount - discount, 0);
    const taxAmt = subtotal * (taxPct / 100);
    const total    = subtotal + taxAmt;

    const paidInput = document.getElementById('paid_amount');
    let paidVal = parseFloat(paidInput.value) || 0;
    const cap = window.isBillInsured ? window.currentPatientCopay : total;

    if (paidVal > cap) {
        paidInput.value = cap.toFixed(2);
    }
}

function togglePaymentStatus() {
    const status = document.getElementById('payment_status').value;
    const paidInput = document.getElementById('paid_amount');
    const methodSelect = document.getElementById('payment_method');
    const accountSelect = document.getElementById('account_id');
    const accountLabel = document.getElementById('accountLabel');
    
    const amount   = parseFloat(document.getElementById('amount').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    
    const taxToggle = document.getElementById('tax_toggle');
    const taxPercentInput = document.getElementById('tax_percent');
    let taxPct = 0;
    if (taxToggle && taxToggle.checked) {
        taxPct = parseFloat(taxPercentInput.value) || 0;
    }
    const subtotal = Math.max(amount - discount, 0);
    const taxAmt = subtotal * (taxPct / 100);
    const total    = subtotal + taxAmt;
    const maxPayable = window.isBillInsured ? window.currentPatientCopay : total;

    if (status === 'pending') {
        paidInput.value = 0;
        paidInput.disabled = true;
        paidInput.readOnly = false;
        paidInput.required = false;
        
        methodSelect.value = '';
        methodSelect.disabled = true;
        methodSelect.required = false;
        
        accountSelect.value = '';
        accountSelect.disabled = true;
        accountSelect.required = false;
        accountLabel.innerHTML = 'Destination Account';
    } else if (status === 'paid') {
        paidInput.value = maxPayable.toFixed(2);
        paidInput.disabled = false;
        paidInput.readOnly = true;
        paidInput.required = maxPayable > 0;
        
        methodSelect.disabled = maxPayable <= 0;
        methodSelect.required = maxPayable > 0;
        
        accountSelect.disabled = maxPayable <= 0;
        accountSelect.required = maxPayable > 0;
        accountLabel.innerHTML = maxPayable > 0 ? 'Destination Account <span class="text-danger">*</span>' : 'Destination Account';
    } else if (status === 'partial') {
        paidInput.disabled = false;
        paidInput.readOnly = false;
        paidInput.required = maxPayable > 0;
        if (parseFloat(paidInput.value) === 0 || parseFloat(paidInput.value) >= maxPayable) {
            paidInput.value = (maxPayable / 2).toFixed(2);
        }
        
        methodSelect.disabled = false;
        methodSelect.required = true;
        
        accountSelect.disabled = false;
        accountSelect.required = true;
        accountLabel.innerHTML = 'Destination Account <span class="text-danger">*</span>';
    }
}

// Tax toggle listener
document.getElementById('tax_toggle').addEventListener('change', function() {
    const taxPercentInput = document.getElementById('tax_percent');
    if (this.checked) {
        taxPercentInput.disabled = false;
        taxPercentInput.value = '5.00';
    } else {
        taxPercentInput.disabled = true;
        taxPercentInput.value = '0.00';
    }
    calcTotal();
});

// Init
calcTotal();
togglePaymentStatus();
</script>

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    let loadedServices = [];
    let isManuallyModified = false;
    let currentAjaxReq = null;
    let requestSeq = 0;

    $('#amount').on('input', function() {
        isManuallyModified = true;
    });

    // D1 Fix: Load appointments for the selected patient via AJAX (no cross-patient data pre-rendered).
    // previousPatientAppointmentsReq tracks in-flight patient-appointments requests.
    let previousPatientAppointmentsReq = null;

    function filterAppointments(isLoad = false, preselectAptId = null) {
        const patientId = $('select[name="patient_id"]').val();
        const aptSelect = $('select[name="appointment_id"]');

        // Clear existing options (keep only the blank "No Appointment" placeholder).
        aptSelect.find('option:not([value=""])').remove();
        aptSelect.val('').trigger('change.select2');

        if (!patientId) {
            if (!isLoad) {
                loadAppointmentServices();
            }
            return;
        }

        if (previousPatientAppointmentsReq) {
            previousPatientAppointmentsReq.abort();
            previousPatientAppointmentsReq = null;
        }

        previousPatientAppointmentsReq = $.ajax({
            url: '{{ route("bills.patient_appointments") }}',
            data: { patient_id: patientId },
            success: function(appointments) {
                appointments.forEach(function(apt) {
                    const opt = $('<option>')
                        .val(apt.id)
                        .attr('data-patient-id', apt.patient_id)
                        .text(apt.label);
                    aptSelect.append(opt);
                });

                // Re-select pre-existing value if still valid for this patient.
                if (preselectAptId) {
                    aptSelect.val(preselectAptId).trigger('change.select2');
                } else if (!isLoad) {
                    aptSelect.trigger('change.select2');
                }
            },
            error: function(xhr) {
                if (xhr.statusText !== 'abort') {
                    console.warn('Could not load appointments for patient:', xhr);
                }
            },
            complete: function() {
                previousPatientAppointmentsReq = null;
            }
        });
    }

    // Handle AJAX fetch for billable services
    function loadAppointmentServices() {
        const patientId = $('select[name="patient_id"]').val();
        const appointmentId = $('select[name="appointment_id"]').val();

        if (!patientId && !appointmentId) {
            if (currentAjaxReq) {
                currentAjaxReq.abort();
                currentAjaxReq = null;
            }
            $('#billable_services_section').addClass('d-none');
            $('#billable_services_body').empty();
            $('#service_hidden_inputs').empty();
            loadedServices = [];
            return;
        }

        // Abort previous in-flight request to prevent race conditions
        if (currentAjaxReq) {
            currentAjaxReq.abort();
        }

        const seq = ++requestSeq;
        const reqData = {};
        if (patientId) reqData.patient_id = patientId;
        if (appointmentId) {
            reqData.appointment_id = appointmentId;
        } else {
            reqData.scope = 'all';
        }

        currentAjaxReq = $.ajax({
            url: "{{ route('bills.appointment_services') }}",
            type: 'GET',
            data: reqData,
            success: function(response) {
                if (seq !== requestSeq) return; // Discard stale response
                currentAjaxReq = null;

                if (response.success && response.services && response.services.length > 0) {
                    loadedServices = response.services;
                    $('#billable_services_section').removeClass('d-none');
                    $('#billable_services_count').text(loadedServices.length + ' service(s) found');

                    const categoryMeta = {
                        lab:          { title: 'Lab Tests', icon: 'fa-solid fa-flask text-success', badge: 'bg-success' },
                        radiology:    { title: 'Radiology', icon: 'fa-solid fa-x-ray text-info', badge: 'bg-info' },
                        consultation: { title: 'Consultation', icon: 'fa-solid fa-user-doctor text-primary', badge: 'bg-primary' },
                        anc_visit:    { title: 'Maternal & Child — ANC Visits', icon: 'fa-solid fa-person-pregnant text-danger', badge: 'bg-danger' },
                        delivery:     { title: 'Maternity — Deliveries', icon: 'fa-solid fa-baby text-warning', badge: 'bg-warning text-dark' },
                        operation:    { title: 'Operations / Procedures', icon: 'fa-solid fa-scissors text-danger', badge: 'bg-danger' },
                        ambulance:    { title: 'Ambulance Services', icon: 'fa-solid fa-truck-medical text-dark', badge: 'bg-dark' },
                        blood_bank:   { title: 'Blood Bank', icon: 'fa-solid fa-droplet text-danger', badge: 'bg-danger' },
                        emergency:    { title: 'Emergency Services', icon: 'fa-solid fa-truck-medical text-warning', badge: 'bg-warning text-dark' },
                        other:        { title: 'Other Services', icon: 'fa-solid fa-clipboard-list text-secondary', badge: 'bg-secondary' }
                    };

                    const orderedCatKeys = ['lab', 'radiology', 'consultation', 'anc_visit', 'delivery', 'operation', 'ambulance', 'blood_bank', 'emergency', 'other'];
                    const groups = {};
                    orderedCatKeys.forEach(k => { groups[k] = []; });

                    loadedServices.forEach((svc, index) => {
                        const cat = categoryMeta[svc.type] ? svc.type : 'other';
                        groups[cat].push({ svc: svc, index: index });
                    });

                    let sectionsHtml = '';
                    orderedCatKeys.forEach(catKey => {
                        const items = groups[catKey];
                        if (items && items.length > 0) {
                            const meta = categoryMeta[catKey];
                            sectionsHtml += `
                            <div class="card border mb-3 shadow-none bg-white">
                                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark small"><i class="${meta.icon} me-2"></i>${meta.title}</span>
                                    <span class="badge bg-white text-dark border">${items.length} item(s)</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light" style="font-size: 0.8rem;">
                                             <tr>
                                                 <th style="width: 40px;" class="text-center">#</th>
                                                 <th>Service / Test Name</th>
                                                 <th style="width: 140px;">Status</th>
                                                 <th class="text-end pe-3" style="width: 155px;">Amount ($)</th>
                                             </tr>
                                         </thead>
                                         <tbody>`;

                            items.forEach(item => {
                                const svc = item.svc;
                                const index = item.index;
                                const isChecked = svc.default_checked ? 'checked' : '';
                                const statusBadge = svc.is_paid ? 'bg-success' : (svc.is_billed ? 'bg-secondary' : 'bg-warning text-dark');
                                const rowClass = (svc.is_paid || svc.is_billed) ? 'table-light opacity-75' : '';

                                sectionsHtml += `
                                             <tr class="${rowClass}">
                                                 <td class="text-center">
                                                     <input type="checkbox" class="form-check-input service-checkbox" data-index="${index}" data-cost="${svc.cost}" ${isChecked} ${svc.is_paid || svc.is_billed ? 'disabled' : ''}>
                                                 </td>
                                                 <td class="fw-semibold text-dark">
                                                     ${svc.name}
                                                     ${svc.appointment_id ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><i class="fa-regular fa-calendar-check me-1"></i>' + (svc.appointment_label || ('APT-' + svc.appointment_id)) + '</span>' : '<span class="badge bg-light text-muted border ms-2">Direct / Walk-in</span>'}
                                                 </td>
                                                 <td><span class="badge ${statusBadge}">${svc.status_note || 'Available'}</span></td>
                                                 <td class="text-end pe-3" style="width: 140px;">
                                                     <div class="input-group input-group-sm justify-content-end">
                                                         <span class="input-group-text py-0 px-1 bg-light text-muted fw-semibold">$</span>
                                                         <input type="number" step="0.01" min="0" 
                                                                class="form-control form-control-sm text-end fw-bold service-cost-input" 
                                                                style="max-width: 90px;" 
                                                                data-index="${index}" 
                                                                value="${parseFloat(svc.cost || 0).toFixed(2)}" 
                                                                ${svc.is_paid || svc.is_billed ? 'disabled' : ''}>
                                                     </div>
                                                 </td>
                                             </tr>`;
                            });

                            sectionsHtml += `
                                         </tbody>
                                     </table>
                                 </div>
                             </div>`;
                        }
                    });

                    $('#billable_services_body').html(sectionsHtml);
                    $('#check_all_services').prop('checked', true);
                    recalculateFromServices();
                } else {
                    $('#billable_services_section').addClass('d-none');
                    $('#billable_services_body').empty();
                    $('#service_hidden_inputs').empty();
                    loadedServices = [];
                    if (!isManuallyModified) {
                        $('#amount').val('0.00');
                        calcTotal();
                    }
                }
            },
            error: function(xhr, status) {
                if (status === 'abort' || seq !== requestSeq) return;
                currentAjaxReq = null;
                $('#billable_services_section').addClass('d-none');
                $('#billable_services_body').empty();
                $('#service_hidden_inputs').empty();
                loadedServices = [];
            }
        });
    }

    // Recalculate when user edits an individual line item amount
    $(document).on('input change', '.service-cost-input', function() {
        const index = $(this).data('index');
        let newCost = parseFloat($(this).val()) || 0;
        if (newCost < 0) newCost = 0;
        if (loadedServices[index]) {
            loadedServices[index].cost = newCost;
        }
        recalculateFromServices();
    });

    function recalculateFromServices() {
        let totalCharges = 0;
        let hiddenInputs = '';
        let checkedCount = 0;
        let selectedItems = [];
        let labReportCosts = {};
        let selectedApptId = null;

        $('.service-checkbox:checked').each(function() {
            const index = $(this).data('index');
            const svc = loadedServices[index];
            if (svc) {
                const costInput = $(`.service-cost-input[data-index="${index}"]`);
                let cost = costInput.length > 0 ? (parseFloat(costInput.val()) || 0) : (parseFloat(svc.cost) || 0);
                if (cost < 0) cost = 0;
                totalCharges += cost;
                checkedCount++;

                selectedItems.push({
                    type: svc.type,
                    id: svc.id,
                    lab_test_id: svc.lab_test_id || null,
                    name: svc.name,
                    amount: cost,
                    appointment_id: svc.appointment_id || null
                });

                if (svc.type === 'consultation') {
                    selectedApptId = svc.id;
                } else if (svc.type === 'lab') {
                    const lrId = svc.lab_report_id || svc.id;
                    labReportCosts[lrId] = (labReportCosts[lrId] || 0) + cost;
                } else if (svc.type === 'radiology') {
                    hiddenInputs += `<input type="hidden" name="radiology_requests[${svc.id}][cost]" value="${cost.toFixed(2)}">`;
                }
            }
        });

        for (const [lrId, lrCost] of Object.entries(labReportCosts)) {
            hiddenInputs += `<input type="hidden" name="lab_reports[${lrId}][cost]" value="${lrCost.toFixed(2)}">`;
        }

        if (selectedItems.length > 0) {
            hiddenInputs += `<input type="hidden" name="items_json" value="${encodeURIComponent(JSON.stringify(selectedItems))}">`;
        }

        $('#service_hidden_inputs').html(hiddenInputs);

        // Update amount field
        $('#amount').val(totalCharges.toFixed(2));
        calcTotal();
    }

    // Check all services toggle
    $(document).on('change', '#check_all_services', function() {
        const isChecked = $(this).is(':checked');
        $('.service-checkbox:not(:disabled)').prop('checked', isChecked);
        recalculateFromServices();
    });

    // Individual service checkbox toggle
    $(document).on('change', '.service-checkbox', function() {
        const totalEligible = $('.service-checkbox:not(:disabled)').length;
        const totalChecked = $('.service-checkbox:not(:disabled):checked').length;
        $('#check_all_services').prop('checked', totalEligible > 0 && totalChecked === totalEligible);
        recalculateFromServices();
    });

    // Listeners
    $('select[name="patient_id"]').on('change', function() {
        filterAppointments();
        filterInsuranceCards();
        loadAppointmentServices();
    });

    $('select[name="appointment_id"]').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const aptPatientId = selectedOption.data('patient-id');
        if (aptPatientId) {
            const currentPatientId = $('select[name="patient_id"]').val();
            if (currentPatientId != aptPatientId) {
                $('select[name="patient_id"]').val(aptPatientId).trigger('change.select2');
                filterInsuranceCards();
            }
        }
        loadAppointmentServices();
    });

    // Run once on page load (e.g. if loaded with pre-filled inputs)
    // D1 Fix: Patient and appointment selectors are now fully AJAX-driven.
    // The controller pre-resolves ?appointment_id=X to its owning patient_id ($preselectedPatientId)
    // so the patient selector is pre-selected server-side. The JS then loads that patient's
    // eligible appointments via AJAX and preselects the appointment if one is in the URL.
    filterInsuranceCards();
    const initialPatientId = $('select[name="patient_id"]').val();
    const initialAptId = {{ request('appointment_id') ? (int)request('appointment_id') : 'null' }};

    if (initialPatientId) {
        // Patient already selected — load their eligible appointments and preselect initialAptId if present.
        filterAppointments(true, initialAptId);
        loadAppointmentServices();
    }

    // ── Phase 4: Over-Limit Discount Confirmation Interceptor ──────────────────
    (function() {
        const form = document.getElementById('billForm');
        if (!form) return;

        const limitAttr = form.getAttribute('data-discount-limit');
        const limitPct  = (limitAttr && limitAttr !== 'null') ? parseFloat(limitAttr) : null;

        // If user has no limit or is high-authority, skip interception entirely
        if (limitPct === null) return;

        let confirmed = false;

        form.addEventListener('submit', function(e) {
            if (confirmed) return; // already confirmed via modal

            const amount   = parseFloat(document.getElementById('amount')?.value) || 0;
            const discount = parseFloat(document.getElementById('discount')?.value) || 0;

            if (discount <= 0 || amount <= 0) return;

            const pct = (discount / amount) * 100;
            if (pct <= limitPct) return; // within limit — allow normal submission

            e.preventDefault();
            e.stopImmediatePropagation();

            Swal.fire({
                icon: 'warning',
                title: 'Discount Exceeds Your Authorization',
                html: `The entered discount of <strong>$${discount.toFixed(2)} (${pct.toFixed(1)}%)</strong> exceeds your authorized limit of <strong>${limitPct}%</strong>.<br><br>Submitting will place this bill in <em>Pending Manager Approval</em> status. No accounting entries or payments will be posted until a manager approves.`,
                showCancelButton: true,
                confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
                cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
                confirmButtonColor: '#1976d2',
                cancelButtonColor: '#6c757d',
                reverseButtons: false,
                allowOutsideClick: false,
            }).then(function(result) {
                if (result.isConfirmed) {
                    document.getElementById('bill_confirm_discount_approval').value = '1';
                    confirmed = true;
                    form.submit();
                }
                // else: user chose "Go Back" — form stays open and editable
            });
        }, true); // capture phase to intercept before other handlers
    })();
});
</script>
@endpush
@endsection
