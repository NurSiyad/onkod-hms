@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-chart-line text-danger me-2"></i>Procurement Dashboard</h2>
        <div>
            @if(auth()->user()->canShowAction('purchase_requisitions.create'))
                <a href="{{ route('purchase-requisitions.create') }}" class="btn btn-outline-danger me-2">
                    <i class="fa-solid fa-plus me-1"></i> New PR
                </a>
            @endif
            @if(auth()->user()->canShowAction('goods_receipts.create'))
                <a href="{{ route('goods-receipts.create') }}" class="btn btn-danger-custom">
                    <i class="fa-solid fa-boxes-packing me-1"></i> Receive Goods
                </a>
            @endif
        </div>
    </div>

    <!-- Stats Row 1 -->
    <div class="row g-3 mb-4">
        <!-- Card Total Vendors -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-truck fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Vendors</p>
                        <h5 class="fw-bold mb-0">{{ $stats['total_vendors'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Open PRs -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-file-circle-question fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Open Requisitions</p>
                        <h5 class="fw-bold mb-0">{{ $stats['open_prs'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Pending Approvals -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-stamp fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Approvals</p>
                        <h5 class="fw-bold mb-0">{{ $stats['pending_approvals'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Active POs -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-file-signature fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Active POs</p>
                        <h5 class="fw-bold mb-0">{{ $stats['active_pos'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Goods Awaiting Receipt -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-teal bg-opacity-10 text-teal rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;" style="color: #20c997 !important; background-color: rgba(32, 201, 151, 0.1) !important;">
                        <i class="fa-solid fa-boxes-packing fs-5 text-success"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Receipts</p>
                        <h5 class="fw-bold mb-0">{{ $stats['goods_awaiting_receipt'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Outstanding Payments -->
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-money-bill-wave fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Liability Due</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['outstanding_payments'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-semibold mb-0">Monthly Purchasing Expenditure</h5>
                </div>
                <div class="card-body">
                    <div style="height: 250px; position: relative;">
                        <canvas id="procurementChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities Grid (2x2) -->
    <div class="row g-3">
        <!-- Recent Requisitions -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                    <h5 class="fw-semibold mb-0">Recent Requisitions</h5>
                    <a href="{{ route('purchase-requisitions.index') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>PR Number</th>
                                    <th>Department</th>
                                    <th>Requester</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPrs as $pr)
                                <tr>
                                    <td><a href="{{ route('purchase-requisitions.show', $pr->id) }}" class="fw-bold text-primary">{{ $pr->pr_number }}</a></td>
                                    <td>{{ $pr->department->name ?? '—' }}</td>
                                    <td>{{ $pr->requester->name ?? '—' }}</td>
                                    <td>{!! $pr->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">No recent requisitions.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Purchase Orders -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                    <h5 class="fw-semibold mb-0">Recent Purchase Orders</h5>
                    <a href="{{ route('purchase_orders.index') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>PO Number</th>
                                    <th>Vendor</th>
                                    <th class="text-end">Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPos as $po)
                                <tr>
                                    <td><a href="{{ route('purchase_orders.show', $po->id) }}" class="fw-bold text-primary">{{ $po->po_number }}</a></td>
                                    <td>{{ $po->vendor->name ?? '—' }}</td>
                                    <td class="text-end fw-semibold">${{ number_format($po->total, 2) }}</td>
                                    <td>{!! $po->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">No recent purchase orders.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Goods Receipts -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                    <h5 class="fw-semibold mb-0">Recent Goods Receipts</h5>
                    <a href="{{ route('goods-receipts.index') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>GRN Number</th>
                                    <th>Vendor</th>
                                    <th>Receipt Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentGrns as $grn)
                                <tr>
                                    <td><a href="{{ route('goods-receipts.show', $grn->id) }}" class="fw-bold text-primary">{{ $grn->grn_number }}</a></td>
                                    <td>{{ $grn->vendor->name ?? '—' }}</td>
                                    <td>{{ $grn->receipt_date->format('d M Y') }}</td>
                                    <td>{!! $grn->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">No recent goods receipts.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Vendor Payments -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                    <h5 class="fw-semibold mb-0">Recent Payments</h5>
                    <a href="{{ route('vendor_payments.index') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Vendor</th>
                                    <th class="text-end">Amount</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPayments as $payment)
                                <tr>
                                    <td>{{ $payment->vendor->name ?? '—' }}</td>
                                    <td class="text-end fw-bold text-success">${{ number_format($payment->amount, 2) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                                    <td class="text-capitalize">{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">No recent payments.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('procurementChart').getContext('2d');
    const myChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($chartLabels) !!},
            datasets: [{
                label: 'Purchase Order Value ($)',
                data: {!! json_encode($chartValues) !!},
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>
@endsection
