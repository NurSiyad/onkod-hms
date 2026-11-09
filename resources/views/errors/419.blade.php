@extends('layouts.app')

@section('title', '419 — Session Expired')

@section('content')
<div class="container-fluid d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="text-center py-5" style="max-width: 480px;">
        <div class="mb-4">
            <i class="fa-solid fa-clock-rotate-left fa-4x text-warning opacity-75"></i>
        </div>
        <h1 class="fw-bold text-dark mb-1" style="font-size: 4rem; line-height:1;">419</h1>
        <h4 class="fw-bold text-dark mb-3">Session Expired</h4>
        <p class="text-muted mb-4">
            Your session has expired or the security token has become invalid.<br>
            Please refresh the page and try your action again.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <button onclick="window.location.reload()" class="btn btn-outline-secondary">
                <i class="fa-solid fa-rotate-right me-1"></i> Refresh Page
            </button>
            <a href="{{ route('home') }}" class="btn btn-danger">
                <i class="fa-solid fa-house me-1"></i> Dashboard
            </a>
        </div>
    </div>
</div>
@endsection