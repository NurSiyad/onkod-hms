@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user-gear text-danger me-2"></i> Edit User Account</h2>
                <a href="{{ route('users.index') }}" class="btn btn-light border"><i class="fa-solid fa-arrow-left me-1"></i> Back to Users</a>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-start border-4 border-success mb-4" role="alert">
                    <i class="fa-solid fa-circle-check me-2 text-success animate__animated animate__bounceIn"></i>
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-start border-4 border-danger mb-4" role="alert">
                    <i class="fa-solid fa-circle-xmark me-2 text-danger animate__animated animate__shakeX"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="row g-4">
                {{-- Left Column: User Avatar --}}
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 rounded-3 text-center h-100">
                        <div class="card-header bg-white border-bottom pt-4 pb-2 text-start">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-camera text-muted me-2"></i> User Profile Picture</h5>
                        </div>
                        <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center">
                            <div class="mb-4 position-relative d-inline-block">
                                <img src="{{ $user->avatar_url }}" alt="Profile Avatar" id="avatar-preview" class="rounded-circle shadow-sm border border-3 border-light flex-shrink-0" style="width: 140px; height: 140px; min-width: 140px; min-height: 140px; aspect-ratio: 1 / 1; object-fit: cover;">
                                @if($user->avatar)
                                    <form action="{{ route('root_admin.users.avatar.remove', $user->id) }}" method="POST" id="remove-avatar-form" class="position-absolute" style="top: 0; right: 0;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger rounded-circle shadow" title="Remove photo" onclick="return confirm('Are you sure you want to remove this user\'s profile picture?')">
                                            <i class="fa-solid fa-times"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            
                            <form action="{{ route('root_admin.users.avatar', $user->id) }}" method="POST" enctype="multipart/form-data" class="w-100">
                                @csrf
                                <div class="mb-3 w-100">
                                    <label for="avatar-input" class="btn btn-sm btn-outline-secondary w-100 mb-2 py-2">
                                        <i class="fa-solid fa-image me-1"></i> Choose Photo
                                    </label>
                                    <input type="file" name="avatar" id="avatar-input" class="d-none @error('avatar') is-invalid @enderror" accept="image/*" required>
                                    @error('avatar')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text small text-muted">Supports JPG, PNG, WebP, GIF. Max 2MB.</div>
                                </div>
                                <button type="submit" class="btn btn-danger-custom btn-sm w-100 shadow-sm py-2 d-none animate__animated animate__fadeInUp" id="save-avatar-btn">
                                    <i class="fa-solid fa-circle-check me-1"></i> Upload Photo
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Right Column: User Info Form --}}
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-header bg-white border-bottom pt-4 pb-2">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-id-card text-muted me-2"></i> Account Details</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('users.update', $user->id) }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                                            <input type="text" class="form-control border-start-0 @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="email" class="form-label small fw-bold text-muted">Email Address <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-envelope text-muted"></i></span>
                                            <input type="email" class="form-control border-start-0 @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="phone" class="form-label small fw-bold text-muted">Phone Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-phone text-muted"></i></span>
                                            <input type="tel" class="form-control border-start-0 @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                                            @error('phone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="role" class="form-label small fw-bold text-muted">System Role <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-shield text-muted"></i></span>
                                            <select class="form-select border-start-0 @error('role') is-invalid @enderror" id="role" name="role" required>
                                                @foreach($roles as $role)
                                                    <option value="{{ $role->slug }}" {{ old('role', $user->role) == $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('role')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="status" class="form-label small fw-bold text-muted">Status <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-circle-info text-muted"></i></span>
                                            <select class="form-select border-start-0 @error('status') is-invalid @enderror" id="status" name="status" required>
                                                <option value="1" {{ old('status', $user->status) == '1' ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ old('status', $user->status) == '0' ? 'selected' : '' }}>Deactivated</option>
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="default_landing_page" class="form-label small fw-bold text-muted">Default Landing Page</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-compass text-muted"></i></span>
                                            <select class="form-select border-start-0 @error('default_landing_page') is-invalid @enderror" id="default_landing_page" name="default_landing_page">
                                                <option value="">Default (Dashboard)</option>
                                                @foreach($landingPageGroups as $groupLabel => $items)
                                                    <optgroup label="{{ $groupLabel }}">
                                                        @foreach($items as $menuKey => $displayLabel)
                                                            <option value="{{ $menuKey }}" {{ old('default_landing_page', $user->default_landing_page) === $menuKey ? 'selected' : '' }}>{{ $displayLabel }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                            @error('default_landing_page')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-text small text-muted">Starting page for this user after login.</div>
                                    </div>

                                    <div class="col-12">
                                        <label for="address" class="form-label small fw-bold text-muted">Home Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-location-dot text-muted"></i></span>
                                            <textarea class="form-control border-start-0 @error('address') is-invalid @enderror" id="address" name="address" rows="2">{{ old('address', $user->address) }}</textarea>
                                            @error('address')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="border-top pt-4 mb-4">
                                    <h5 class="fw-bold text-danger mb-3"><i class="fa-solid fa-key me-2"></i> Update Password (Optional)</h5>
                                    <p class="text-muted small">Leave blank if you do not want to change the user's password.</p>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="password" class="form-label small fw-bold text-muted">New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-key text-muted"></i></span>
                                                <input type="password" class="form-control border-start-0 @error('password') is-invalid @enderror" id="password" name="password" placeholder="Min 8 characters">
                                                @error('password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="password_confirmation" class="form-label small fw-bold text-muted">Confirm New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-key text-muted"></i></span>
                                                <input type="password" class="form-control border-start-0" id="password_confirmation" name="password_confirmation" placeholder="Re-enter new password">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                                    <a href="{{ route('users.index') }}" class="btn btn-light border"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                                    <button type="submit" class="btn btn-danger-custom py-2 px-3"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const avatarInput = document.getElementById('avatar-input');
    const avatarPreview = document.getElementById('avatar-preview');
    const saveAvatarBtn = document.getElementById('save-avatar-btn');

    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    avatarPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
                saveAvatarBtn.classList.remove('d-none');
                saveAvatarBtn.style.display = 'block';
            }
        });
    }

    const roleSelect = document.getElementById('role');
    const landingSelect = document.getElementById('default_landing_page');
    if (roleSelect && landingSelect) {
        const currentUserId = "{{ $user->id }}";
        roleSelect.addEventListener('change', function() {
            const selectedRole = this.value;
            if (!selectedRole) return;

            fetch(`{{ route('users.landing_pages.json') }}?role=${encodeURIComponent(selectedRole)}&user_id=${encodeURIComponent(currentUserId)}`)
                .then(res => res.json())
                .then(data => {
                    const groups = data.groups || {};
                    const currentVal = landingSelect.value;
                    landingSelect.innerHTML = '<option value="">Default (Dashboard)</option>';

                    for (const [groupLabel, items] of Object.entries(groups)) {
                        const optgroup = document.createElement('optgroup');
                        optgroup.label = groupLabel;
                        for (const [key, label] of Object.entries(items)) {
                            const opt = document.createElement('option');
                            opt.value = key;
                            opt.textContent = label;
                            if (key === currentVal) {
                                opt.selected = true;
                            }
                            optgroup.appendChild(opt);
                        }
                        landingSelect.appendChild(optgroup);
                    }
                })
                .catch(err => console.error('Failed to load landing pages for role:', err));
        });
    }
});
</script>
@endsection
