@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-calendar-minus text-danger me-2"></i> Leave Management</h2>
        <a href="{{ route('leaves.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Apply for Leave
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-hourglass-half fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Requests</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['pending'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Approved Requests</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['approved'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-xmark fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Rejected Requests</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['rejected'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Tabs/Filters -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'all' ? 'active fw-bold text-danger' : 'text-muted' }}" href="{{ route('leaves.index', ['status' => 'all']) }}">All Leaves</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'pending' ? 'active fw-bold text-danger' : 'text-muted' }}" href="{{ route('leaves.index', ['status' => 'pending']) }}">Pending</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'approved' ? 'active fw-bold text-danger' : 'text-muted' }}" href="{{ route('leaves.index', ['status' => 'approved']) }}">Approved</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'rejected' ? 'active fw-bold text-danger' : 'text-muted' }}" href="{{ route('leaves.index', ['status' => 'rejected']) }}">Rejected</a>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Leave Type</th>
                            <th>Duration</th>
                            <th>Days</th>
                            <th>Status</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('leaves.approve', 'leaves.create'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaves as $leave)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $leave->staff->first_name }} {{ $leave->staff->last_name }}</div>
                                <div class="text-muted small">{{ $leave->staff->department->name ?? 'N/A' }}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $leave->leaveType->name }}</span></td>
                            <td>
                                <div class="small fw-semibold">{{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} - {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}</div>
                            </td>
                            <td><span class="badge bg-secondary">{{ $leave->days_requested }} Days</span></td>
                            <td>
                                @if($leave->status === 'approved')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>
                                @elseif($leave->status === 'rejected')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('leaves.approve', 'leaves.create'))
                            <td class="text-end pe-4">
                                <a href="{{ route('leaves.show', $leave) }}" class="btn btn-sm btn-light border text-primary" title="View Details"><i class="fa-solid fa-eye"></i></a>
                                @if($leave->status === 'pending')
                                <a href="{{ route('leaves.edit', $leave) }}" class="btn btn-sm btn-light border text-warning" title="Edit Leave"><i class="fa-solid fa-pen-to-square"></i></a>
                                @endif
                                @if($leave->status === 'pending' && auth()->user()->canShowAction('leaves.approve'))
                                <form action="{{ route('leaves.approve', $leave) }}" method="POST" class="d-inline approve-form" data-name="{{ $leave->staff->first_name }} {{ $leave->staff->last_name }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border text-success" title="Approve Leave"><i class="fa-solid fa-circle-check"></i></button>
                                </form>
                                <button class="btn btn-sm btn-light border text-danger" data-bs-toggle="modal" data-bs-target="#rejectLeaveModal-{{ $leave->id }}" title="Reject Leave"><i class="fa-solid fa-circle-xmark"></i></button>
                                @endif
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('leaves.approve'))
                                <form action="{{ route('leaves.destroy', $leave) }}" method="POST" class="d-inline delete-leave-form" data-name="{{ $leave->staff->first_name }} {{ $leave->staff->last_name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-muted" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-calendar-xmark fs-1 text-light mb-3 d-block"></i>
                                No leave requests found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Reject Modals (Rendered outside table structure for valid DOM placement) -->
    @foreach($leaves as $leave)
        @if($leave->status === 'pending')
        <div class="modal fade text-start" id="rejectLeaveModal-{{ $leave->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('leaves.reject', $leave) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Reject Leave Request</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Reason for rejection <span class="text-danger">*</span></label>
                                <textarea name="rejection_reason" class="form-control" rows="3" required minlength="5" placeholder="Enter reason..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Reject Request</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        @endif
    @endforeach
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // SweetAlert for approve
    document.querySelectorAll('.approve-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = form.dataset.name;
            Swal.fire({
                title: 'Approve Leave?',
                text: 'Approve the leave request for ' + name + '?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, approve'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // SweetAlert for delete
    document.querySelectorAll('.delete-leave-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = form.dataset.name;
            Swal.fire({
                title: 'Delete Leave Request?',
                text: 'Delete the leave request for ' + name + '? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
});
</script>
@endpush
@endsection

