@extends('layouts.app')

@section('title', 'Edit Patient')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-pen text-danger me-2"></i> Edit Patient Record</h2>
            <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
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
            <form action="{{ route('patients.update', $patient->id) }}" method="POST">
                @csrf @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $patient->first_name) }}" required>
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $patient->last_name) }}" required>
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $patient->email) }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone</label>
                        <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $patient->phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Age <small class="text-muted fw-normal">(Years)</small></label>
                        <input type="number" id="patient_age" class="form-control"
                               min="0" max="150" placeholder="e.g. 25"
                               value="{{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age : '' }}">
                        <div class="form-text small text-muted">Auto-populates Date of Birth</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Date of Birth</label>
                        <input type="date" name="dob" id="patient_dob" class="form-control"
                               max="{{ date('Y-m-d') }}"
                               value="{{ old('dob', $patient->dob ? $patient->dob->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Gender <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                            <option value="">Select...</option>
                            <option value="Male" {{ old('gender', $patient->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ old('gender', $patient->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                            @if(old('gender', $patient->gender) && !in_array(old('gender', $patient->gender), ['Male', 'Female']))
                            <option value="{{ old('gender', $patient->gender) }}" selected>{{ old('gender', $patient->gender) }}</option>
                            @endif
                        </select>
                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Blood Group</label>
                        <select name="blood_group" class="form-select">
                            <option value="">Select...</option>
                            @foreach(['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg)
                            <option value="{{ $bg }}" {{ old('blood_group', $patient->blood_group) == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Address</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $patient->address) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Medical History</label>
                        <textarea name="medical_history" class="form-control" rows="4">{{ old('medical_history', $patient->medical_history) }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
{{-- Item 7: Age ↔ DOB synchronisation on the Edit Patient form.
     Convention (same as create.blade.php):
     - Age is a display/entry helper only; it is NOT submitted to the server.
       Only `dob` is persisted. The controller update() does not accept `age`.
     - On page load: DOB is pre-filled from the database; Age is calculated from it.
     - Typing in Age: estimates DOB (same leap-year logic as create form).
     - Typing in DOB: recalculates and updates the Age field.
     - Empty / invalid values: fields are cleared without errors.
--}}
document.addEventListener('DOMContentLoaded', function () {
    const ageInput = document.getElementById('patient_age');
    const dobInput = document.getElementById('patient_dob');

    if (!ageInput || !dobInput) return;

    // Age → DOB (user types in age field)
    ageInput.addEventListener('input', function () {
        const val = this.value.trim();
        if (val === '' || isNaN(val)) {
            return; // Leave DOB unchanged when age is cleared
        }
        const age = parseInt(val, 10);
        if (age < 0 || age > 150) {
            return;
        }

        const today = new Date();
        const birthYear = today.getFullYear() - age;
        const month = String(today.getMonth() + 1).padStart(2, '0');
        let day = String(today.getDate()).padStart(2, '0');

        // Handle leap-year edge case (today is Feb 29 and birth year is not a leap year)
        if (today.getMonth() === 1 && today.getDate() === 29) {
            const isLeap = (birthYear % 4 === 0 && birthYear % 100 !== 0) || (birthYear % 400 === 0);
            if (!isLeap) {
                day = '28';
            }
        }

        dobInput.value = `${birthYear}-${month}-${day}`;
    });

    // DOB → Age (user picks/changes DOB)
    dobInput.addEventListener('change', function () {
        const dob = this.value;
        if (!dob) {
            ageInput.value = '';
            return;
        }
        try {
            const birthDate = new Date(dob);
            if (isNaN(birthDate.getTime())) {
                ageInput.value = '';
                return;
            }
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const m = today.getMonth() - birthDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            ageInput.value = age >= 0 && age <= 150 ? age : '';
        } catch (e) {
            ageInput.value = '';
        }
    });
});
</script>
@endpush
