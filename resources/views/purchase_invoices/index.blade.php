@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i>Purchase Invoices</h2>
        <a href="{{ route('purchase_invoices.create') }}" class="btn btn-danger-custom shadow-sm"><i class="fa-solid fa-plus me-1"></i>New Invoice</a>
    </div>

    @if(session('success'))<div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-hourglass-half fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Unpaid</p><h5 class="fw-bold mb-0 text-danger">${{ number_format($stats['unpaid'], 2) }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-half-stroke fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Partial</p><h5 class="fw-bold mb-0">${{ number_format($stats['partial'], 2) }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-check-circle fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Paid</p><h5 class="fw-bold mb-0 text-success">${{ number_format($stats['paid'], 2) }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="mb-3">
        <div class="btn-group">
            <a href="{{ route('purchase_invoices.index') }}" class="btn btn-sm {{ $status === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('purchase_invoices.index', ['payment_status'=>'unpaid']) }}" class="btn btn-sm {{ $status === 'unpaid' ? 'btn-danger' : 'btn-outline-secondary' }}">Unpaid</a>
            <a href="{{ route('purchase_invoices.index', ['payment_status'=>'partial']) }}" class="btn btn-sm {{ $status === 'partial' ? 'btn-warning' : 'btn-outline-secondary' }}">Partial</a>
            <a href="{{ route('purchase_invoices.index', ['payment_status'=>'paid']) }}" class="btn btn-sm {{ $status === 'paid' ? 'btn-success' : 'btn-outline-secondary' }}">Paid</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="invoicesTable" class="table table-hover align-middle mb-0" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Invoice #</th>
                            <th>Vendor</th>
                            <th>Date</th>
                            <th>Due Date</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('purchase_invoices.create', 'purchase_orders.view'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                        <tr>
                            <td class="ps-4"><span class="badge bg-light text-dark border">{{ $inv->invoice_number }}</span></td>
                            <td>{{ $inv->vendor->name ?? 'N/A' }}</td>
                            <td>{{ $inv->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $inv->due_date ?? 'N/A' }}</td>
                            <td class="fw-semibold">${{ number_format($inv->total, 2) }}</td>
                            <td class="text-success">${{ number_format($inv->paid_amount, 2) }}</td>
                            <td class="text-danger fw-semibold">${{ number_format(max(0, $inv->total - $inv->paid_amount), 2) }}</td>
                            <td>
                                @php $iColor = ['unpaid'=>'danger','partial'=>'warning text-dark','paid'=>'success'][$inv->payment_status] ?? 'secondary' @endphp
                                <span class="badge bg-{{ $iColor }} text-capitalize">{{ $inv->payment_status }}</span>
                            </td>
                            @if(auth()->user()->canShowAnyAction('purchase_invoices.create', 'purchase_orders.view'))
                            <td class="text-end pe-4">
                                @php $isOB = str_starts_with($inv->invoice_number, 'OPB-VND-'); @endphp
                                @if(auth()->user()->canShowAction('purchase_orders.view'))
                                {{-- View --}}
                                <a href="{{ route('purchase_invoices.show', $inv) }}" class="btn btn-sm btn-light border text-primary" title="View Invoice"><i class="fa-solid fa-eye"></i></a>
                                @endif

                                @if(auth()->user()->canShowAction('purchase_invoices.create'))
                                {{-- Edit: disabled for OPB invoices --}}
                                @if($isOB)
                                    <span class="btn btn-sm btn-light border text-muted opacity-50" title="Opening Balance – edit from Vendor Details only" style="cursor:not-allowed">
                                        <i class="fa-solid fa-pen"></i>
                                    </span>
                                @elseif(!$inv->purchase_order_id)
                                    <a href="{{ route('purchase_invoices.edit', $inv) }}" class="btn btn-sm btn-light border text-warning" title="Edit Invoice"><i class="fa-solid fa-pen"></i></a>
                                @endif

                                {{-- Approve --}}
                                @if($inv->status === 'pending')
                                <form action="{{ route('purchase_invoices.approve', $inv) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border text-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                </form>
                                @endif

                                {{-- Delete: disabled for OPB invoices --}}
                                @if($isOB)
                                    <span class="btn btn-sm btn-light border text-muted opacity-50" title="Opening Balance – cannot be deleted here" style="cursor:not-allowed">
                                        <i class="fa-solid fa-trash"></i>
                                    </span>
                                @elseif($inv->payment_status === 'unpaid')
                                <form action="{{ route('purchase_invoices.destroy', $inv) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete invoice?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Invoice"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="{{ auth()->user()->canShowAnyAction('purchase_invoices.create', 'purchase_orders.view') ? 9 : 8 }}" class="text-center py-5 text-muted"><i class="fa-solid fa-file-invoice fa-2x mb-2 d-block text-light"></i>No purchase invoices found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>$(document).ready(function() { $('#invoicesTable').DataTable({ responsive: true, pageLength: 25, order: [] }); });</script>
@endpush
