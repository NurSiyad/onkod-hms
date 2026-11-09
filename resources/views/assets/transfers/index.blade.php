@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-truck-arrow-right text-danger me-2"></i> Asset Transfers</h2>
                <p class="text-muted mb-0">Initiate, review, and track asset transfers between departments, staff, wards, and warehouses.</p>
            </div>
            @if(auth()->user()->canShowAction('assets.assign'))
            <div class="mt-2 mt-md-0">
                <a href="{{ route('assets.transfers.create') }}" class="btn btn-danger">
                    <i class="fa-solid fa-plus me-1"></i> Request Transfer
                </a>
            </div>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
    @endif

    <!-- Transfers Table Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Transfer Date</th>
                            <th>Asset</th>
                            <th>From location</th>
                            <th>To destination</th>
                            <th>Requested By</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('assets.assign', 'assets.view'))
                            <th class="text-end pe-3">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $tr)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $tr->transfer_date->format('Y-m-d') }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.items.show', $tr->asset) }}" class="text-danger text-decoration-none">
                                    {{ $tr->asset->asset_number }}
                                </a>
                                <span class="d-block small text-muted">{{ $tr->asset->name }}</span>
                            </td>
                            <td>{{ $tr->from_label }}</td>
                            <td class="fw-semibold text-primary">{{ $tr->to_label }}</td>
                            <td>{{ optional($tr->requester)->name }}</td>
                            <td>
                                <span class="badge bg-{{ $tr->status_badge }}">
                                    {{ ucfirst($tr->status) }}
                                </span>
                            </td>
                            @if(auth()->user()->canShowAnyAction('assets.assign', 'assets.view'))
                            <td class="text-end pe-3">
                                @if(auth()->user()->canShowAction('assets.view'))
                                <a href="{{ route('assets.transfers.show', $tr) }}" class="btn btn-sm btn-outline-secondary me-1">
                                    <i class="fa-solid fa-eye"></i> Details
                                </a>
                                @endif
                                @if($tr->status === 'pending' && auth()->user()->canShowAction('assets.assign'))
                                    <form action="{{ route('assets.transfers.approve', $tr) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success me-1" onclick="return confirm('Approve this transfer?');">
                                            Approve
                                        </button>
                                    </form>
                                    <form action="{{ route('assets.transfers.reject', $tr) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this transfer?');">
                                            Reject
                                        </button>
                                    </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No asset transfers found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transfers->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $transfers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
