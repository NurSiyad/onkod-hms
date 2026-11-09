@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice text-danger me-2"></i> HR Leaves Summary Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('hrm.reports.leave') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="status" class="form-label fw-semibold text-muted small">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="from" class="form-label fw-semibold text-muted small">From Date</label>
                    <input type="date" name="from" id="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label for="to" class="form-label fw-semibold text-muted small">To Date</label>
                    <input type="date" name="to" id="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">{{ $leaves->where('status', 'pending')->count() }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Pending Requests</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">{{ $leaves->where('status', 'approved')->count() }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Approved Leaves</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-secondary border-3">
                <h5 class="text-secondary fw-bold mb-1">{{ $leaves->sum('days_requested') }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Days Requested</p>
            </div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Leave Type</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="pe-4">Approved By</th>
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
                            <td>{{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}</td>
                            <td><span class="badge bg-secondary">{{ $leave->days_requested }} Days</span></td>
                            <td class="text-muted small" style="max-width: 250px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">{{ $leave->reason }}</td>
                            <td>
                                @if($leave->status === 'approved')
                                    <span class="badge bg-success">Approved</span>
                                @elseif($leave->status === 'rejected')
                                    <span class="badge bg-danger">Rejected</span>
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </td>
                            <td class="pe-4 small text-muted">
                                {{ $leave->approver->name ?? '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No leave requests found for this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
