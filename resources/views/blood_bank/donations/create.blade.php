@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Record Blood Donation
            </h2>
            <small class="text-muted">Log details of a new donor collection bag</small>
        </div>
        <a href="{{ route('blood_donations.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('blood_donations.store') }}" method="POST">
            @csrf
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Select Eligible Donor <span class="text-danger">*</span></label>
                        <select name="blood_donor_id" class="form-select select2 @error('blood_donor_id') is-invalid @enderror" required>
                            <option value="">-- Select Donor --</option>
                            @foreach($donors as $donor)
                            <option value="{{ $donor->id }}" {{ (old('blood_donor_id') == $donor->id || $selected_donor_id == $donor->id) ? 'selected' : '' }}>
                                {{ $donor->name }} ({{ $donor->donor_id }} - {{ $donor->blood_group }})
                            </option>
                            @endforeach
                        </select>
                        @error('blood_donor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Collection Date <span class="text-danger">*</span></label>
                        <input type="date" name="collection_date" id="collection_date" class="form-control @error('collection_date') is-invalid @enderror" value="{{ old('collection_date', date('Y-m-d')) }}" required>
                        @error('collection_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Collection Time <span class="text-danger">*</span></label>
                        <input type="time" name="collection_time" class="form-control @error('collection_time') is-invalid @enderror" value="{{ old('collection_time', date('H:i')) }}" required>
                        @error('collection_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Quantity (Bags/Units) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}" min="1" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Bag Number <span class="text-danger">*</span></label>
                        <input type="text" name="bag_number" class="form-control @error('bag_number') is-invalid @enderror" value="{{ old('bag_number') }}" placeholder="e.g. BAG-A1092" required>
                        @error('bag_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Expiry Date <span class="text-danger">*</span></label>
                        <input type="date" name="expiry_date" id="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror" value="{{ old('expiry_date') }}" required>
                        <small class="text-muted">Typically 42 days for whole blood</small>
                        @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Collection Staff</label>
                        <select name="collection_staff_id" class="form-select select2">
                            <option value="">-- Select Staff --</option>
                            @foreach($staff as $st)
                            <option value="{{ $st->id }}" {{ old('collection_staff_id') == $st->id ? 'selected' : '' }}>
                                {{ $st->first_name }} {{ $st->last_name ?? '' }} ({{ $st->designation }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Collection Location <span class="text-danger">*</span></label>
                        <input type="text" name="collection_location" class="form-control @error('collection_location') is-invalid @enderror" value="{{ old('collection_location', 'Blood Bank Room 1') }}" required>
                        @error('collection_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="approved" {{ old('status') === 'approved' ? 'selected' : '' }}>Approved (Increments Inventory)</option>
                            <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending Screening</option>
                            <option value="rejected" {{ old('status') === 'rejected' ? 'selected' : '' }}>Rejected / Contaminated</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Remarks / Collection Notes</label>
                        <textarea name="remarks" class="form-control" rows="3">{{ old('remarks') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Donation Record
                </button>
                <a href="{{ route('blood_donations.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const colDateInput = document.getElementById('collection_date');
    const expDateInput = document.getElementById('expiry_date');

    function calculateExpiry() {
        if (colDateInput.value) {
            let collectionDate = new Date(colDateInput.value);
            // Red blood cells typically expire in 42 days
            collectionDate.setDate(collectionDate.getDate() + 42);
            let year = collectionDate.getFullYear();
            let month = String(collectionDate.getMonth() + 1).padStart(2, '0');
            let day = String(collectionDate.getDate()).padStart(2, '0');
            expDateInput.value = `${year}-${month}-${day}`;
        }
    }

    colDateInput.addEventListener('change', calculateExpiry);
    
    // Initial run
    if (!expDateInput.value) {
        calculateExpiry();
    }
});
</script>
@endsection
