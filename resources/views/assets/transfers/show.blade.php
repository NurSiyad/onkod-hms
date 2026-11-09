@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.transfers.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Transfer Details: {{ $transfer->asset->asset_number }}
            </h2>
            <p class="text-muted mb-0">Requested on <strong>{{ $transfer->created_at->format('Y-m-d') }}</strong> by {{ optional($transfer->requester)->name }}.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
    @endif

    <div class="row">
        <!-- Main Details Column -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Transfer Workflow</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border text-center">
                                <span class="text-muted small d-block">FROM LOCATION</span>
                                <h5 class="fw-bold mt-1 text-dark mb-0">{{ $transfer->from_label }}</h5>
                                @if($transfer->from_location)
                                    <small class="text-muted">{{ $transfer->from_location }}</small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border border-primary text-center">
                                <span class="text-muted small d-block text-primary">DESTINATION</span>
                                <h5 class="fw-bold mt-1 text-primary mb-0">{{ $transfer->to_label }}</h5>
                                @if($transfer->to_location)
                                    <small class="text-muted">{{ $transfer->to_location }}</small>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Asset Name</label>
                            <span class="fw-bold">{{ $transfer->asset->name }} ({{ $transfer->asset->asset_number }})</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Transfer Date</label>
                            <span class="fw-semibold">{{ $transfer->transfer_date->format('Y-m-d') }}</span>
                        </div>
                        <div class="col-12 border-top pt-3 mt-3">
                            <label class="text-muted small d-block">Reason for Transfer</label>
                            <p class="mb-0 text-dark">{{ $transfer->reason ?? 'No reason provided.' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Approval/Rejection panel -->
            @if($transfer->status === 'pending' && auth()->user()->canShowAction('assets.assign'))
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body text-center py-4">
                    <h5 class="fw-bold mb-2">Authorize Transfer Request</h5>
                    <p class="text-muted mb-4 small">
                        Approving this request will immediately update the asset location snapshot and clear its active assignment records.
                    </p>
                    <form action="{{ route('assets.transfers.approve', $transfer) }}" method="POST" class="d-inline me-2">
                        @csrf
                        <button type="submit" class="btn btn-success px-4" onclick="return confirm('Approve this transfer?');">
                            <i class="fa-solid fa-circle-check me-1"></i> Approve & Transfer
                        </button>
                    </form>
                    <form action="{{ route('assets.transfers.reject', $transfer) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger px-4" onclick="return confirm('Reject this transfer?');">
                            <i class="fa-solid fa-circle-xmark me-1"></i> Reject
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar Info Column -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Status Audit</h5>
                    
                    <div class="mb-3">
                        <label class="text-muted small d-block">Current Status</label>
                        <span class="badge bg-{{ $transfer->status_badge }} fs-6 px-3 py-1 mt-1 text-capitalize">
                            {{ $transfer->status }}
                        </span>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <label class="text-muted small d-block">Requested By</label>
                        <span class="fw-semibold text-dark">{{ optional($transfer->requester)->name }}</span>
                        <small class="d-block text-muted">{{ $transfer->created_at->format('Y-m-d H:i') }}</small>
                    </div>

                    @if($transfer->approved_by)
                    <div class="mb-3 border-top pt-3">
                        <label class="text-muted small d-block">Authorized By</label>
                        <span class="fw-semibold text-dark">{{ optional($transfer->approver)->name }}</span>
                        <small class="d-block text-muted">{{ $transfer->approved_at->format('Y-m-d H:i') }}</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
