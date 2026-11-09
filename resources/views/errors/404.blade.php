@extends('layouts.app')

@section('title', '404 — Not Found')

@section('content')
<div class="container-fluid d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="text-center py-5" style="max-width: 480px;">
        <div class="mb-4">
            <i class="fa-solid fa-magnifying-glass fa-4x text-secondary opacity-75"></i>
        </div>
        <h1 class="fw-bold text-dark mb-1" style="font-size: 4rem; line-height:1;">404</h1>
        <h4 class="fw-bold text-dark mb-3">Page Not Found</h4>
        <p class="text-muted mb-4">
            The page or record you are looking for could not be found.<br>
            It may have been moved, deleted, or the URL may be incorrect.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Go Back
            </a>
            <a href="{{ route('home') }}" class="btn btn-danger">
                <i class="fa-solid fa-house me-1"></i> Dashboard
            </a>
        </div>
    </div>
</div>
@endsection