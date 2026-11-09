@extends('layouts.app')

@section('title', 'Edit Emergency Case - ' . $emergency->case_number)

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-truck-medical text-danger me-2"></i> Edit Emergency Case: {{ $emergency->case_number }}</h2>
        <a href="{{ route('emergency.show', $emergency) }}" class="btn btn-outline-secondary shadow-sm">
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
            <form action="{{ route('emergency.update', $emergency) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <!-- Patient (Disabled in edit) -->
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control" value="{{ $emergency->patient->first_name }} {{ $emergency->patient->last_name }} ({{ $emergency->patient->patient_number }})" readonly disabled>
                        <input type="hidden" name="patient_id" value="{{ $emergency->patient_id }}">
                    </div>

                    <!-- Triage Level -->
                    <div class="col-md-6">
                        <label for="triage_level" class="form-label fw-semibold">Triage Level <span class="text-danger">*</span></label>
                        <select name="triage_level" id="triage_level" class="form-select" required>
                            <option value="critical" {{ old('triage_level', $emergency->triage_level) == 'critical' ? 'selected' : '' }}>Critical</option>
                            <option value="high" {{ old('triage_level', $emergency->triage_level) == 'high' ? 'selected' : '' }}>High Priority</option>
                            <option value="moderate" {{ old('triage_level', $emergency->triage_level) == 'moderate' ? 'selected' : '' }}>Moderate</option>
                            <option value="low" {{ old('triage_level', $emergency->triage_level) == 'low' ? 'selected' : '' }}>Low Priority</option>
                        </select>
                    </div>

                    <!-- Case Status -->
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold">Case Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="waiting" {{ old('status', $emergency->status) == 'waiting' ? 'selected' : '' }}>Waiting</option>
                            <option value="under_treatment" {{ old('status', $emergency->status) == 'under_treatment' ? 'selected' : '' }}>Under Treatment</option>
                            <option value="admitted" {{ old('status', $emergency->status) == 'admitted' ? 'selected' : '' }}>Admitted</option>
                            <option value="referred" {{ old('status', $emergency->status) == 'referred' ? 'selected' : '' }}>Referred</option>
                            <option value="discharged" {{ old('status', $emergency->status) == 'discharged' ? 'selected' : '' }}>Discharged</option>
                            <option value="deceased" {{ old('status', $emergency->status) == 'deceased' ? 'selected' : '' }}>Deceased</option>
                        </select>
                    </div>

                    <!-- Arrival Date & Time -->
                    <div class="col-md-6">
                        <label for="arrival_at" class="form-label fw-semibold">Arrival Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="arrival_at" id="arrival_at" class="form-control" 
                               value="{{ old('arrival_at', \Carbon\Carbon::parse($emergency->arrival_at)->format('Y-m-d\TH:i')) }}" required>
                    </div>

                    <!-- Emergency Doctor -->
                    <div class="col-md-6">
                        <label for="staff_id" class="form-label fw-semibold">Emergency Doctor</label>
                        <select name="staff_id" id="staff_id" class="form-select select2">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('staff_id', $emergency->staff_id) == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->specialization ?? 'Medical Officer' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Department -->
                    <div class="col-md-6">
                        <label for="department_id" class="form-label fw-semibold">Department</label>
                        <select name="department_id" id="department_id" class="form-select">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $emergency->department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Referred By -->
                    <div class="col-md-6">
                        <label for="referred_by" class="form-label fw-semibold">Referred By</label>
                        <input type="text" name="referred_by" id="referred_by" class="form-control" 
                               value="{{ old('referred_by', $emergency->referred_by) }}" placeholder="Name of referring person or facility">
                    </div>

                    <!-- Chief Complaint -->
                    <div class="col-12">
                        <label for="chief_complaint" class="form-label fw-semibold">Chief Complaint</label>
                        <textarea name="chief_complaint" id="chief_complaint" class="form-control" rows="2" 
                                  placeholder="Primary symptom or reason for ER visit">{{ old('chief_complaint', $emergency->chief_complaint) }}</textarea>
                    </div>

                    <!-- Emergency Notes -->
                    <div class="col-12">
                        <label for="emergency_notes" class="form-label fw-semibold">Emergency Notes</label>
                        <textarea name="emergency_notes" id="emergency_notes" class="form-control" rows="3" 
                                  placeholder="Observations, medical history, clinical details">{{ old('emergency_notes', $emergency->emergency_notes) }}</textarea>
                    </div>

                    <!-- Immediate Treatment -->
                    <div class="col-12">
                        <label for="immediate_treatment" class="form-label fw-semibold">Immediate Treatment</label>
                        <textarea name="immediate_treatment" id="immediate_treatment" class="form-control" rows="3" 
                                  placeholder="First-aid, drugs administered, or procedures performed">{{ old('immediate_treatment', $emergency->immediate_treatment) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('emergency.show', $emergency) }}" class="btn btn-outline-secondary">Cancel</a>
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
});
</script>
@endpush
