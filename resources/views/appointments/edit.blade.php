@extends('layouts.app')

@section('title', 'Edit Appointment')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-calendar-pen text-danger me-2"></i> Edit Appointment</h2>
            <a href="{{ route('appointments.index') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Appointments
            </a>
        </div>
    </div>

    @php
        $existingBill = $existingBill ?? ($appointment->card_fee_bill ?? $appointment->bills()->latest()->first());
        $billPaid     = $existingBill ? (float)$existingBill->paid_amount : 0;
        $billDiscount = $existingBill ? (float)$existingBill->discount    : 0;
        $billDiscountAcc = $existingBill ? $existingBill->discount_account_id : null;
        $billTotal    = $existingBill ? (float)$existingBill->total        : 0;
        $billStatus   = $existingBill ? $existingBill->payment_status : null;
        $hasApprovedDiscount = $hasApprovedDiscount ?? ($existingBill ? \App\Models\DiscountRequest::where('bill_id', $existingBill->id)->where('status', 'approved')->exists() : false);
        $pendingDiscountRequest = $pendingDiscountRequest ?? ($existingBill ? \App\Models\DiscountRequest::where('bill_id', $existingBill->id)->where('status', 'pending')->latest('id')->first() : null);
        $isPendingApproval = $hasPendingDiscount ?? (!$hasApprovedDiscount && $existingBill && ($billStatus === 'pending_approval' || $pendingDiscountRequest !== null));
        $isProtectedBill = $isProtectedAppointmentBill ?? ($existingBill && $existingBill->isProtectedAppointmentDiscountBill());
        $displayedDiscount = $isPendingApproval && $pendingDiscountRequest ? (float)$pendingDiscountRequest->discount_amount : $billDiscount;
        $displayedDiscountAcc = $isPendingApproval && $pendingDiscountRequest ? $pendingDiscountRequest->discount_account_id : $billDiscountAcc;
        $isThreeFieldLocked = $isProtectedBill || $hasApprovedDiscount;
        $isPaymentLifecycleLocked = $isPendingApproval || ($existingBill && ($billPaid > 0 || in_array($billStatus, ['pending_approval', 'rejected', 'cancelled'], true)));
        $displayedAccountId = $existingBill?->account_id ?? $appointment->account_id;
        $maxCollectibleOnEdit = $existingBill ? (float) $existingBill->patient_balance : null;
    @endphp

    @if($hasApprovedDiscount)
    <div class="alert alert-info border-info d-flex align-items-center mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-lock fa-2x me-3 text-info"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Approved Discount — Protected Fields Locked</h5>
            <p class="mb-0">
                Patient Name, Card Fee, and Discount are locked for this Appointment Bill.
                @if($isPaymentLifecycleLocked)
                    Payment receipts are governed by the Bill Payment History Ledger.
                @else
                    Initial payment collection remains available until the first payment is recorded.
                @endif
                Other permitted appointment fields and Discount Account remain editable.
            </p>
        </div>
    </div>
    @elseif($isPendingApproval)
    <div class="alert alert-warning border-warning d-flex align-items-center mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-warning"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Discount Authorization Approval Pending</h5>
            <p class="mb-0">A consultation fee discount request is pending authorization approval. Patient Name, Card Fee, and Discount remain locked, and payment collection is paused until review. Other permitted appointment details and Discount Account remain editable.</p>
        </div>
    </div>
    @elseif($isProtectedBill)
    <div class="alert alert-secondary border-secondary d-flex align-items-center mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-shield-halved fa-2x me-3 text-secondary"></i>
        <div>
            <h5 class="alert-heading fw-bold mb-1">Protected Appointment Bill Policy Active</h5>
            <p class="mb-0">Patient Name, Card Fee, and Discount are permanently locked for this Appointment Bill. Other permitted appointment fields remain editable.</p>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('appointments.update', $appointment) }}" method="POST" id="editAppointmentForm">
                @csrf @method('PUT')
                <div class="row g-4">

                    {{-- Doctor --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Doctor / Staff Member <span class="text-danger">*</span></label>
                        <select name="staff_id" id="staffSelect" class="form-select @error('staff_id') is-invalid @enderror" required>
                            <option value="">Select Doctor...</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}"
                                    data-dept="{{ $doc->department_id }}"
                                    {{ old('staff_id', $appointment->staff_id) == $doc->id ? 'selected' : '' }}>
                                    {{ $doc->first_name }} {{ $doc->last_name }}
                                    @if($doc->specialization) &mdash; {{ $doc->specialization }} @endif
                                </option>
                            @endforeach
                        </select>
                        @error('staff_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Department --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                        <select id="departmentSelect" class="form-select @error('department_id') is-invalid @enderror" disabled>
                            <option value="">Select Department...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $appointment->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="department_id" id="hiddenDepartmentInput" value="{{ old('department_id', $appointment->department_id) }}">
                        <small class="text-muted"><i class="fa-solid fa-lock me-1"></i>Department is locked for this appointment.</small>
                        @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Patient --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">
                            Patient <span class="text-danger">*</span>
                            @if($isThreeFieldLocked)
                                <span class="badge bg-secondary ms-1" style="font-size:0.7rem;">Locked (Protected Policy)</span>
                            @endif
                        </label>
                        @if($isThreeFieldLocked)
                            <input type="hidden" name="patient_id" value="{{ $appointment->patient_id }}">
                        @endif
                        <select name="patient_id" class="form-select @error('patient_id') is-invalid @enderror {{ $isThreeFieldLocked ? 'bg-light' : '' }}" {{ $isThreeFieldLocked ? 'disabled' : 'required' }}>
                            <option value="">Select Patient...</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ ($isThreeFieldLocked ? $appointment->patient_id : old('patient_id', $appointment->patient_id)) == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} &mdash; PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="pending"     {{ old('status', $appointment->status) == 'pending'     ? 'selected' : '' }}>⏳ Pending</option>
                            <option value="confirmed"   {{ old('status', $appointment->status) == 'confirmed'   ? 'selected' : '' }}>✅ Confirmed</option>
                            <option value="in_progress" {{ old('status', $appointment->status) == 'in_progress' ? 'selected' : '' }}>⚡ In Progress</option>
                            <option value="completed"   {{ old('status', $appointment->status) == 'completed'   ? 'selected' : '' }}>🏁 Completed</option>
                            <option value="cancelled"   {{ old('status', $appointment->status) == 'cancelled'   ? 'selected' : '' }}>❌ Cancelled</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Date --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" class="form-control @error('appointment_date') is-invalid @enderror" value="{{ old('appointment_date', $appointment->appointment_date) }}" required>
                        @error('appointment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Token Card No. --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Token Card No.</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-hashtag"></i></span>
                            <input type="number" name="token_card_no" class="form-control @error('token_card_no') is-invalid @enderror" value="{{ old('token_card_no', $appointment->token_card_no) }}" min="1" placeholder="Optional for historical">
                        </div>
                        @error('token_card_no')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    {{-- Time Slot (Optional) --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Time Slot <span class="text-muted fw-normal small">(Optional)</span></label>
                        <input type="time" name="time_slot" class="form-control" value="{{ old('time_slot', $appointment->time_slot) }}">
                    </div>

                    {{-- Card Fee --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Card / Fee ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-dollar-sign"></i></span>
                            <input type="number" step="0.01" name="card_fee" id="card_fee_input" class="form-control @error('card_fee') is-invalid @enderror {{ $isThreeFieldLocked ? 'bg-light' : '' }}" value="{{ $isThreeFieldLocked ? number_format((float)$appointment->card_fee, 2, '.', '') : old('card_fee', $appointment->card_fee) }}" min="0" placeholder="0.00" {{ $isThreeFieldLocked ? 'disabled' : '' }}>
                        </div>
                        <div class="form-text text-muted">{{ $isThreeFieldLocked ? 'Locked on protected Appointment Bill.' : 'Total consultation fee.' }}</div>
                        @error('card_fee')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Discount --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Discount ($) <span class="text-muted fw-normal small">(Optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-tag"></i></span>
                            <input type="number" step="0.01" name="discount" id="discount_input" class="form-control @error('discount') is-invalid @enderror {{ $isThreeFieldLocked ? 'bg-light' : '' }}" value="{{ $isThreeFieldLocked ? number_format((float)$displayedDiscount, 2, '.', '') : old('discount', $displayedDiscount) }}" min="0" placeholder="0.00" {{ $isThreeFieldLocked ? 'disabled' : '' }}>
                        </div>
                        <div class="form-text text-muted">{{ $isThreeFieldLocked ? 'Locked on protected Appointment Bill.' : 'Subject to authorization limits.' }}</div>
                        @error('discount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Amount Paid Now --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Amount Paid Now ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <input type="number" step="0.01" name="paid_amount" id="paid_amount_input"
                                   class="form-control @error('paid_amount') is-invalid @enderror {{ $isPaymentLifecycleLocked ? 'bg-light' : '' }}"
                                   value="{{ $isPaymentLifecycleLocked ? number_format((float)$billPaid, 2, '.', '') : old('paid_amount', $billPaid) }}" min="0" placeholder="0.00" {{ $isPaymentLifecycleLocked ? 'disabled' : '' }}>
                        </div>
                        @if($existingBill)
                            <div class="form-text">
                                @if($billStatus === 'paid')
                                    <span class="badge bg-success">Fully Paid</span>
                                @elseif($billStatus === 'partial')
                                    @if($existingBill->is_insured)
                                        <span class="badge bg-warning text-dark">Partial — Patient Remaining: ${{ number_format($existingBill->patient_balance, 2) }} | Insurer Remaining: ${{ number_format($existingBill->insurer_balance, 2) }}</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Partial — ${{ number_format($billTotal - $billPaid, 2) }} remaining</span>
                                    @endif
                                @elseif($billStatus === 'pending_approval')
                                    <span class="badge bg-warning text-dark">Pending Authorization Approval</span>
                                @elseif($billStatus === 'rejected')
                                    <span class="badge bg-secondary">Rejected</span>
                                @else
                                    @if($existingBill->is_insured)
                                        <span class="badge bg-danger">Unpaid — Patient Due: ${{ number_format($existingBill->patient_balance, 2) }} | Insurer Due: ${{ number_format($existingBill->insurer_balance, 2) }}</span>
                                    @else
                                        <span class="badge bg-danger">Unpaid — ${{ number_format($billTotal, 2) }} outstanding</span>
                                    @endif
                                @endif
                                @if($isPaymentLifecycleLocked)
                                    <span class="ms-1 text-muted small">(managed via Bill Ledger)</span>
                                @endif
                            </div>
                        @else
                            <div class="form-text text-muted">0 = Unpaid. Full fee = Paid.</div>
                        @endif
                        @error('paid_amount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Discount Expense Account --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Discount Account</label>
                        <select name="discount_account_id" id="discount_account_select" class="form-select">
                            <option value="">Default Discount Account</option>
                            @foreach($discountAccounts ?? [] as $acc)
                                <option value="{{ $acc->id }}" {{ old('discount_account_id', $displayedDiscountAcc) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} ({{ $acc->code ?? $acc->account_code ?? 'Acc' }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted">GL account for discount.</div>
                        @error('discount_account_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Payment Method --}}
                    <div class="col-md-4" id="payment_method_wrap" style="display:none">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select name="payment_method" id="payment_method_select" class="form-select @error('payment_method') is-invalid @enderror {{ $isPaymentLifecycleLocked ? 'bg-light' : '' }}" {{ $isPaymentLifecycleLocked ? 'disabled' : '' }}>
                            <option value="cash"          {{ old('payment_method', $existingBill->payment_method ?? 'cash') === 'cash'          ? 'selected' : '' }}>Cash</option>
                            <option value="card"          {{ old('payment_method', $existingBill->payment_method ?? '') === 'card'          ? 'selected' : '' }}>Card</option>
                            <option value="bank_transfer" {{ old('payment_method', $existingBill->payment_method ?? '') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="insurance"     {{ old('payment_method', $existingBill->payment_method ?? '') === 'insurance'     ? 'selected' : '' }}>Insurance</option>
                        </select>
                        @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Destination Account --}}
                    <div class="col-md-5">
                        <label class="form-label fw-bold" id="account_label">Destination Financial Account <span class="text-muted fw-normal small">(Optional)</span></label>
                        <select name="account_id" id="account_select" class="form-select {{ $isPaymentLifecycleLocked ? 'bg-light' : '' }}" {{ $isPaymentLifecycleLocked ? 'disabled' : '' }}>
                            <option value="">No Account / Record Later</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id', $displayedAccountId) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} &mdash; Balance: ${{ number_format($acc->balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="account_help_text">{{ $isPaymentLifecycleLocked ? 'Managed via Bill Payment History Ledger.' : 'Optional. Required if Amount Paid Now is greater than 0.' }}</div>
                        @error('account_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Optional Receipt Voucher (RV #) for Initial Payment --}}
                    <div class="col-md-3" id="rv_number_wrap" style="{{ $isPaymentLifecycleLocked ? 'display:none' : '' }}">
                        <label class="form-label fw-bold">Receipt / RV # <span class="text-muted fw-normal small">(Optional)</span></label>
                        <input type="text" name="rv_number" id="rv_number_input"
                               class="form-control @error('rv_number') is-invalid @enderror"
                               value="{{ old('rv_number') }}"
                               placeholder="Auto if blank"
                               {{ $isPaymentLifecycleLocked ? 'disabled' : '' }}>
                        @error('rv_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Notes --}}
                    <div class="col-12">
                        <label class="form-label fw-bold">Notes / Symptoms</label>
                        <textarea name="notes" class="form-control" rows="4" placeholder="Briefly describe the symptoms or reason for visit...">{{ old('notes', $appointment->notes) }}</textarea>
                    </div>
                </div>

                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('appointments.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                        <i class="fa-solid fa-save me-1"></i> Update Appointment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('staffSelect').addEventListener('change', function () {
    const opt    = this.options[this.selectedIndex];
    const deptId = opt.getAttribute('data-dept');
    const deptSel = document.getElementById('departmentSelect');
    const hiddenDept = document.getElementById('hiddenDepartmentInput');
    if (deptId) {
        for (let i = 0; i < deptSel.options.length; i++) {
            if (deptSel.options[i].value == deptId) {
                deptSel.selectedIndex = i;
                break;
            }
        }
        if (hiddenDept) hiddenDept.value = deptId;
    }
});

// Flexible payment UI (skipped when payment lifecycle controls are locked)
$(document).ready(function() {
    const isPaymentLifecycleLocked = {{ $isPaymentLifecycleLocked ? 'true' : 'false' }};
    const billMaxPayable = {{ $maxCollectibleOnEdit !== null ? number_format($maxCollectibleOnEdit, 2, '.', '') : 'null' }};
    if (isPaymentLifecycleLocked) {
        return;
    }

    function updatePaymentUI() {
        const fee  = parseFloat($('#card_fee_input').val())    || 0;
        const disc = parseFloat($('#discount_input').val())    || 0;
        const net  = billMaxPayable !== null ? billMaxPayable : Math.max(0, fee - disc);
        let paid = parseFloat($('#paid_amount_input').val()) || 0;
        const $methodWrap = $('#payment_method_wrap');
        const $rvWrap     = $('#rv_number_wrap');
        const $acctLabel  = $('#account_label');
        const $acctHelp   = $('#account_help_text');

        if (paid > net) {
            $('#paid_amount_input').val(net.toFixed(2));
            paid = net;
        }
        $methodWrap.toggle(paid > 0);
        if ($rvWrap.length) {
            $rvWrap.toggle(paid > 0);
        }

        if (paid > 0) {
            $acctLabel.html('Destination Financial Account <span class="text-danger">*</span>');
            $acctHelp.removeClass('text-muted').addClass('text-warning fw-bold')
                     .text('Required since Amount Paid Now is greater than 0.');
        } else {
            $acctLabel.html('Destination Financial Account <span class="text-muted fw-normal small">(Optional)</span>');
            $acctHelp.removeClass('text-warning fw-bold').addClass('text-muted')
                     .text('Optional. Required if Amount Paid Now is greater than 0.');
        }
    }

    $('#card_fee_input, #discount_input, #paid_amount_input').on('input change', updatePaymentUI);
    updatePaymentUI();

    $('form').on('submit', function(e) {
        const paid = parseFloat($('#paid_amount_input').val()) || 0;
        const fee  = parseFloat($('#card_fee_input').val())    || 0;
        const disc = parseFloat($('#discount_input').val())    || 0;
        const net  = billMaxPayable !== null ? billMaxPayable : Math.max(0, fee - disc);
        const acct = $('#account_select').val();
        if (paid > 0 && !acct) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Account Required',
                text: 'Please select a Destination Financial Account because a payment amount has been entered.',
                confirmButtonColor: '#d32f2f' });
            return false;
        }
        if (paid > net) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Invalid Amount',
                text: 'Amount Paid Now cannot exceed the collectible patient balance ($' + net.toFixed(2) + ').',
                confirmButtonColor: '#d32f2f' });
            return false;
        }
    });
});
</script>
@endpush
@endsection
