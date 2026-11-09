@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrows-left-right text-primary me-2"></i>Stock Movement Ledger</h2>
    </div>

    {{-- Filter form --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Movement Type</label>
                    <select name="movement_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(['opening','stock_in','stock_out','adjustment','transfer_in','transfer_out','return_in','return_out','damaged','expired'] as $t)
                        <option value="{{ $t }}" {{ request('movement_type') === $t ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$t)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Item Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by item code or name..." value="{{ request('search') }}">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-search me-1"></i> Search</button>
                    <a href="{{ route('inv.movements.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Audit Log Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Movement #</th>
                        <th>Type</th>
                        <th>Item</th>
                        <th>Warehouse</th>
                        <th>Batch</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Before</th>
                        <th class="text-end">After</th>
                        <th class="text-end">Unit Cost</th>
                        <th>User</th>
                        <th>Notes</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $m)
                    @php
                        $typeColors = ['opening'=>'secondary','stock_in'=>'success','stock_out'=>'danger','adjustment'=>'info','transfer_in'=>'primary','transfer_out'=>'warning','return_in'=>'success','return_out'=>'warning','damaged'=>'dark','expired'=>'danger'];
                        $color = $typeColors[$m->movement_type] ?? 'secondary';
                    @endphp
                    <tr>
                        <td class="small text-muted font-monospace">{{ $m->movement_number }}</td>
                        <td><span class="badge bg-{{ $color }}">{{ ucwords(str_replace('_',' ',$m->movement_type)) }}</span></td>
                        <td class="small fw-semibold">{{ $m->item->name ?? '-' }}</td>
                        <td class="small">{{ $m->warehouse->name ?? '-' }}</td>
                        <td class="small text-muted font-monospace">{{ $m->batch_number ?: '—' }}</td>
                        <td class="text-end fw-bold {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $m->quantity >= 0 ? '+' : '' }}{{ number_format($m->quantity, 2) }}
                        </td>
                        <td class="text-end small text-muted">{{ number_format($m->before_quantity, 2) }}</td>
                        <td class="text-end small">{{ number_format($m->after_quantity, 2) }}</td>
                        <td class="text-end small">{{ number_format($m->unit_cost, 2) }}</td>
                        <td class="small">{{ $m->creator->name ?? 'System' }}</td>
                        <td class="small text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $m->notes }}">{{ $m->notes }}</td>
                        <td class="small text-muted">{{ \Carbon\Carbon::parse($m->created_at)->format('d M Y H:i') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="12" class="text-center text-muted py-4">No movement history found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())
        <div class="card-footer bg-transparent">
            {{ $movements->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
