@extends('layouts.app')

@section('title', 'New Radiology Request')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-x-ray text-danger me-2"></i> New Radiology Request</h2>
        <a href="{{ route('radiology.index') }}" class="btn btn-outline-secondary shadow-sm">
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
            <form action="{{ route('radiology.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <!-- Patient Select -->
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="form-select select2" required>
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name }} ({{ $patient->patient_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Requesting Doctor -->
                    <div class="col-md-6">
                        <label for="staff_id" class="form-label fw-semibold">Requesting Doctor</label>
                        <select name="staff_id" id="staff_id" class="form-select select2">
                            <option value="">Self / External Referral</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('staff_id') == $doctor->id ? 'selected' : '' }}>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->specialization ?? 'Medical Officer' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Service Type -->
                    <div class="col-md-4">
                        <label for="service_type" class="form-label fw-semibold">Service Type <span class="text-danger">*</span></label>
                        <select name="service_type" id="service_type" class="form-select" required>
                            @foreach($serviceTypes as $type)
                                <option value="{{ $type->code }}" {{ old('service_type') == $type->code ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Service Name -->
                    <div class="col-md-4">
                        <label for="service_name" class="form-label fw-semibold">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="service_name" id="service_name" class="form-control" 
                               value="{{ old('service_name') }}" placeholder="e.g. Chest X-Ray PA View" required>
                    </div>

                    <!-- Request Date -->
                    <div class="col-md-4">
                        <label for="request_date" class="form-label fw-semibold">Request Date <span class="text-danger">*</span></label>
                        <input type="date" name="request_date" id="request_date" class="form-control" 
                               value="{{ old('request_date', date('Y-m-d')) }}" required>
                    </div>

                    <!-- Technician -->
                    <div class="col-md-6">
                        <label for="technician_id" class="form-label fw-semibold">Assigned Technician</label>
                        <select name="technician_id" id="technician_id" class="form-select select2">
                            <option value="">-- Select Technician --</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}" {{ old('technician_id') == $tech->id ? 'selected' : '' }}>
                                    {{ $tech->name }} ({{ $tech->job_title }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cost -->
                    <div class="col-md-6">
                        <label for="cost" class="form-label fw-semibold">Cost ($)</label>
                        <input type="number" step="0.01" name="cost" id="cost" class="form-control" 
                               value="{{ old('cost', 0) }}" placeholder="0.00">
                    </div>

                    <!-- Clinical Notes -->
                    <div class="col-12">
                        <label for="clinical_notes" class="form-label fw-semibold">Clinical Notes / Indication</label>
                        <textarea name="clinical_notes" id="clinical_notes" class="form-control" rows="3" 
                                  placeholder="Reason for request, clinical history, patient symptoms...">{{ old('clinical_notes') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('radiology.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Create Request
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
