@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-pen text-danger me-2"></i> Edit Ward: {{ $ward->name }}</h2>
        <a href="{{ route('wards.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Wards
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('wards.update', $ward) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Ward Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $ward->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Ward Type</label>
                        <select name="ward_type" class="form-select">
                            @foreach(['general','ICU','maternity','pediatric','surgical'] as $type)
                            <option value="{{ $type }}" {{ $ward->ward_type == $type ? 'selected':'' }}>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">None</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ $ward->department_id == $dept->id ? 'selected':'' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Total Beds <span class="text-danger">*</span></label>
                        <input type="number" name="total_beds" id="total_beds" class="form-control @error('total_beds') is-invalid @enderror" value="{{ old('total_beds', $ward->total_beds) }}" required min="1" oninput="validateBeds()">
                        @error('total_beds')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Available Beds <span class="text-danger">*</span></label>
                        <input type="number" name="available_beds" id="available_beds" class="form-control @error('available_beds') is-invalid @enderror" value="{{ old('available_beds', $ward->available_beds) }}" required min="0" oninput="validateBeds()">
                        <div id="bedError" class="text-danger small mt-1" style="display:none;">Available beds cannot exceed total beds.</div>
                        @error('available_beds')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="1" {{ $ward->status ? 'selected':'' }}>Active</option>
                            <option value="0" {{ !$ward->status ? 'selected':'' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Admitted Patient</label>
                        <select name="patient_id" class="form-select">
                            <option value="">None</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ $ward->patient_id == $patient->id ? 'selected':'' }}>{{ $patient->first_name }} {{ $patient->last_name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $ward->notes) }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function validateBeds() {
    const total = parseInt(document.getElementById('total_beds').value) || 0;
    const avail = parseInt(document.getElementById('available_beds').value) || 0;
    document.getElementById('bedError').style.display = avail > total ? 'block' : 'none';
}
</script>
@endsection
