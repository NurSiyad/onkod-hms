@extends('layouts.app')

@section('title', 'Register Emergency Case')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-truck-medical text-danger me-2"></i> Register Emergency Case</h2>
        <a href="{{ route('emergency.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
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
            <form action="{{ route('emergency.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <!-- Patient Select -->
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="form-select select2" required>
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (PT-{{ str_pad($patient->id, 6, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Triage Level -->
                    <div class="col-md-6">
                        <label for="triage_level" class="form-label fw-semibold">Triage Level <span class="text-danger">*</span></label>
                        <select name="triage_level" id="triage_level" class="form-select" required>
                            <option value="critical" {{ old('triage_level') == 'critical' ? 'selected' : '' }}>Critical</option>
                            <option value="high" {{ old('triage_level') == 'high' ? 'selected' : '' }}>High Priority</option>
                            <option value="moderate" {{ old('triage_level', 'moderate') == 'moderate' ? 'selected' : '' }}>Moderate</option>
                            <option value="low" {{ old('triage_level') == 'low' ? 'selected' : '' }}>Low Priority</option>
                        </select>
                    </div>

                    <!-- Arrival Date & Time -->
                    <div class="col-md-6">
                        <label for="arrival_at" class="form-label fw-semibold">Arrival Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="arrival_at" id="arrival_at" class="form-control" 
                               value="{{ old('arrival_at', date('Y-m-d\TH:i')) }}" required>
                    </div>

                    <!-- Emergency Doctor -->
                    <div class="col-md-6">
                        <label for="staff_id" class="form-label fw-semibold">Emergency Doctor</label>
                        <select name="staff_id" id="staff_id" class="form-select select2">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" 
                                        data-department-id="{{ $doctor->department_id }}" 
                                        data-department-name="{{ $doctor->department->name ?? '' }}"
                                        {{ old('staff_id') == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->department->name ?? 'General' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Department -->
                    <div class="col-md-6">
                        <label for="department_id_display" class="form-label fw-semibold">Department</label>
                        <select id="department_id_display" class="form-select">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="department_id" id="department_id" value="{{ old('department_id') }}">
                    </div>

                    <!-- Referred By -->
                    <div class="col-md-6">
                        <label for="referred_by" class="form-label fw-semibold">Referred By</label>
                        <input type="text" name="referred_by" id="referred_by" class="form-control" 
                               value="{{ old('referred_by') }}" placeholder="Name of referring person or facility">
                    </div>

                    <!-- Chief Complaint -->
                    <div class="col-12">
                        <label for="chief_complaint" class="form-label fw-semibold">Chief Complaint</label>
                        <textarea name="chief_complaint" id="chief_complaint" class="form-control" rows="2" 
                                  placeholder="Primary symptom or reason for ER visit">{{ old('chief_complaint') }}</textarea>
                    </div>

                    <!-- Immediate Treatment -->
                    <div class="col-12">
                        <label for="immediate_treatment" class="form-label fw-semibold">Immediate Treatment</label>
                        <textarea name="immediate_treatment" id="immediate_treatment" class="form-control" rows="3" 
                                  placeholder="First-aid, drugs administered, or procedures performed">{{ old('immediate_treatment') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('emergency.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Register Case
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

    // #34: Automatically populate and disable Department when Doctor is selected
    function handleDoctorChange() {
        const selectedDoctor = $('#staff_id').find('option:selected');
        const deptId = selectedDoctor.data('department-id');
        if (deptId) {
            $('#department_id_display').val(deptId).prop('disabled', true);
            $('#department_id').val(deptId);
        } else {
            $('#department_id_display').prop('disabled', false);
            $('#department_id').val($('#department_id_display').val());
        }
    }

    $('#staff_id').on('change', function() {
        handleDoctorChange();
    });

    $('#department_id_display').on('change', function() {
        $('#department_id').val($(this).val());
    });

    // Run on initial load if old value exists
    handleDoctorChange();
});
</script>
@endpush
