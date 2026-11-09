@extends('layouts.app')

@section('title', 'Add Designation')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-plus-circle text-danger me-2"></i> Add New Designation
            </h2>
            <small class="text-muted">Create a new staff designation/job title</small>
        </div>
        <a href="{{ route('designations.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Designations
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom fw-semibold">
                    <i class="fa-solid fa-id-badge text-danger me-2"></i> Designation Details
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('designations.store') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label fw-bold">Designation Name <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="name"
                                   class="form-control form-control-lg @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}"
                                   placeholder="e.g. Senior Doctor, Head Nurse, Lab Manager"
                                   required autofocus>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">This name will appear in staff forms as a selectable designation.</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active"   {{ old('status', 'active') === 'active'   ? 'selected' : '' }}>🟢 Active</option>
                                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>⭕ Inactive</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">Only active designations appear in staff creation/edit forms.</small>
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('designations.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom px-4">
                                <i class="fa-solid fa-save me-1"></i> Save Designation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
