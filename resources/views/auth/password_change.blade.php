@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-danger bg-opacity-10 border-0 py-3 text-center rounded-top-4">
                    <div class="text-danger mb-2">
                        <i class="fa-solid fa-shield-halved fa-3x"></i>
                    </div>
                    <h4 class="fw-bold text-danger mb-1">Password Change Required</h4>
                    <p class="text-muted small mb-0">For your security, you must set a new personal password before accessing the system.</p>
                </div>
                <div class="card-body p-4">
                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show small" role="alert">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger small" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('password.change.update') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Current (Default) Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                                <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required placeholder="Enter current default password">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-key text-muted"></i></span>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="At least 8 characters">
                            </div>
                            <div class="form-text small">Must be at least 8 characters and different from your current password.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-check-double text-muted"></i></span>
                                <input type="password" name="password_confirmation" class="form-control" required placeholder="Confirm your new password">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-danger-custom py-2 fw-semibold shadow-sm">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Update Password &amp; Continue
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link text-muted btn-sm text-decoration-none">
                                <i class="fa-solid fa-right-from-bracket me-1"></i> Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
