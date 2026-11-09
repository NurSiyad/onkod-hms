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

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('appointments.update', $appointment) }}" method="POST">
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
                        <label class="form-label fw-bold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select @error('patient_id') is-invalid @enderror" required>
                            <option value="">Select Patient...</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id', $appointment->patient_id) == $patient->id ? 'selected' : '' }}>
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
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Card / Consultation Fee ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-dollar-sign"></i></span>
                            <input type="number" step="0.01" name="card_fee" id="card_fee_input" class="form-control @error('card_fee') is-invalid @enderror" value="{{ old('card_fee', $appointment->card_fee) }}" min="0" placeholder="0.00">
                        </div>
                        <div class="form-text text-muted">Total consultation invoice amount.</div>
                        @error('card_fee')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Amount Paid Now --}}
                    @php
                        $existingBill = $appointment->bills()->latest()->first();
                        $billPaid     = $existingBill ? $existingBill->paid_amount : 0;
                        $billTotal    = $existingBill ? $existingBill->total        : 0;
                        $billStatus   = $existingBill ? $existingBill->payment_status : null;
                    @endphp
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Amount Paid Now ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <input type="number" step="0.01" name="paid_amount" id="paid_amount_input"
                                   class="form-control @error('paid_amount') is-invalid @enderror"
                                   value="{{ old('paid_amount', $billPaid) }}" min="0" placeholder="0.00">
                        </div>
                        @if($existingBill)
                            <div class="form-text">
                                @if($billStatus === 'paid')
                                    <span class="badge bg-success">Fully Paid</span>
                                @elseif($billStatus === 'partial')
                                    <span class="badge bg-warning text-dark">Partial — ${{ number_format($billTotal - $billPaid, 2) }} remaining</span>
                                @else
                                    <span class="badge bg-danger">Unpaid — ${{ number_format($billTotal, 2) }} outstanding</span>
                                @endif
                                <span class="ms-1 text-muted small">(from existing bill)</span>
                            </div>
                        @else
                            <div class="form-text text-muted">0 = Unpaid / Record Later. Full fee = Paid. Less = Partial.</div>
                        @endif
                        @error('paid_amount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Payment Method --}}
                    <div class="col-md-4" id="payment_method_wrap" style="display:none">
                        <label class="form-label fw-bold">Payment Method</label>
                        <select name="payment_method" id="payment_method_select" class="form-select @error('payment_method') is-invalid @enderror">
                            <option value="cash"          {{ old('payment_method', 'cash') === 'cash'          ? 'selected' : '' }}>Cash</option>
                            <option value="card"          {{ old('payment_method') === 'card'          ? 'selected' : '' }}>Card</option>
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="insurance"     {{ old('payment_method') === 'insurance'     ? 'selected' : '' }}>Insurance</option>
                        </select>
                        @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Destination Account --}}
                    <div class="col-md-8">
                        <label class="form-label fw-bold" id="account_label">Destination Financial Account <span class="text-muted fw-normal small">(Optional)</span></label>
                        <select name="account_id" id="account_select" class="form-select">
                            <option value="">No Account / Record Later</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id', $appointment->account_id) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} &mdash; Balance: ${{ number_format($acc->balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="account_help_text">Optional. Required if Amount Paid Now is greater than 0.</div>
                        @error('account_id')<div class="text-danger small">{{ $message }}</div>@enderror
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

// Flexible payment UI (same as create form)
$(document).ready(function() {
    function updatePaymentUI() {
        const fee  = parseFloat($('#card_fee_input').val())    || 0;
        const paid = parseFloat($('#paid_amount_input').val()) || 0;
        const $methodWrap = $('#payment_method_wrap');
        const $acctLabel  = $('#account_label');
        const $acctHelp   = $('#account_help_text');

        if (fee > 0 && paid > fee) {
            $('#paid_amount_input').val(fee.toFixed(2));
        }
        $methodWrap.toggle(fee > 0 && paid > 0);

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

    $('#card_fee_input, #paid_amount_input').on('input change', updatePaymentUI);
    updatePaymentUI();

    $('form').on('submit', function(e) {
        const paid = parseFloat($('#paid_amount_input').val()) || 0;
        const fee  = parseFloat($('#card_fee_input').val())    || 0;
        const acct = $('#account_select').val();
        if (paid > 0 && !acct) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Account Required',
                text: 'Please select a Destination Financial Account because a payment amount has been entered.',
                confirmButtonColor: '#d32f2f' });
            return false;
        }
        if (fee > 0 && paid > fee) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Invalid Amount',
                text: 'Amount Paid Now cannot exceed the Consultation Fee.',
                confirmButtonColor: '#d32f2f' });
            return false;
        }
    });
});
</script>
@endpush
@endsection
