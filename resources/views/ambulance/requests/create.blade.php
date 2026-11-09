@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-fast text-danger me-2"></i> New Ambulance Dispatch
            </h2>
            <small class="text-muted">Log a new emergency transport request</small>
        </div>
        <a href="{{ route('ambulance_requests.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulance_requests.store') }}" method="POST">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <!-- Patient -->
                    <div class="col-12 border-bottom pb-2 mb-2">
                        <h5 class="fw-bold text-danger"><i class="fa-solid fa-user me-1"></i> Patient Details</h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Select Registered Patient</label>
                        <select name="patient_id" id="patient_id" class="form-select select2">
                            <option value="">-- Search / Select Patient (optional) --</option>
                            @foreach($patients as $p)
                            <option value="{{ $p->id }}" {{ old('patient_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->first_name }} {{ $p->last_name ?? '' }} (ID: {{ $p->id }})
                            </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Leave blank for unregistered walk-in / external call.</small>
                    </div>

                    <div class="col-md-6" id="patient_name_wrap">
                        <label class="form-label fw-bold">Patient Name (if unregistered)</label>
                        <input type="text" name="patient_name" class="form-control" value="{{ old('patient_name') }}" placeholder="Enter caller / patient name">
                    </div>

                    <!-- Trip Info -->
                    <div class="col-12 border-bottom pb-2 mt-2 mb-2">
                        <h5 class="fw-bold text-danger"><i class="fa-solid fa-map-location-dot me-1"></i> Dispatch Information</h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Pickup Location <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_location" class="form-control @error('pickup_location') is-invalid @enderror" value="{{ old('pickup_location') }}" placeholder="Street address or GPS coordinates" required>
                        @error('pickup_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Destination / Hospital <span class="text-danger">*</span></label>
                        <input type="text" name="destination" class="form-control @error('destination') is-invalid @enderror" value="{{ old('destination') }}" placeholder="e.g. Main Hospital Casualty" required>
                        @error('destination')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Emergency Level <span class="text-danger">*</span></label>
                        <select name="emergency_level" class="form-select @error('emergency_level') is-invalid @enderror" required>
                            <option value="low" {{ old('emergency_level') === 'low' ? 'selected' : '' }}>Low (Scheduled Transfer)</option>
                            <option value="medium" {{ old('emergency_level') === 'medium' ? 'selected' : '' }}>Medium (Urgent)</option>
                            <option value="high" {{ old('emergency_level') === 'high' ? 'selected' : '' }}>High (Emergency)</option>
                            <option value="critical" {{ old('emergency_level') === 'critical' ? 'selected' : '' }}>Critical (Life Threatening)</option>
                        </select>
                        @error('emergency_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Request Date <span class="text-danger">*</span></label>
                        <input type="date" name="request_date" class="form-control" value="{{ old('request_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Request Time <span class="text-danger">*</span></label>
                        <input type="time" name="request_time" class="form-control" value="{{ old('request_time', date('H:i')) }}" required>
                    </div>

                    <!-- Assignment -->
                    <div class="col-12 border-bottom pb-2 mt-2 mb-2">
                        <h5 class="fw-bold text-danger"><i class="fa-solid fa-truck-medical me-1"></i> Vehicle & Driver Assignment</h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Assign Vehicle (Available)</label>
                        <select name="ambulance_id" class="form-select select2">
                            <option value="">-- Assign Later --</option>
                            @foreach($ambulances as $amb)
                            <option value="{{ $amb->id }}" {{ old('ambulance_id') == $amb->id ? 'selected' : '' }}>
                                {{ $amb->vehicle_number }} – {{ $amb->brand }} {{ $amb->model }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Assign Driver</label>
                        <select name="driver_id" class="form-select select2">
                            <option value="">-- Assign Later --</option>
                            @foreach($drivers as $dr)
                            <option value="{{ $dr->id }}" {{ old('driver_id') == $dr->id ? 'selected' : '' }}>
                                {{ $dr->name }} ({{ $dr->license_number }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-paper-plane me-1"></i> Log Dispatch Request
                </button>
                <a href="{{ route('ambulance_requests.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const patientSelect = document.getElementById('patient_id');
    const nameWrap = document.getElementById('patient_name_wrap');
    function toggle() {
        nameWrap.style.display = patientSelect.value ? 'none' : 'block';
    }
    patientSelect.addEventListener('change', toggle);
    toggle();
});
</script>
@endsection
