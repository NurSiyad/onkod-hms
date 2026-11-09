@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-pen text-danger me-2"></i> Edit Operator Details
            </h2>
            <small class="text-muted">Modify ambulance driver profile details</small>
        </div>
        <a href="{{ route('ambulance_drivers.show', $driver) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulance_drivers.update', $driver) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Link with Existing Hospital Staff</label>
                        <select name="staff_id" id="staff_id" class="form-select select2">
                            <option value="">-- Select Staff Member (Optional) --</option>
                            @foreach($staff as $st)
                            <option value="{{ $st->id }}" {{ old('staff_id', $driver->staff_id) == $st->id ? 'selected' : '' }} data-name="{{ $st->first_name }} {{ $st->last_name ?? '' }}" data-phone="{{ $st->phone }}" data-emp-id="{{ $st->employee_id ?? '' }}">
                                {{ $st->first_name }} {{ $st->last_name ?? '' }} (ID: {{ $st->id }} - {{ $st->designation }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Driver Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $driver->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Employee ID</label>
                        <input type="text" name="employee_id" id="employee_id" class="form-control" value="{{ old('employee_id', $driver->employee_id) }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">License Number <span class="text-danger">*</span></label>
                        <input type="text" name="license_number" class="form-control @error('license_number') is-invalid @enderror" value="{{ old('license_number', $driver->license_number) }}" required>
                        @error('license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">License Expiry Date <span class="text-danger">*</span></label>
                        <input type="date" name="license_expiry" class="form-control @error('license_expiry') is-invalid @enderror" value="{{ old('license_expiry', $driver->license_expiry ? $driver->license_expiry->format('Y-m-d') : '') }}" required>
                        @error('license_expiry')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $driver->phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters." required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Driver Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', $driver->status) === 'active' ? 'selected' : '' }}>Active / Available</option>
                            <option value="inactive" {{ old('status', $driver->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ old('status', $driver->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Residential Address</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $driver->address) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $driver->emergency_contact_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" class="form-control @error('emergency_contact_phone') is-invalid @enderror" value="{{ old('emergency_contact_phone', $driver->emergency_contact_phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('emergency_contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
                <a href="{{ route('ambulance_drivers.show', $driver) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
