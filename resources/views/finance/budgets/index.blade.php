@extends('layouts.app')

@section('title', 'Budget Management')

@section('styles')
<style>
    .stat-card { border-left: 4px solid; }
    .stat-card.primary { border-left-color: #3b82f6; }
    .stat-card.success { border-left-color: #10b981; }
    .stat-card.warning { border-left-color: #f59e0b; }
    .stat-card.purple  { border-left-color: #7c3aed; }
    .badge-draft    { background-color: #f59e0b !important; color: #fff; }
    .badge-active   { background-color: #10b981 !important; color: #fff; }
    .badge-closed   { background-color: #6b7280 !important; color: #fff; }

    @media print {
        .no-print { display: none !important; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-chart-pie me-2" style="color:#3b82f6;"></i>Budget Management
            </h4>
            <small class="text-muted">Manage and monitor all hospital budgets</small>
        </div>
        <a href="{{ route('finance.budgets.create') }}" class="btn btn-danger">
            <i class="fas fa-plus me-1"></i> New Budget
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 no-print" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3 no-print" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4 no-print">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('finance.budgets.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm bg-light">
                        <option value="">All Statuses</option>
                        @foreach(['draft','active','closed'] as $s)
                            <option value="{{ $s }}" {{ request('status', $status ?? '') == $s ? 'selected' : '' }}>
                                {{ ucfirst($s) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Budget Type</label>
                    <select name="type" class="form-select form-select-sm bg-light">
                        <option value="">All Types</option>
                        @foreach(['annual','quarterly','monthly','project','department'] as $t)
                            <option value="{{ $t }}" {{ request('type', $type ?? '') == $t ? 'selected' : '' }}>
                                {{ ucfirst($t) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-filter me-1"></i>Apply
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('finance.budgets.index') }}" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-times me-1"></i>Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card primary h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(59,130,246,.12);">
                        <i class="fas fa-layer-group" style="color:#3b82f6;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Budgets</div>
                        <div class="fw-bold fs-4">{{ $budgets->total() }}</div>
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
                        <div class="fw-bold fs-4">{{ $budgets->getCollection()->where('status','active')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card warning h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(245,158,11,.12);">
                        <i class="fas fa-pencil-alt" style="color:#f59e0b;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Draft</div>
                        <div class="fw-bold fs-4">{{ $budgets->getCollection()->where('status','draft')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 stat-card purple h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                         style="width:48px;height:48px;background:rgba(124,58,237,.12);">
                        <i class="fas fa-dollar-sign" style="color:#7c3aed;font-size:1.2rem;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Amount</div>
                        <div class="fw-bold fs-5">
                            {{ number_format($budgets->getCollection()->sum('total_amount'), 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Budgets Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-semibold text-dark">
                <i class="fas fa-list me-2 text-primary"></i>All Budgets
                <span class="badge bg-primary ms-2">{{ $budgets->total() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            @if($budgets->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-inbox fa-3x mb-3 d-block" style="color:#cbd5e1;"></i>
                    <p class="mb-0">No budgets found. <a href="{{ route('finance.budgets.create') }}">Create the first one.</a></p>
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Fiscal Year</th>
                            <th>Cost Center</th>
                            <th>Period</th>
                            <th class="text-end">Total Amount</th>
                            <th class="text-center">Status</th>
                            <th class="text-center no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($budgets as $i => $budget)
                        <tr>
                            <td class="ps-4 text-muted">{{ $budgets->firstItem() + $i }}</td>
                            <td>
                                <a href="{{ route('finance.budgets.show', $budget) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $budget->name }}
                                </a>
                            </td>
                            <td>
                                <span class="badge rounded-pill text-bg-light border">{{ ucfirst($budget->budget_type) }}</span>
                            </td>
                            <td>{{ $budget->fiscalYear->name ?? '—' }}</td>
                            <td>{{ $budget->costCenter->name ?? '—' }}</td>
                            <td class="text-muted">
                                {{ \Carbon\Carbon::parse($budget->start_date)->format('d M Y') }}
                                &ndash;
                                {{ \Carbon\Carbon::parse($budget->end_date)->format('d M Y') }}
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($budget->total_amount, 2) }}</td>
                            <td class="text-center">
                                @if($budget->status === 'active')
                                    <span class="badge badge-active rounded-pill">Active</span>
                                @elseif($budget->status === 'draft')
                                    <span class="badge badge-draft rounded-pill">Draft</span>
                                @else
                                    <span class="badge badge-closed rounded-pill">Closed</span>
                                @endif
                            </td>
                            <td class="text-center no-print">
                                <div class="d-flex justify-content-center gap-1 flex-wrap">
                                    {{-- View --}}
                                    <a href="{{ route('finance.budgets.show', $budget) }}"
                                       class="btn btn-outline-info btn-sm" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if($budget->status === 'draft')
                                        {{-- Edit --}}
                                        <a href="{{ route('finance.budgets.edit', $budget) }}"
                                           class="btn btn-outline-primary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        {{-- Activate --}}
                                        <form action="{{ route('finance.budgets.activate', $budget) }}" method="POST"
                                              onsubmit="return confirm('Activate this budget?');" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Activate">
                                                <i class="fas fa-play"></i>
                                            </button>
                                        </form>

                                        {{-- Delete --}}
                                        <form action="{{ route('finance.budgets.destroy', $budget) }}" method="POST"
                                              onsubmit="return confirm('Delete this budget permanently?');" class="d-inline">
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

        @if($budgets->hasPages())
        <div class="card-footer bg-white border-top py-3 no-print">
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Showing {{ $budgets->firstItem() }}–{{ $budgets->lastItem() }} of {{ $budgets->total() }} budgets
                </small>
                {{ $budgets->appends(request()->query())->links('pagination::bootstrap-5') }}
            </div>
        </div>
        @endif
    </div>

</div>
@endsection
