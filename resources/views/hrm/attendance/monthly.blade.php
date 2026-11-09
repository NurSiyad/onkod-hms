@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Logs
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-days text-danger me-2"></i> Monthly Attendance Grid</h2>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('attendance.monthly') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="staff_id" class="form-label fw-semibold text-muted small">Filter by Staff Member</label>
                    <select name="staff_id" id="staff_id" class="form-select select2">
                        <option value="">All Staff Members</option>
                        @foreach($staffAll as $s)
                            <option value="{{ $s->id }}" {{ ($staffId ?? '') == $s->id ? 'selected' : '' }}>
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
                        @for($y = date('Y') + 2; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-check me-1"></i> Load Grid</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Color Legend -->
    <div class="d-flex flex-wrap gap-3 mb-3 justify-content-center bg-white p-3 rounded-3 shadow-sm">
        <div class="d-flex align-items-center gap-1"><span class="badge bg-success rounded-circle" style="width:12px;height:12px;display:inline-block;">&nbsp;</span> <span class="small text-muted">Present (P)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-warning text-dark rounded-circle" style="width:12px;height:12px;display:inline-block;">&nbsp;</span> <span class="small text-muted">Late (L)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-info rounded-circle" style="width:12px;height:12px;display:inline-block;">&nbsp;</span> <span class="small text-muted">Half Day (HD)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-secondary rounded-circle" style="width:12px;height:12px;display:inline-block;">&nbsp;</span> <span class="small text-muted">Leave (LV)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-dark rounded-circle" style="width:12px;height:12px;display:inline-block;">&nbsp;</span> <span class="small text-muted">Holiday (H)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge rounded-circle" style="width:12px;height:12px;display:inline-block;background-color:#6f42c1;">&nbsp;</span> <span class="small text-muted">Overtime (OT)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge rounded-circle" style="width:12px;height:12px;display:inline-block;background-color:#fd7e14;">&nbsp;</span> <span class="small text-muted">Early Departure (ED)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-danger rounded-circle" style="width:12px;height:12px;display:inline-block;"></span> <span class="small text-muted">Absent (A)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge rounded-circle" style="width:12px;height:12px;display:inline-block;background-color:#c0392b;"></span> <span class="small text-muted">Sick (SK)</span></div>
        <div class="d-flex align-items-center gap-1"><span class="badge bg-light border text-dark rounded-circle" style="width:12px;height:12px;display:inline-block;"></span> <span class="small text-muted">Not Marked (-)</span></div>
    </div>

    <!-- Attendance Grid Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 text-center" style="font-size:0.8rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start ps-3 align-middle" style="min-width: 180px;">Staff Member</th>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                <th class="p-1 align-middle" style="width: 30px;">{{ $d }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffList as $staff)
                        <tr>
                            <td class="text-start ps-3 fw-semibold text-dark">
                                {{ $staff->first_name }} {{ $staff->last_name }}
                                <div class="text-muted small" style="font-size:0.7rem;">{{ $staff->designation }}</div>
                            </td>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $dayStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                    $att = $staff->attendances->first(fn($a) => $a->attendance_date->format('Y-m-d') === $dayStr);
                                @endphp
                                <td class="p-1">
                                    @if($att)
                                        @if(strtolower($att->status) === 'present')
                                            <span class="badge bg-success p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Present: {{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('h:i A') : 'N/A' }}">P</span>
                                        @elseif(strtolower($att->status) === 'late')
                                            <span class="badge bg-warning text-dark p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Late: {{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('h:i A') : 'N/A' }}">L</span>
                                        @elseif(strtolower($att->status) === 'half_day')
                                            <span class="badge bg-info text-dark p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Half Day">HD</span>
                                        @elseif(strtolower($att->status) === 'leave')
                                            <span class="badge bg-secondary p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Leave">LV</span>
                                        @elseif(strtolower($att->status) === 'holiday')
                                            <span class="badge bg-dark p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Holiday">H</span>
                                        @elseif(strtolower($att->status) === 'overtime')
                                            <span class="badge p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px; background-color:#6f42c1;" title="Overtime: {{ $att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('h:i A') : 'N/A' }}">OT</span>
                                        @elseif(strtolower($att->status) === 'early_departure')
                                            <span class="badge p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px; background-color:#fd7e14;" title="Early Departure: {{ $att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('h:i A') : 'N/A' }}">ED</span>
                                        @elseif(strtolower($att->status) === 'absent')
                                            <span class="badge bg-danger p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px;" title="Absent">A</span>
                                        @elseif(strtolower($att->status) === 'sick')
                                            <span class="badge p-1 rounded-circle" style="width: 22px; height: 22px; line-height: 14px; background-color:#c0392b; color:#fff;" title="Sick">SK</span>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            @endfor
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 1 }}" class="text-center py-4 text-muted">No active staff members found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
