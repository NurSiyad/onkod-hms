@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrows-left-right text-primary me-2"></i>Stock Transfers</h2>
        @if(auth()->user()->canShowAction('inventory_transfers.create'))
        <a href="{{ route('inv.transfers.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New Transfer
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Transfer #</th>
                        <th>From Warehouse</th>
                        <th>To Warehouse</th>
                        <th>Requested By</th>
                        <th>Status</th>
                        <th>Requested Date</th>
                        @if(auth()->user()->canShowAnyAction('inventory_transfers.complete', 'inventory_transfers.create', 'inventory_items.view', 'inventory_items.delete'))
                        <th class="text-end">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $tr)
                    <tr>
                        <td class="small font-monospace fw-semibold">{{ $tr->transfer_number }}</td>
                        <td class="small">{{ $tr->fromWarehouse->name ?? '—' }}</td>
                        <td class="small">{{ $tr->toWarehouse->name ?? '—' }}</td>
                        <td class="small">{{ $tr->requester->name }}</td>
                        <td>{!! $tr->status_badge !!}</td>
                        <td class="small text-muted">{{ $tr->created_at->format('d M Y H:i') }}</td>
                        @if(auth()->user()->canShowAnyAction('inventory_transfers.complete', 'inventory_transfers.create', 'inventory_items.view', 'inventory_items.delete'))
                        <td class="text-end">
                            <a href="{{ route('inv.transfers.show', $tr) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-eye me-1"></i> View Details
                            </a>
                            @if($tr->status === 'draft' && auth()->user()->canShowAction('inventory_items.delete'))
                            <form method="POST" action="{{ route('inv.transfers.destroy', $tr) }}" class="d-inline" onsubmit="return confirm('Delete this transfer?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger ms-1"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No stock transfers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transfers->hasPages())
        <div class="card-footer bg-transparent">
            {{ $transfers->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
