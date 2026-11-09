@extends('layouts.app')

@section('title', 'Pharmacy Returns')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-rotate-left text-warning me-2"></i>Pharmacy Customer Returns
            </h2>
            <small class="text-muted">Manage patient medication returns, condition verification, refunds, and inventory restorations</small>
        </div>
        @if(auth()->user()->canShowAction('pharmacy_sales.return'))
        <a href="{{ route('pharmacy_returns.create') }}" class="btn btn-warning shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Pharmacy Return
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3">
                        <i class="fa-solid fa-rotate-left fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Total Returns</h6>
                        <h4 class="fw-bold mb-0">{{ $stats['total_returns'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                        <i class="fa-solid fa-check-double fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Completed</h6>
                        <h4 class="fw-bold mb-0">{{ $stats['completed_returns'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                        <i class="fa-solid fa-boxes-stacked fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Total Value Returned</h6>
                        <h4 class="fw-bold mb-0">${{ number_format($stats['total_value'], 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger me-3">
                        <i class="fa-solid fa-hand-holding-dollar fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Total Cash/Bank Refunded</h6>
                        <h4 class="fw-bold mb-0">${{ number_format($stats['total_refunded'], 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('pharmacy_returns.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Return #, Sale Invoice #, Patient name..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="completed" {{ request('status') === 'completed' || !request()->has('status') ? 'selected' : '' }}>Completed</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('pharmacy_returns.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Returns Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Return #</th>
                            <th>Date</th>
                            <th>Original Sale</th>
                            <th>Patient</th>
                            <th>Gross Value</th>
                            <th>Net Total</th>
                            <th>Refunded</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $return)
                        <tr>
                            <td class="ps-3 fw-bold text-primary">
                                <a href="{{ route('pharmacy_returns.show', $return) }}" class="text-decoration-none">
                                    {{ $return->return_number }}
                                </a>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($return->return_date)->format('M d, Y') }}</td>
                            <td>
                                @if($return->sale)
                                <a href="{{ route('pharmacy_sales.show', $return->sale) }}" class="badge bg-light text-dark border text-decoration-none">
                                    <i class="fa-solid fa-receipt me-1"></i> {{ $return->sale->invoice_number }}
                                </a>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($return->patient)
                                    <span class="fw-semibold">{{ $return->patient->first_name }} {{ $return->patient->last_name }}</span>
                                @else
                                    <span class="text-muted">Walk-in / Anonymous</span>
                                @endif
                            </td>
                            <td>${{ number_format($return->subtotal, 2) }}</td>
                            <td class="fw-bold">${{ number_format($return->total_amount, 2) }}</td>
                            <td>
                                @if($return->refund_amount > 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        ${{ number_format($return->refund_amount, 2) }} ({{ strtoupper($return->refund_type) }})
                                    </span>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>
                                @if($return->status === 'completed')
                                    <span class="badge bg-success">Completed</span>
                                @elseif($return->status === 'pending')
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @else
                                    <span class="badge bg-secondary">{{ ucfirst($return->status) }}</span>
                                @endif
                            </td>
                            <td><small class="text-muted">{{ $return->creator?->name ?? 'System' }}</small></td>
                            <td class="text-end pe-3">
                                @if(auth()->user()->canShowAction('pharmacy_sales.view'))
                                <a href="{{ route('pharmacy_returns.show', $return) }}" class="btn btn-sm btn-light border text-primary" title="View Details">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @endif
                                @if(auth()->user()->canShowAction('pharmacy_sales.print'))
                                <a href="{{ route('pharmacy_returns.print', $return) }}" class="btn btn-sm btn-light border text-dark" title="Print Return Slip">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-rotate-left fa-2x mb-3 text-secondary d-block"></i>
                                No pharmacy returns found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($returns->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $returns->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
