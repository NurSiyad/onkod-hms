@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user-gear text-danger me-2"></i> Account Settings</h2>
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
                {{-- Left column: Profile Picture --}}
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 rounded-3 text-center h-100">
                        <div class="card-header bg-white border-bottom pt-4 pb-2 text-start">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-camera text-muted me-2"></i> Profile Picture</h5>
                        </div>
                        <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center">
                            <div class="mb-4 position-relative d-inline-block">
                                <img src="{{ $user->avatar_url }}" alt="Profile Avatar" id="avatar-preview" class="rounded-circle shadow-sm border border-3 border-light flex-shrink-0" style="width: 140px; height: 140px; min-width: 140px; min-height: 140px; aspect-ratio: 1 / 1; object-fit: cover;">
                                @if($user->avatar)
                                    <form action="{{ route('profile.avatar.remove') }}" method="POST" id="remove-avatar-form" class="position-absolute" style="top: 0; right: 0;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger rounded-circle shadow" title="Remove photo" onclick="return confirm('Are you sure you want to remove your profile picture?')">
                                            <i class="fa-solid fa-times"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            
                            <form action="{{ route('profile.avatar.update') }}" method="POST" enctype="multipart/form-data" class="w-100">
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

                {{-- Right column: Profile Details --}}
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-white border-bottom pt-4 pb-2">
                            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-id-card text-muted me-2"></i> Personal Information</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('profile.update') }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="row g-3">
                                    <!-- Name -->
                                    <div class="col-md-6">
                                        <label for="name" class="form-label small fw-bold text-muted">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                                            <input type="text" class="form-control border-start-0 @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Email -->
                                    <div class="col-md-6">
                                        <label for="email" class="form-label small fw-bold text-muted">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-envelope text-muted"></i></span>
                                            <input type="email" class="form-control border-start-0 @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Phone -->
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

                                    <!-- Role (Read-only) -->
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">System Role</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-shield text-muted"></i></span>
                                            <input type="text" class="form-control border-start-0 bg-light text-capitalize" value="{{ str_replace('_', ' ', $user->role) }}" readonly>
                                        </div>
                                    </div>

                                    <!-- Address -->
                                    <div class="col-12">
                                        <label for="address" class="form-label small fw-bold text-muted">Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-location-dot text-muted"></i></span>
                                            <textarea class="form-control border-start-0 @error('address') is-invalid @enderror" id="address" name="address" rows="3">{{ old('address', $user->address) }}</textarea>
                                            @error('address')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-lock text-muted me-2"></i> Change Password <small class="text-muted fw-normal" style="font-size: 0.75rem;">(Leave blank to keep current password)</small></h5>

                                <div class="row g-3">
                                    <!-- New Password -->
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

                                    <!-- Confirm Password -->
                                    <div class="col-md-6">
                                        <label for="password_confirmation" class="form-label small fw-bold text-muted">Confirm Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-key text-muted"></i></span>
                                            <input type="password" class="form-control border-start-0" id="password_confirmation" name="password_confirmation" placeholder="Verify password">
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm py-2">
                                        <i class="fa-solid fa-circle-check me-1"></i> Save Changes
                                    </button>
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
});
</script>
@endsection
