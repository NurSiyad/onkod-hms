@extends('layouts.app')

@section('title', 'Edit Cost Center')

@section('styles')
<style>
    @media print { .no-print { display: none !important; } }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-edit me-2" style="color:#7c3aed;"></i>Edit Cost Center: {{ $costCenter->code }}
            </h4>
            <small class="text-muted">Modify organizational cost center details</small>
        </div>
        <a href="{{ route('finance.cost_centers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>Back to Cost Centers
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- System Cost Center Warning --}}
    @if($costCenter->is_system)
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><strong>System Cost Center:</strong> This is a default system-generated cost center. Fields are locked to maintain application and accounting integrity.
        </div>
    @endif

    <div class="row g-4 justify-content-center">
        <div class="col-lg-7 col-xl-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold text-dark">
                        <i class="fas fa-sitemap me-2" style="color:#7c3aed;"></i>Cost Center Details
                    </h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('finance.cost_centers.update', $costCenter) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- Code --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                Cost Center Code <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="code" value="{{ old('code', $costCenter->code) }}"
                                   class="form-control bg-light @error('code') is-invalid @enderror"
                                   placeholder="e.g. CC-001" required {{ $costCenter->is_system ? 'disabled' : '' }}>
                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text text-muted">A unique identifier for this cost center.</div>
                        </div>

                        {{-- Name --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $costCenter->name) }}"
                                   class="form-control bg-light @error('name') is-invalid @enderror"
                                   placeholder="e.g. Pharmacy Department" required {{ $costCenter->is_system ? 'disabled' : '' }}>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Type --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                Type <span class="text-danger">*</span>
                            </label>
                            <select name="type" class="form-select bg-light @error('type') is-invalid @enderror" required {{ $costCenter->is_system ? 'disabled' : '' }}>
                                <option value="">— Select Type —</option>
                                @foreach(['department'=>'Department','project'=>'Project','service'=>'Service'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('type', $costCenter->type) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Parent Cost Center --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Parent Cost Center</label>
                            <select name="parent_id" class="form-select bg-light @error('parent_id') is-invalid @enderror" {{ $costCenter->is_system ? 'disabled' : '' }}>
                                <option value="">— None (Top Level) —</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}" {{ old('parent_id', $costCenter->parent_id) == $parent->id ? 'selected' : '' }}>
                                        {{ $parent->code }} – {{ $parent->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('parent_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Department --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Associated Department</label>
                            <select name="department_id" class="form-select bg-light @error('department_id') is-invalid @enderror" {{ $costCenter->is_system ? 'disabled' : '' }}>
                                <option value="">— None —</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $costCenter->department_id) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Description --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Description</label>
                            <textarea name="description" rows="3"
                                      class="form-control bg-light @error('description') is-invalid @enderror"
                                      placeholder="Optional description…" {{ $costCenter->is_system ? 'disabled' : '' }}>{{ old('description', $costCenter->description) }}</textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Active --}}
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive"
                                       value="1" {{ old('is_active', $costCenter->is_active) ? 'checked' : '' }} {{ $costCenter->is_system ? 'disabled' : '' }}>
                                <label class="form-check-label fw-semibold small" for="isActive">
                                    Active
                                </label>
                            </div>
                            <div class="form-text text-muted">Inactive cost centers are hidden from selection lists.</div>
                        </div>

                        {{-- Actions --}}
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('finance.cost_centers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            @if(!$costCenter->is_system)
                                <button type="submit" class="btn btn-danger px-4">
                                    <i class="fas fa-save me-1"></i>Save Changes
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
