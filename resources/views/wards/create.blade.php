@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-bed text-danger me-2"></i> Add New Ward</h2>
        <a href="{{ route('wards.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Wards
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('wards.store') }}" method="POST">
                @csrf
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Ward Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="e.g. Ward A — General">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Ward Type <span class="text-danger">*</span></label>
                        <select name="ward_type" class="form-select @error('ward_type') is-invalid @enderror" required>
                            <option value="general"    {{ old('ward_type','general') == 'general'   ? 'selected':'' }}>General</option>
                            <option value="ICU"        {{ old('ward_type') == 'ICU'                 ? 'selected':'' }}>ICU</option>
                            <option value="maternity"  {{ old('ward_type') == 'maternity'           ? 'selected':'' }}>Maternity</option>
                            <option value="pediatric"  {{ old('ward_type') == 'pediatric'           ? 'selected':'' }}>Pediatric</option>
                            <option value="surgical"   {{ old('ward_type') == 'surgical'            ? 'selected':'' }}>Surgical</option>
                        </select>
                        @error('ward_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">None</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected':'' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Any special ward instructions...">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                        <i class="fa-solid fa-save me-1"></i> Create Ward
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
