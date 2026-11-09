@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.maintenances.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Maintenance Activity: {{ $maintenance->maintenance_number }}
            </h2>
            <p class="text-muted mb-0">Scheduled for asset <strong>{{ $maintenance->asset->name }}</strong> ({{ $maintenance->asset->asset_number }}).</p>
        </div>
        <div class="col-md-4 d-flex justify-content-md-end align-items-center mt-2 mt-md-0 flex-wrap gap-2">
            @if(auth()->user()->canShowAction('assets.maintenances'))
            <a href="{{ route('assets.maintenances.edit', $maintenance) }}" class="btn btn-danger">
                <i class="fa-solid fa-pen me-1"></i> Edit Details
            </a>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif

    <div class="row">
        <!-- Main Details Column -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Maintenance Parameters</h5>
                    
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Asset Affected</label>
                            <a href="{{ route('assets.items.show', $maintenance->asset) }}" class="text-danger fw-bold text-decoration-none">
                                {{ $maintenance->asset->name }} ({{ $maintenance->asset->asset_number }})
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Maintenance Type</label>
                            <span class="badge bg-{{ $maintenance->type_badge }} text-capitalize fs-6 px-3">
                                {{ $maintenance->maintenance_type }}
                            </span>
                        </div>
                        <div class="col-sm-6 mt-3">
                            <label class="text-muted small d-block">Scheduled Date</label>
                            <span class="fw-semibold text-dark">{{ $maintenance->scheduled_date->format('Y-m-d') }}</span>
                        </div>
                        <div class="col-sm-6 mt-3">
                            <label class="text-muted small d-block">Completion Date</label>
                            <span class="fw-semibold text-dark">
                                {{ $maintenance->completion_date ? $maintenance->completion_date->format('Y-m-d') : 'Pending Completion' }}
                            </span>
                        </div>
                        <div class="col-sm-6 mt-3">
                            <label class="text-muted small d-block">Responsible Technician</label>
                            <span class="fw-semibold text-dark">
                                {{ $maintenance->technician_name ?? optional($maintenance->technicianStaff)->name ?? 'No technician assigned' }}
                            </span>
                        </div>
                        <div class="col-sm-6 mt-3">
                            <label class="text-muted small d-block">Actual Maintenance Cost</label>
                            <span class="fw-bold text-dark">${{ number_format($maintenance->cost, 2) }}</span>
                        </div>
                        
                        <div class="col-12 border-top pt-3 mt-3">
                            <label class="text-muted small d-block">Action Taken / Checklist Instructions</label>
                            <p class="mb-0 text-dark">{{ $maintenance->notes ?? 'No instruction notes logged.' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick workflow status update triggers -->
            @if(in_array($maintenance->status, ['scheduled', 'in_progress']) && auth()->user()->canShowAction('assets.maintenances'))
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body text-center py-4">
                    <h5 class="fw-bold mb-3">Quick Actions</h5>
                    
                    @if($maintenance->status === 'scheduled')
                        <form action="{{ route('assets.maintenances.status', $maintenance) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="btn btn-warning px-4">
                                <i class="fa-solid fa-play me-1"></i> Start Maintenance
                            </button>
                        </form>
                    @endif

                    @if($maintenance->status === 'in_progress')
                        <form action="{{ route('assets.maintenances.status', $maintenance) }}" method="POST" class="d-inline me-2">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn btn-success px-4" onclick="return confirm('Complete this maintenance activity?');">
                                <i class="fa-solid fa-circle-check me-1"></i> Mark Completed
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar audit logs -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Status Audit</h5>
                    
                    <div class="mb-3">
                        <label class="text-muted small d-block">Current Status</label>
                        <span class="badge bg-{{ $maintenance->status_badge }} fs-6 px-3 py-1 mt-1">
                            {{ ucfirst($maintenance->status) }}
                        </span>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <label class="text-muted small d-block">Created By</label>
                        <span class="fw-semibold text-dark">{{ optional($maintenance->creator)->name }}</span>
                        <small class="d-block text-muted">{{ $maintenance->created_at->format('Y-m-d H:i') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
