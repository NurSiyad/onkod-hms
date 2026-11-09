@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Request Details: {{ $request->request_number }}</h2>
            {!! $request->status_badge !!}
        </div>
        <div class="d-flex gap-2">
            @if($request->status === 'submitted' && auth()->user()->canShowAction('inventory_requests.approve'))
            <form method="POST" action="{{ route('inv.requests.approve', $request) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Approve this stock request?')">
                    <i class="fa-solid fa-check me-1"></i> Approve
                </button>
            </form>
            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                <i class="fa-solid fa-xmark me-1"></i> Reject
            </button>
            @endif

            @if($request->status === 'approved' && auth()->user()->canShowAction('inventory_requests.approve'))
            <form method="POST" action="{{ route('inv.requests.issue', $request) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Issue stock levels now?')">
                    <i class="fa-solid fa-boxes-packing me-1"></i> Issue Stock
                </button>
            </form>
            @endif

            <a href="{{ route('inv.requests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Request Info --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Target Department</h6>
                    <p class="fw-semibold mb-0">{{ $request->department->name ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Source Warehouse</h6>
                    <p class="fw-semibold mb-0">{{ $request->warehouse->name ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Requested By</h6>
                    <p class="fw-semibold mb-0">{{ $request->requester->name }}</p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted small mb-1">Date Created</h6>
                    <p class="fw-semibold mb-0">{{ $request->created_at->format('d M Y H:i') }}</p>
                </div>
                @if($request->notes)
                <div class="col-12 border-top pt-2">
                    <h6 class="text-muted small mb-1">Requester Notes</h6>
                    <p class="small text-muted mb-0">{{ $request->notes }}</p>
                </div>
                @endif
                @if($request->status === 'rejected')
                <div class="col-12 border-top pt-2 text-danger">
                    <h6 class="small mb-1 fw-bold">Rejection Reason</h6>
                    <p class="small mb-0">{{ $request->rejection_reason }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Line Items --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-bottom">
            <h6 class="fw-bold mb-0">Requisition Items List</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Unit</th>
                        <th class="text-end">Requested Qty</th>
                        <th class="text-end">Issued Qty</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Valuation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($request->items as $item)
                    <tr>
                        <td class="small text-muted font-monospace">{{ $item->item->item_code }}</td>
                        <td class="small fw-semibold">{{ $item->item->name }}</td>
                        <td class="small text-muted">{{ $item->item->unit->name ?? '-' }}</td>
                        <td class="text-end fw-semibold text-dark">{{ number_format($item->requested_quantity, 2) }}</td>
                        <td class="text-end text-success fw-bold">{{ $item->issued_quantity !== null ? number_format($item->issued_quantity, 2) : '—' }}</td>
                        <td class="text-end small">{{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-end small fw-semibold text-muted">{{ number_format($item->requested_quantity * $item->unit_cost, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('inv.requests.reject', $request) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Reject Requisition</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason for Rejection *</label>
                        <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Explain why this request is rejected..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
