@extends('layouts.app')

@section('title', 'Edit Referral')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-share-from-square text-danger me-2"></i> Edit Referral Letter: {{ $referral->referral_number }}</h2>
        <a href="{{ route('referrals.show', $referral) }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Cancel & Back
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Please correct the errors below:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('referrals.update', $referral) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <!-- Referral Type -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-block">Referral Type <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline mt-2">
                            <input class="form-check-input" type="radio" name="referral_type" id="type_internal" value="internal" {{ old('referral_type', $referral->referral_type) == 'internal' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="type_internal">Internal (Within Hospital)</label>
                        </div>
                        <div class="form-check form-check-inline mt-2">
                            <input class="form-check-input" type="radio" name="referral_type" id="type_external" value="external" {{ old('referral_type', $referral->referral_type) == 'external' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="type_external">External (Other Facility)</label>
                        </div>
                    </div>

                    <!-- Sub Type -->
                    <div class="col-md-6">
                        <label for="sub_type" class="form-label fw-semibold">Referral Sub Type <span class="text-danger">*</span></label>
                        <select name="sub_type" id="sub_type" class="form-select" required>
                            <!-- Dynamically loaded on ready/change -->
                        </select>
                    </div>

                    <!-- Patient (Disabled in edit) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control" value="{{ $referral->patient->first_name }} {{ $referral->patient->last_name }} (PT-{{ str_pad($referral->patient->id, 6, '0', STR_PAD_LEFT) }})" readonly disabled>
                        <input type="hidden" name="patient_id" value="{{ $referral->patient_id }}">
                    </div>

                    <!-- Referral Date -->
                    <div class="col-md-6">
                        <label for="referral_date" class="form-label fw-semibold">Referral Date <span class="text-danger">*</span></label>
                        <input type="date" name="referral_date" id="referral_date" class="form-control" 
                               value="{{ old('referral_date', $referral->referral_date ? \Carbon\Carbon::parse($referral->referral_date)->format('Y-m-d') : '') }}" required>
                    </div>

                    <!-- Status select -->
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="pending" {{ old('status', $referral->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="accepted" {{ old('status', $referral->status) == 'accepted' ? 'selected' : '' }}>Accepted</option>
                            <option value="completed" {{ old('status', $referral->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $referral->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <!-- Referring Doctor -->
                    <div class="col-md-6">
                        <label for="referring_staff_id" class="form-label fw-semibold">Referring Doctor</label>
                        <select name="referring_staff_id" id="referring_staff_id" class="form-select select2">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('referring_staff_id', $referral->referring_staff_id) == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Referring Department -->
                    <div class="col-md-6" id="div_referring_department">
                        <label for="referring_department_id" class="form-label fw-semibold">Referring Department</label>
                        <select name="referring_department_id" id="referring_department_id" class="form-select">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('referring_department_id', $referral->referring_department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receiving Doctor (Internal Doctor to Doctor) -->
                    <div class="col-md-6" id="div_receiving_doctor">
                        <label for="receiving_staff_id" class="form-label fw-semibold">Receiving Doctor</label>
                        <select name="receiving_staff_id" id="receiving_staff_id" class="form-select select2">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('receiving_staff_id', $referral->receiving_staff_id) == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receiving Department (Internal Dept to Dept) -->
                    <div class="col-md-6" id="div_receiving_department">
                        <label for="receiving_department_id" class="form-label fw-semibold">Receiving Department</label>
                        <select name="receiving_department_id" id="receiving_department_id" class="form-select">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('receiving_department_id', $referral->receiving_department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receiving Hospital (External) -->
                    <div class="col-md-6 d-none" id="div_receiving_hospital">
                        <label for="receiving_hospital" class="form-label fw-semibold">Receiving Hospital / Facility <span class="text-danger">*</span></label>
                        <input type="text" name="receiving_hospital" id="receiving_hospital" class="form-control" 
                               value="{{ old('receiving_hospital', $referral->receiving_hospital) }}" placeholder="Name of receiving hospital">
                    </div>

                    <!-- Receiving Specialist (External Specialist) -->
                    <div class="col-md-6 d-none" id="div_receiving_specialist">
                        <label for="receiving_specialist" class="form-label fw-semibold">Receiving Specialist / Doctor</label>
                        <input type="text" name="receiving_specialist" id="receiving_specialist" class="form-control" 
                               value="{{ old('receiving_specialist', $referral->receiving_specialist) }}" placeholder="Dr. Name / Specialty">
                    </div>

                    <!-- Related IPD Admission -->
                    <div class="col-md-6">
                        <label for="admission_id" class="form-label fw-semibold">Link to IPD Admission (Optional)</label>
                        <select name="admission_id" id="admission_id" class="form-select select2">
                            <option value="">-- Select Admission --</option>
                            @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id', $referral->admission_id) == $adm->id ? 'selected' : '' }}>
                                    {{ $adm->admission_number }} - {{ $adm->patient->first_name }} {{ $adm->patient->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Attachment -->
                    <div class="col-md-6">
                        <label for="attachment" class="form-label fw-semibold">Attach Document / Referral Letter (PDF/Images)</label>
                        <input type="file" name="attachment" id="attachment" class="form-control">
                        @if($referral->attachment)
                            <div class="form-text small mt-1">Current file: <a href="{{ asset('storage/' . $referral->attachment) }}" target="_blank">Download file</a></div>
                        @endif
                    </div>

                    <!-- Reason -->
                    <div class="col-12">
                        <label for="reason" class="form-label fw-semibold">Reason for Referral <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" class="form-control" rows="3" required>{{ old('reason', $referral->reason) }}</textarea>
                    </div>

                    <!-- Additional Notes -->
                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold">Additional Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes', $referral->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('referrals.show', $referral) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    var currentSubType = @json($referral->sub_type);

    function populateSubTypes(referralType) {
        var subTypeSelect = $('#sub_type');
        subTypeSelect.empty();

        if (referralType === 'internal') {
            subTypeSelect.append('<option value="doctor_to_doctor"' + (currentSubType === 'doctor_to_doctor' ? ' selected' : '') + '>Doctor to Doctor</option>');
            subTypeSelect.append('<option value="dept_to_dept"' + (currentSubType === 'dept_to_dept' ? ' selected' : '') + '>Department to Department</option>');
        } else {
            subTypeSelect.append('<option value="hospital_to_hospital"' + (currentSubType === 'hospital_to_hospital' ? ' selected' : '') + '>Hospital to Hospital</option>');
            subTypeSelect.append('<option value="hospital_to_specialist"' + (currentSubType === 'hospital_to_specialist' ? ' selected' : '') + '>Hospital to Specialist</option>');
            subTypeSelect.append('<option value="external_doctor"' + (currentSubType === 'external_doctor' ? ' selected' : '') + '>External Doctor</option>');
        }
    }

    function toggleReferralFields() {
        var referralType = $('input[name="referral_type"]:checked').val();
        var subType = $('#sub_type').val();

        if (referralType === 'internal') {
            // Hide external fields
            $('#div_receiving_hospital').addClass('d-none');
            $('#receiving_hospital').prop('required', false);
            $('#div_receiving_specialist').addClass('d-none');

            // Show internal fields based on sub-type
            if (subType === 'doctor_to_doctor') {
                $('#div_receiving_doctor').removeClass('d-none');
                $('#div_receiving_department').addClass('d-none');
            } else {
                $('#div_receiving_doctor').addClass('d-none');
                $('#div_receiving_department').removeClass('d-none');
            }
        } else {
            // Show external fields
            $('#div_receiving_hospital').removeClass('d-none');
            $('#receiving_hospital').prop('required', true);
            $('#div_receiving_specialist').removeClass('d-none');

            // Hide internal fields
            $('#div_receiving_doctor').addClass('d-none');
            $('#div_receiving_department').addClass('d-none');
        }
    }

    // Event listener for type change
    $('input[name="referral_type"]').on('change', function() {
        var referralType = $(this).val();
        populateSubTypes(referralType);
        toggleReferralFields();
    });

    // Event listener for sub type change
    $('#sub_type').on('change', function() {
        toggleReferralFields();
    });

    // Initialize sub-types on ready
    var initialType = $('input[name="referral_type"]:checked').val();
    populateSubTypes(initialType);
    toggleReferralFields();
});
</script>
@endpush
