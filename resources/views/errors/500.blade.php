@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 text-center">
            <div class="card shadow-sm border-0 rounded-4 py-5">
                <div class="card-body">
                    <div class="mb-4">
                        <i class="fa-solid fa-triangle-exclamation text-danger" style="font-size:5rem;"></i>
                    </div>
                    <h1 class="display-1 fw-bold text-danger">500</h1>
                    <h3 class="fw-bold text-dark mb-3">Server Error</h3>
                    <p class="text-muted mb-4 px-4">Something went wrong on our end. Please try again later or contact your administrator.</p>
                    <a href="{{ route('home') }}" class="btn btn-danger px-4">
                        <i class="fa-solid fa-house me-2"></i> Go to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
