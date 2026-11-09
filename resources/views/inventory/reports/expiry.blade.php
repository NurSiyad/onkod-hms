@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-xmark text-danger me-2"></i>Expiry & Batch Alert Report</h2>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Show Expiring Within (days)</label>
                    <select name="days" class="form-select form-select-sm">
                        @foreach([7,14,30,60,90] as $d)
                        <option value="{{ $d }}" {{ $days == $d ? 'selected' : '' }}>{{ $d }} days</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('inv.reports.expiry') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Expired Items --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-danger text-white">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-skull me-2"></i>Expired Items ({{ $expired->count() }})</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead class="table-danger">
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Warehouse</th>
                        <th>Batch</th>
                        <th>Expiry Date</th>
                        <th class="text-end">Quantity</th>
                        <th>Unit</th>
                        <th class="text-end">Est. Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expired as $s)
                    <tr class="table-danger">
                        <td class="small fw-semibold">{{ $s->item->name ?? '-' }}</td>
                        <td class="small">{{ $s->item->category->name ?? '-' }}</td>
                        <td class="small">{{ $s->warehouse->name ?? '-' }}</td>
                        <td class="small font-monospace">{{ $s->batch_number ?: '—' }}</td>
                        <td><span class="badge bg-danger">{{ $s->expiry_date?->format('d M Y') }}</span></td>
                        <td class="text-end fw-bold">{{ number_format($s->quantity, 2) }}</td>
                        <td class="small">{{ $s->item->unit->name ?? '-' }}</td>
                        <td class="text-end small">{{ number_format($s->quantity * $s->unit_cost, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-3 text-muted"><i class="fa-solid fa-check-circle text-success me-1"></i>No expired items.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Expiring Soon --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-warning">
            <h6 class="mb-0 fw-semibold text-dark"><i class="fa-solid fa-calendar-exclamation me-2"></i>Expiring Within {{ $days }} Days ({{ $expiringSoon->count() }})</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead class="table-warning">
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Warehouse</th>
                        <th>Batch</th>
                        <th>Expiry Date</th>
                        <th>Days Left</th>
                        <th class="text-end">Quantity</th>
                        <th>Unit</th>
                        <th class="text-end">Est. Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expiringSoon as $s)
                    @php $daysLeft = \Carbon\Carbon::today()->diffInDays($s->expiry_date, false); @endphp
                    <tr class="{{ $daysLeft <= 7 ? 'table-danger' : 'table-warning' }}">
                        <td class="small fw-semibold">{{ $s->item->name ?? '-' }}</td>
                        <td class="small">{{ $s->item->category->name ?? '-' }}</td>
                        <td class="small">{{ $s->warehouse->name ?? '-' }}</td>
                        <td class="small font-monospace">{{ $s->batch_number ?: '—' }}</td>
                        <td><span class="badge {{ $daysLeft <= 7 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $s->expiry_date?->format('d M Y') }}</span></td>
                        <td><span class="badge {{ $daysLeft <= 7 ? 'bg-danger' : 'bg-secondary' }}">{{ $daysLeft }} days</span></td>
                        <td class="text-end fw-bold">{{ number_format($s->quantity, 2) }}</td>
                        <td class="small">{{ $s->item->unit->name ?? '-' }}</td>
                        <td class="text-end small">{{ number_format($s->quantity * $s->unit_cost, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center py-3 text-muted"><i class="fa-solid fa-check-circle text-success me-1"></i>No items expiring within {{ $days }} days.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
