@extends('layouts.app')

@section('title', 'Edit Staff Member')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-pen text-danger me-2"></i> Edit Staff Member</h2>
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
            <form action="{{ route('staff.update', $staff) }}" method="POST">
                @csrf @method('PUT')

                {{-- Section 1: Personal Information --}}
                <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-id-card me-2 text-danger"></i>Personal Information</h6>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $staff->first_name) }}" required>
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $staff->last_name) }}" required>
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $staff->email) }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone</label>
                        <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $staff->phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Designation <span class="text-danger">*</span></label>
                        <select name="designation" class="form-select @error('designation') is-invalid @enderror" required>
                            @foreach($designations as $d)
                            <option value="{{ $d }}" {{ old('designation', $staff->designation) == $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">N/A / No Department</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $staff->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Specialization</label>
                        <input type="text" name="specialization" class="form-control" value="{{ old('specialization', $staff->specialization) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Years of Experience</label>
                        <input type="number" name="experience_years" class="form-control" value="{{ old('experience_years', $staff->experience_years) }}" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Basic Salary</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" name="basic_salary" class="form-control @error('basic_salary') is-invalid @enderror" value="{{ old('basic_salary', $staff->basic_salary) }}" min="0">
                            @error('basic_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                {{-- Section 2: Working Schedule --}}
                <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-clock me-2 text-danger"></i>Working Schedule</h6>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Clock In Time <span class="text-danger">*</span></label>
                        <input type="time" name="clock_in_time" class="form-control @error('clock_in_time') is-invalid @enderror" value="{{ old('clock_in_time', $staff->schedule_clock_in) }}" required>
                        <small class="text-muted">Official daily start time (e.g. 08:00 AM)</small>
                        @error('clock_in_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Clock Out Time <span class="text-danger">*</span></label>
                        <input type="time" name="clock_out_time" class="form-control @error('clock_out_time') is-invalid @enderror" value="{{ old('clock_out_time', $staff->schedule_clock_out) }}" required>
                        <small class="text-muted">Official daily end time (e.g. 05:00 PM)</small>
                        @error('clock_out_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Late Grace Period (Minutes)</label>
                        <div class="input-group">
                            <input type="number" name="late_grace_period"
                                   class="form-control @error('late_grace_period') is-invalid @enderror"
                                   value="{{ old('late_grace_period', $staff->late_grace_period ?? 15) }}"
                                   min="0" max="180" step="1">
                            <span class="input-group-text">min</span>
                        </div>
                        <small class="text-muted">Minutes after scheduled clock-in before marked as <strong>Late</strong>. Default: 15 min.</small>
                        @error('late_grace_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr class="my-4">

                {{-- Section 3: Status & System Access --}}
                <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-shield-halved me-2 text-danger"></i>Status & System Access</h6>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Employment Status</label>
                        <div class="d-flex gap-3 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusActive" value="1" {{ old('status', $staff->status) == 1 ? 'checked' : '' }}>
                                <label class="form-check-label text-success fw-semibold" for="statusActive"><i class="fa-solid fa-circle-check me-1"></i> Active</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusInactive" value="0" {{ old('status', $staff->status) == 0 ? 'checked' : '' }}>
                                <label class="form-check-label text-secondary fw-semibold" for="statusInactive"><i class="fa-solid fa-circle-xmark me-1"></i> Inactive</label>
                            </div>
                        </div>
                        <small class="text-muted">Inactive staff cannot be assigned to new appointments.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">System Login Access</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input" type="checkbox" role="switch" name="has_system_access" id="hasSystemAccess" value="1"
                                {{ old('has_system_access', $staff->has_system_access) ? 'checked' : '' }}
                                onchange="toggleAccessSection()">
                            <label class="form-check-label fw-semibold" for="hasSystemAccess">
                                Grant access to HMS portal
                            </label>
                        </div>
                        <small class="text-muted">Enabling this will create a system login account for this staff member.</small>
                    </div>

                    {{-- System Role (only visible when access is granted) --}}
                    <div class="col-md-6" id="systemRoleSection" style="{{ old('has_system_access', $staff->has_system_access) ? '' : 'display:none;' }}">
                        <label class="form-label fw-bold">System Role</label>
                        <select name="system_role" class="form-select">
                            <option value="">Select System Role...</option>
                            @foreach($roles as $role)
                            <option value="{{ $role->slug }}" {{ old('system_role', $staff->user?->role) == $role->slug ? 'selected' : '' }}>
                                {{ $role->name }} ({{ $role->slug }})
                            </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Defines portal access and sidebar permissions.</small>
                    </div>
                </div>

                {{-- Section 3: Change/Set Password --}}
                <div id="passwordSection" style="{{ old('has_system_access', $staff->has_system_access) ? '' : 'display:none;' }}">
                    <hr class="my-4">
                    <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-key me-2 text-danger"></i>Password &amp; Security</h6>
                    <div class="alert alert-light border border-warning-subtle py-2">
                        <small class="text-muted"><i class="fa-solid fa-circle-info me-1 text-warning"></i> 
                            {{ $staff->user_id ? 'Leave blank to keep current password.' : 'Enter password for new login account.' }}
                        </small>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Password</label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="newPassword" class="form-control @error('new_password') is-invalid @enderror" placeholder="Password (min. 8 chars)">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('newPassword', 'eyeNew')">
                                    <i class="fa-solid fa-eye" id="eyeNew"></i>
                                </button>
                            </div>
                            @error('new_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" name="new_password_confirmation" id="confirmPassword" class="form-control" placeholder="Confirm password">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('confirmPassword', 'eyeConfirm')">
                                    <i class="fa-solid fa-eye" id="eyeConfirm"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAccessSection() {
    const checked = document.getElementById('hasSystemAccess').checked;
    const roleSec = document.getElementById('systemRoleSection');
    const pwdSec  = document.getElementById('passwordSection');
    if (roleSec) roleSec.style.display = checked ? '' : 'none';
    if (pwdSec)  pwdSec.style.display  = checked ? '' : 'none';
}

function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}
</script>
@endsection
