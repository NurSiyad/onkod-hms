@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-medical-flag text-danger me-2"></i> Request Blood Units
            </h2>
            <small class="text-muted">Submit a clinical requisition request for a patient</small>
        </div>
        <a href="{{ route('blood_requests.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Requisitions
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('blood_requests.store') }}" method="POST">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Select Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror" required>
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                {{ $patient->first_name }} {{ $patient->last_name ?? '' }} (ID: {{ $patient->id }})
                            </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Requesting Doctor</label>
                        <select name="doctor_id" class="form-select select2 @error('doctor_id') is-invalid @enderror">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                Dr. {{ $doc->first_name }} {{ $doc->last_name ?? '' }} ({{ $doc->department->name ?? 'OPD' }})
                            </option>
                            @endforeach
                        </select>
                        @error('doctor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Blood Group Required <span class="text-danger">*</span></label>
                        <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror" required>
                            <option value="A+" {{ old('blood_group') === 'A+' ? 'selected' : '' }}>A+</option>
                            <option value="A-" {{ old('blood_group') === 'A-' ? 'selected' : '' }}>A-</option>
                            <option value="B+" {{ old('blood_group') === 'B+' ? 'selected' : '' }}>B+</option>
                            <option value="B-" {{ old('blood_group') === 'B-' ? 'selected' : '' }}>B-</option>
                            <option value="AB+" {{ old('blood_group') === 'AB+' ? 'selected' : '' }}>AB+</option>
                            <option value="AB-" {{ old('blood_group') === 'AB-' ? 'selected' : '' }}>AB-</option>
                            <option value="O+" {{ old('blood_group') === 'O+' ? 'selected' : '' }}>O+</option>
                            <option value="O-" {{ old('blood_group') === 'O-' ? 'selected' : '' }}>O-</option>
                        </select>
                        @error('blood_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4 col-lg-3">
                        <label class="form-label fw-bold">Required Units (Bags) <span class="text-danger">*</span></label>
                        <input type="number" name="required_units" class="form-control @error('required_units') is-invalid @enderror" value="{{ old('required_units', 1) }}" min="1" required>
                        @error('required_units')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4 col-lg-3">
                        <label class="form-label fw-bold">Priority Level <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            <option value="normal" {{ old('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                            <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                            <option value="emergency" {{ old('priority') === 'emergency' ? 'selected' : '' }}>Emergency</option>
                        </select>
                        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4 col-lg-3">
                        <label class="form-label fw-bold">Department</label>
                        <select name="department_id" class="form-select select2">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-12 col-lg-3">
                        <label class="form-label fw-bold">Request Date <span class="text-danger">*</span></label>
                        <input type="date" name="request_date" class="form-control @error('request_date') is-invalid @enderror" value="{{ old('request_date', date('Y-m-d')) }}" required>
                        @error('request_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Diagnosis / Reason for Transfusion</label>
                        <textarea name="diagnosis" class="form-control" rows="2" placeholder="Describe the clinical condition requiring blood transfusion">{{ old('diagnosis') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-share me-1"></i> Submit Blood Request
                </button>
                <a href="{{ route('blood_requests.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
