@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-building-user text-primary me-2"></i>Register Customer Organisation</h2>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4">
                    <form action="{{ route('subscriptions.customers.store') }}" method="POST">
                        @csrf
                        @include('subscriptions.customers._form', ['users' => $users])
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-save me-1"></i> Register Customer</button>
                            <a href="{{ route('subscriptions.customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
