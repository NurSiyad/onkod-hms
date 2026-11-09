@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-success me-2"></i>Edit Item: {{ $item->name }}</h2>
        <a href="{{ route('inv.items.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('inv.items.update', $item) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    {{-- Basic Details --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Item Name *</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $item->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Generic Name / Spec</label>
                        <input type="text" name="generic_name" class="form-control" value="{{ old('generic_name', $item->generic_name) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Barcode</label>
                        <input type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" value="{{ old('barcode', $item->barcode) }}">
                        @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category *</label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $item->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Base Unit *</label>
                        <select name="unit_id" class="form-select @error('unit_id') is-invalid @enderror" required>
                            @foreach($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id', $item->unit_id) == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                        @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    {{-- Classification / Manufacturer --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Brand Name</label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand', $item->brand) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Manufacturer</label>
                        <input type="text" name="manufacturer" class="form-control" value="{{ old('manufacturer', $item->manufacturer) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Status *</label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', $item->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $item->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    {{-- Stock Controls --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Reorder Level *</label>
                        <input type="number" step="0.01" name="reorder_level" class="form-control" value="{{ old('reorder_level', $item->reorder_level) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Min Stock Level *</label>
                        <input type="number" step="0.01" name="min_stock" class="form-control" value="{{ old('min_stock', $item->min_stock) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Max Stock Level *</label>
                        <input type="number" step="0.01" name="max_stock" class="form-control" value="{{ old('max_stock', $item->max_stock) }}" required>
                    </div>

                    {{-- Financials --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Purchase Price (Est. Cost) *</label>
                        <input type="number" step="0.01" name="purchase_price" class="form-control" value="{{ old('purchase_price', $item->purchase_price) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Selling Price (Optional)</label>
                        <input type="number" step="0.01" name="selling_price" class="form-control" value="{{ old('selling_price', $item->selling_price) }}">
                    </div>

                    {{-- Tracking Options --}}
                    <div class="col-md-6">
                        <div class="form-check form-switch p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="expiry_tracking" id="expiry_tracking" value="1" {{ old('expiry_tracking', $item->expiry_tracking) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="expiry_tracking">Enable Expiry Date Tracking</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="batch_tracking" id="batch_tracking" value="1" {{ old('batch_tracking', $item->batch_tracking) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="batch_tracking">Enable Batch/Serial Number Tracking</label>
                        </div>
                    </div>

                    {{-- Pharmacy Integration --}}
                    <div class="col-12">
                        <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3">
                            <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-prescription me-2"></i>Pharmacy POS & Billing Link</h6>
                            <div class="row g-2">
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold">Linked Pharmacy Medicine Record</label>
                                    <select name="medicine_id" class="form-select form-select-sm @error('medicine_id') is-invalid @enderror">
                                        <option value="">— Unlinked / None —</option>
                                        @if($item->medicine)
                                        <option value="{{ $item->medicine_id }}" selected>{{ $item->medicine->name }} (Currently Linked)</option>
                                        @endif
                                        @foreach($unlinkedMedicines as $med)
                                        <option value="{{ $med->id }}" {{ old('medicine_id') == $med->id ? 'selected' : '' }}>{{ $med->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('medicine_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Internal Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $item->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('inv.items.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-1"></i> Update Item</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
