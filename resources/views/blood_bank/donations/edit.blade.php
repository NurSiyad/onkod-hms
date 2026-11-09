@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-signature text-danger me-2"></i> Edit Donation Record
            </h2>
            <small class="text-muted">Edit details for collection bag {{ $donation->donation_number }}</small>
        </div>
        <a href="{{ route('blood_donations.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <!-- Form Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <form action="{{ route('blood_donations.update', $donation) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Donor Name</label>
                        <input type="text" class="form-control bg-light" value="{{ $donation->donor->name }} ({{ $donation->donor->donor_id }} - {{ $donation->blood_group }})" readonly>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Collection Date <span class="text-danger">*</span></label>
                        <input type="date" name="collection_date" class="form-control @error('collection_date') is-invalid @enderror" value="{{ old('collection_date', $donation->collection_date ? $donation->collection_date->format('Y-m-d') : '') }}" required>
                        @error('collection_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-bold">Collection Time <span class="text-danger">*</span></label>
                        <input type="time" name="collection_time" class="form-control @error('collection_time') is-invalid @enderror" value="{{ old('collection_time', $donation->collection_time) }}" required>
                        @error('collection_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Quantity (Bags/Units) <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', $donation->quantity) }}" min="1" required>
                        @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Bag Number <span class="text-danger">*</span></label>
                        <input type="text" name="bag_number" class="form-control @error('bag_number') is-invalid @enderror" value="{{ old('bag_number', $donation->bag_number) }}" required>
                        @error('bag_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Expiry Date <span class="text-danger">*</span></label>
                        <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror" value="{{ old('expiry_date', $donation->expiry_date ? $donation->expiry_date->format('Y-m-d') : '') }}" required>
                        @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label fw-bold">Collection Staff</label>
                        <select name="collection_staff_id" class="form-select select2">
                            <option value="">-- Select Staff --</option>
                            @foreach($staff as $st)
                            <option value="{{ $st->id }}" {{ old('collection_staff_id', $donation->collection_staff_id) == $st->id ? 'selected' : '' }}>
                                {{ $st->first_name }} {{ $st->last_name ?? '' }} ({{ $st->designation }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Collection Location <span class="text-danger">*</span></label>
                        <input type="text" name="collection_location" class="form-control @error('collection_location') is-invalid @enderror" value="{{ old('collection_location', $donation->collection_location) }}" required>
                        @error('collection_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="approved" {{ old('status', $donation->status) === 'approved' ? 'selected' : '' }}>Approved (Increments Inventory)</option>
                            <option value="pending" {{ old('status', $donation->status) === 'pending' ? 'selected' : '' }}>Pending Screening</option>
                            <option value="rejected" {{ old('status', $donation->status) === 'rejected' ? 'selected' : '' }}>Rejected / Contaminated</option>
                            <option value="expired" {{ old('status', $donation->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="discarded" {{ old('status', $donation->status) === 'discarded' ? 'selected' : '' }}>Discarded</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Remarks / Collection Notes</label>
                        <textarea name="remarks" class="form-control" rows="3">{{ old('remarks', $donation->remarks) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
                <a href="{{ route('blood_donations.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
