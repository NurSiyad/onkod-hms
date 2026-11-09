@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice text-danger me-2"></i>Procurement &amp; Purchases Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('vendors.reports.purchases') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="vendor_id" class="form-label fw-semibold text-muted small">Filter Vendor</label>
                    <select name="vendor_id" id="vendor_id" class="form-select select2">
                        <option value="">-- All Vendors --</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}" {{ $vendorId == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="from" class="form-label fw-semibold text-muted small">From Date</label>
                    <input type="date" name="from" id="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label for="to" class="form-label fw-semibold text-muted small">To Date</label>
                    <input type="date" name="to" id="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-primary border-3">
                <h5 class="text-primary fw-bold mb-1">{{ $summary['po_count'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Purchase Orders Raised</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-info border-3">
                <h5 class="text-info fw-bold mb-1">${{ number_format($summary['po_total'], 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Ordered Value</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">{{ $summary['inv_count'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Purchase Invoices Received</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">${{ number_format($summary['inv_total'], 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Invoiced Value</p>
            </div>
        </div>
    </div>

    <!-- Tabbed Lists -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3">
            <ul class="nav nav-tabs card-header-tabs" id="reportTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-bold" id="invoices-tab" data-bs-toggle="tab" data-bs-target="#invoices" type="button" role="tab"><i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i>Invoices</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab"><i class="fa-solid fa-file-contract me-2 text-primary"></i>Purchase Orders</button>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="reportTabsContent">
                <!-- Invoices Tab -->
                <div class="tab-pane fade show active" id="invoices" role="tabpanel" aria-labelledby="invoices-tab">
                    <div class="table-responsive">
                        <table id="invoicesTable" class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Invoice #</th>
                                    <th>Vendor</th>
                                    <th>Invoice Date</th>
                                    <th>Due Date</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Balance</th>
                                    <th class="pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($purchaseInvoices as $inv)
                                <tr>
                                    <td class="ps-4"><a href="{{ route('purchase_invoices.show', $inv) }}" class="fw-semibold">{{ $inv->invoice_number }}</a></td>
                                    <td>{{ $inv->vendor->name ?? 'N/A' }}</td>
                                    <td>{{ $inv->invoice_date }}</td>
                                    <td>{{ $inv->due_date ?? 'N/A' }}</td>
                                    <td class="fw-semibold">${{ number_format($inv->total, 2) }}</td>
                                    <td class="text-success">${{ number_format($inv->paid_amount, 2) }}</td>
                                    <td class="text-danger fw-semibold">${{ number_format(max(0, $inv->total - $inv->paid_amount), 2) }}</td>
                                    <td class="pe-4">
                                        @php $iColor = ['unpaid'=>'danger','partial'=>'warning text-dark','paid'=>'success'][$inv->payment_status] ?? 'secondary' @endphp
                                        <span class="badge bg-{{ $iColor }} text-capitalize">{{ $inv->payment_status }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">No invoices found for this criteria.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Orders Tab -->
                <div class="tab-pane fade" id="orders" role="tabpanel" aria-labelledby="orders-tab">
                    <div class="table-responsive">
                        <table id="ordersTable" class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">PO #</th>
                                    <th>Vendor</th>
                                    <th>Order Date</th>
                                    <th>Delivery Date</th>
                                    <th>Total Amount</th>
                                    <th>Created By</th>
                                    <th class="pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($purchaseOrders as $order)
                                <tr>
                                    <td class="ps-4"><a href="{{ route('purchase_orders.show', $order) }}" class="fw-semibold">{{ $order->po_number }}</a></td>
                                    <td>{{ $order->vendor->name ?? 'N/A' }}</td>
                                    <td>{{ $order->order_date }}</td>
                                    <td>{{ $order->expected_delivery_date ?? 'N/A' }}</td>
                                    <td class="fw-semibold">${{ number_format($order->total, 2) }}</td>
                                    <td>{{ $order->creator->name ?? 'System' }}</td>
                                    <td class="pe-4">
                                        @php $oColor = ['draft'=>'secondary','sent'=>'info text-dark','received'=>'success','cancelled'=>'danger'][$order->status] ?? 'secondary' @endphp
                                        <span class="badge bg-{{ $oColor }} text-capitalize">{{ $order->status }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No purchase orders found for this criteria.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
    $('#invoicesTable').DataTable({ responsive: true, pageLength: 25 });
    $('#ordersTable').DataTable({ responsive: true, pageLength: 25 });
});
</script>
@endpush
