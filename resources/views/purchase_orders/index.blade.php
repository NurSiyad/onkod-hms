@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-cart-shopping text-danger me-2"></i>Purchase Orders</h2>
        <a href="{{ route('purchase_orders.create') }}" class="btn btn-danger-custom shadow-sm"><i class="fa-solid fa-plus me-1"></i>New PO</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-file-alt fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Draft</p><h5 class="fw-bold mb-0">{{ $stats['draft'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-paper-plane fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Sent</p><h5 class="fw-bold mb-0">{{ $stats['sent'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-box-open fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Received</p><h5 class="fw-bold mb-0">{{ $stats['received'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-dollar-sign fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Value</p><h5 class="fw-bold mb-0">${{ number_format($stats['total'], 2) }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="mb-3">
        <div class="btn-group">
            <a href="{{ route('purchase_orders.index') }}" class="btn btn-sm {{ $status === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
            @foreach(['draft','sent','received','partial','cancelled'] as $s)
            <a href="{{ route('purchase_orders.index', ['status' => $s]) }}" class="btn btn-sm {{ $status === $s ? 'btn-danger' : 'btn-outline-secondary' }} text-capitalize">{{ $s }}</a>
            @endforeach
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="poTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">PO #</th>
                            <th>Vendor</th>
                            <th>Order Date</th>
                            <th>Expected Delivery</th>
                            <th>Total</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('purchase_orders.edit', 'purchase_orders.delete', 'purchase_orders.print'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                        <tr>
                            <td class="ps-4"><span class="badge bg-secondary">{{ $order->po_number }}</span></td>
                            <td>{{ $order->vendor->name ?? 'N/A' }}</td>
                            <td>{{ $order->order_date }}</td>
                            <td>{{ $order->expected_delivery_date ?? 'N/A' }}</td>
                            <td class="fw-semibold">${{ number_format($order->total, 2) }}</td>
                            <td>
                                @php $sColor = ['draft'=>'secondary','sent'=>'primary','received'=>'success','partial'=>'warning text-dark','cancelled'=>'danger'][$order->status] ?? 'secondary' @endphp
                                <span class="badge bg-{{ $sColor }} text-capitalize">{{ $order->status }}</span>
                            </td>
                            @if(auth()->user()->canShowAnyAction('purchase_orders.edit', 'purchase_orders.delete', 'purchase_orders.print'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('purchase_orders.edit'))
                                <a href="{{ route('purchase_orders.show', $order) }}" class="btn btn-sm btn-light border text-primary"><i class="fa-solid fa-eye"></i></a>
                                @endif
                                @if($order->status === 'draft' && auth()->user()->canShowAction('purchase_orders.delete'))
                                <form action="{{ route('purchase_orders.destroy', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this PO?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="{{ auth()->user()->canShowAnyAction('purchase_orders.edit', 'purchase_orders.delete', 'purchase_orders.print') ? 7 : 6 }}" class="text-center py-5 text-muted"><i class="fa-solid fa-cart-shopping fa-2x mb-2 d-block text-light"></i>No purchase orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>$(document).ready(function() { $('#poTable').DataTable({ responsive: true, pageLength: 25 }); });</script>
@endpush
