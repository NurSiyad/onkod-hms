@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-packing text-danger me-2"></i>Goods Receipt Notes</h2>
        @if(auth()->user()->canShowAction('goods_receipts.create'))
        <a href="{{ route('goods-receipts.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Receive Goods
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Status Filter -->
    <div class="mb-3">
        <div class="btn-group" role="group">
            <a href="{{ route('goods-receipts.index') }}" class="btn btn-sm {{ $status === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('goods-receipts.index', ['status'=>'draft']) }}" class="btn btn-sm {{ $status === 'draft' ? 'btn-secondary' : 'btn-outline-secondary' }}">Draft</a>
            <a href="{{ route('goods-receipts.index', ['status'=>'approved']) }}" class="btn btn-sm {{ $status === 'approved' ? 'btn-success' : 'btn-outline-secondary' }}">Approved</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>GRN Number</th>
                            <th>Purchase Order</th>
                            <th>Vendor</th>
                            <th>Receipt Date</th>
                            <th>Received By</th>
                            <th>Delivery Note #</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('goods_receipts.create', 'purchase_orders.view'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($receipts as $grn)
                        <tr>
                            <td><span class="fw-bold text-primary">{{ $grn->grn_number }}</span></td>
                            <td>
                                @if($grn->purchaseOrder)
                                    <a href="{{ route('purchase_orders.show', $grn->purchase_order_id) }}" class="fw-bold">
                                        {{ $grn->purchaseOrder->po_number }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $grn->vendor->name ?? '—' }}</div>
                                @if($grn->vendor->company_name)
                                    <small class="text-muted">{{ $grn->vendor->company_name }}</small>
                                @endif
                            </td>
                            <td>{{ $grn->receipt_date->format('d M Y') }}</td>
                            <td>{{ $grn->receiver->name ?? '—' }}</td>
                            <td><code class="text-dark">{{ $grn->delivery_note_number ?: '—' }}</code></td>
                            <td>{!! $grn->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('goods_receipts.create', 'purchase_orders.view'))
                            <td class="text-center">
                                <a href="{{ route('goods-receipts.show', $grn->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('goods_receipts.create', 'purchase_orders.view') ? 8 : 7 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-boxes-packing fs-3 d-block mb-2"></i>
                                No goods receipt notes found.
                                <a href="{{ route('goods-receipts.create') }}">Receive goods now</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($receipts->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $receipts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
