@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-screwdriver-wrench text-danger me-2"></i> Asset Maintenance</h2>
                <p class="text-muted mb-0">Schedule and record corrective, preventive, and emergency maintenances for hospital medical systems.</p>
            </div>
            @if(auth()->user()->canShowAction('assets.maintenances'))
            <div class="mt-2 mt-md-0">
                <a href="{{ route('assets.maintenances.create') }}" class="btn btn-danger">
                    <i class="fa-solid fa-plus me-1"></i> Schedule Maintenance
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

    <!-- Maintenances Table Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mx Number</th>
                            <th>Asset</th>
                            <th>Type</th>
                            <th>Scheduled Date</th>
                            <th>Completion Date</th>
                            <th>Technician</th>
                            <th>Cost</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('assets.maintenances', 'assets.view'))
                            <th class="text-end pe-3">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maintenances as $mx)
                        <tr>
                            <td class="ps-3 fw-bold">
                                <a href="{{ route('assets.maintenances.show', $mx) }}" class="text-danger text-decoration-none">
                                    {{ $mx->maintenance_number }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('assets.items.show', $mx->asset) }}" class="text-dark fw-bold text-decoration-none">
                                    {{ $mx->asset->name }}
                                </a>
                                <span class="d-block small text-muted">{{ $mx->asset->asset_number }}</span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $mx->type_badge }} text-capitalize">
                                    {{ $mx->maintenance_type }}
                                </span>
                            </td>
                            <td>{{ $mx->scheduled_date->format('Y-m-d') }}</td>
                            <td>{{ $mx->completion_date ? $mx->completion_date->format('Y-m-d') : '-' }}</td>
                            <td>{{ $mx->technician_name ?? optional($mx->technicianStaff)->name ?? '-' }}</td>
                            <td>${{ number_format($mx->cost, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $mx->status_badge }}">
                                    {{ ucfirst($mx->status) }}
                                </span>
                            </td>
                            @if(auth()->user()->canShowAnyAction('assets.maintenances', 'assets.view'))
                            <td class="text-end pe-3">
                                @if(auth()->user()->canShowAction('assets.view'))
                                <a href="{{ route('assets.maintenances.show', $mx) }}" class="btn btn-sm btn-outline-secondary me-1">
                                    <i class="fa-solid fa-eye"></i> Details
                                </a>
                                @endif
                                @if(auth()->user()->canShowAction('assets.maintenances'))
                                <a href="{{ route('assets.maintenances.edit', $mx) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No maintenance activities found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($maintenances->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $maintenances->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
