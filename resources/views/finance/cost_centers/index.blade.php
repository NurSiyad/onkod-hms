@extends('layouts.app')

@section('title', 'Cost Centers')

@section('styles')
<style>
    .stat-card { border-left: 4px solid; }
    .stat-card.primary { border-left-color: #3b82f6; }
    .stat-card.success { border-left-color: #10b981; }
    .stat-card.purple  { border-left-color: #7c3aed; }
    .stat-card.info    { border-left-color: #06b6d4; }

    .badge-department { background-color: #3b82f6 !important; }
    .badge-project    { background-color: #7c3aed !important; }
    .badge-service    { background-color: #06b6d4 !important; }

    @media print { .no-print { display: none !important; } }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-sitemap me-2" style="color:#3b82f6;"></i>Cost Centers
            </h4>
            <small class="text-muted">Manage organisational cost centers and departments</small>
        </div>
        <a href="{{ route('finance.cost_centers.create') }}" class="btn btn-danger">
            <i class="fas fa-plus me-1"></i>New Cost Center
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card primary h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(59,130,246,.12);">
                        <i class="fas fa-sitemap" style="color:#3b82f6;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total</div>
                        <div class="fw-bold fs-4">{{ $costCenters->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card success h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(16,185,129,.12);">
                        <i class="fas fa-check-circle" style="color:#10b981;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Active</div>
                        <div class="fw-bold fs-4">{{ $costCenters->where('is_active', true)->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card purple h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(124,58,237,.12);">
                        <i class="fas fa-building" style="color:#7c3aed;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Departments</div>
                        <div class="fw-bold fs-4">{{ $costCenters->where('type','department')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card info h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(6,182,212,.12);">
                        <i class="fas fa-project-diagram" style="color:#06b6d4;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Projects / Services</div>
                        <div class="fw-bold fs-4">
                            {{ $costCenters->whereIn('type',['project','service'])->count() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-semibold text-dark">
                <i class="fas fa-list me-2 text-primary"></i>All Cost Centers
                <span class="badge bg-primary ms-2">{{ $costCenters->count() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            @if($costCenters->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-inbox fa-3x mb-3 d-block" style="color:#cbd5e1;"></i>
                    <p class="mb-0">No cost centers found.
                        <a href="{{ route('finance.cost_centers.create') }}">Create the first one.</a>
                    </p>
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Code</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Department</th>
                            <th>Parent</th>
                            <th class="text-center">Status</th>
                            <th class="text-center no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($costCenters as $cc)
                        <tr>
                            <td class="ps-4 font-monospace fw-semibold text-muted small">{{ $cc->code }}</td>
                            <td>
                                <a href="{{ route('finance.cost_centers.show', $cc) }}"
                                   class="fw-semibold text-dark text-decoration-none">
                                    {{ $cc->name }}
                                </a>
                                @if($cc->is_system ?? false)
                                    <span class="badge text-bg-secondary ms-1 small">System</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $typeClass = match($cc->type ?? '') {
                                        'department' => 'badge-department',
                                        'project'    => 'badge-project',
                                        'service'    => 'badge-service',
                                        default      => 'bg-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $typeClass }} text-white rounded-pill">
                                    {{ ucfirst($cc->type ?? '—') }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $cc->department->name ?? '—' }}</td>
                            <td class="text-muted">{{ $cc->parent->name ?? '—' }}</td>
                            <td class="text-center">
                                @if($cc->is_active ?? true)
                                    <span class="badge rounded-pill" style="background:#10b981;">Active</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-center no-print">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('finance.cost_centers.show', $cc) }}"
                                       class="btn btn-outline-info btn-sm" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if(!($cc->is_system ?? false))
                                        <a href="{{ route('finance.cost_centers.edit', $cc) }}"
                                           class="btn btn-outline-primary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('finance.cost_centers.destroy', $cc) }}" method="POST"
                                              onsubmit="return confirm('Delete this cost center?');" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
