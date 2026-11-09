@extends('layouts.app')

@section('title', 'Edit Designation')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Designation
            </h2>
            <small class="text-muted">Modify the name or status of this designation</small>
        </div>
        <a href="{{ route('designations.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Designations
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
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
                    <form action="{{ route('designations.update', $designation) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="mb-4">
                            <label class="form-label fw-bold">Designation Name <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="name"
                                   class="form-control form-control-lg @error('name') is-invalid @enderror"
                                   value="{{ old('name', $designation->name) }}"
                                   required autofocus>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">
                                @if($designation->staff_count > 0)
                                    <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>
                                    This designation is currently used by <strong>{{ $designation->staff_count }}</strong> staff member(s). Renaming it will update new staff forms but existing staff records retain their saved value.
                                @else
                                    This name will appear in staff forms as a selectable designation.
                                @endif
                            </small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active"   {{ old('status', $designation->status) === 'active'   ? 'selected' : '' }}>🟢 Active</option>
                                <option value="inactive" {{ old('status', $designation->status) === 'inactive' ? 'selected' : '' }}>⭕ Inactive</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">Inactive designations are hidden from staff creation and edit forms.</small>
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('designations.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom px-4">
                                <i class="fa-solid fa-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Usage info card --}}
            @if($designation->staff_count > 0)
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body py-2 px-3">
                    <small class="text-muted">
                        <i class="fa-solid fa-users me-1 text-danger"></i>
                        <strong>{{ $designation->staff_count }}</strong> staff member(s) currently hold this designation.
                        You can deactivate it to hide it from new forms, but existing assignments are preserved.
                    </small>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
