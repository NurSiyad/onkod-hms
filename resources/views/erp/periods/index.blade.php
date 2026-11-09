@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-calendar-days text-info me-2"></i>Fiscal Years & Periods</h2>
            <p class="text-muted small mb-0">Manage accounting periods and open/close cycles</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.create'))
        <button class="btn btn-info text-white shadow-sm" data-bs-toggle="modal" data-bs-target="#addFiscalYearModal">
            <i class="fa-solid fa-plus me-1"></i> New Fiscal Year
        </button>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @forelse($fiscalYears as $fy)
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header d-flex justify-content-between align-items-center py-3 {{ $fy->status === 'open' ? 'bg-success bg-opacity-10' : 'bg-secondary bg-opacity-10' }}">
            <div class="d-flex align-items-center gap-3">
                <i class="fa-solid fa-calendar-check fs-5 {{ $fy->status === 'open' ? 'text-success' : 'text-muted' }}"></i>
                <div>
                    <h5 class="mb-0 fw-bold">{{ $fy->name }}</h5>
                    <small class="text-muted">{{ \Carbon\Carbon::parse($fy->start_date)->format('M d, Y') }} – {{ \Carbon\Carbon::parse($fy->end_date)->format('M d, Y') }}</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($fy->status === 'open')
                    <span class="badge bg-success"><i class="fa-solid fa-lock-open me-1"></i>Open</span>
                @else
                    <span class="badge bg-secondary"><i class="fa-solid fa-lock me-1"></i>Closed</span>
                @endif

                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.edit'))
                <form action="{{ route('erp.fiscal-years.update', $fy->id) }}" method="POST" class="d-inline">
                    @csrf @method('PUT')
                    <input type="hidden" name="status" value="{{ $fy->status === 'open' ? 'closed' : 'open' }}">
                    <button type="submit" class="btn btn-sm {{ $fy->status === 'open' ? 'btn-outline-danger' : 'btn-outline-success' }}"
                        onclick="return confirm('{{ $fy->status === 'open' ? 'Close this fiscal year?' : 'Re-open this fiscal year?' }}')">
                        <i class="fa-solid {{ $fy->status === 'open' ? 'fa-lock' : 'fa-lock-open' }} me-1"></i>
                        {{ $fy->status === 'open' ? 'Close Year' : 'Re-open Year' }}
                    </button>
                </form>
                @endif

                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.delete'))
                <form action="{{ route('erp.fiscal-years.destroy', $fy->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this fiscal year and all its periods?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </form>
                @endif
            </div>
        </div>
        <div class="card-body p-0">
            @if($fy->periods->isEmpty())
                <div class="text-center py-4 text-muted"><i class="fa-solid fa-calendar-xmark me-2"></i>No periods generated.</div>
            @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Period</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.edit'))
                            <th class="text-center">Toggle</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fy->periods as $period)
                        <tr>
                            <td class="fw-medium">{{ $period->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($period->start_date)->format('M d, Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($period->end_date)->format('M d, Y') }}</td>
                            <td>
                                @if($period->status === 'open')
                                    <span class="badge bg-success bg-opacity-10 text-success"><i class="fa-solid fa-lock-open me-1"></i>Open</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-lock me-1"></i>Closed</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.edit'))
                            <td class="text-center">
                                <form action="{{ route('erp.fiscal-years.toggle-period', [$fy->id, $period->id]) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $period->status === 'open' ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                        onclick="return confirm('Toggle period status?')">
                                        <i class="fa-solid {{ $period->status === 'open' ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                    </button>
                                </form>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @empty
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-calendar-plus fs-3 d-block mb-2"></i>
            No fiscal years defined yet. Create your first fiscal year to begin posting transactions.
        </div>
    </div>
    @endforelse
</div>

{{-- Add Fiscal Year Modal --}}
<div class="modal fade" id="addFiscalYearModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fa-solid fa-calendar-plus me-2"></i>New Fiscal Year</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('erp.fiscal-years.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info border-0 bg-info bg-opacity-10 small">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Monthly accounting periods will be automatically generated upon creation.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fiscal Year Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. FY 2026">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Create Fiscal Year
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
