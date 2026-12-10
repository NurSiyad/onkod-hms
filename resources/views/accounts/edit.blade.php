@extends('layouts.app')

@section('title', 'Edit Account')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-building-columns text-danger me-2"></i> Edit Financial Account</h2>
        <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary">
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
            @php $isSystemAccount = $account->isSystemProtected(); @endphp
            @if($isSystemAccount)
            <div class="alert alert-info mb-3 small">
                <i class="fa-solid fa-shield-halved me-1"></i> <strong>System Account:</strong> Core system accounts cannot be renamed.
            </div>
            @endif
            <form action="{{ route('accounts.update', $account) }}" method="POST">
                @csrf @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Account Name <span class="text-danger">*</span></label>
                        @if($isSystemAccount)
                            <input type="hidden" name="name" value="{{ $account->name }}">
                            <input type="text" class="form-control bg-light text-muted" value="{{ $account->name }}" readonly disabled>
                        @else
                            <input type="text" name="name" class="form-control" value="{{ old('name', $account->name) }}" required>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted">Account Type</label>
                        <input type="text" class="form-control bg-light" value="{{ ucfirst($account->type) }}" readonly disabled>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-muted">Opening Balance ($)</label>
                        <input type="number" class="form-control bg-light" value="{{ $account->opening_balance ?: $account->balance }}" readonly disabled>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
