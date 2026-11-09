@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Dispatch: {{ $request->request_number }}
            </h2>
            <small class="text-muted">Update request details or reassign vehicle/driver</small>
        </div>
        <a href="{{ route('ambulance_requests.show', $request) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('ambulance_requests.update', $request) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Registered Patient</label>
                        <select name="patient_id" class="form-select select2">
                            <option value="">-- None / External --</option>
                            @foreach($patients as $p)
                            <option value="{{ $p->id }}" {{ old('patient_id', $request->patient_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->first_name }} {{ $p->last_name ?? '' }} (ID: {{ $p->id }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Patient Name (if unregistered)</label>
                        <input type="text" name="patient_name" class="form-control" value="{{ old('patient_name', $request->patient_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Pickup Location <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_location" class="form-control" value="{{ old('pickup_location', $request->pickup_location) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Destination <span class="text-danger">*</span></label>
                        <input type="text" name="destination" class="form-control" value="{{ old('destination', $request->destination) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Emergency Level <span class="text-danger">*</span></label>
                        <select name="emergency_level" class="form-select" required>
                            <option value="low" {{ old('emergency_level', $request->emergency_level) === 'low' ? 'selected' : '' }}>Low (Scheduled Transfer)</option>
                            <option value="medium" {{ old('emergency_level', $request->emergency_level) === 'medium' ? 'selected' : '' }}>Medium (Urgent)</option>
                            <option value="high" {{ old('emergency_level', $request->emergency_level) === 'high' ? 'selected' : '' }}>High (Emergency)</option>
                            <option value="critical" {{ old('emergency_level', $request->emergency_level) === 'critical' ? 'selected' : '' }}>Critical (Life Threatening)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Assign Vehicle</label>
                        <select name="ambulance_id" class="form-select select2">
                            <option value="">-- None --</option>
                            @foreach($ambulances as $amb)
                            <option value="{{ $amb->id }}" {{ old('ambulance_id', $request->ambulance_id) == $amb->id ? 'selected' : '' }}>
                                {{ $amb->vehicle_number }} – {{ $amb->brand }} {{ $amb->model }} ({{ ucfirst($amb->status) }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Assign Driver</label>
                        <select name="driver_id" class="form-select select2">
                            <option value="">-- None --</option>
                            @foreach($drivers as $dr)
                            <option value="{{ $dr->id }}" {{ old('driver_id', $request->driver_id) == $dr->id ? 'selected' : '' }}>
                                {{ $dr->name }} ({{ $dr->license_number }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Request Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="pending" {{ old('status', $request->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="assigned" {{ old('status', $request->status) === 'assigned' ? 'selected' : '' }}>Assigned</option>
                            <option value="on_route" {{ old('status', $request->status) === 'on_route' ? 'selected' : '' }}>On Route</option>
                            <option value="arrived" {{ old('status', $request->status) === 'arrived' ? 'selected' : '' }}>Arrived at Scene</option>
                            <option value="completed" {{ old('status', $request->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $request->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
                <a href="{{ route('ambulance_requests.show', $request) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
