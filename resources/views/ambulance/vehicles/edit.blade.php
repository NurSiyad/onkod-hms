@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-ramp-box text-danger me-2"></i> Edit Ambulance Vehicle
            </h2>
            <small class="text-muted">Modify registration or assignment specifications</small>
        </div>
        <a href="{{ route('ambulances.show', $ambulance) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Vehicle
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulances.update', $ambulance) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Vehicle Number / Plate <span class="text-danger">*</span></label>
                        <input type="text" name="vehicle_number" class="form-control @error('vehicle_number') is-invalid @enderror" value="{{ old('vehicle_number', $ambulance->vehicle_number) }}" required>
                        @error('vehicle_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Registration / Chasis Number</label>
                        <input type="text" name="registration_number" class="form-control" value="{{ old('registration_number', $ambulance->registration_number) }}">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Vehicle Type <span class="text-danger">*</span></label>
                        <select name="vehicle_type" class="form-select" required>
                            <option value="Basic Life Support (BLS)" {{ old('vehicle_type', $ambulance->vehicle_type) === 'Basic Life Support (BLS)' ? 'selected' : '' }}>Basic Life Support (BLS)</option>
                            <option value="Advanced Life Support (ALS)" {{ old('vehicle_type', $ambulance->vehicle_type) === 'Advanced Life Support (ALS)' ? 'selected' : '' }}>Advanced Life Support (ALS)</option>
                            <option value="Patient Transport Vehicle (PTV)" {{ old('vehicle_type', $ambulance->vehicle_type) === 'Patient Transport Vehicle (PTV)' ? 'selected' : '' }}>Patient Transport Vehicle (PTV)</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Brand / Make <span class="text-danger">*</span></label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand', $ambulance->brand) }}" required>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Model Name <span class="text-danger">*</span></label>
                        <input type="text" name="model" class="form-control" value="{{ old('model', $ambulance->model) }}" required>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Year of Manufacture</label>
                        <input type="number" name="year" class="form-control" value="{{ old('year', $ambulance->year) }}" min="1900">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Carrying Capacity (persons)</label>
                        <input type="number" name="capacity" class="form-control" value="{{ old('capacity', $ambulance->capacity) }}" min="1">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Fuel Type <span class="text-danger">*</span></label>
                        <select name="fuel_type" class="form-select" required>
                            <option value="Diesel" {{ old('fuel_type', $ambulance->fuel_type) === 'Diesel' ? 'selected' : '' }}>Diesel</option>
                            <option value="Petrol" {{ old('fuel_type', $ambulance->fuel_type) === 'Petrol' ? 'selected' : '' }}>Petrol</option>
                            <option value="Hybrid" {{ old('fuel_type', $ambulance->fuel_type) === 'Hybrid' ? 'selected' : '' }}>Hybrid</option>
                            <option value="Electric" {{ old('fuel_type', $ambulance->fuel_type) === 'Electric' ? 'selected' : '' }}>Electric</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Primary Driver Assigned</label>
                        <select name="driver_id" class="form-select select2">
                            <option value="">-- Select Driver --</option>
                            @foreach($drivers as $dr)
                            <option value="{{ $dr->id }}" {{ old('driver_id', $ambulance->driver_id) == $dr->id ? 'selected' : '' }}>
                                {{ $dr->name }} ({{ $dr->license_number }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Insurance Certificate ID</label>
                        <input type="text" name="insurance_number" class="form-control" value="{{ old('insurance_number', $ambulance->insurance_number) }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Registration Expiry Date</label>
                        <input type="date" name="registration_expiry" class="form-control" value="{{ old('registration_expiry', $ambulance->registration_expiry ? $ambulance->registration_expiry->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Next Service Due Date</label>
                        <input type="date" name="service_due_date" class="form-control" value="{{ old('service_due_date', $ambulance->service_due_date ? $ambulance->service_due_date->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Current Vehicle Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="available" {{ old('status', $ambulance->status) === 'available' ? 'selected' : '' }}>Available (In Depot)</option>
                            <option value="on_duty" {{ old('status', $ambulance->status) === 'on_duty' ? 'selected' : '' }}>On Duty (Dispatched)</option>
                            <option value="maintenance" {{ old('status', $ambulance->status) === 'maintenance' ? 'selected' : '' }}>Maintenance (Workshop)</option>
                            <option value="inactive" {{ old('status', $ambulance->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Notes / Vehicle Specs</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $ambulance->notes) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
                <a href="{{ route('ambulances.show', $ambulance) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
