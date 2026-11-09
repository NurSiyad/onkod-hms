@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-pen text-danger me-2"></i> Edit Medicine Stock</h2>
        <a href="{{ route('medicines.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('medicines.update', $medicine) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Medicine Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $medicine->name }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Category</label>
                        <input type="text" name="category" class="form-control" value="{{ $medicine->category }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Unit</label>
                        <select name="unit_id" class="form-select select2 @error('unit_id') is-invalid @enderror">
                            <option value="">Select Unit...</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}" {{ (old('unit_id') ?? $medicine->unit_id) == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                        @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    {{-- Pricing Section --}}
                    <div class="col-12"><h6 class="fw-bold text-muted text-uppercase small mb-0"><i class="fa-solid fa-tags text-danger me-1"></i> Pricing</h6><hr class="mt-1 mb-0"></div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Selling Price / Unit ($) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text text-muted">$</span>
                            <input type="number" step="0.01" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $medicine->price) }}" required>
                        </div>
                        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Price charged to patient</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Cost Price / Unit ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted">$</span>
                            <input type="number" step="0.01" name="cost" class="form-control" value="{{ old('cost', $medicine->cost) }}">
                        </div>
                        <small class="text-muted">Purchase / supplier price</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Average Cost ($)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted bg-light">$</span>
                            <input type="text" class="form-control bg-light text-muted" value="{{ number_format((float)($medicine->average_cost ?: ($medicine->cost ?: 0)), 2) }}" readonly disabled>
                        </div>
                        <small class="text-muted">Calculated automatically by inventory/purchases</small>
                    </div>

                    {{-- Stock Section --}}
                    <div class="col-12"><h6 class="fw-bold text-muted text-uppercase small mb-0"><i class="fa-solid fa-boxes-stacked text-danger me-1"></i> Stock & Batch</h6><hr class="mt-1 mb-0"></div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Stock Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', $medicine->stock) }}" required>
                        @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Low Stock Alert Threshold</label>
                        <input type="number" name="low_stock_threshold" class="form-control @error('low_stock_threshold') is-invalid @enderror" value="{{ old('low_stock_threshold', $medicine->low_stock_threshold ?? 10) }}" min="1" placeholder="10">
                        @error('low_stock_threshold')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Warning when stock ≤ this value</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="1" {{ $medicine->status ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ !$medicine->status ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Barcode</label>
                        <input type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" value="{{ old('barcode', $medicine->invItem?->barcode) }}" placeholder="Scan or enter barcode" autocomplete="off">
                        @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Batch Number</label>
                        <input type="text" name="batch_number" class="form-control" value="{{ old('batch_number', $medicine->batch_number) }}" placeholder="e.g. BATCH-12345">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $medicine->expiry_date?->format('Y-m-d')) }}">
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
});
</script>
@endpush
