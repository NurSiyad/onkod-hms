@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Transfers Audit Report
                </h2>
                <p class="text-muted mb-0">Audit log of all inter-department and functional asset transfers requested and approved.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary mt-2 mt-md-0"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Transfer Audit',
            'subtitle'   => 'Transfer audit log' . (request('from') ? ' · From: ' . request('from') : '') . (request('to') ? ' to ' . request('to') : ''),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 d-print-none">
        <div class="card-body">
            <form action="{{ route('assets.reports.show', 'transfers') }}" method="GET" class="row g-3">
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">Status</label>
                    <select name="status" class="form-select bg-light">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ request('from') }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ request('to') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply</button>
                    <a href="{{ route('assets.reports.show', 'transfers') }}" class="btn btn-light border w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Transfers Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">{{ $transfers->count() }} Transfers Logged</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Transfer Date</th>
                            <th>Asset No.</th>
                            <th>Asset Name</th>
                            <th>From Target</th>
                            <th>To Target</th>
                            <th>Reason</th>
                            <th>Requested By</th>
                            <th>Approved By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $i => $tr)
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td>{{ $tr->transfer_date->format('Y-m-d') }}</td>
                            <td class="fw-bold text-danger">
                                <a href="{{ route('assets.items.show', $tr->asset) }}" class="text-danger text-decoration-none">{{ $tr->asset->asset_number }}</a>
                            </td>
                            <td>{{ $tr->asset->name }}</td>
                            <td>{{ $tr->from_label }}</td>
                            <td class="fw-bold text-primary">{{ $tr->to_label }}</td>
                            <td>{{ $tr->reason ?? '—' }}</td>
                            <td>{{ optional($tr->requester)->name }}</td>
                            <td>{{ optional($tr->approver)->name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $tr->status_badge }}">{{ ucfirst($tr->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No transfer logs match the filters.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
