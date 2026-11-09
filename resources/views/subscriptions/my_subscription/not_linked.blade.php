@extends('layouts.app')
@section('content')
<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="card shadow-sm border-0 rounded-4 p-5 bg-white">
                <div class="mb-3 text-warning">
                    <i class="fa-solid fa-circle-exclamation fa-4x"></i>
                </div>
                <h3 class="fw-bold text-dark mb-2">No Customer Account Linked</h3>
                <p class="text-muted mb-4">
                    Your current user account (<strong>{{ auth()->user()->name }}</strong>) is not linked to any registered Customer Organization in the Hospital Management System.
                </p>
                <div class="p-3 bg-light rounded-3 text-start small text-muted mb-4">
                    <i class="fa-solid fa-circle-info text-primary me-2"></i>
                    To view your organization's subscription details and official payment receipts, please ask an authorized hospital administrator to link your account to your organization in <strong>Customer Subscription Management</strong>.
                </div>
                <div>
                    <a href="{{ route('home') }}" class="btn btn-primary"><i class="fa-solid fa-house me-1"></i>Return to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
