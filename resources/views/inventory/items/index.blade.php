@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-success me-2"></i>Item Master Registry</h2>
        @if(auth()->user()->canShowAction('inventory_items.create'))
        <a href="{{ route('inv.items.create') }}" class="btn btn-success">
            <i class="fa-solid fa-plus me-1"></i> New Item
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Filters Card --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search Keywords</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, code, barcode..." value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Category Filter</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-search me-1"></i> Search</button>
                    <a href="{{ route('inv.items.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Code</th>
                        <th>Barcode</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th class="text-center">Medicine Link</th>
                        <th class="text-end">Reorder Level</th>
                        <th class="text-end">Purchase Price</th>
                        <th class="text-end">Selling Price</th>
                        <th>Status</th>
                        @if(auth()->user()->canShowAnyAction('inventory_items.view', 'inventory_items.edit', 'inventory_items.delete'))
                        <th class="text-end">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr>
                        <td class="small text-muted font-monospace fw-semibold">{{ $item->item_code }}</td>
                        <td class="small font-monospace">{{ $item->barcode ?: '—' }}</td>
                        <td class="fw-semibold small">
                            <a href="{{ route('inv.items.show', $item) }}" class="text-dark text-decoration-none">
                                {{ $item->name }}
                            </a>
                            @if($item->generic_name)
                            <br><span class="text-muted" style="font-size:0.75rem;">{{ $item->generic_name }}</span>
                            @endif
                        </td>
                        <td class="small">{{ $item->category->name ?? '—' }}</td>
                        <td class="small">{{ $item->unit->name ?? '—' }}</td>
                        <td class="text-center">
                            @if($item->medicine_id)
                            <span class="badge bg-success-subtle text-success border border-success border-opacity-25">Pharma linked</span>
                            @else
                            <span class="badge bg-light text-muted border">General Item</span>
                            @endif
                        </td>
                        <td class="text-end small fw-semibold">{{ number_format($item->reorder_level, 2) }}</td>
                        <td class="text-end small">{{ number_format($item->purchase_price, 2) }}</td>
                        <td class="text-end small fw-semibold">{{ $item->selling_price ? number_format($item->selling_price, 2) : '—' }}</td>
                        <td>
                            <span class="badge {{ $item->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($item->status) }}</span>
                        </td>
                        @if(auth()->user()->canShowAnyAction('inventory_items.view', 'inventory_items.edit', 'inventory_items.delete'))
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                @if(auth()->user()->canShowAction('inventory_items.view'))
                                <a href="{{ route('inv.items.show', $item) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-eye"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('inventory_items.edit'))
                                <a href="{{ route('inv.items.edit', $item) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-edit"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('inventory_items.delete'))
                                <form method="POST" action="{{ route('inv.items.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this item?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">No items matched your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
        <div class="card-footer bg-transparent">
            {{ $items->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
