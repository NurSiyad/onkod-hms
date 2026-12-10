@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Bill #{{ $bill->bill_number }}</h2>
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

    @php
        $isProtectedApptBill = !empty($isProtectedAppointmentDiscountBill);
        $isPendingDiscount = !empty($hasPendingDiscount);
        $isPatientLocked = $isProtectedApptBill;
        $isDiscountLocked = $isProtectedApptBill;
        $lockedCardFeeVal = $isProtectedApptBill ? (float)($lockedCardFeeAmount ?? 0) : 0.0;
        $displayedDiscountVal = ($isProtectedApptBill && $isPendingDiscount && !empty($pendingDiscountRequest))
            ? (float)$pendingDiscountRequest->discount_amount
            : (float)$bill->discount;
    @endphp

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('bills.update', $bill) }}" method="POST" id="billForm"
                  data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}"
                  data-has-approved-discount="{{ !empty($hasApprovedDiscount) ? '1' : '0' }}"
                  data-discount-locked="{{ $isDiscountLocked ? '1' : '0' }}"
                  data-protected-appt-bill="{{ $isProtectedApptBill ? '1' : '0' }}"
                  data-locked-card-fee="{{ number_format($lockedCardFeeVal, 2, '.', '') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="confirm_discount_approval" id="bill_confirm_discount_approval" value="0">
                <div class="row g-4">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Serial Number</label>
                        <input type="text" name="serial_number" id="serial_number"
                               class="form-control @error('serial_number') is-invalid @enderror"
                               value="{{ old('serial_number', $bill->serial_number) }}"
                               placeholder="e.g. 1001 or BIL-2026-001">
                        @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">
                            Patient <span class="text-danger">*</span>
                            @if($isPatientLocked)
                                <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">
                                    {{ !empty($hasApprovedDiscount) ? 'Locked (Approved Discount)' : 'Locked (Appointment Bill)' }}
                                </span>
                            @endif
                        </label>
                        @if($isPatientLocked)
                            <input type="hidden" name="patient_id" value="{{ $bill->patient_id }}">
                        @endif
                        <select name="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror {{ $isPatientLocked ? 'bg-light text-muted' : '' }}" {{ $isPatientLocked ? 'disabled' : 'required' }}>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ ($isPatientLocked ? $bill->patient_id : old('patient_id', $bill->patient_id)) == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Linked Appointment <span class="text-muted">(Optional)</span></label>
                        <select name="appointment_id" id="appointment_id" class="form-select select2">
                            <option value="">None</option>
                            {{-- D1 Fix: Pre-seed only the bill's own linked appointment; all other options
                                 are loaded client-side via AJAX (bills.patient_appointments) on patient select.
                                 No cross-patient appointment data is rendered in the HTML. --}}
                            @if($linkedAppointment)
                                <option value="{{ $linkedAppointment->id }}"
                                        data-patient-id="{{ $linkedAppointment->patient_id }}"
                                        {{ old('appointment_id', $bill->appointment_id) == $linkedAppointment->id ? 'selected' : '' }}>
                                    APT-{{ $linkedAppointment->id }} — {{ \Carbon\Carbon::parse($linkedAppointment->appointment_date)->format('M d, Y') }} ({{ ucfirst($linkedAppointment->status) }})
                                </option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Linked Admission <span class="text-muted">(Optional)</span></label>
                        <select name="admission_id" class="form-select select2">
                            <option value="">None</option>
                            @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id', $bill->admission_id) == $adm->id ? 'selected' : '' }}>
                                    {{ $adm->admission_number }} — {{ $adm->patient->first_name }} {{ $adm->patient->last_name }} (Admitted: {{ \Carbon\Carbon::parse($adm->admitted_at ?? $adm->admission_date)->format('M d, Y') }})
                                </option>
                            @endforeach
                        </select>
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
                                        <select name="patient_insurance_id" id="patient_insurance_id" class="form-select @error('patient_insurance_id') is-invalid @enderror">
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
                                                            {{ old('patient_insurance_id', $bill->patient_insurance_id) == $pi->id ? 'selected' : '' }}>
                                                        {{ $pi->provider ? $pi->provider->name : 'Insurance' }} — {{ $pi->plan ? $pi->plan->plan_name : 'Policy' }} (Card/Policy: {{ $pi->policy_number }})
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                        @error('patient_insurance_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <small class="text-muted d-block mt-1">
                                            @if($bill->is_insured)
                                                <span class="text-primary fw-semibold"><i class="fa-solid fa-circle-check text-success me-1"></i> Currently Insured</span> (Insurer Share: ${{ number_format($bill->insurer_share, 2) }} | Patient Copay: ${{ number_format($bill->patient_copay, 2) }})
                                            @else
                                                This bill is currently recorded as Self-Pay (Uninsured).
                                            @endif
                                        </small>
                                    </div>
                                    <div class="col-md-6">
                                        @if($bill->is_insured)
                                            <div class="p-3 bg-white border border-primary border-opacity-25 rounded-3 shadow-sm">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="small fw-semibold text-muted">Patient Copay (Allocated Share):</span>
                                                    <span class="fw-bold text-dark fs-6">${{ number_format($bill->patient_copay, 2) }}</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="small fw-semibold text-muted">Patient Paid / Remaining:</span>
                                                    <span class="fw-bold {{ $bill->patient_balance > 0 ? 'text-danger' : 'text-success' }}">
                                                        ${{ number_format($bill->paid_amount, 2) }} paid / ${{ number_format($bill->patient_balance, 2) }} due
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="small fw-semibold text-muted">Insurer Share:</span>
                                                    <span class="fw-bold text-primary fs-6">${{ number_format($bill->insurer_share, 2) }}</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="small fw-semibold text-muted">Insurer Outstanding AR:</span>
                                                    <span class="fw-bold {{ $bill->insurer_balance > 0 ? 'text-primary' : 'text-success' }}">${{ number_format($bill->insurer_balance, 2) }}</span>
                                                </div>
                                            </div>
                                        @endif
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

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Charges / Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="{{ $lockedCardFeeVal > 0 ? number_format($lockedCardFeeVal, 2, '.', '') : '0' }}" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $bill->amount) }}" required oninput="calcTotal()">
                        @if($lockedCardFeeVal > 0)
                            <div class="form-text small text-muted">
                                <i class="fa-solid fa-lock me-1"></i>Includes locked Card Fee: <strong>${{ number_format($lockedCardFeeVal, 2) }}</strong>
                            </div>
                        @endif
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">
                            Discount ($)
                            @if($isDiscountLocked)
                                @if(!empty($hasApprovedDiscount))
                                    <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Locked (Approved Discount)</span>
                                @elseif($isPendingDiscount)
                                    <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">Locked (Pending Approval)</span>
                                @else
                                    <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Locked (Appointment Bill)</span>
                                @endif
                            @endif
                        </label>
                        <input type="number" step="0.01" name="discount" id="discount"
                               class="form-control @error('discount') is-invalid @enderror {{ $isDiscountLocked ? 'bg-light text-muted' : '' }}"
                               value="{{ $isDiscountLocked ? number_format($displayedDiscountVal, 2, '.', '') : old('discount', $bill->discount) }}"
                               @if($isDiscountLocked) readonly tabindex="-1" @else oninput="calcTotal()" @endif>
                        @error('discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @php
                        $savedDiscountAccId = $bill->discount_account_id ? (int)$bill->discount_account_id : null;
                        if (!$savedDiscountAccId && !empty($pendingDiscountRequest?->discount_account_id)) {
                            $savedDiscountAccId = (int)$pendingDiscountRequest->discount_account_id;
                        }
                        if ($bill->notes) {
                            $decodedNotes = json_decode($bill->notes, true);
                            if (is_array($decodedNotes) && !empty($decodedNotes['discount_account_id'])) {
                                $savedDiscountAccId = (int)$decodedNotes['discount_account_id'];
                            }
                        }
                    @endphp
                    <div class="col-md-3" id="discount_account_group" style="{{ $displayedDiscountVal > 0 ? '' : 'display: none;' }}">
                        <label class="form-label fw-bold" id="discount_account_label">Discount Expense Account <span class="text-danger">*</span></label>
                        <select name="discount_account_id" id="discount_account_id" class="form-select select2 @error('discount_account_id') is-invalid @enderror">
                            <option value="">Select Expense Account...</option>
                            @foreach($expenseAccounts as $eAcc)
                                <option value="{{ $eAcc->id }}" {{ old('discount_account_id', $savedDiscountAccId) == $eAcc->id ? 'selected' : '' }}>
                                    {{ $eAcc->name }} ({{ $eAcc->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('discount_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        @php
                            $subtotalVal = max($bill->amount - $bill->discount, 0);
                            $initialTaxPercent = $subtotalVal > 0 ? ($bill->tax / $subtotalVal) * 100 : 0;
                            $hasTax = $bill->tax > 0;
                        @endphp
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-label fw-bold mb-0">Tax (%)</label>
                            <div class="form-check form-switch p-0 m-0">
                                <input class="form-check-input" type="checkbox" id="tax_toggle" style="margin-left: 0;" {{ $hasTax ? 'checked' : '' }}>
                            </div>
                        </div>
                        <input type="number" step="0.01" name="tax_percent" id="tax_percent" class="form-control mt-1" value="{{ number_format($initialTaxPercent, 2) }}" min="0" {{ $hasTax ? '' : 'disabled' }} oninput="calcTotal()">
                        <input type="hidden" name="tax" id="tax" value="{{ $bill->tax }}">
                    </div>

                    <!-- Total Display -->
                    <div class="col-md-12">
                        <div class="alert alert-dark d-flex justify-content-between align-items-center py-2 px-4 mb-0">
                            <span class="fw-semibold fs-5">Total Payable:</span>
                            <span class="fw-bold fs-4 text-danger" id="totalDisplay">${{ number_format($bill->total, 2) }}</span>
                        </div>
                    </div>                    
                    
                    <!-- Item 14: Warning Alert when Recalculated Total < Paid Amount -->
                    <div class="col-md-12" id="paidAmountWarningAlert" style="display: none;">
                        <div class="alert alert-warning border border-warning d-flex align-items-center py-2 px-3 mb-0 shadow-sm rounded-2">
                            <i class="fa-solid fa-triangle-exclamation text-warning fs-4 me-3"></i>
                            <div>
                                <strong class="text-dark d-block">Warning: Total is less than amount already paid</strong>
                                <span class="text-muted small">
                                    The recalculated bill total (<strong id="warnProposedTotal" class="text-dark">$0.00</strong>) cannot be reduced below the amount already paid (<strong id="warnPaidAmount" class="text-dark">${{ number_format($bill->paid_amount, 2) }}</strong>). 
                                    Please increase charges or adjust/delete payments in the <a href="{{ route('bills.show', $bill) }}" target="_blank" class="alert-link text-decoration-underline">Payment History Ledger</a> first.
                                </span>
                            </div>
                        </div>
                    </div>                    
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted">Payment Status <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Read-Only</span></label>
                        <select name="payment_status" id="payment_status" class="form-select bg-light text-muted" style="pointer-events: none; opacity: 0.8;" disabled tabindex="-1">
                            <option value="unpaid" {{ in_array(old('payment_status', $bill->payment_status), ['unpaid', 'pending']) ? 'selected' : '' }}>Unpaid</option>
                            <option value="partial" {{ old('payment_status', $bill->payment_status) == 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="paid" {{ old('payment_status', $bill->payment_status) == 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                        <div class="form-text small text-muted">Managed via Payment History Ledger</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted">Paid Amount ($) <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Read-Only</span></label>
                        <input type="number" step="0.01" name="paid_amount" id="paid_amount" class="form-control bg-light text-muted" value="{{ old('paid_amount', $bill->paid_amount) }}" readonly style="pointer-events: none; opacity: 0.8;" tabindex="-1">
                        <div class="form-text small text-muted">Managed via Payment History Ledger</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted">Payment Method <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Read-Only</span></label>
                        <select name="payment_method" id="payment_method" class="form-select bg-light text-muted" style="pointer-events: none; opacity: 0.8;" disabled tabindex="-1">
                            <option value="">N/A</option>
                            <option value="cash" {{ old('payment_method', $bill->payment_method) == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ old('payment_method', $bill->payment_method) == 'card' ? 'selected' : '' }}>Card</option>
                            <option value="insurance" {{ old('payment_method', $bill->payment_method) == 'insurance' ? 'selected' : '' }}>Insurance</option>
                            <option value="bank_transfer" {{ old('payment_method', $bill->payment_method) == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        </select>
                        <div class="form-text small text-muted">Recorded via payment ledger</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted" id="accountLabel">Destination Account <span class="badge bg-secondary text-white ms-1" style="font-size:0.65rem;">Read-Only</span></label>
                        <select name="account_id" id="account_id" class="form-select bg-light text-muted" style="pointer-events: none; opacity: 0.8;" disabled tabindex="-1">
                            <option value="">None / Not Selected</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id', $bill->account_id) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text small text-muted">Assigned per payment transaction</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date', $bill->due_date ? $bill->due_date->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Notes</label>
                        @php
                            // Item 6: Prevent raw JSON from leaking into the notes textarea.
                            // The notes column may contain a JSON payload with keys:
                            //   raw_notes          — the human-readable note the user typed
                            //   discount_account_id — accounting metadata
                            //   items               — billing line-item metadata
                            // If the column holds valid JSON (any of the above forms), show only
                            // raw_notes (which may be null/empty). If the column holds plain text
                            // (legacy or manually entered), show it as-is. Never expose raw JSON.
                            $notesDisplay = $bill->notes;
                            $decodedNotes = json_decode($bill->notes, true);
                            if (is_array($decodedNotes)) {
                                // Valid JSON object — always use raw_notes key (may be null/empty string)
                                $notesDisplay = $decodedNotes['raw_notes'] ?? '';
                            }
                            // If json_decode returned null the column holds plain text; keep $notesDisplay as-is.
                        @endphp
                        <textarea name="notes" class="form-control" rows="3" placeholder="Any additional billing notes...">{{ old('notes', $notesDisplay) }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                        <i class="fa-solid fa-save me-1"></i> Update Bill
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
    
    // Item 14: Client-side detection when recalculated total < paid_amount
    const paidAmount = parseFloat({{ (float)$bill->paid_amount }}) || 0;
    const warningAlert = document.getElementById('paidAmountWarningAlert');
    const submitBtn = document.querySelector('#billForm button[type="submit"]');

    if (paidAmount > 0 && total < (paidAmount - 0.005)) {
        if (warningAlert) {
            document.getElementById('warnProposedTotal').textContent = '$' + total.toFixed(2);
            warningAlert.style.display = 'block';
        }
        document.getElementById('totalDisplay').classList.remove('text-danger');
        document.getElementById('totalDisplay').classList.add('text-warning');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.title = 'Bill total ($' + total.toFixed(2) + ') cannot be less than the amount already paid ($' + paidAmount.toFixed(2) + ').';
        }
    } else {
        if (warningAlert) {
            warningAlert.style.display = 'none';
        }
        document.getElementById('totalDisplay').classList.add('text-danger');
        document.getElementById('totalDisplay').classList.remove('text-warning');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.title = '';
        }
    }
    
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
}

// Item 14: Prevent form submission if total < paid_amount
document.getElementById('billForm').addEventListener('submit', function(e) {
    const amount   = parseFloat(document.getElementById('amount').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const subtotal = Math.max(amount - discount, 0);

    const taxToggle = document.getElementById('tax_toggle');
    const taxPercentInput = document.getElementById('tax_percent');
    let taxPct = 0;
    if (taxToggle && taxToggle.checked) {
        taxPct = parseFloat(taxPercentInput.value) || 0;
    }
    const taxAmt = subtotal * (taxPct / 100);
    const total = Math.round((subtotal + taxAmt) * 100) / 100;
    const paidAmount = parseFloat({{ (float)$bill->paid_amount }}) || 0;

    if (paidAmount > 0 && total < (paidAmount - 0.005)) {
        e.preventDefault();
        alert('Cannot update bill: The recalculated total ($' + total.toFixed(2) + ') cannot be less than the amount already paid ($' + paidAmount.toFixed(2) + '). Please adjust or delete payments in the Payment History Ledger first.');
        return false;
    }
});

function checkPaidAmount() {
    calcTotal();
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
        paidInput.value = total.toFixed(2);
        paidInput.disabled = false;
        paidInput.readOnly = true;
        paidInput.required = true;
        
        methodSelect.disabled = false;
        methodSelect.required = true;
        
        accountSelect.disabled = false;
        accountSelect.required = true;
        accountLabel.innerHTML = 'Destination Account <span class="text-danger">*</span>';
    } else if (status === 'partial') {
        paidInput.disabled = false;
        paidInput.readOnly = false;
        paidInput.required = true;
        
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
    const currentBillId = {{ $bill->id }};

    // Handle AJAX fetch for billable services
    function loadAppointmentServices(isInit = false) {
        const patientId = $('select[name="patient_id"]').val();
        const appointmentId = $('select[name="appointment_id"]').val();

        if (!patientId && !appointmentId) {
            $('#billable_services_section').addClass('d-none');
            $('#billable_services_body').empty();
            $('#service_hidden_inputs').empty();
            loadedServices = [];
            return;
        }

        const reqData = {
            patient_id: patientId,
            bill_id: currentBillId
        };
        if (appointmentId) {
            reqData.appointment_id = appointmentId;
        } else {
            reqData.scope = 'all';
        }

        $.ajax({
            url: "{{ route('bills.appointment_services') }}",
            type: 'GET',
            data: reqData,
            success: function(response) {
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
                                const isProtectedApptBill = $('#billForm').attr('data-protected-appt-bill') === '1';
                                const lockedCardFee = parseFloat($('#billForm').attr('data-locked-card-fee') || '0') || 0;
                                const billAptId = {{ $bill->appointment_id ? (int)$bill->appointment_id : 'null' }};
                                const isProtectedConsult = isProtectedApptBill && lockedCardFee > 0 && svc.type === 'consultation' && (!billAptId || svc.appointment_id == billAptId);
                                const isChecked = (isProtectedConsult || (svc.default_checked && svc.status_note && svc.status_note.includes('Included in this Bill'))) ? 'checked' : '';
                                const isLockedRow = isProtectedConsult || svc.is_paid || svc.is_billed;
                                const statusBadge = isProtectedConsult ? 'bg-secondary' : (svc.is_paid ? 'bg-success' : (svc.is_billed ? 'bg-secondary' : 'bg-warning text-dark'));
                                const rowClass = isLockedRow ? 'table-light opacity-75' : '';

                                sectionsHtml += `
                                            <tr class="${rowClass}">
                                                <td class="text-center">
                                                    <input type="checkbox" class="form-check-input service-checkbox" data-index="${index}" data-cost="${svc.cost}" ${isChecked} ${isLockedRow ? 'disabled' : ''}>
                                                </td>
                                                <td class="fw-semibold text-dark">
                                                    ${svc.name}
                                                    ${svc.appointment_id ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><i class="fa-regular fa-calendar-check me-1"></i>' + (svc.appointment_label || ('APT-' + svc.appointment_id)) + '</span>' : '<span class="badge bg-light text-muted border ms-2">Direct / Walk-in</span>'}
                                                    ${isProtectedConsult ? '<span class="badge bg-secondary ms-1">Card Fee Locked</span>' : ''}
                                                </td>
                                                <td><span class="badge ${statusBadge}">${isProtectedConsult ? 'Card Fee Locked' : (svc.status_note || 'Available')}</span></td>
                                                <td class="text-end pe-3" style="width: 140px;">
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text py-0 px-1 bg-light text-muted fw-semibold">$</span>
                                                        <input type="number" step="0.01" min="0"
                                                               class="form-control form-control-sm text-end fw-bold service-cost-input"
                                                               style="max-width: 90px;"
                                                               data-index="${index}"
                                                               value="${parseFloat(svc.cost || 0).toFixed(2)}"
                                                               ${isLockedRow ? 'disabled' : ''}>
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
                    // In edit mode: NEVER automatically recalculate amount on load or patient change.
                    // Only user's explicit interaction with checkboxes or amount field changes the amount.
                } else {
                    $('#billable_services_section').addClass('d-none');
                    $('#billable_services_body').empty();
                    $('#service_hidden_inputs').empty();
                    loadedServices = [];
                }
            },
            error: function() {
                $('#billable_services_section').addClass('d-none');
                $('#billable_services_body').empty();
            }
        });
    }

    // Recalculate when user edits an individual line item amount (edit mode)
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
        let selectedApptId = null;
        let selectedItems = [];
        let labReportCosts = {};

        $('.service-checkbox:checked').each(function() {
            const index = $(this).data('index');
            const svc = loadedServices[index];
            if (svc) {
                const costInput = $(`.service-cost-input[data-index="${index}"]`);
                let cost = costInput.length > 0 ? (parseFloat(costInput.val()) || 0) : (parseFloat(svc.cost) || 0);
                if (cost < 0) cost = 0;
                totalCharges += cost;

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

        // Only update if at least one checkbox is checked or explicitly toggled by user
        if ($('.service-checkbox:checked').length > 0) {
            $('#amount').val(totalCharges.toFixed(2));
            calcTotal();
        }
    }

    // Check all services toggle
    $(document).on('change', '#check_all_services', function() {
        const isChecked = $(this).is(':checked');
        $('.service-checkbox:not(:disabled)').prop('checked', isChecked);
        recalculateFromServices();
    });

    // Individual service checkbox toggle
    $(document).on('change', '.service-checkbox', function() {
        recalculateFromServices();
    });

    // D1 Fix: Load appointments for the selected patient via AJAX (no cross-patient data pre-rendered).
    let previousPatientAppointmentsReq = null;

    function filterAppointments(isLoad = false, preselectAptId = null) {
        const patientId = $('select[name="patient_id"]').val();
        const aptSelect = $('select[name="appointment_id"]');

        // Clear existing options (keep only the blank "None" placeholder).
        aptSelect.find('option:not([value=""])').remove();
        aptSelect.val('').trigger('change.select2');

        if (!patientId) {
            if (!isLoad) {
                loadAppointmentServices(false);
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

    // Listeners
    $('select[name="patient_id"]').on('change', function() {
        filterAppointments();
        loadAppointmentServices(false);
    });

    $('select[name="appointment_id"]').on('change', function() {
        @if(!$isPatientLocked)
        const selectedOption = $(this).find('option:selected');
        const aptPatientId = selectedOption.data('patient-id');
        if (aptPatientId) {
            const currentPatientId = $('select[name="patient_id"]').val();
            if (currentPatientId != aptPatientId) {
                $('select[name="patient_id"]').val(aptPatientId).trigger('change.select2');
            }
        }
        @endif
        loadAppointmentServices(false);
    });

    // Run filter and load on initial page load
    if ($('select[name="patient_id"]').val()) {
        const initialAptId = {{ $bill->appointment_id ? $bill->appointment_id : 'null' }};
        filterAppointments(true, initialAptId);
        loadAppointmentServices(true);
    }

    // Over-limit discount approval confirmation interceptor
    const billFormEl = document.getElementById('billForm');
    if (billFormEl) {
        billFormEl.addEventListener('submit', function (e) {
            if (e.defaultPrevented) {
                return;
            }
            if (billFormEl.getAttribute('data-discount-locked') === '1') {
                return;
            }
            const confirmInput = document.getElementById('bill_confirm_discount_approval');
            if (confirmInput && confirmInput.value === '1') {
                return;
            }

            const limitRaw = billFormEl.getAttribute('data-discount-limit');
            if (limitRaw === null || limitRaw === '' || limitRaw === 'null') {
                return;
            }

            const limitPct = parseFloat(limitRaw);
            if (isNaN(limitPct)) {
                return;
            }

            const amountEl = billFormEl.querySelector('[name="amount"]');
            const discountEl = billFormEl.querySelector('[name="discount"]');
            const amountVal = parseFloat(amountEl ? amountEl.value : 0) || 0;
            const discountVal = parseFloat(discountEl ? discountEl.value : 0) || 0;
            const discountPct = amountVal > 0 && discountVal > 0
                ? Math.round(((discountVal / amountVal) * 100) * 100) / 100
                : 0;

            if (discountVal > 0 && discountPct > limitPct) {
                e.preventDefault();
                const msgText = `Your requested discount of ${discountPct.toFixed(2)}% exceeds your approval limit (${limitPct.toFixed(2)}%). Submitting will send this discount for supervisor approval.`;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Discount Requires Approval',
                        text: msgText,
                        showCancelButton: true,
                        confirmButtonText: 'Submit for Approval',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#d97706',
                        cancelButtonColor: '#6c757d',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            if (confirmInput) {
                                confirmInput.value = '1';
                            }
                            billFormEl.submit();
                        }
                    });
                } else if (window.confirm(msgText)) {
                    if (confirmInput) {
                        confirmInput.value = '1';
                    }
                    billFormEl.submit();
                }
            }
        });
    }
});
</script>
@endpush
@endsection
