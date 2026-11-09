@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Maintenance History Report
                </h2>
                <p class="text-muted mb-0">Full service and repair history for all hospital fixed assets.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary mt-2 mt-md-0"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Maintenance History',
            'subtitle'   => 'Maintenance history' . (request('from') ? ' · From: ' . request('from') : '') . (request('to') ? ' to ' . request('to') : ''),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 d-print-none">
        <div class="card-body">
            <form action="{{ route('assets.reports.show', 'maintenance') }}" method="GET" class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">Status</label>
                    <select name="status" class="form-select bg-light">
                        <option value="">All Statuses</option>
                        <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">Type</label>
                    <select name="type" class="form-select bg-light">
                        <option value="">All Types</option>
                        <option value="preventive" {{ request('type') === 'preventive' ? 'selected' : '' }}>Preventive</option>
                        <option value="corrective" {{ request('type') === 'corrective' ? 'selected' : '' }}>Corrective</option>
                        <option value="emergency" {{ request('type') === 'emergency' ? 'selected' : '' }}>Emergency</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ request('from') }}">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ request('to') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply</button>
                    <a href="{{ route('assets.reports.show', 'maintenance') }}" class="btn btn-light border w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Metric -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Activities</p>
                    <h4 class="fw-bold mb-0">{{ $maintenances->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-danger text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Maintenance Cost</p>
                    <h4 class="fw-bold mb-0">${{ number_format($totalCost, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-warning text-dark">
                <div class="card-body py-3">
                    <p class="mb-1 small">Completed</p>
                    <h4 class="fw-bold mb-0">{{ $maintenances->whereIn('status', ['completed','closed'])->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-secondary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Pending / Scheduled</p>
                    <h4 class="fw-bold mb-0">{{ $maintenances->whereIn('status', ['scheduled','in_progress'])->count() }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Maintenance Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Mx Number</th>
                            <th>Asset</th>
                            <th>Type</th>
                            <th>Technician</th>
                            <th>Scheduled Date</th>
                            <th>Completion Date</th>
                            <th>Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maintenances as $i => $mx)
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.maintenances.show', $mx) }}" class="text-danger text-decoration-none">{{ $mx->maintenance_number }}</a>
                            </td>
                            <td>
                                <a href="{{ route('assets.items.show', $mx->asset) }}" class="text-dark fw-bold text-decoration-none">{{ $mx->asset->name }}</a>
                                <span class="d-block text-muted" style="font-size:0.75rem;">{{ $mx->asset->asset_number }}</span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $mx->type_badge }} text-capitalize">{{ $mx->maintenance_type }}</span>
                            </td>
                            <td>{{ $mx->technician_name ?? optional($mx->technicianStaff)->name ?? '—' }}</td>
                            <td>{{ $mx->scheduled_date->format('Y-m-d') }}</td>
                            <td>{{ $mx->completion_date ? $mx->completion_date->format('Y-m-d') : '—' }}</td>
                            <td class="fw-semibold">${{ number_format($mx->cost, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $mx->status_badge }}">{{ ucfirst($mx->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No maintenance records match the selected filters.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($maintenances->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="7" class="ps-3 text-end text-muted">TOTAL COST</td>
                            <td>${{ number_format($totalCost, 2) }}</td>
                            <td>—</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
