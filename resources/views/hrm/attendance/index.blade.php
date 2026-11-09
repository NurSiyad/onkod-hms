@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-clipboard-user text-danger me-2"></i> Attendance Log</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('attendance.daily') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-calendar-day me-1"></i> Daily Attendance Sheet
            </a>
            <a href="{{ route('attendance.monthly') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-calendar-days me-1"></i> Monthly Grid View
            </a>
            @if(auth()->user()->canShowMenu('attendance_import'))
            <a href="{{ route('attendance.import.index') }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-file-import me-1"></i> Import Device Data
            </a>
            @endif
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('attendance.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="staff_id" class="form-label fw-semibold text-muted small">Filter by Staff Member</label>
                    <select name="staff_id" id="staff_id" class="form-select select2">
                        <option value="">All Staff Members</option>
                        @foreach($staffList as $s)
                            <option value="{{ $s->id }}" {{ $staffId == $s->id ? 'selected' : '' }}>
                                {{ $s->first_name }} {{ $s->last_name }} ({{ $s->designation }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="month" class="form-label fw-semibold text-muted small">Month</label>
                    <select name="month" id="month" class="form-select">
                        @foreach($months as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="year" class="form-label fw-semibold text-muted small">Year</label>
                    <select name="year" id="year" class="form-select">
                        @for($y = date('y') + 2000; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row g-2 mb-4 text-center">
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">{{ $summary['present'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Present</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">{{ $summary['absent'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Absent</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">{{ $summary['late'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Late</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-info border-3">
                <h5 class="text-info fw-bold mb-1">{{ $summary['half_day'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Half Day</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-secondary border-3">
                <h5 class="text-secondary fw-bold mb-1">{{ $summary['leave'] }}</h5>
                <p class="text-muted mb-0 small fw-semibold">On Leave</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-3" style="border-color:#6f42c1 !important;">
                <h5 class="fw-bold mb-1" style="color:#6f42c1;">{{ $summary['overtime'] }}</h5>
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
                <h5 class="fw-bold mb-1" style="color:#fd7e14;">{{ $summary['early_departure'] }}</h5>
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

    <!-- Attendance Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Staff Member</th>
                            <th>Designation</th>
                            <th>Clock In</th>
                            <th>Clock Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="pe-4">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                        <tr>
                            <td class="ps-4 fw-semibold text-primary">{{ \Carbon\Carbon::parse($record->attendance_date)->format('d M Y') }}</td>
                            <td>{{ $record->staff->first_name }} {{ $record->staff->last_name }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $record->staff->designation }}</span></td>
                            <td>{{ $record->clock_in ? \Carbon\Carbon::parse($record->clock_in)->format('h:i A') : '--:--' }}</td>
                            <td>{{ $record->clock_out ? \Carbon\Carbon::parse($record->clock_out)->format('h:i A') : '--:--' }}</td>
                            <td>
                                @if($record->hours_worked)
                                    <span class="badge bg-light text-dark border">{{ number_format($record->hours_worked, 1) }} hrs</span>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if($record->status === 'present')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Present</span>
                                @elseif($record->status === 'late')
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Late</span>
                                @elseif($record->status === 'half_day')
                                    <span class="badge bg-info text-dark">Half Day</span>
                                @elseif($record->status === 'leave')
                                    <span class="badge bg-secondary">On Leave</span>
                                @elseif($record->status === 'holiday')
                                    <span class="badge bg-dark"><i class="fa-solid fa-star me-1"></i>Holiday</span>
                                @elseif($record->status === 'overtime')
                                    <span class="badge" style="background-color:#6f42c1;"><i class="fa-solid fa-bolt me-1"></i>Overtime</span>
                                @elseif($record->status === 'early_departure')
                                    <span class="badge" style="background-color:#fd7e14;"><i class="fa-solid fa-arrow-left me-1"></i>Early Departure</span>
                                @elseif($record->status === 'sick')
                                    <span class="badge" style="background-color:#dc3545;"><i class="fa-solid fa-kit-medical me-1"></i>Sick</span>
                                @else
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Absent</span>
                                @endif
                            </td>
                            <td class="pe-4 text-muted small">{{ $record->notes ?? 'No notes' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No attendance records found for the selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
