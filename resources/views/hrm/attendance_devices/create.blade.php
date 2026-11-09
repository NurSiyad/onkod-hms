@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance_devices.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Devices
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-fingerprint text-danger me-2"></i> Add Attendance Device</h2>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3" style="max-width:640px;">
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('attendance_devices.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Device Identifier <span class="text-danger">*</span></label>
                    <input type="text" name="device_identifier" value="{{ old('device_identifier') }}"
                           class="form-control @error('device_identifier') is-invalid @enderror"
                           placeholder="e.g. A2NC212060045" required maxlength="100">
                    <div class="form-text">Enter the hardware <strong>serial number</strong> exactly as it appears in the device's USB export filename. This is the stable, permanent identity for this device.</div>
                    @error('device_identifier')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Device Name / Location <span class="text-danger">*</span></label>
                    <input type="text" name="device_name" value="{{ old('device_name') }}"
                           class="form-control @error('device_name') is-invalid @enderror"
                           placeholder="e.g. Main Entrance K14" required maxlength="150">
                    <div class="form-text">A human-readable label to identify this device in the HMS.</div>
                    @error('device_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Model / Manufacturer</label>
                    <input type="text" name="model_name" value="{{ old('model_name') }}"
                           class="form-control @error('model_name') is-invalid @enderror"
                           placeholder="e.g. ZKTeco K14" maxlength="150">
                    @error('model_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Device
                    </button>
                    <a href="{{ route('attendance_devices.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
