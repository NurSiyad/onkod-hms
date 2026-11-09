@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-arrows-left-right text-primary me-2"></i>Transfer Details: {{ $transfer->transfer_number }}</h2>
            {!! $transfer->status_badge !!}
        </div>
        <div class="d-flex gap-2">
            @if($transfer->status === 'draft' && auth()->user()->canShowAction('inventory_transfers.complete'))
            <form method="POST" action="{{ route('inv.transfers.approve', $transfer) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Approve this transfer request?')">
                    <i class="fa-solid fa-check me-1"></i> Approve
                </button>
            </form>
            @endif

            @if($transfer->status === 'approved' && auth()->user()->canShowAction('inventory_transfers.create'))
            <form method="POST" action="{{ route('inv.transfers.complete', $transfer) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Complete this transfer and move stock levels now?')">
                    <i class="fa-solid fa-truck-ramp-box me-1"></i> Complete Transfer
                </button>
            </form>
            @endif

            @if(in_array($transfer->status, ['draft', 'approved']) && auth()->user()->canShowAction('inventory_transfers.create'))
            <form method="POST" action="{{ route('inv.transfers.cancel', $transfer) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this transfer request?')">
                    <i class="fa-solid fa-xmark me-1"></i> Cancel
                </button>
            </form>
            @endif

            <a href="{{ route('inv.transfers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Transfer details card --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">From Source Warehouse</h6>
                    <p class="fw-semibold mb-0 text-danger"><i class="fa-solid fa-warehouse me-1"></i>{{ $transfer->fromWarehouse->name ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">To Destination Warehouse</h6>
                    <p class="fw-semibold mb-0 text-success"><i class="fa-solid fa-warehouse me-1"></i>{{ $transfer->toWarehouse->name ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Requested By</h6>
                    <p class="fw-semibold mb-0">{{ $transfer->requester->name }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Created Date</h6>
                    <p class="fw-semibold mb-0">{{ $transfer->created_at->format('d M Y H:i') }}</p>
                </div>
                @if($transfer->approved_by)
                <div class="col-md-3 border-top pt-2">
                    <h6 class="text-muted small mb-1">Approved By</h6>
                    <p class="fw-semibold mb-0">{{ $transfer->approver->name ?? 'System' }}</p>
                </div>
                @endif
                @if($transfer->completed_at)
                <div class="col-md-3 border-top pt-2">
                    <h6 class="text-muted small mb-1">Completed Date</h6>
                    <p class="fw-semibold mb-0 text-success">{{ $transfer->completed_at->format('d M Y H:i') }}</p>
                </div>
                @endif
                @if($transfer->notes)
                <div class="col-12 border-top pt-2">
                    <h6 class="text-muted small mb-1">Transfer Notes</h6>
                    <p class="small text-muted mb-0">{{ $transfer->notes }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Line Items --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-bottom">
            <h6 class="fw-bold mb-0">Transfer Items List</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Unit</th>
                        <th>Batch Code</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfer->items as $item)
                    <tr>
                        <td class="small text-muted font-monospace">{{ $item->item->item_code }}</td>
                        <td class="small fw-semibold">{{ $item->item->name }}</td>
                        <td class="small text-muted">{{ $item->item->unit->name ?? '-' }}</td>
                        <td class="small font-monospace">{{ $item->batch_number ?: '—' }}</td>
                        <td class="text-end fw-bold text-dark">{{ number_format($item->quantity, 2) }}</td>
                        <td class="text-end small">{{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-end small fw-semibold text-muted">{{ number_format($item->quantity * $item->unit_cost, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
