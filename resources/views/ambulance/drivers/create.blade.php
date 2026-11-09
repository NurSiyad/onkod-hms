@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-id-card text-danger me-2"></i> Register Ambulance Operator
            </h2>
            <small class="text-muted">Enter details to add a driver to the database</small>
        </div>
        <a href="{{ route('ambulance_drivers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Drivers
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulance_drivers.store') }}" method="POST">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Link with Existing Hospital Staff</label>
                        <select name="staff_id" id="staff_id" class="form-select select2">
                            <option value="">-- Select Staff Member (Optional) --</option>
                            @foreach($staff as $st)
                            <option value="{{ $st->id }}" data-name="{{ $st->first_name }} {{ $st->last_name ?? '' }}" data-phone="{{ $st->phone }}" data-emp-id="{{ $st->employee_id ?? '' }}">
                                {{ $st->first_name }} {{ $st->last_name ?? '' }} (ID: {{ $st->id }} - {{ $st->designation }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Driver Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Employee ID</label>
                        <input type="text" name="employee_id" id="employee_id" class="form-control" value="{{ old('employee_id') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">License Number <span class="text-danger">*</span></label>
                        <input type="text" name="license_number" class="form-control @error('license_number') is-invalid @enderror" value="{{ old('license_number') }}" required>
                        @error('license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">License Expiry Date <span class="text-danger">*</span></label>
                        <input type="date" name="license_expiry" class="form-control @error('license_expiry') is-invalid @enderror" value="{{ old('license_expiry') }}" required>
                        @error('license_expiry')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters." required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Driver Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active">Active / Available</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Residential Address</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" class="form-control @error('emergency_contact_phone') is-invalid @enderror" value="{{ old('emergency_contact_phone') }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('emergency_contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Register Operator
                </button>
                <a href="{{ route('ambulance_drivers.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const staffSelect = document.getElementById('staff_id');
    const nameInput   = document.getElementById('name');
    const phoneInput  = document.getElementById('phone');
    const empInput    = document.getElementById('employee_id');

    staffSelect.addEventListener('change', function() {
        const option = staffSelect.options[staffSelect.selectedIndex];
        if (option.value) {
            nameInput.value  = option.getAttribute('data-name') || '';
            phoneInput.value = option.getAttribute('data-phone') || '';
            empInput.value   = option.getAttribute('data-emp-id') || '';
        }
    });
});
</script>
@endsection
