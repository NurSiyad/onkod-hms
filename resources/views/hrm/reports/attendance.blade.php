@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 text-dark">
        <h2 class="fw-bold mb-0"><i class="fa-solid fa-file-invoice text-danger me-2"></i> HR Attendance Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('hrm.reports.attendance') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="staff_id" class="form-label fw-semibold text-muted small">Staff Member</label>
                    <select name="staff_id" id="staff_id" class="form-select select2">
                        <option value="">All Staff</option>
                        @foreach($staffList as $s)
                            <option value="{{ $s->id }}" {{ $staffId == $s->id ? 'selected' : '' }}>
                                {{ $s->first_name }} {{ $s->last_name }}
                            </option>
                        @endforeach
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
    <div class="row g-2 mb-4 text-center">
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">{{ $summary['present'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Days Present</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">{{ $summary['absent'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Days Absent</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">{{ $summary['late'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Days Late</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-info border-3">
                <h5 class="text-info fw-bold mb-1">{{ $summary['half_day'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Half Days</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-secondary border-3">
                <h5 class="text-secondary fw-bold mb-1">{{ $summary['leave'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Leave Days</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-3" style="border-color:#6f42c1 !important;">
                <h5 class="fw-bold mb-1" style="color:#6f42c1;">{{ $summary['overtime'] ?? 0 }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Overtime</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-dark border-3">
                <h5 class="text-dark fw-bold mb-1">{{ $summary['holiday'] ?? 0 }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Holiday</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-3" style="border-color:#fd7e14 !important;">
                <h5 class="fw-bold mb-1" style="color:#fd7e14;">{{ $summary['early_departure'] ?? 0 }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Early Dept</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-3" style="border-color:#dc3545 !important;">
                <h5 class="text-danger fw-bold mb-1">{{ $summary['sick'] ?? 0 }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Sick</p>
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
                            <th class="ps-4">Date</th>
                            <th>Staff Name</th>
                            <th>Designation</th>
                            <th>Clock In</th>
                            <th>Clock Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="pe-4">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                        <tr>
                            <td class="ps-4 fw-semibold text-primary">{{ \Carbon\Carbon::parse($rec->attendance_date)->format('d M Y') }}</td>
                            <td>{{ $rec->staff->first_name }} {{ $rec->staff->last_name }}</td>
                            <td>{{ $rec->staff->designation }}</td>
                            <td>{{ $rec->clock_in ? \Carbon\Carbon::parse($rec->clock_in)->format('h:i A') : '--' }}</td>
                            <td>{{ $rec->clock_out ? \Carbon\Carbon::parse($rec->clock_out)->format('h:i A') : '--' }}</td>
                            <td>
                                @if($rec->hours_worked)
                                    <span class="badge bg-light text-dark border">{{ number_format($rec->hours_worked, 1) }} hrs</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if($rec->status === 'present')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Present</span>
                                @elseif($rec->status === 'late')
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Late</span>
                                @elseif($rec->status === 'half_day')
                                    <span class="badge bg-info text-dark">Half Day</span>
                                @elseif($rec->status === 'leave')
                                    <span class="badge bg-secondary">On Leave</span>
                                @elseif($rec->status === 'holiday')
                                    <span class="badge bg-dark"><i class="fa-solid fa-star me-1"></i>Holiday</span>
                                @elseif($rec->status === 'overtime')
                                    <span class="badge" style="background-color:#6f42c1;"><i class="fa-solid fa-bolt me-1"></i>Overtime</span>
                                @elseif($rec->status === 'early_departure')
                                    <span class="badge" style="background-color:#fd7e14;"><i class="fa-solid fa-arrow-left me-1"></i>Early Departure</span>
                                @elseif($rec->status === 'sick')
                                    <span class="badge" style="background-color:#dc3545;"><i class="fa-solid fa-kit-medical me-1"></i>Sick</span>
                                @else
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Absent</span>
                                @endif
                            </td>
                            <td class="pe-4 text-muted small">{{ $rec->notes ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No attendance logs found for this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
