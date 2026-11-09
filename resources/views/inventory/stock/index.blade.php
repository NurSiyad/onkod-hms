@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i>Warehouse Stocks Overview</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('inventory_items.create'))
            <a href="{{ route('inv.stock.opening.create') }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i> Opening Stock Entry
            </a>
            @endif
            @if(auth()->user()->canShowAction('inventory_stock.adjust'))
            <a href="{{ route('inv.stock.adjust.create') }}" class="btn btn-warning btn-sm text-dark">
                <i class="fa-solid fa-sliders me-1"></i> Post Adjustment
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Filters --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Item Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by item code, barcode, or name..." value="{{ request('search') }}">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-search me-1"></i> Filter</button>
                    <a href="{{ route('inv.stock.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Stock Level Grid/Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Warehouse</th>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Batch</th>
                        <th>Expiry Date</th>
                        <th class="text-end">Quantity</th>
                        <th>Unit</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Valuation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $s)
                    @php $isLow = $s->item && $s->item->reorder_level > 0 && $s->quantity <= $s->item->reorder_level; @endphp
                    <tr class="{{ $isLow ? 'table-warning' : '' }}">
                        <td class="small fw-semibold text-dark">{{ $s->warehouse->name }}</td>
                        <td class="small text-muted font-monospace">{{ $s->item->item_code ?? '-' }}</td>
                        <td class="small fw-semibold">
                            {{ $s->item->name ?? '-' }}
                            @if($isLow)<span class="badge bg-warning text-dark ms-1">Low Stock</span>@endif
                        </td>
                        <td class="small text-muted">{{ $s->item->category->name ?? '-' }}</td>
                        <td class="small font-monospace text-muted">{{ $s->batch_number ?: '—' }}</td>
                        <td>
                            @if($s->expiry_date)
                                @php $isExpired = $s->expiry_date->isPast(); @endphp
                                <span class="badge {{ $isExpired ? 'bg-danger' : 'bg-light text-dark border' }}">
                                    {{ $s->expiry_date->format('d M Y') }}
                                </span>
                            @else — @endif
                        </td>
                        <td class="text-end fw-bold text-success">{{ number_format($s->quantity, 2) }}</td>
                        <td class="small text-muted">{{ $s->item->unit->name ?? '-' }}</td>
                        <td class="text-end small">{{ number_format($s->unit_cost, 2) }}</td>
                        <td class="text-end fw-bold small text-dark">{{ number_format($s->quantity * $s->unit_cost, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No matching stock levels found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stocks->hasPages())
        <div class="card-footer bg-transparent">
            {{ $stocks->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
