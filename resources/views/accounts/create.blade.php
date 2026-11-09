@extends('layouts.app')

@section('title', 'New Financial Account')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-building-columns text-danger me-2"></i> New Financial Account</h2>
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
            <form action="{{ route('accounts.store') }}" method="POST">
                @csrf
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="e.g. Main Cash, Bank - GTB">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Account Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                            <option value="">Select...</option>
                            <option value="asset_cash" {{ old('type') == 'asset_cash' ? 'selected' : '' }}>Asset (Cash)</option>
                            <option value="asset_bank" {{ old('type') == 'asset_bank' ? 'selected' : '' }}>Asset (Bank)</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Opening Balance ($)</label>
                        <input type="number" name="balance" class="form-control @error('balance') is-invalid @enderror" value="{{ old('balance', 0) }}" step="0.01">
                        @error('balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
