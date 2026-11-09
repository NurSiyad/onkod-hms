@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-stacked text-success me-2"></i>Inventory Dashboard</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('inventory_items.create'))
                <a href="{{ route('inv.stock.opening.create') }}" class="btn btn-outline-success">
                    <i class="fa-solid fa-plus me-1"></i> Opening Stock
                </a>
            @endif
            @if(auth()->user()->canShowAction('inventory_items.view'))
                <a href="{{ route('inv.movements.index') }}" class="btn btn-success">
                    <i class="fa-solid fa-list me-1"></i> Movement Log
                </a>
            @endif
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-box-open fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Active Items</p>
                        <h5 class="fw-bold mb-0">{{ $stats['total_items'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-warehouse fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Warehouses</p>
                        <h5 class="fw-bold mb-0">{{ $stats['total_warehouses'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <a href="{{ route('inv.reports.low_stock') }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Low Stock</p>
                        <h5 class="fw-bold mb-0 {{ $stats['low_stock_items'] > 0 ? 'text-warning' : '' }}">{{ $stats['low_stock_items'] }}</h5>
                    </div>
                </div>
            </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <a href="{{ route('inv.reports.expiry') }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-orange bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-calendar-xmark fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Expiring Soon</p>
                        <h5 class="fw-bold mb-0 {{ $stats['expiring_soon'] > 0 ? 'text-warning' : '' }}">{{ $stats['expiring_soon'] }}</h5>
                    </div>
                </div>
            </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <a href="{{ route('inv.reports.expiry') }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-skull fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Expired Items</p>
                        <h5 class="fw-bold mb-0 {{ $stats['expired_items'] > 0 ? 'text-danger' : '' }}">{{ $stats['expired_items'] }}</h5>
                    </div>
                </div>
            </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-hand-holding-dollar fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Stock Value</p>
                        <h5 class="fw-bold mb-0">{{ number_format($stats['total_stock_value'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <a href="{{ route('inv.requests.index') }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-purple bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0;">
                        <i class="fa-solid fa-clipboard-list fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Requests</p>
                        <h5 class="fw-bold mb-0">{{ $stats['pending_requests'] }}</h5>
                    </div>
                </div>
            </div>
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Movement Chart --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-chart-bar text-success me-2"></i>7-Day Movement Trend</h6>
                </div>
                <div class="card-body">
                    <canvas id="movementChart" style="height:220px;"></canvas>
                </div>
            </div>
        </div>
        {{-- Warehouse Stock Distribution --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-3 pb-0">
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Stock by Warehouse</h6>
                </div>
                <div class="card-body">
                    <canvas id="warehouseChart" style="height:200px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Low Stock Alerts --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Low Stock Alerts</h6>
                    <a href="{{ route('inv.reports.low_stock') }}" class="btn btn-sm btn-outline-warning">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Warehouse</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Reorder</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockAlerts as $s)
                            <tr>
                                <td>
                                    <span class="fw-semibold small">{{ $s->item->name ?? '-' }}</span><br>
                                    <span class="text-muted" style="font-size:0.75rem;">{{ $s->item->item_code ?? '' }}</span>
                                </td>
                                <td class="small">{{ $s->warehouse->name ?? '-' }}</td>
                                <td class="text-end fw-bold text-danger small">{{ number_format($s->quantity, 2) }}</td>
                                <td class="text-end text-muted small">{{ number_format($s->item->reorder_level ?? 0, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-3"><i class="fa-solid fa-check-circle text-success me-1"></i>All items are well stocked.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Expiry Alerts --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-calendar-xmark text-danger me-2"></i>Expiry Alerts (30 days)</h6>
                    <a href="{{ route('inv.reports.expiry') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Batch</th>
                                <th class="text-end">Qty</th>
                                <th>Expires</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expiryAlerts as $s)
                            @php $daysLeft = \Carbon\Carbon::today()->diffInDays($s->expiry_date, false); @endphp
                            <tr>
                                <td class="small fw-semibold">{{ $s->item->name ?? '-' }}</td>
                                <td class="small text-muted">{{ $s->batch_number ?: '—' }}</td>
                                <td class="text-end small">{{ number_format($s->quantity, 2) }}</td>
                                <td>
                                    <span class="badge {{ $daysLeft <= 7 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                        {{ $s->expiry_date ? $s->expiry_date->format('d M Y') : '-' }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-3"><i class="fa-solid fa-check-circle text-success me-1"></i>No items expiring soon.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Recent Movements --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-arrows-left-right text-info me-2"></i>Recent Stock Movements</h6>
                    <a href="{{ route('inv.movements.index') }}" class="btn btn-sm btn-outline-info">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th>Item</th>
                                <th>Warehouse</th>
                                <th class="text-end">Qty</th>
                                <th>By</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentMovements as $m)
                            @php
                                $isIn = in_array($m->movement_type, ['opening','stock_in','return_in','transfer_in','adjustment']) && $m->quantity > 0;
                                $typeColors = ['opening'=>'secondary','stock_in'=>'success','stock_out'=>'danger','adjustment'=>'info','transfer_in'=>'primary','transfer_out'=>'warning','return_in'=>'success','return_out'=>'warning','damaged'=>'dark','expired'=>'danger'];
                                $color = $typeColors[$m->movement_type] ?? 'secondary';
                            @endphp
                            <tr>
                                <td class="small text-muted">{{ $m->movement_number }}</td>
                                <td><span class="badge bg-{{ $color }}">{{ str_replace('_',' ', $m->movement_type) }}</span></td>
                                <td class="small fw-semibold">{{ $m->item->name ?? '-' }}</td>
                                <td class="small">{{ $m->warehouse->name ?? '-' }}</td>
                                <td class="text-end small {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity, 2) }}
                                </td>
                                <td class="small">{{ $m->creator->name ?? 'System' }}</td>
                                <td class="small text-muted">{{ \Carbon\Carbon::parse($m->created_at)->format('d M H:i') }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No movements recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.07)';
    const labelColor = isDark ? '#ccc' : '#555';

    // Movement Trend Chart
    const mData = @json($movementTrend);
    new Chart(document.getElementById('movementChart'), {
        type: 'bar',
        data: {
            labels: mData.map(d => d.date),
            datasets: [
                { label: 'Stock In',  data: mData.map(d => d.in),  backgroundColor: 'rgba(25,135,84,0.75)',  borderRadius: 4 },
                { label: 'Stock Out', data: mData.map(d => d.out), backgroundColor: 'rgba(220,53,69,0.65)',  borderRadius: 4 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: { color: labelColor } } },
            scales: {
                x: { ticks: { color: labelColor }, grid: { color: gridColor } },
                y: { ticks: { color: labelColor }, grid: { color: gridColor } }
            }
        }
    });

    // Warehouse Donut Chart
    const wData = @json($warehouseStocks);
    if (wData.length > 0) {
        new Chart(document.getElementById('warehouseChart'), {
            type: 'doughnut',
            data: {
                labels: wData.map(w => w.name),
                datasets: [{
                    data: wData.map(w => w.quantity),
                    backgroundColor: ['#0d6efd','#198754','#ffc107','#dc3545','#0dcaf0','#6f42c1','#fd7e14','#20c997'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: labelColor, boxWidth: 12 } } }
            }
        });
    }
});
</script>
@endpush
@endsection
