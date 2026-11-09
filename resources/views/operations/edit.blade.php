@extends('layouts.app')

@section('title', 'Edit Scheduled Operation')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-scalpel text-danger me-2"></i> Edit Scheduled Operation: {{ $operation->operation_number }}</h2>
        <a href="{{ route('operations.show', $operation) }}" class="btn btn-outline-secondary shadow-sm">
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
            <form action="{{ route('operations.update', $operation) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <!-- Patient Select (Disabled in Edit) (#30) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control" value="{{ $operation->patient->first_name }} {{ $operation->patient->last_name }} (PT-{{ str_pad($operation->patient->id, 6, '0', STR_PAD_LEFT) }})" readonly disabled>
                        <input type="hidden" name="patient_id" value="{{ $operation->patient_id }}">
                    </div>

                    <!-- Related Admission -->
                    <div class="col-md-6">
                        <label for="admission_id" class="form-label fw-semibold">Related IPD Admission (Optional)</label>
                        <select name="admission_id" id="admission_id" class="form-select select2">
                            <option value="">-- Select Admission --</option>
                            @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id', $operation->admission_id) == $adm->id ? 'selected' : '' }}>
                                    {{ $adm->admission_number }} - {{ $adm->patient->first_name }} {{ $adm->patient->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Primary Surgeon (#31 Doctors only) -->
                    <div class="col-md-6">
                        <label for="surgeon_id" class="form-label fw-semibold">Primary Surgeon <span class="text-danger">*</span></label>
                        <select name="surgeon_id" id="surgeon_id" class="form-select select2" required>
                            <option value="">-- Select Surgeon --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('surgeon_id', $operation->surgeon_id) == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->department->name ?? 'Surgery' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Assistant Surgeon (#32 Doctors and Nurses only) -->
                    <div class="col-md-6">
                        <label for="assistant_surgeon_id" class="form-label fw-semibold">Assistant Surgeon</label>
                        <select name="assistant_surgeon_id" id="assistant_surgeon_id" class="form-select select2">
                            <option value="">-- Select Assistant (Doctor / Nurse) --</option>
                            @foreach($assistants as $ast)
                                <option value="{{ $ast->id }}" {{ old('assistant_surgeon_id', $operation->assistant_surgeon_id) == $ast->id ? 'selected' : '' }}>
                                    {{ $ast->designation == 'Doctor' || $ast->designation == 'Consultant' || $ast->designation == 'Specialist' || $ast->designation == 'Surgeon' ? 'Dr. ' : '' }}{{ $ast->first_name }} {{ $ast->last_name }} ({{ $ast->designation ?? 'Staff' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Anesthetist -->
                    <div class="col-md-6">
                        <label for="anesthetist_id" class="form-label fw-semibold">Anesthetist</label>
                        <select name="anesthetist_id" id="anesthetist_id" class="form-select select2">
                            <option value="">-- Select Anesthetist --</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('anesthetist_id', $operation->anesthetist_id) == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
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
                                <option value="{{ $dept->id }}" {{ old('department_id', $operation->department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Operation Type -->
                    <div class="col-md-6">
                        <label for="operation_type" class="form-label fw-semibold">Operation Type / Procedure <span class="text-danger">*</span></label>
                        <input type="text" name="operation_type" id="operation_type" class="form-control" 
                               value="{{ old('operation_type', $operation->operation_type) }}" required>
                    </div>

                    <!-- Operation Date & Time -->
                    <div class="col-md-6">
                        <label for="operation_date" class="form-label fw-semibold">Operation Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="operation_date" id="operation_date" class="form-control" 
                               value="{{ old('operation_date', \Carbon\Carbon::parse($operation->operation_date)->format('Y-m-d\TH:i')) }}" required>
                    </div>

                    <!-- Status -->
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold">Surgery Status <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="scheduled" {{ old('status', $operation->status) == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="in_progress" {{ old('status', $operation->status) == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="completed" {{ old('status', $operation->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $operation->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <!-- Nurse Team -->
                    <div class="col-md-6">
                        <label for="nurse_team" class="form-label fw-semibold">Nursing Team / Assistants</label>
                        <input type="text" name="nurse_team" id="nurse_team" class="form-control" 
                               value="{{ old('nurse_team', is_array($operation->nurse_team) ? implode(', ', $operation->nurse_team) : $operation->nurse_team) }}" 
                               placeholder="e.g. Nurse Sarah, Nurse David">
                    </div>

                    <!-- Pre-Op Notes -->
                    <div class="col-12">
                        <label for="pre_op_notes" class="form-label fw-semibold">Pre-Op Notes & Preparation</label>
                        <textarea name="pre_op_notes" id="pre_op_notes" class="form-control" rows="3">{{ old('pre_op_notes', $operation->pre_op_notes) }}</textarea>
                    </div>

                    <!-- Post-Op Notes -->
                    <div class="col-12">
                        <label for="post_op_notes" class="form-label fw-semibold">Post-Op & Recovery Notes</label>
                        <textarea name="post_op_notes" id="post_op_notes" class="form-control" rows="3" 
                                  placeholder="Surgical outcome, patient condition, recovery room details...">{{ old('post_op_notes', $operation->post_op_notes) }}</textarea>
                    </div>

                    <!-- General Notes -->
                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold">Special Instructions / General Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes', $operation->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('operations.show', $operation) }}" class="btn btn-outline-secondary">Cancel</a>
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
