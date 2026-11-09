@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('staff_device_mappings.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Mappings
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-link text-danger me-2"></i> Add Staff Device Mapping</h2>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3" style="max-width:640px;">
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('staff_device_mappings.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Staff Member <span class="text-danger">*</span></label>
                    <select name="staff_id" class="form-select select2 @error('staff_id') is-invalid @enderror" required>
                        <option value="">— Select Staff —</option>
                        @foreach($staff as $s)
                            <option value="{{ $s->id }}" {{ old('staff_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->full_name }} ({{ $s->designation }})
                            </option>
                        @endforeach
                    </select>
                    @error('staff_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Attendance Device <span class="text-danger">*</span></label>
                    <select name="attendance_device_id" class="form-select @error('attendance_device_id') is-invalid @enderror" required>
                        <option value="">— Select Device —</option>
                        @foreach($devices as $d)
                            <option value="{{ $d->id }}"
                                {{ (old('attendance_device_id', $preselectedDeviceId) == $d->id) ? 'selected' : '' }}>
                                {{ $d->device_name }} — <span class="text-muted small">{{ $d->device_identifier }}</span>
                            </option>
                        @endforeach
                    </select>
                    @error('attendance_device_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">External User ID / PIN <span class="text-danger">*</span></label>
                    <input type="text" name="external_user_id" value="{{ old('external_user_id') }}"
                           class="form-control @error('external_user_id') is-invalid @enderror"
                           placeholder="e.g. 2, 00125, EMP-001" required maxlength="50">
                    <div class="form-text">
                        Enter the exact User ID as enrolled on the <strong>attendance device</strong>.
                        Leading zeros and alphanumeric formats are preserved exactly as entered.
                        <br>
                        <strong class="text-danger">Do not assume this equals the HMS staff ID.</strong>
                    </div>
                    @error('external_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch"
                               name="is_active" id="is_active" value="1"
                               {{ old('is_active', '1') ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_active">Active</label>
                    </div>
                    <div class="form-text">Only active mappings are used during attendance data import.</div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Mapping
                    </button>
                    <a href="{{ route('staff_device_mappings.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
