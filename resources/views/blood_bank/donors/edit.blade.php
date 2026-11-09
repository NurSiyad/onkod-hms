@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-pen text-danger me-2"></i> Edit Blood Donor Details
            </h2>
            <small class="text-muted">Modify donor profile information</small>
        </div>
        <a href="{{ route('blood_donors.show', $donor) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('blood_donors.update', $donor) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <div class="row g-3">
                    <!-- Personal Info Section -->
                    <div class="col-12 border-bottom pb-2 mb-2">
                        <h5 class="fw-bold text-danger"><i class="fa-solid fa-user me-1"></i> Personal Information</h5>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $donor->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3 col-lg-2">
                        <label class="form-label fw-bold">Gender <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                            <option value="male" {{ old('gender', $donor->gender) === 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $donor->gender) === 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ old('gender', $donor->gender) === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3 col-lg-2">
                        <label class="form-label fw-bold">Age <span class="text-danger">*</span></label>
                        <input type="number" name="age" class="form-control @error('age') is-invalid @enderror" value="{{ old('age', $donor->age) }}" min="1" max="120" required>
                        @error('age')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Date of Birth <span class="text-danger">*</span></label>
                        <input type="date" name="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob', $donor->dob ? $donor->dob->format('Y-m-d') : '') }}" required>
                        @error('dob')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Blood Group <span class="text-danger">*</span></label>
                        <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror" required>
                            <option value="A+" {{ old('blood_group', $donor->blood_group) === 'A+' ? 'selected' : '' }}>A+</option>
                            <option value="A-" {{ old('blood_group', $donor->blood_group) === 'A-' ? 'selected' : '' }}>A-</option>
                            <option value="B+" {{ old('blood_group', $donor->blood_group) === 'B+' ? 'selected' : '' }}>B+</option>
                            <option value="B-" {{ old('blood_group', $donor->blood_group) === 'B-' ? 'selected' : '' }}>B-</option>
                            <option value="AB+" {{ old('blood_group', $donor->blood_group) === 'AB+' ? 'selected' : '' }}>AB+</option>
                            <option value="AB-" {{ old('blood_group', $donor->blood_group) === 'AB-' ? 'selected' : '' }}>AB-</option>
                            <option value="O+" {{ old('blood_group', $donor->blood_group) === 'O+' ? 'selected' : '' }}>O+</option>
                            <option value="O-" {{ old('blood_group', $donor->blood_group) === 'O-' ? 'selected' : '' }}>O-</option>
                        </select>
                        @error('blood_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Weight (kg) <span class="text-danger">*</span></label>
                        <input type="number" name="weight" step="0.1" class="form-control @error('weight') is-invalid @enderror" value="{{ old('weight', $donor->weight) }}" min="20" max="300" required>
                        @error('weight')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $donor->phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters." required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $donor->email) }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <!-- Medical & Identification Info -->
                    <div class="col-12 border-bottom pb-2 mt-4 mb-2">
                        <h5 class="fw-bold text-danger"><i class="fa-solid fa-id-card me-1"></i> Details & Verification</h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">National ID / Passport</label>
                        <input type="text" name="national_id" class="form-control @error('national_id') is-invalid @enderror" value="{{ old('national_id', $donor->national_id) }}">
                        @error('national_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Eligibility Status <span class="text-danger">*</span></label>
                        <select name="eligibility_status" class="form-select @error('eligibility_status') is-invalid @enderror" required>
                            <option value="eligible" {{ old('eligibility_status', $donor->eligibility_status) === 'eligible' ? 'selected' : '' }}>Eligible</option>
                            <option value="temporary_ineligible" {{ old('eligibility_status', $donor->eligibility_status) === 'temporary_ineligible' ? 'selected' : '' }}>Temporarily Ineligible</option>
                            <option value="permanently_ineligible" {{ old('eligibility_status', $donor->eligibility_status) === 'permanently_ineligible' ? 'selected' : '' }}>Permanently Ineligible</option>
                        </select>
                        @error('eligibility_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $donor->emergency_contact_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" class="form-control @error('emergency_contact_phone') is-invalid @enderror" value="{{ old('emergency_contact_phone', $donor->emergency_contact_phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('emergency_contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Residential Address</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address', $donor->address) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Medical History / Risk Factors</label>
                        <textarea name="medical_history" class="form-control" rows="2">{{ old('medical_history', $donor->medical_history) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $donor->notes) }}</textarea>
                    </div>

                    <div class="col-md-6 mt-3">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="status" id="status" value="1" {{ old('status', $donor->status) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="status">Active Status</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Update Details
                </button>
                <a href="{{ route('blood_donors.show', $donor) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
