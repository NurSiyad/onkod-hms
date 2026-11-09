@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-plus text-danger me-2"></i> Register New User</h2>
        <a href="{{ route('users.index') }}" class="btn btn-light border"><i class="fa-solid fa-arrow-left me-1"></i> Back to Roster</a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="John Doe" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="john@example.com" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" placeholder="+1 234-567-890" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="role" class="form-label">System Role <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                            <option value="" selected disabled>Select Role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->slug }}" {{ old('role') == $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required placeholder="Min 8 characters">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required placeholder="Re-enter password">
                    </div>

                    <div class="col-md-6">
                        <label for="default_landing_page" class="form-label">Default Landing Page</label>
                        <select class="form-select @error('default_landing_page') is-invalid @enderror" id="default_landing_page" name="default_landing_page">
                            <option value="">Default (Dashboard)</option>
                        </select>
                        @error('default_landing_page')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text small text-muted">Starting page for this user after login.</div>
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Home Address</label>
                        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="Street, City, Postcode">{{ old('address') }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="{{ route('users.index') }}" class="btn btn-light border"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                    <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-floppy-disk me-1"></i> Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    const landingSelect = document.getElementById('default_landing_page');
    if (!roleSelect || !landingSelect) return;

    const initialOldValue = "{{ old('default_landing_page') }}";

    function updateLandingPages(selectedRole, selectedVal) {
        if (!selectedRole) {
            landingSelect.innerHTML = '<option value="">Default (Dashboard)</option>';
            return;
        }

        fetch(`{{ route('users.landing_pages.json') }}?role=${encodeURIComponent(selectedRole)}`)
            .then(res => res.json())
            .then(data => {
                const groups = data.groups || {};
                landingSelect.innerHTML = '<option value="">Default (Dashboard)</option>';

                for (const [groupLabel, items] of Object.entries(groups)) {
                    const optgroup = document.createElement('optgroup');
                    optgroup.label = groupLabel;
                    for (const [key, label] of Object.entries(items)) {
                        const opt = document.createElement('option');
                        opt.value = key;
                        opt.textContent = label;
                        if (key === selectedVal) {
                            opt.selected = true;
                        }
                        optgroup.appendChild(opt);
                    }
                    landingSelect.appendChild(optgroup);
                }
            })
            .catch(err => console.error('Failed to load landing pages for role:', err));
    }

    roleSelect.addEventListener('change', function() {
        updateLandingPages(this.value, landingSelect.value);
    });

    if (roleSelect.value) {
        updateLandingPages(roleSelect.value, initialOldValue);
    }
});
</script>
@endsection
