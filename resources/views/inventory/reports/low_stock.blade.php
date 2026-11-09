@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Low Stock Alerts</h2>
        <a href="{{ route('inv.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Warehouse</th>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th class="text-end">Current Stock</th>
                        <th>Unit</th>
                        <th class="text-end">Reorder Point</th>
                        <th class="text-end">Min Stock</th>
                        <th class="text-end">Max Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $s)
                    <tr class="table-warning">
                        <td class="small fw-semibold">{{ $s->warehouse->name }}</td>
                        <td class="small text-muted font-monospace">{{ $s->item->item_code }}</td>
                        <td class="small fw-bold text-dark">{{ $s->item->name }}</td>
                        <td class="small text-muted">{{ $s->item->category->name ?? '-' }}</td>
                        <td class="text-end fw-bold text-danger">{{ number_format($s->quantity, 2) }}</td>
                        <td class="small">{{ $s->item->unit->name ?? '-' }}</td>
                        <td class="text-end fw-bold text-warning">{{ number_format($s->item->reorder_level, 2) }}</td>
                        <td class="text-end text-muted small">{{ number_format($s->item->min_stock, 2) }}</td>
                        <td class="text-end text-muted small">{{ number_format($s->item->max_stock, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-check-circle text-success me-1"></i>All active stock levels are currently above reorder thresholds.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stocks->hasPages())
        <div class="card-footer bg-transparent">
            {{ $stocks->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
