@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-warehouse text-primary me-2"></i>{{ $warehouse->name }}</h2>
            <span class="badge bg-secondary me-1">{{ $warehouse->warehouse_code }}</span>
            <span class="badge {{ $warehouse->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($warehouse->status) }}</span>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('inventory_items.edit'))
            <a href="{{ route('inv.warehouses.edit', $warehouse) }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-edit me-1"></i> Edit
            </a>
            @endif
            <a href="{{ route('inv.warehouses.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    {{-- Info Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h6 class="text-muted small mb-2">Location</h6>
                    <p class="fw-semibold mb-0">{{ $warehouse->location ?: '—' }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h6 class="text-muted small mb-2">Manager</h6>
                    <p class="fw-semibold mb-0">{{ $warehouse->manager->name ?? '—' }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h6 class="text-muted small mb-2">Total SKUs (Products)</h6>
                    <p class="fw-semibold mb-0">{{ $warehouse->stocks->groupBy('item_id')->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Stock Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-semibold mb-0"><i class="fa-solid fa-boxes-stacked text-success me-2"></i>Current Stock Levels <small class="text-muted font-normal">(Aggregated by product)</small></h6>
            @if(auth()->user()->canShowAction('inventory_items.create'))
            <a href="{{ route('inv.stock.opening.create') }}?warehouse_id={{ $warehouse->id }}" class="btn btn-sm btn-outline-success">
                <i class="fa-solid fa-plus me-1"></i> Add Stock
            </a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;"></th>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Batches</th>
                        <th class="text-end">Total Qty</th>
                        <th>Unit</th>
                        <th class="text-end">Avg Unit Cost</th>
                        <th class="text-end">Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $groupedStocks = $warehouse->stocks->groupBy('item_id');
                    @endphp
                    @forelse($groupedStocks as $itemId => $itemStocks)
                    @php
                        $firstStock = $itemStocks->first();
                        $item = $firstStock->item;
                        $totalQty = $itemStocks->sum('quantity');
                        $totalVal = $itemStocks->sum(fn($s) => $s->quantity * $s->unit_cost);
                        $avgCost = $totalQty > 0 ? $totalVal / $totalQty : 0;
                        $isLow = $item && $item->reorder_level > 0 && $totalQty <= $item->reorder_level;
                    @endphp
                    <tr class="{{ $isLow ? 'table-warning' : '' }}">
                        <td class="text-center">
                            <button class="btn btn-sm btn-light border p-1 d-flex align-items-center justify-content-center toggle-batches-btn" type="button" data-bs-toggle="collapse" data-bs-target="#batch-details-{{ $itemId }}" aria-expanded="false" aria-controls="batch-details-{{ $itemId }}" style="width: 28px; height: 28px;">
                                <i class="fa-solid fa-circle-plus text-primary fs-6"></i>
                            </button>
                        </td>
                        <td class="small text-muted font-monospace">{{ $item->item_code ?? '-' }}</td>
                        <td class="fw-semibold small">
                            {{ $item->name ?? '-' }}
                            @if($isLow)<span class="badge bg-warning text-dark ms-1">Low</span>@endif
                        </td>
                        <td class="small">{{ $item->category->name ?? '-' }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $itemStocks->count() }} {{ $itemStocks->count() == 1 ? 'batch' : 'batches' }}</span>
                        </td>
                        <td class="text-end fw-bold {{ $totalQty <= 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($totalQty, 2) }}
                        </td>
                        <td class="small">{{ $item->unit->name ?? '-' }}</td>
                        <td class="text-end small">${{ number_format($avgCost, 2) }}</td>
                        <td class="text-end small fw-semibold">${{ number_format($totalVal, 2) }}</td>
                    </tr>
                    <!-- Collapsible breakdown -->
                    <tr class="collapse" id="batch-details-{{ $itemId }}">
                        <td colspan="9" class="p-3 bg-light bg-opacity-50">
                            <div class="card border shadow-none mb-0 rounded-3">
                                <div class="card-header bg-white py-2 border-bottom-0">
                                    <strong class="small text-secondary"><i class="fa-solid fa-layer-group text-primary me-1"></i> Batch Breakdown for {{ $item->name }}</strong>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0 bg-white" style="font-size: 0.85rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3">GRN / Receipt Ref</th>
                                                    <th>Receipt Date</th>
                                                    <th>Batch Number</th>
                                                    <th>Expiry Date</th>
                                                    <th class="text-end">Batch Qty</th>
                                                    <th class="text-end">Remaining Qty</th>
                                                    <th class="text-end">Unit Cost</th>
                                                    <th class="text-end pe-3">Value</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($itemStocks as $s)
                                                    @php
                                                        $move = \App\Models\InvStockMovement::where('warehouse_id', $warehouse->id)
                                                            ->where('item_id', $s->item_id)
                                                            ->where('batch_number', $s->batch_number)
                                                            ->where('movement_type', 'stock_in')
                                                            ->first();
                                                        $grnRef = $move && $move->reference_type === \App\Models\GoodsReceiptNote::class && $move->reference 
                                                            ? $move->reference->grn_number 
                                                            : ($move ? $move->movement_number : 'Opening/Direct');
                                                        $receiptDate = $move ? $move->created_at->format('d M Y') : ($s->created_at ? $s->created_at->format('d M Y') : '—');
                                                        $origQty = $move ? $move->quantity : $s->quantity;
                                                    @endphp
                                                    <tr>
                                                        <td class="ps-3"><span class="badge bg-light text-dark border">{{ $grnRef }}</span></td>
                                                        <td>{{ $receiptDate }}</td>
                                                        <td class="font-monospace text-secondary">{{ $s->batch_number ?: '—' }}</td>
                                                        <td>
                                                            @if($s->expiry_date)
                                                                @php $isExpired = $s->expiry_date->isPast(); @endphp
                                                                <span class="badge {{ $isExpired ? 'bg-danger' : 'bg-light text-dark border' }}">
                                                                    {{ $s->expiry_date->format('d M Y') }}
                                                                </span>
                                                            @else — @endif
                                                        </td>
                                                        <td class="text-end">{{ number_format($origQty, 2) }}</td>
                                                        <td class="text-end fw-semibold text-success">{{ number_format($s->quantity, 2) }}</td>
                                                        <td class="text-end">${{ number_format($s->unit_cost, 2) }}</td>
                                                        <td class="text-end fw-bold pe-3">${{ number_format($s->quantity * $s->unit_cost, 2) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No stock recorded in this warehouse.</td></tr>
                    @endforelse
                </tbody>
                @if($warehouse->stocks->count() > 0)
                <tfoot class="table-light">
                    <tr>
                        <td colspan="8" class="text-end fw-bold">Total Warehouse Value:</td>
                        <td class="text-end fw-bold">${{ number_format($warehouse->stocks->sum(fn($s) => $s->quantity * $s->unit_cost), 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.collapse').on('show.bs.collapse', function () {
        var btn = $('button[data-bs-target="#' + $(this).attr('id') + '"]');
        btn.find('i').removeClass('fa-circle-plus text-primary').addClass('fa-circle-minus text-danger');
    }).on('hide.bs.collapse', function () {
        var btn = $('button[data-bs-target="#' + $(this).attr('id') + '"]');
        btn.find('i').removeClass('fa-circle-minus text-danger').addClass('fa-circle-plus text-primary');
    });
});
</script>
@endpush
