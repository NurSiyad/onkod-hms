{{--
    Quick Appointment Modal
    Included by: appointments/index.blade.php
    Requires variables: $doctors, $departments, $accounts, $discountAccounts
--}}
<div class="modal fade" id="quickAppointmentModal" tabindex="-1" aria-labelledby="quickAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form id="quickAppointmentForm" class="modal-content border-0 shadow-lg" novalidate data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}">
            @csrf
            <input type="hidden" name="confirm_discount_approval" id="qa_confirm_discount_approval" value="0">

            {{-- Header --}}
            <div class="modal-header bg-danger text-white py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="quickAppointmentModalLabel">
                        <i class="fa-solid fa-bolt me-2"></i> Quick Appointment
                    </h5>
                    <small class="opacity-75">Register a new patient and book an appointment in one step</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Alert area (shown on AJAX errors) --}}
            <div id="qaAlertArea" class="px-4 pt-3" style="display:none;">
                <div class="alert alert-danger alert-dismissible mb-0 py-2 shadow-sm" id="qaAlertBox">
                    <i class="fa-solid fa-circle-xmark me-2"></i>
                    <span id="qaAlertText"></span>
                    <button type="button" class="btn-close py-2" onclick="document.getElementById('qaAlertArea').style.display='none';"></button>
                </div>
            </div>

            <div class="modal-body p-4">
                    <div class="row g-0">

                        {{-- ══════════════════════════════════════════════════════ --}}
                        {{-- SECTION A: Patient Information                        --}}
                        {{-- ══════════════════════════════════════════════════════ --}}
                        <div class="col-lg-6 pe-lg-3">
                            <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                                <span class="badge bg-danger rounded-pill me-2 px-3 py-2">A</span>
                                <h6 class="mb-0 fw-bold text-danger">Patient Information</h6>
                                <small class="text-muted ms-2">— New Patient Registration</small>
                            </div>

                            <div class="row g-3">
                                {{-- Full Name --}}
                                <div class="col-sm-12">
                                    <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="first_name" id="qa_first_name"
                                           class="form-control form-control-sm"
                                           placeholder="e.g. John Smith" required>
                                    <div class="invalid-feedback qa-error" data-field="first_name"></div>
                                </div>

                                {{-- Gender --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Gender <span class="text-danger">*</span></label>
                                    <select name="gender" id="qa_gender" class="form-select form-select-sm" required>
                                        <option value="">Select Gender...</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                    <div class="invalid-feedback qa-error" data-field="gender"></div>
                                </div>

                                {{-- Blood Group --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Blood Group <span class="text-muted fw-normal">(Optional)</span></label>
                                    <select name="blood_group" id="qa_blood_group" class="form-select form-select-sm">
                                        <option value="">Unknown / Not tested</option>
                                        <option value="A+">A+</option>
                                        <option value="A-">A-</option>
                                        <option value="B+">B+</option>
                                        <option value="B-">B-</option>
                                        <option value="O+">O+</option>
                                        <option value="O-">O-</option>
                                        <option value="AB+">AB+</option>
                                        <option value="AB-">AB-</option>
                                    </select>
                                </div>

                                {{-- Age Helper --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Age <small class="text-muted fw-normal">(Years)</small></label>
                                    <input type="number" name="age" id="qa_age" class="form-control form-control-sm" min="0" max="150" placeholder="e.g. 25">
                                    <div class="form-text small text-muted" style="font-size: 0.72rem;">Auto-populates Date of Birth</div>
                                    <div class="invalid-feedback qa-error" data-field="age"></div>
                                </div>

                                {{-- Date of Birth --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Date of Birth <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="date" name="dob" id="qa_dob" class="form-control form-control-sm" max="{{ date('Y-m-d') }}">
                                    <div class="invalid-feedback qa-error" data-field="dob"></div>
                                </div>

                                {{-- Phone --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Phone Number <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="tel" name="phone" id="qa_phone"
                                           class="form-control form-control-sm"
                                           placeholder="+1 555 000 0000"
                                           pattern="[0-9+\-\s\(\)]+"
                                           title="Please enter a valid telephone number without letters.">
                                    <div class="invalid-feedback qa-error" data-field="phone"></div>
                                </div>

                                {{-- Email --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Email Address <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="email" name="email" id="qa_email"
                                           class="form-control form-control-sm"
                                           placeholder="patient@example.com">
                                    <div class="invalid-feedback qa-error" data-field="email"></div>
                                </div>

                                {{-- Address --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Address <span class="text-muted fw-normal">(Optional)</span></label>
                                    <textarea name="address" id="qa_address"
                                              class="form-control form-control-sm" rows="2"
                                              placeholder="Street, City, Region..."></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Vertical divider (desktop only) --}}
                        <div class="col-lg-auto d-none d-lg-flex justify-content-center px-3">
                            <div class="vr"></div>
                        </div>

                        {{-- ══════════════════════════════════════════════════════ --}}
                        {{-- SECTION B: Appointment Information                    --}}
                        {{-- ══════════════════════════════════════════════════════ --}}
                        <div class="col-lg">
                            <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                                <span class="badge bg-dark rounded-pill me-2 px-3 py-2">B</span>
                                <h6 class="mb-0 fw-bold">Appointment Information</h6>
                                <small class="text-muted ms-2">— Booking Details</small>
                            </div>

                            <div class="row g-3">
                                {{-- Doctor --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Doctor / Staff Member <span class="text-danger">*</span></label>
                                    <select name="staff_id" id="qa_staff_id" class="form-select form-select-sm qa-select2" required>
                                        <option value="">Select Doctor...</option>
                                        @foreach($doctors as $doc)
                                            <option value="{{ $doc->id }}" data-dept="{{ $doc->department_id }}">
                                                {{ $doc->first_name }} {{ $doc->last_name }}
                                                @if($doc->specialization) &mdash; {{ $doc->specialization }} @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback qa-error" data-field="staff_id"></div>
                                </div>

                                {{-- Department --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Department <span class="text-danger">*</span></label>
                                    <select name="department_id" id="qa_department_id" class="form-select form-select-sm qa-select2" required>
                                        <option value="">Select Department...</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-circle-info me-1"></i>Auto-filled when a doctor is selected.
                                    </small>
                                    <div class="invalid-feedback qa-error" data-field="department_id"></div>
                                </div>

                                {{-- Date & Time & Token Card No. --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Appointment Date <span class="text-danger">*</span></label>
                                    <input type="date" name="appointment_date" id="qa_appointment_date"
                                           class="form-control form-control-sm"
                                           value="{{ date('Y-m-d') }}" required>
                                    <div class="invalid-feedback qa-error" data-field="appointment_date"></div>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Token Card No. <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text text-muted"><i class="fa-solid fa-hashtag"></i></span>
                                        <input type="number" name="token_card_no" id="qa_token_card_no"
                                               class="form-control form-control-sm bg-light fw-bold" min="1"
                                               placeholder="Select doctor & date..." readonly>
                                    </div>
                                    <div class="form-text small text-muted" id="qa_token_hint" style="font-size: 0.72rem;">Select a doctor and date to auto-assign token.</div>
                                    <div class="invalid-feedback qa-error" data-field="token_card_no"></div>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Time Slot <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="time" name="time_slot" id="qa_time_slot" class="form-control form-control-sm">
                                </div>

                                {{-- Card Fee --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Consultation Fee ($) <span class="text-muted fw-normal">(Optional)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fa-solid fa-dollar-sign text-muted"></i></span>
                                        <input type="number" step="0.01" min="0" name="card_fee" id="qa_card_fee"
                                               class="form-control" value="0" placeholder="0.00">
                                    </div>
                                    <div class="invalid-feedback qa-error" data-field="card_fee"></div>
                                </div>

                                {{-- Discount --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Discount ($) <span class="text-muted fw-normal">(Optional)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text text-muted"><i class="fa-solid fa-tag"></i></span>
                                        <input type="number" step="0.01" min="0" name="discount" id="qa_discount"
                                               class="form-control" value="0" placeholder="0.00">
                                    </div>
                                    <div class="form-text text-muted" style="font-size: 0.72rem;">Subject to authorization limits.</div>
                                    <div class="invalid-feedback qa-error" data-field="discount"></div>
                                </div>

                                {{-- Amount Paid Now --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small" id="qa_paid_amount_label">Amount Paid Now ($) <span class="text-muted fw-normal">(Optional)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fa-solid fa-money-bill-wave text-muted"></i></span>
                                        <input type="number" step="0.01" min="0" name="paid_amount" id="qa_paid_amount"
                                               class="form-control" value="0" placeholder="0.00">
                                    </div>
                                    <div class="form-text" id="qa_paid_hint" style="font-size: 0.72rem;">Net after discount. 0 = Unpaid. Full = Paid. Less = Partial.</div>
                                    <div class="invalid-feedback qa-error" data-field="paid_amount"></div>
                                </div>

                                {{-- Discount Account --}}
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold small">Discount Account</label>
                                    <select name="discount_account_id" id="qa_discount_account_id" class="form-select form-select-sm qa-select2">
                                        <option value="">Default Discount Account</option>
                                        @foreach($discountAccounts ?? [] as $dAcc)
                                            <option value="{{ $dAcc->id }}">
                                                {{ $dAcc->name }} ({{ $dAcc->code ?? 'Acc' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text text-muted" style="font-size: 0.72rem;">GL account for discount.</div>
                                    <div class="invalid-feedback qa-error" data-field="discount_account_id"></div>
                                </div>

                                {{-- Payment Method (hidden until paid > 0) --}}
                                <div class="col-sm-6" id="qa_payment_method_wrap" style="display:none">
                                    <label class="form-label fw-semibold small">Payment Method</label>
                                    <select name="payment_method" id="qa_payment_method" class="form-select form-select-sm">
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="insurance">Insurance</option>
                                    </select>
                                </div>

                                {{-- Financial Account --}}
                                <div class="col-12" id="qa_account_wrapper">
                                    <label class="form-label fw-semibold small" id="qa_account_label">
                                        Destination Financial Account <span class="text-muted fw-normal">(Optional)</span>
                                    </label>
                                    <select name="account_id" id="qa_account_id" class="form-select form-select-sm qa-select2">
                                        <option value="">No Account / Record Later</option>
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">
                                                {{ $acc->name }} &mdash; Balance: ${{ number_format($acc->balance, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text" id="qa_account_help">
                                        Optional. Required if Amount Paid Now is greater than 0.
                                    </div>
                                    <div class="invalid-feedback qa-error" data-field="account_id"></div>
                                </div>

                                {{-- Reason / Notes --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Reason for Visit / Notes <span class="text-muted fw-normal">(Optional)</span></label>
                                    <textarea name="notes" id="qa_notes" class="form-control form-control-sm" rows="3"
                                              placeholder="Briefly describe the symptoms or reason for visit..."></textarea>
                                </div>
                            </div>
                        </div>

                    </div>{{-- end .row --}}
                </div>{{-- end .modal-body --}}

                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger shadow-sm px-4" id="qaSubmitBtn">
                        <span id="qaSubmitText">
                            <i class="fa-solid fa-bolt me-1"></i> Register &amp; Book Appointment
                        </span>
                        <span id="qaSubmitSpinner" style="display:none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...
                        </span>
                    </button>
                </div>

        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {

    // ── Initialize Select2 inside modal ───────────────────────────────────
    $('#quickAppointmentModal').on('shown.bs.modal', function () {
        $('.qa-select2').each(function () {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: $('#quickAppointmentModal')
                });
            }
        });
    });

    // ── Auto-fill department when doctor is selected ──────────────────────
    $(document).on('change', '#qa_staff_id', function () {
        const opt    = this.options[this.selectedIndex];
        const deptId = opt ? opt.getAttribute('data-dept') : null;
        if (deptId) {
            $('#qa_department_id').val(deptId).prop('disabled', true).trigger('change.select2');
        } else {
            $('#qa_department_id').prop('disabled', false).trigger('change.select2');
        }
    });

    // ── Flexible Payment UI with Discount ─────────────────────────────────
    function qaUpdatePaymentUI() {
        const fee      = parseFloat($('#qa_card_fee').val())    || 0;
        const discount = parseFloat($('#qa_discount').val())    || 0;
        const net      = Math.max(0, fee - discount);
        const paid     = parseFloat($('#qa_paid_amount').val()) || 0;

        // Clamp discount to fee
        if (discount > fee) {
            $('#qa_discount').val(fee.toFixed(2));
        }

        // Clamp paid to net
        if (net >= 0 && paid > net) {
            $('#qa_paid_amount').val(net.toFixed(2));
        }

        // Show / hide payment method
        $('#qa_payment_method_wrap').toggle(fee > 0 && paid > 0);

        // Account label & hint
        if (paid > 0) {
            $('#qa_account_label').html('Destination Financial Account <span class="text-danger">*</span>');
            $('#qa_account_help').removeClass('text-muted').addClass('text-warning fw-bold')
                                 .text('Required since Amount Paid Now is greater than 0.');
        } else {
            $('#qa_account_label').html('Destination Financial Account <span class="text-muted fw-normal">(Optional)</span>');
            $('#qa_account_help').removeClass('text-warning fw-bold').addClass('text-muted')
                                 .text('Optional. Required if Amount Paid Now is greater than 0.');
        }

        // Net fee hint
        if (fee > 0) {
            $('#qa_paid_hint').text('Net after discount: $' + net.toFixed(2) + '. 0 = Unpaid. Full = Paid. Less = Partial.');
        } else {
            $('#qa_paid_hint').text('Net after discount. 0 = Unpaid. Full = Paid. Less = Partial.');
        }
    }

    $(document).on('input change', '#qa_card_fee, #qa_discount, #qa_paid_amount', qaUpdatePaymentUI);
    // ── DOB & Age Helper Sync ─────────────────────────────────────────────
    const qaAgeInput = document.getElementById('qa_age');
    const qaDobInput = document.getElementById('qa_dob');

    if (qaAgeInput && qaDobInput) {
        qaAgeInput.addEventListener('input', function() {
            const val = this.value.trim();
            if (val === '' || isNaN(val)) {
                return;
            }
            const age = parseInt(val, 10);
            if (age < 0 || age > 150) {
                return;
            }

            const today = new Date();
            const birthYear = today.getFullYear() - age;
            const month = String(today.getMonth() + 1).padStart(2, '0');
            let day = String(today.getDate()).padStart(2, '0');

            // Handle leap year edge case
            if (today.getMonth() === 1 && today.getDate() === 29) {
                const isLeap = (birthYear % 4 === 0 && birthYear % 100 !== 0) || (birthYear % 400 === 0);
                if (!isLeap) {
                    day = '28';
                }
            }

            qaDobInput.value = `${birthYear}-${month}-${day}`;
        });

        qaDobInput.addEventListener('change', function() {
            const val = this.value;
            if (!val) return;
            const dobDate = new Date(val);
            if (isNaN(dobDate.getTime())) return;
            const today = new Date();
            let age = today.getFullYear() - dobDate.getFullYear();
            const m = today.getMonth() - dobDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dobDate.getDate())) {
                age--;
            }
            if (age >= 0 && age <= 150) {
                qaAgeInput.value = age;
            }
        });
    }

    // ── Token Card Auto-Suggestion ─────────────────────────────────────────
    function qaFetchNextToken() {
        const d        = $('#qa_appointment_date').val() || '{{ date("Y-m-d") }}';
        const staffId  = $('#qa_staff_id').val() || '';
        $.get('{{ route("appointments.next_token") }}', { date: d, staff_id: staffId }, function(data) {
            if (data && data.enabled === false) {
                // Token disabled in settings
                $('#qa_token_card_no').val('').prop('readonly', true).addClass('bg-light text-muted');
                $('#qa_token_hint').html('<span class="text-warning"><i class="fa-solid fa-circle-info me-1"></i>Token numbering is disabled in System Settings.</span>');
            } else if (data && data.next_token) {
                $('#qa_token_card_no').prop('readonly', true).removeClass('bg-light text-muted');
                $('#qa_token_card_no').val(data.next_token);
                const doctorLabel = $('#qa_staff_id option:selected').text().trim().split('—')[0].trim();
                $('#qa_token_hint').text('Assigned Token: #' + data.next_token + (doctorLabel ? ' for ' + doctorLabel : ''));
            }
        });
    }

    $('#quickAppointmentModal').on('shown.bs.modal', function () {
        qaFetchNextToken();
    });

    $('#qa_appointment_date').on('change', function () {
        qaFetchNextToken();
    });

    $('#qa_staff_id').on('change', function () {
        qaFetchNextToken();
    });

    let qaDiscountConfirmed = false;

    // ── Clear form + errors when modal closes ────────────────────────────
    $('#quickAppointmentModal').on('hidden.bs.modal', function () {
        document.getElementById('quickAppointmentForm').reset();
        clearQaErrors();
        $('#qaAlertArea').hide();
        $('#qa_department_id').prop('disabled', false).trigger('change.select2');
        $('.qa-select2').val('').trigger('change.select2');
        $('#qa_appointment_date').val('{{ date("Y-m-d") }}');
        $('#qa_age').val('');
        $('#qa_token_card_no').val('');
        $('#qa_card_fee').val('0');
        $('#qa_discount').val('0');
        $('#qa_paid_amount').val('0');
        $('#qa_confirm_discount_approval').val('0');
        qaDiscountConfirmed = false;
        $('#qa_payment_method_wrap').hide();
        qaUpdatePaymentUI();
    });

    // ── Show field-level errors ───────────────────────────────────────────
    function showQaErrors(errors) {
        clearQaErrors();
        let firstMsg = null;
        $.each(errors, function (field, messages) {
            const el = $('[data-field="' + field + '"]');
            if (el.length) {
                el.text(messages[0]).show();
                const input = $('[name="' + field + '"]', '#quickAppointmentForm');
                input.addClass('is-invalid');
            }
            if (!firstMsg) firstMsg = messages[0];
        });

        if (firstMsg) {
            $('#qaAlertText').text('Please fix the highlighted fields and try again.');
            $('#qaAlertArea').show();
        }
    }

    function clearQaErrors() {
        $('.qa-error').text('').hide();
        $('#quickAppointmentForm [name]').removeClass('is-invalid');
        $('#qaAlertArea').hide();
    }

    // ── AJAX form submission ──────────────────────────────────────────────
    $('#quickAppointmentForm').on('submit', function (e) {
        e.preventDefault();
        clearQaErrors();

        // Client-side: if paying something, account is required
        const form     = this;
        const paid     = parseFloat($('#qa_paid_amount').val()) || 0;
        const fee      = parseFloat($('#qa_card_fee').val())    || 0;
        const discount = parseFloat($('#qa_discount').val())    || 0;
        const net      = Math.max(0, fee - discount);
        const acct     = $('#qa_account_id').val();
        const discAcct = $('#qa_discount_account_id').val();

        if (paid > 0 && !acct) {
            $('#qaAlertText').text('Please select a Destination Financial Account since a payment amount has been entered.');
            $('#qaAlertArea').show();
            return;
        }
        if (discount > 0 && !discAcct) {
            $('#qaAlertText').text('Please select a Discount Account since a discount amount has been entered.');
            $('#qaAlertArea').show();
            return;
        }
        if (net >= 0 && paid > net) {
            $('#qaAlertText').text('Amount Paid Now cannot exceed the Net Consultation Fee ($' + net.toFixed(2) + ').');
            $('#qaAlertArea').show();
            return;
        }

        // Phase 4: Over-limit discount client-side confirmation check
        const limitAttr = form.getAttribute('data-discount-limit');
        const limitPct  = (limitAttr && limitAttr !== 'null') ? parseFloat(limitAttr) : null;
        if (!qaDiscountConfirmed && limitPct !== null && discount > 0 && fee > 0) {
            const pct = (discount / fee) * 100;
            if (pct > limitPct) {
                if (typeof Swal !== 'undefined') {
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
                            $('#qa_confirm_discount_approval').val('1');
                            qaDiscountConfirmed = true;
                            $('#quickAppointmentForm').trigger('submit');
                        }
                    });
                } else {
                    if (confirm('The discount exceeds your authorization limit (' + limitPct + '%). Submit for manager approval?')) {
                        $('#qa_confirm_discount_approval').val('1');
                        qaDiscountConfirmed = true;
                        $('#quickAppointmentForm').trigger('submit');
                    }
                }
                return;
            }
        }

        // Show spinner
        $('#qaSubmitText').hide();
        $('#qaSubmitSpinner').show();
        $('#qaSubmitBtn').prop('disabled', true);

        // Temporarily enable department select to serialize its value
        const qaDept = $('#qa_department_id');
        const wasDisabled = qaDept.is(':disabled');
        if (wasDisabled) qaDept.prop('disabled', false);
        const formData = $(this).serialize();
        if (wasDisabled) qaDept.prop('disabled', true);

        $.ajax({
            url: '{{ route("appointments.quick_store") }}',
            method: 'POST',
            data: formData,
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                $('#qaSubmitText').show();
                $('#qaSubmitSpinner').hide();
                $('#qaSubmitBtn').prop('disabled', false);

                if (res.success) {
                    $('#quickAppointmentModal').modal('hide');

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: res.message,
                            confirmButtonColor: '#d32f2f',
                            confirmButtonText: 'View Appointment',
                            showCancelButton: true,
                            cancelButtonText: 'Stay Here'
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                window.location.href = '{{ url("appointments") }}/' + res.appointment_id;
                            } else {
                                window.location.reload();
                            }
                        });
                    } else {
                        alert(res.message);
                        window.location.reload();
                    }
                }
            },
            error: function (xhr) {
                $('#qaSubmitText').show();
                $('#qaSubmitSpinner').hide();
                $('#qaSubmitBtn').prop('disabled', false);

                // Handle server-side over-limit discount challenge
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.requires_approval_confirmation) {
                    const data = xhr.responseJSON;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Discount Exceeds Your Authorization',
                            html: `${data.message}<br><br>Discount: <strong>$${parseFloat(data.discount_amount).toFixed(2)} (${data.discount_percent}%)</strong>.<br>Submitting will place this consultation bill in <em>Pending Manager Approval</em> status.`,
                            showCancelButton: true,
                            confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
                            cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
                            confirmButtonColor: '#1976d2',
                            cancelButtonColor: '#6c757d',
                            reverseButtons: false,
                            allowOutsideClick: false,
                        }).then(function(result) {
                            if (result.isConfirmed) {
                                $('#qa_confirm_discount_approval').val('1');
                                qaDiscountConfirmed = true;
                                $('#quickAppointmentForm').trigger('submit');
                            }
                        });
                    } else {
                        if (confirm(data.message + ' Submit for manager approval?')) {
                            $('#qa_confirm_discount_approval').val('1');
                            qaDiscountConfirmed = true;
                            $('#quickAppointmentForm').trigger('submit');
                        }
                    }
                    return;
                }

                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showQaErrors(xhr.responseJSON.errors);
                } else {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                              ? xhr.responseJSON.message
                              : 'A server error occurred. Please try again.';
                    $('#qaAlertText').text(msg);
                    $('#qaAlertArea').show();
                }
            }
        });
    });

    // Run on load
    qaUpdatePaymentUI();
});
</script>
@endpush
