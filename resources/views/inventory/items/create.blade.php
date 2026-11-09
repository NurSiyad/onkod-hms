@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-success me-2"></i>Register New Item</h2>
        <a href="{{ route('inv.items.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('inv.items.store') }}">
                @csrf
                <div class="row g-3">
                    {{-- Basic Details --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Item Name *</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Paracetamol 500mg or Surgical Gloves M" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Generic Name / Spec</label>
                        <input type="text" name="generic_name" class="form-control" value="{{ old('generic_name') }}" placeholder="e.g. Acetaminophen">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Barcode</label>
                        <input type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" value="{{ old('barcode') }}" placeholder="Scan or enter barcode">
                        @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">— Select Category —</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                data-is-pharma="{{ $cat->is_pharma ? '1' : '0' }}"
                                {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Base Unit *</label>
                        <select name="unit_id" class="form-select @error('unit_id') is-invalid @enderror" required>
                            <option value="">— Select Unit —</option>
                            @foreach($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                        @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Classification / Manufacturer --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Brand Name</label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand') }}" placeholder="e.g. Panadol">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Manufacturer</label>
                        <input type="text" name="manufacturer" class="form-control" value="{{ old('manufacturer') }}" placeholder="e.g. GSK">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Status *</label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status','active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    {{-- Stock Controls --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Reorder Level *</label>
                        <input type="number" step="0.01" name="reorder_level" class="form-control" value="{{ old('reorder_level', 10) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Min Stock Level *</label>
                        <input type="number" step="0.01" name="min_stock" class="form-control" value="{{ old('min_stock', 5) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Max Stock Level *</label>
                        <input type="number" step="0.01" name="max_stock" class="form-control" value="{{ old('max_stock', 1000) }}" required>
                    </div>

                    {{-- Financials --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Purchase Price (Est. Cost) *</label>
                        <input type="number" step="0.01" name="purchase_price" class="form-control" value="{{ old('purchase_price', 0) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Selling Price (Optional)</label>
                        <input type="number" step="0.01" name="selling_price" class="form-control" value="{{ old('selling_price') }}" placeholder="For saleable pharmacy items">
                    </div>

                    {{-- Pharma Stock Registration (shown only when a medicine/pharmaceutical category is selected) --}}
                    <div class="col-12" id="pharma_stock_section" style="display:none;">
                        <div class="p-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-3">
                            <h6 class="fw-bold text-primary mb-3">
                                <i class="fa-solid fa-pills me-2"></i>Initial Pharmacy Stock
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Opening Stock Quantity</label>
                                    <input type="number" step="0.01" min="0" name="stock"
                                        class="form-control @error('stock') is-invalid @enderror"
                                        value="{{ old('stock', 0) }}"
                                        placeholder="Units to add to pharmacy warehouse now">
                                    @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text text-muted">Leave 0 to register the item without initial stock.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Expiry Date</label>
                                    <input type="date" name="expiry_date"
                                        class="form-control @error('expiry_date') is-invalid @enderror"
                                        value="{{ old('expiry_date') }}">
                                    @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text text-muted">Optional. Applies to the opening stock batch.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tracking Options --}}
                    <div class="col-md-6">
                        <div class="form-check form-switch p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="expiry_tracking" id="expiry_tracking" value="1" {{ old('expiry_tracking') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="expiry_tracking">Enable Expiry Date Tracking</label>
                            <div class="form-text small text-muted">Recommended for pharmaceuticals and sterile supplies.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="batch_tracking" id="batch_tracking" value="1" {{ old('batch_tracking') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="batch_tracking">Enable Batch/Serial Number Tracking</label>
                            <div class="form-text small text-muted">Forces recording of batch codes on inventory receipts.</div>
                        </div>
                    </div>

                    {{-- Pharmacy Integration --}}
                    <div class="col-12">
                        <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3">
                            <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-prescription me-2"></i>Pharmacy POS & Billing Link</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Link to Existing Pharmacy Medicine</label>
                                    <select name="medicine_id" class="form-select form-select-sm @error('medicine_id') is-invalid @enderror">
                                        <option value="">— Select Medicine (if already exists) —</option>
                                        @foreach($unlinkedMedicines as $med)
                                        <option value="{{ $med->id }}" {{ old('medicine_id') == $med->id ? 'selected' : '' }}>{{ $med->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('medicine_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text text-muted">Linking connects this inventory item to patient prescriptions.</div>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <div class="form-check mt-3">
                                        <input class="form-check-input" type="checkbox" name="create_medicine_link" id="create_medicine_link" value="1" {{ old('create_medicine_link') ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold text-dark" for="create_medicine_link">Auto-create new matching Medicine record</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Internal Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Description or shelf storage instructions...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('inv.items.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-1"></i> Register Item</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const categorySelect  = document.getElementById('category_id');
    const pharmaSection   = document.getElementById('pharma_stock_section');

    function togglePharmaSection() {
        const selected = categorySelect.options[categorySelect.selectedIndex];
        const isPharma = selected && selected.dataset.isPharma === '1';
        pharmaSection.style.display = isPharma ? '' : 'none';
    }

    categorySelect.addEventListener('change', togglePharmaSection);

    // Run on page load to restore state after a validation redirect.
    togglePharmaSection();
})();
</script>
@endpush
