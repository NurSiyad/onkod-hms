@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-box text-success me-2"></i>{{ $item->name }}</h2>
            <span class="badge bg-secondary me-1">{{ $item->item_code }}</span>
            <span class="badge {{ $item->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($item->status) }}</span>
            @if($item->medicine_id)
            <span class="badge bg-info"><i class="fa-solid fa-prescription me-1"></i>Linked to Pharmacy Medicine</span>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('inventory_items.edit'))
            <a href="{{ route('inv.items.edit', $item) }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-edit me-1"></i> Edit
            </a>
            @endif
            <a href="{{ route('inv.items.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Item specifications card --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-bottom">
                    <h6 class="fw-bold mb-0">Item Specifications</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="fw-semibold text-muted py-2">Category:</td><td class="py-2">{{ $item->category->name ?? '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Generic Name:</td><td class="py-2">{{ $item->generic_name ?: '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Base Unit:</td><td class="py-2">{{ $item->unit->name ?? '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Barcode:</td><td class="py-2 font-monospace">{{ $item->barcode ?: '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Brand Name:</td><td class="py-2">{{ $item->brand ?: '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Manufacturer:</td><td class="py-2">{{ $item->manufacturer ?: '—' }}</td></tr>
                        <tr><td class="fw-semibold text-muted py-2">Tracking Features:</td><td class="py-2">
                            <span class="badge bg-light text-dark border me-1">Expiry Date: {{ $item->expiry_tracking ? 'Yes' : 'No' }}</span>
                            <span class="badge bg-light text-dark border">Batch Number: {{ $item->batch_tracking ? 'Yes' : 'No' }}</span>
                        </td></tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Inventory levels card --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-bottom">
                    <h6 class="fw-bold mb-0">Stock Thresholds & Costings</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <h6 class="text-muted small mb-1">Reorder Point</h6>
                            <p class="fs-5 fw-bold mb-0 text-warning">{{ number_format($item->reorder_level, 2) }} {{ $item->unit->name ?? '' }}</p>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted small mb-1">Stock Min / Max</h6>
                            <p class="fs-6 fw-semibold mb-0">{{ number_format($item->min_stock, 2) }} / {{ number_format($item->max_stock, 2) }}</p>
                        </div>
                        <div class="col-4">
                            <h6 class="text-muted small mb-1">Purchasing Price</h6>
                            <p class="fs-5 fw-bold mb-0">{{ number_format($item->purchase_price, 2) }}</p>
                        </div>
                        <div class="col-4">
                            <h6 class="text-muted small mb-1">Avg Valuation Cost</h6>
                            <p class="fs-5 fw-bold mb-0 text-success">{{ number_format($item->average_cost, 2) }}</p>
                        </div>
                        <div class="col-4">
                            <h6 class="text-muted small mb-1">Selling Price</h6>
                            <p class="fs-5 fw-bold mb-0 text-primary">{{ $item->selling_price ? number_format($item->selling_price, 2) : '—' }}</p>
                        </div>
                        @if($item->notes)
                        <div class="col-12 mt-3 pt-2 border-top">
                            <h6 class="text-muted small mb-1">Internal Notes</h6>
                            <p class="small text-muted mb-0">{{ $item->notes }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Warehouse stock break-down --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-transparent border-bottom">
                    <h6 class="fw-bold mb-0">Warehouse Stock Breakdown</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Warehouse</th>
                                <th>Batch Number</th>
                                <th>Expiry Date</th>
                                <th class="text-end">Quantity</th>
                                <th>Unit</th>
                                <th class="text-end">Unit Cost</th>
                                <th class="text-end">Total Valuation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($item->stocks as $s)
                            <tr>
                                <td class="fw-bold small">{{ $s->warehouse->name }}</td>
                                <td class="small font-monospace">{{ $s->batch_number ?: '—' }}</td>
                                <td>
                                    @if($s->expiry_date)
                                        <span class="badge {{ $s->expiry_date->isPast() ? 'bg-danger' : 'bg-light text-dark border' }}">
                                            {{ $s->expiry_date->format('d M Y') }}
                                        </span>
                                    @else — @endif
                                </td>
                                <td class="text-end fw-bold text-success">{{ number_format($s->quantity, 2) }}</td>
                                <td class="small">{{ $item->unit->name ?? '-' }}</td>
                                <td class="text-end small">{{ number_format($s->unit_cost, 2) }}</td>
                                <td class="text-end fw-semibold small">{{ number_format($s->quantity * $s->unit_cost, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">This item is currently out of stock in all warehouses.</td></tr>
                            @endforelse
                        </tbody>
                        @if($item->stocks->count() > 0)
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end fw-bold">Grand Total Stock:</td>
                                <td class="text-end fw-bold text-success">{{ number_format($item->stocks->sum('quantity'), 2) }}</td>
                                <td class="small">{{ $item->unit->name ?? '' }}</td>
                                <td class="text-end fw-bold">Valuation:</td>
                                <td class="text-end fw-bold">{{ number_format($item->stocks->sum(fn($s) => $s->quantity * $s->unit_cost), 2) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
