@extends('layouts.app')

@section('title', 'Add Staff Member')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-plus text-danger me-2"></i> Add Staff Member</h2>
        <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('staff.store') }}" method="POST">
                @csrf
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" required>
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" required>
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone</label>
                        <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Designation <span class="text-danger">*</span></label>
                        <select name="designation" class="form-select @error('designation') is-invalid @enderror" required>
                            <option value="">Select Designation...</option>
                            @foreach($designations as $d)
                            <option value="{{ $d }}" {{ old('designation') == $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">N/A / No Department</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Specialization</label>
                        <input type="text" name="specialization" class="form-control" value="{{ old('specialization') }}" placeholder="e.g. Cardiology, Pediatrics">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Years of Experience</label>
                        <input type="number" name="experience_years" class="form-control" value="{{ old('experience_years', 0) }}" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Basic Salary</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" name="basic_salary" class="form-control @error('basic_salary') is-invalid @enderror" value="{{ old('basic_salary', 0) }}" min="0">
                            @error('basic_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Clock In Time <span class="text-danger">*</span></label>
                        <input type="time" name="clock_in_time" class="form-control @error('clock_in_time') is-invalid @enderror" value="{{ old('clock_in_time', '08:00') }}" required>
                        <small class="text-muted">Official daily start time (e.g. 08:00 AM)</small>
                        @error('clock_in_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Clock Out Time <span class="text-danger">*</span></label>
                        <input type="time" name="clock_out_time" class="form-control @error('clock_out_time') is-invalid @enderror" value="{{ old('clock_out_time', '17:00') }}" required>
                        <small class="text-muted">Official daily end time (e.g. 05:00 PM)</small>
                        @error('clock_out_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Late Grace Period (Minutes)</label>
                        <div class="input-group">
                            <input type="number" name="late_grace_period"
                                   class="form-control @error('late_grace_period') is-invalid @enderror"
                                   value="{{ old('late_grace_period', 15) }}"
                                   min="0" max="180" step="1">
                            <span class="input-group-text">min</span>
                        </div>
                        <small class="text-muted">Minutes after scheduled clock-in before marked as <strong>Late</strong>. Default: 15 min.</small>
                        @error('late_grace_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mt-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_system_access" id="hasAccess" value="1" {{ old('has_system_access') ? 'checked' : '' }} onchange="toggleAccessSection()">
                            <label class="form-check-label fw-bold" for="hasAccess">Grant System Login Access</label>
                        </div>
                        <small class="text-muted ms-4">If enabled, a user account is created with the default password <strong>password</strong>.</small>
                    </div>

                    {{-- System Role selection section --}}
                    <div class="col-md-6" id="systemRoleSection" style="{{ old('has_system_access') ? '' : 'display:none;' }}">
                        <label class="form-label fw-bold">System Role <span class="text-danger">*</span></label>
                        <select name="system_role" class="form-select @error('system_role') is-invalid @enderror">
                            <option value="">Select System Role...</option>
                            @foreach($roles as $role)
                            <option value="{{ $role->slug }}" {{ old('system_role') == $role->slug ? 'selected' : '' }}>
                                {{ $role->name }} ({{ $role->slug }})
                            </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Defines portal access and sidebar permissions for this staff member.</small>
                        @error('system_role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Add Staff Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAccessSection() {
    const checked = document.getElementById('hasAccess').checked;
    const roleSec = document.getElementById('systemRoleSection');
    if (roleSec) roleSec.style.display = checked ? '' : 'none';
}
</script>
@endsection
