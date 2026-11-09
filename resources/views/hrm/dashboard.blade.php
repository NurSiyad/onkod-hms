@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-chart-line text-danger me-2"></i> HR Management Dashboard</h2>
            <p class="text-muted mb-0">Overview of staff attendance, leaves, payroll, and advance requests — <span class="text-danger fw-semibold">{{ now()->format('l, F j, Y') }}</span>.</p>
        </div>
    </div>

    <!-- Stats Cards Row -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-primary border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Total Active Staff</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($stats['total_staff']) }}</h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-users fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('staff.index') }}" class="text-primary small fw-bold text-decoration-none">
                            <i class="fa-solid fa-eye me-1"></i> View Staff Members
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Attendance Today</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($stats['present_today']) }} <span class="fs-6 text-muted fw-normal">Present</span></h3>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-clipboard-user fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3 text-muted small">
                        <span class="text-danger fw-bold"><i class="fa-solid fa-user-xmark me-1"></i>{{ $stats['absent_today'] }} Absent</span> | 
                        <span class="text-warning fw-bold"><i class="fa-solid fa-user-clock me-1"></i>{{ $stats['late_today'] }} Late</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">On Leave Today</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($stats['active_leaves']) }} <span class="fs-6 text-muted fw-normal">Staff</span></h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-calendar-minus fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('leaves.index') }}" class="text-warning small fw-bold text-decoration-none">
                            <i class="fa-solid fa-hourglass-half me-1"></i> {{ $stats['pending_leaves'] }} Leave Requests Pending
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-danger border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Monthly Net Payroll</p>
                            <h3 class="fw-bold mb-0 text-dark">${{ number_format($stats['monthly_payroll'], 2) }}</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-money-check-dollar fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('advances.index') }}" class="text-danger small fw-bold text-decoration-none">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $stats['pending_advances'] }} Pending Advances
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-4">
        <!-- Recent Leave Requests -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-minus text-warning me-2"></i> Recent Leave Requests</h5>
                    <a href="{{ route('leaves.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Staff</th>
                                    <th>Dates</th>
                                    <th>Days</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentLeaves as $leave)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $leave->staff->first_name }} {{ $leave->staff->last_name }}</div>
                                        <div class="text-muted small">{{ $leave->staff->department->name ?? 'N/A' }}</div>
                                    </td>
                                    <td>
                                        <div class="small">{{ \Carbon\Carbon::parse($leave->start_date)->format('M d') }} - {{ \Carbon\Carbon::parse($leave->end_date)->format('M d, Y') }}</div>
                                    </td>
                                    <td><span class="badge bg-secondary">{{ $leave->days_requested }} Days</span></td>
                                    <td>
                                        @if($leave->status === 'approved')
                                            <span class="badge bg-success">Approved</span>
                                        @elseif($leave->status === 'rejected')
                                            <span class="badge bg-danger">Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('leaves.show', $leave) }}" class="btn btn-sm btn-light border text-primary" title="View details"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No recent leave requests.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Salary Advances -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hand-holding-dollar text-danger me-2"></i> Recent Salary Advances</h5>
                    <a href="{{ route('advances.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Staff</th>
                                    <th>Requested Amount</th>
                                    <th>Months</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentAdvances as $advance)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $advance->staff->first_name }} {{ $advance->staff->last_name }}</div>
                                        <div class="text-muted small">{{ $advance->staff->department->name ?? 'N/A' }}</div>
                                    </td>
                                    <td class="fw-semibold text-danger">${{ number_format($advance->amount, 2) }}</td>
                                    <td>{{ $advance->repayment_months }} Mon</td>
                                    <td>
                                        @if($advance->status === 'approved')
                                            <span class="badge bg-success">Approved</span>
                                        @elseif($advance->status === 'rejected')
                                            <span class="badge bg-danger">Rejected</span>
                                        @elseif($advance->status === 'recovered')
                                            <span class="badge bg-info text-dark">Recovered</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        @if($advance->status === 'pending')
                                        <form action="{{ route('advances.approve', $advance) }}" method="POST" class="d-inline approve-advance-form">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectAdvanceModal-{{ $advance->id }}" title="Reject"><i class="fa-solid fa-xmark"></i></button>
                                        @else
                                        <span class="text-muted small">Processed</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No recent advance requests.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Modals (Rendered outside table structure for valid DOM placement) -->
    @foreach($recentAdvances as $advance)
        @if($advance->status === 'pending')
        <div class="modal fade text-start" id="rejectAdvanceModal-{{ $advance->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('advances.reject', $advance) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Reject Salary Advance</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Reason for rejection (optional)</label>
                                <textarea name="notes" class="form-control" rows="3"></textarea>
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
@endsection

