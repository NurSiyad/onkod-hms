@extends('layouts.app')

@section('title', 'Book Appointment')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-calendar-plus text-danger me-2"></i> Book Appointment</h2>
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
            <form action="{{ route('appointments.store') }}" method="POST" id="appointmentForm" data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}">
                @csrf
                <input type="hidden" name="redirect_to" id="appt_redirect_to" value="index">
                <input type="hidden" name="confirm_discount_approval" id="appt_confirm_discount_approval" value="0">
                <div class="row g-4">

                    {{-- Doctor (listed first so AJAX can auto-fill department) --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Doctor / Staff Member <span class="text-danger">*</span></label>
                        <select name="staff_id" id="staffSelect" class="form-select select2 @error('staff_id') is-invalid @enderror" required>
                            <option value="">Select Doctor...</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}"
                                    data-dept="{{ $doc->department_id }}"
                                    {{ old('staff_id') == $doc->id ? 'selected' : '' }}>
                                    {{ $doc->first_name }} {{ $doc->last_name }}
                                    @if($doc->specialization) &mdash; {{ $doc->specialization }} @endif
                                </option>
                            @endforeach
                        </select>
                        @error('staff_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Department (auto-filled via JS from doctor's dept) --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                        <select name="department_id" id="departmentSelect" class="form-select select2 @error('department_id') is-invalid @enderror" required>
                            <option value="">Select Department...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i>Auto-filled when a doctor is selected.</small>
                        @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Patient --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror" required>
                            <option value="">Search Patient...</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} &mdash; PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Date --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" id="appointment_date_input" class="form-control @error('appointment_date') is-invalid @enderror" value="{{ old('appointment_date', date('Y-m-d')) }}" required>
                        @error('appointment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Token Card No. --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Token Card No. <span class="text-danger" id="token_required_star">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-hashtag"></i></span>
                            @if($tokenEnabled)
                                <input type="number" name="token_card_no" id="token_card_no_input" class="form-control @error('token_card_no') is-invalid @enderror" value="{{ old('token_card_no', $suggestedToken) }}" min="1" required placeholder="1">
                            @else
                                <input type="number" name="token_card_no" id="token_card_no_input" class="form-control bg-light text-muted" value="" min="1" disabled placeholder="Token Disabled in Settings">
                            @endif
                        </div>
                        <div class="form-text text-muted small" id="token_hint">
                            @if($tokenEnabled)
                                Auto-suggested. Change to start custom sequence.
                            @else
                                <span class="text-warning"><i class="fa-solid fa-circle-info me-1"></i>Token numbering is disabled in System Settings.</span>
                            @endif
                        </div>
                        @error('token_card_no')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    {{-- Time Slot (OPTIONAL) --}}
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Time Slot <span class="text-muted fw-normal small">(Optional)</span></label>
                        <input type="time" name="time_slot" class="form-control @error('time_slot') is-invalid @enderror" value="{{ old('time_slot') }}">
                        @error('time_slot')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Card / Consultation Fee --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Consultation Fee ($) <span class="text-muted fw-normal small">(Optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-dollar-sign"></i></span>
                            <input type="number" step="0.01" name="card_fee" id="card_fee_input" class="form-control @error('card_fee') is-invalid @enderror" value="{{ old('card_fee', 0) }}" min="0" placeholder="0.00">
                        </div>
                        <div class="form-text text-muted">Gross consultation amount.</div>
                        @error('card_fee')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Discount --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Discount ($) <span class="text-muted fw-normal small">(Optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-tag"></i></span>
                            <input type="number" step="0.01" name="discount" id="discount_input" class="form-control @error('discount') is-invalid @enderror" value="{{ old('discount', 0) }}" min="0" placeholder="0.00">
                        </div>
                        <div class="form-text text-muted">Subject to authorization limits.</div>
                        @error('discount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Amount Paid Now --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold" id="paid_amount_label">Amount Paid Now ($) <span class="text-muted fw-normal small">(Optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <input type="number" step="0.01" name="paid_amount" id="paid_amount_input" class="form-control @error('paid_amount') is-invalid @enderror" value="{{ old('paid_amount', 0) }}" min="0" placeholder="0.00">
                        </div>
                        <div class="form-text" id="paid_amount_hint">
                            Net after discount.
                        </div>
                        @error('paid_amount')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Discount Expense Account --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Discount Account</label>
                        <select name="discount_account_id" id="discount_account_select" class="form-select select2">
                            <option value="">Default Discount Account</option>
                            @foreach($discountAccounts ?? [] as $acc)
                                <option value="{{ $acc->id }}" {{ old('discount_account_id') == $acc->id ? 'selected' : '' }}>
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
                        <select name="payment_method" id="payment_method_select" class="form-select @error('payment_method') is-invalid @enderror">
                            <option value="cash"          {{ old('payment_method', 'cash') === 'cash'          ? 'selected' : '' }}>Cash</option>
                            <option value="card"          {{ old('payment_method') === 'card'          ? 'selected' : '' }}>Card</option>
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="insurance"     {{ old('payment_method') === 'insurance'     ? 'selected' : '' }}>Insurance</option>
                        </select>
                        @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Destination Financial Account --}}
                    <div class="col-md-8">
                        <label class="form-label fw-bold" id="account_label">Destination Financial Account <span class="text-muted fw-normal small">(Optional)</span></label>
                        <select name="account_id" id="account_select" class="form-select select2">
                            <option value="">No Account / Record Later</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} &mdash; Balance: ${{ number_format($acc->balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="account_help_text">Optional. Required if Amount Paid Now is greater than 0.</div>
                        @error('account_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    {{-- Payment Status Preview Badge --}}
                    <div class="col-md-4 d-flex align-items-end" id="payment_status_preview_wrap" style="display:none!important">
                        <div class="w-100 p-3 rounded-3 border text-center" id="payment_status_preview_box">
                            <div class="small text-muted mb-1">Invoice Status Preview</div>
                            <span id="payment_status_badge" class="badge fs-6 px-3 py-2">—</span>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="col-12">
                        <label class="form-label fw-bold">Notes / Symptoms</label>
                        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="4" placeholder="Briefly describe the symptoms or reason for visit...">{{ old('notes') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr class="my-4">
                <div class="text-end d-flex justify-content-end gap-2">
                    <a href="{{ route('appointments.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-outline-dark shadow-sm"
                            onclick="document.getElementById('appt_redirect_to').value='index'">
                        <i class="fa-solid fa-calendar-check me-1"></i> Book Appointment
                    </button>
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm"
                            onclick="document.getElementById('appt_redirect_to').value='print'">
                        <i class="fa-solid fa-print me-1"></i> Save &amp; Print Slip
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // AJAX: Auto-fill department when doctor is selected
    $('#staffSelect').on('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt) {
            const deptId = opt.getAttribute('data-dept');
            if (deptId) {
                $('#departmentSelect').val(deptId).prop('disabled', true).trigger('change');
            } else {
                $('#departmentSelect').prop('disabled', false).trigger('change');
            }
        } else {
            $('#departmentSelect').prop('disabled', false).trigger('change');
        }
    });

    // Trigger on load for old() repopulation
    if ($('#staffSelect').val()) {
        $('#staffSelect').trigger('change');
    }

    // -------------------------------------------------------
    // TOKEN CARD NUMBER AUTO CONTINUATION & OVERRIDE LOGIC
    // -------------------------------------------------------
    let userManuallyChangedToken = false;

    $('#token_card_no_input').on('input', function() {
        userManuallyChangedToken = true;
    });

    function fetchNextToken() {
        const selectedDate   = $('#appointment_date_input').val();
        const selectedDoctor = $('#staffSelect').val();
        if (!selectedDate) return;

        $.ajax({
            url: "{{ route('appointments.next_token') }}",
            type: "GET",
            data: { date: selectedDate, staff_id: selectedDoctor },
            dataType: "json",
            success: function(data) {
                if (data && data.enabled === false) {
                    // Token numbering disabled in settings
                    $('#token_card_no_input').val('').prop('disabled', true).prop('required', false).addClass('bg-light text-muted');
                    $('#token_hint').html('<span class="text-warning"><i class="fa-solid fa-circle-info me-1"></i>Token numbering is disabled in System Settings.</span>');
                    $('#token_required_star').hide();
                } else if (data && data.next_token) {
                    $('#token_card_no_input').prop('disabled', false).prop('required', true).removeClass('bg-light text-muted');
                    $('#token_required_star').show();
                    if (!userManuallyChangedToken) {
                        $('#token_card_no_input').val(data.next_token);
                    }
                    const doctorLabel = $('#staffSelect option:selected').text().trim().split('—')[0].trim();
                    $('#token_hint').text('Next token for ' + doctorLabel + ' on ' + selectedDate + ': #' + data.next_token + '. (Editable)');
                }
            },
            error: function(err) {
                console.error("Could not fetch next token:", err);
            }
        });
    }

    $('#appointment_date_input').on('change', function() {
        fetchNextToken();
    });

    $('#staffSelect').on('change', function() {
        userManuallyChangedToken = false; // Reset manual flag when doctor changes
        fetchNextToken();
    });

    // -------------------------------------------------------
    // FLEXIBLE PAYMENT LOGIC WITH DISCOUNT
    // -------------------------------------------------------
    function updatePaymentUI() {
        const fee      = parseFloat($('#card_fee_input').val())    || 0;
        const discount = parseFloat($('#discount_input').val())    || 0;
        const net      = Math.max(0, fee - discount);
        const paid     = parseFloat($('#paid_amount_input').val()) || 0;
        const $badge   = $('#payment_status_badge');
        const $methodWrap  = $('#payment_method_wrap');
        const $acctLabel   = $('#account_label');
        const $acctHelp    = $('#account_help_text');

        // Clamp discount: cannot exceed fee
        if (discount > fee) {
            $('#discount_input').val(fee.toFixed(2));
        }

        // Clamp paid amount: cannot exceed net total
        if (net >= 0 && paid > net) {
            $('#paid_amount_input').val(net.toFixed(2));
        }

        // Show / hide Payment Method
        if (fee > 0 && paid > 0) {
            $methodWrap.show();
        } else {
            $methodWrap.hide();
        }

        // Account required only when there is a real payment
        if (paid > 0) {
            $acctLabel.html('Destination Financial Account <span class="text-danger">*</span>');
            $acctHelp.removeClass('text-muted').addClass('text-warning fw-bold')
                     .text('Required since Amount Paid Now is greater than 0.');
        } else {
            $acctLabel.html('Destination Financial Account <span class="text-muted fw-normal small">(Optional)</span>');
            $acctHelp.removeClass('text-warning fw-bold').addClass('text-muted')
                     .text('Optional. Required if Amount Paid Now is greater than 0.');
        }

        // Status preview badge
        if (fee <= 0) {
            $badge.text('No Invoice').removeClass().addClass('badge fs-6 px-3 py-2 bg-secondary');
        } else if (paid <= 0) {
            if (discount > 0) {
                $badge.text('Unpaid ($' + net.toFixed(2) + ' net)').removeClass().addClass('badge fs-6 px-3 py-2 bg-danger');
            } else {
                $badge.text('Unpaid').removeClass().addClass('badge fs-6 px-3 py-2 bg-danger');
            }
        } else if (paid >= net) {
            $badge.text('Paid ($' + paid.toFixed(2) + ')').removeClass().addClass('badge fs-6 px-3 py-2 bg-success');
        } else {
            const remaining = (net - paid).toFixed(2);
            $badge.text('Partial — $' + remaining + ' remaining').removeClass().addClass('badge fs-6 px-3 py-2 bg-warning text-dark');
        }
    }

    $('#card_fee_input, #discount_input, #paid_amount_input').on('input change', updatePaymentUI);
    updatePaymentUI(); // Run on load

    let discountConfirmed = false;

    // Form submit validation
    $('#appointmentForm').on('submit', function (e) {
        const form     = this;
        const paid     = parseFloat($('#paid_amount_input').val()) || 0;
        const fee      = parseFloat($('#card_fee_input').val())    || 0;
        const discount = parseFloat($('#discount_input').val())    || 0;
        const net      = Math.max(0, fee - discount);
        const acctVal  = $('#account_select').val();

        // If patient is paying something, an account must be chosen
        if (paid > 0 && !acctVal) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Account Required',
                text: 'Please select a Destination Financial Account because a payment amount has been entered.',
                confirmButtonColor: '#d32f2f'
            });
            return false;
        }

        // If paid > net, reject
        if (net >= 0 && paid > net) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Amount',
                text: 'Amount Paid Now cannot exceed the Net Consultation Fee ($' + net.toFixed(2) + ').',
                confirmButtonColor: '#d32f2f'
            });
            return false;
        }

        // Phase 4: Over-limit discount interceptor
        const limitAttr = form.getAttribute('data-discount-limit');
        const limitPct  = (limitAttr && limitAttr !== 'null') ? parseFloat(limitAttr) : null;
        if (!discountConfirmed && limitPct !== null && discount > 0 && fee > 0) {
            const pct = (discount / fee) * 100;
            if (pct > limitPct) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Discount Exceeds Your Authorization',
                    html: `The entered discount of <strong>$${discount.toFixed(2)} (${pct.toFixed(1)}%)</strong> exceeds your authorized limit of <strong>${limitPct}%</strong>.<br><br>Submitting will place this appointment consultation bill in <em>Pending Manager Approval</em> status. No payment or revenue entries will be posted until a manager approves.`,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
                    cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
                    confirmButtonColor: '#1976d2',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: false,
                    allowOutsideClick: false,
                }).then(function(result) {
                    if (result.isConfirmed) {
                        $('#appt_confirm_discount_approval').val('1');
                        discountConfirmed = true;
                        $('#departmentSelect').prop('disabled', false);
                        form.submit();
                    }
                });
                return false;
            }
        }

        // Temporarily enable department select before submit so the browser submits the field
        $('#departmentSelect').prop('disabled', false);
    });
});
</script>
@endpush
@endsection
