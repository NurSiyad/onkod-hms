@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-medical text-danger me-2"></i> Register Ambulance Vehicle
            </h2>
            <small class="text-muted">Enter details to add a vehicle to the emergency fleet</small>
        </div>
        <a href="{{ route('ambulances.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Fleet
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulances.store') }}" method="POST">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Vehicle Number / Plate <span class="text-danger">*</span></label>
                        <input type="text" name="vehicle_number" class="form-control @error('vehicle_number') is-invalid @enderror" value="{{ old('vehicle_number') }}" placeholder="e.g. KBX 102Z" required>
                        @error('vehicle_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Registration / Chasis Number</label>
                        <input type="text" name="registration_number" class="form-control" value="{{ old('registration_number') }}">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Vehicle Type <span class="text-danger">*</span></label>
                        <select name="vehicle_type" class="form-select" required>
                            <option value="Basic Life Support (BLS)">Basic Life Support (BLS)</option>
                            <option value="Advanced Life Support (ALS)">Advanced Life Support (ALS)</option>
                            <option value="Patient Transport Vehicle (PTV)">Patient Transport Vehicle (PTV)</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Brand / Make <span class="text-danger">*</span></label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand') }}" placeholder="e.g. Toyota" required>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Model Name <span class="text-danger">*</span></label>
                        <input type="text" name="model" class="form-control" value="{{ old('model') }}" placeholder="e.g. Hiace" required>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Year of Manufacture</label>
                        <input type="number" name="year" class="form-control" value="{{ old('year', date('Y')) }}" min="1900">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Carrying Capacity (persons)</label>
                        <input type="number" name="capacity" class="form-control" value="{{ old('capacity', 4) }}" min="1">
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Fuel Type <span class="text-danger">*</span></label>
                        <select name="fuel_type" class="form-select" required>
                            <option value="Diesel">Diesel</option>
                            <option value="Petrol">Petrol</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="Electric">Electric</option>
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Primary Driver Assigned</label>
                        <select name="driver_id" class="form-select select2">
                            <option value="">-- Select Driver --</option>
                            @foreach($drivers as $dr)
                            <option value="{{ $dr->id }}" {{ old('driver_id') == $dr->id ? 'selected' : '' }}>
                                {{ $dr->name }} ({{ $dr->license_number }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Insurance Certificate ID</label>
                        <input type="text" name="insurance_number" class="form-control" value="{{ old('insurance_number') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Registration Expiry Date</label>
                        <input type="date" name="registration_expiry" class="form-control" value="{{ old('registration_expiry') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Next Service Due Date</label>
                        <input type="date" name="service_due_date" class="form-control" value="{{ old('service_due_date') }}">
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Current Vehicle Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="available">Available (In Depot)</option>
                            <option value="on_duty">On Duty (Dispatched)</option>
                            <option value="maintenance">Maintenance (Workshop)</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Notes / Vehicle Specs</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Register Vehicle
                </button>
                <a href="{{ route('ambulances.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
