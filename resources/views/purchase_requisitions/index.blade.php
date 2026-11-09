@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-circle-question text-danger me-2"></i>Purchase Requisitions</h2>
        @if(auth()->user()->canShowAction('purchase_requisitions.create'))
        <a href="{{ route('purchase-requisitions.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Requisition
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Status Filter -->
    <div class="mb-3">
        <div class="btn-group" role="group">
            <a href="{{ route('purchase-requisitions.index') }}" class="btn btn-sm {{ $status === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('purchase-requisitions.index', ['status'=>'draft']) }}" class="btn btn-sm {{ $status === 'draft' ? 'btn-secondary' : 'btn-outline-secondary' }}">Draft</a>
            <a href="{{ route('purchase-requisitions.index', ['status'=>'submitted']) }}" class="btn btn-sm {{ $status === 'submitted' ? 'btn-warning' : 'btn-outline-secondary' }}">Submitted</a>
            <a href="{{ route('purchase-requisitions.index', ['status'=>'approved']) }}" class="btn btn-sm {{ $status === 'approved' ? 'btn-success' : 'btn-outline-secondary' }}">Approved</a>
            <a href="{{ route('purchase-requisitions.index', ['status'=>'rejected']) }}" class="btn btn-sm {{ $status === 'rejected' ? 'btn-danger' : 'btn-outline-secondary' }}">Rejected</a>
            <a href="{{ route('purchase-requisitions.index', ['status'=>'converted']) }}" class="btn btn-sm {{ $status === 'converted' ? 'btn-primary' : 'btn-outline-secondary' }}">Converted</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>PR Number</th>
                            <th>Department</th>
                            <th>Requested By</th>
                            <th>Request Date</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Required By</th>
                            @if(auth()->user()->canShowAnyAction('purchase_requisitions.edit', 'purchase_requisitions.delete', 'purchase_requisitions.approve'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requisitions as $pr)
                        <tr>
                            <td><span class="fw-bold text-primary">{{ $pr->pr_number }}</span></td>
                            <td>{{ $pr->department->name ?? '—' }}</td>
                            <td>{{ $pr->requester->name ?? '—' }}</td>
                            <td>{{ $pr->request_date->format('d M Y') }}</td>
                            <td>
                                @php
                                    $pColors = ['urgent'=>'danger','high'=>'warning','normal'=>'primary','low'=>'secondary'];
                                    $pc = $pColors[$pr->priority] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $pc }} bg-opacity-10 text-{{ $pc }} border border-{{ $pc }} border-opacity-25 text-capitalize">
                                    {{ $pr->priority }}
                                </span>
                            </td>
                            <td>{!! $pr->status_badge !!}</td>
                            <td>{{ $pr->required_by ? $pr->required_by->format('d M Y') : '—' }}</td>
                            @if(auth()->user()->canShowAnyAction('purchase_requisitions.edit', 'purchase_requisitions.delete', 'purchase_requisitions.approve'))
                            <td class="text-center">
                                <a href="{{ route('purchase-requisitions.show', $pr->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('purchase_requisitions.edit', 'purchase_requisitions.delete', 'purchase_requisitions.approve') ? 8 : 7 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-file-circle-question fs-3 d-block mb-2"></i>
                                No requisitions found.
                                <a href="{{ route('purchase-requisitions.create') }}">Create the first one</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($requisitions->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $requisitions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
