@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-sliders text-warning me-2"></i>Post Stock Adjustment</h2>
        <a href="{{ route('inv.stock.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="alert alert-warning border-warning border-opacity-25 rounded-3 mb-4">
                <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Audited Action Alert</h6>
                <p class="mb-0 small text-dark">Stock adjustments directly change warehouse quantities and are recorded permanently in the stock ledger audit trail. Please provide a clear note detailing the reason for adjustment.</p>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('inv.stock.adjust.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Warehouse *</label>
                                <select name="warehouse_id" class="form-select @error('warehouse_id') is-invalid @enderror" required>
                                    <option value="">— Select Warehouse —</option>
                                    @foreach($warehouses as $wh)
                                    <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Inventory Item *</label>
                                <select name="item_id" class="form-select @error('item_id') is-invalid @enderror" required>
                                    <option value="">— Select Item —</option>
                                    @foreach($items as $item)
                                    <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>{{ $item->item_code }} - {{ $item->name }}</option>
                                    @endforeach
                                </select>
                                @error('item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Batch Number (if tracking batch)</label>
                                <input type="text" name="batch_number" class="form-control" value="{{ old('batch_number') }}" placeholder="e.g. B-0123A">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Expiry Date (if increasing stock of batch)</label>
                                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Quantity *</label>
                                <input type="number" step="0.01" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Adjustment Type *</label>
                                <div class="d-flex gap-4 mt-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="adjustment_type" id="type_inc" value="increment" {{ old('adjustment_type','increment') === 'increment' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-success" for="type_inc">Increment Stock (+)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="adjustment_type" id="type_dec" value="decrement" {{ old('adjustment_type') === 'decrement' ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-danger" for="type_dec">Decrement Stock (-)</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Adjustment Note *</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" placeholder="e.g. Expired stock removal, recount correction..." required>{{ old('notes') }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('inv.stock.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-warning text-dark"><i class="fa-solid fa-save me-1"></i> Post Adjustment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
