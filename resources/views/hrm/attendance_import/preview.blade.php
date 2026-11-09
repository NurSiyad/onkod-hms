@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance.import.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Cancel &amp; Re-upload
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-check text-danger me-2"></i> Step 2: Import Preview &amp; Conflict Review</h2>
            <p class="text-muted small mb-0 mt-1">
                File: <strong>{{ $filename }}</strong> | Device: <strong>{{ $device->device_name }}</strong> ({{ $device->device_identifier }}) |
                Scope: <strong>{{ $start_date }}</strong> to <strong>{{ $end_date }}</strong>
            </p>
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="row g-2 mb-4 text-center">
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-primary border-3">
                <h5 class="text-primary fw-bold mb-1">{{ $total_rows }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Source Rows</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">{{ $matched_punches }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Matched Punches</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-info border-3">
                <h5 class="text-info fw-bold mb-1">{{ $daily_records_count }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Daily Records Formed</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">{{ $unmapped_punches }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Unmapped / Inactive</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-secondary border-3">
                <h5 class="text-secondary fw-bold mb-1">{{ $duplicate_punches }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Duplicate Punches</p>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-dark border-3">
                <h5 class="text-dark fw-bold mb-1">{{ $out_of_range_punches }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Out of Date Range</p>
            </div>
        </div>
        @if($conflict_records > 0)
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">{{ $conflict_records }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Manual Conflicts</p>
            </div>
        </div>
        @endif
    </div>

    {{-- Conflict Warning Banner if present --}}
    @if($conflict_records > 0)
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Manual Attendance Decisions Detected</h6>
        <p class="small mb-0">
            One or more employees were previously marked as <strong>Manual Absent</strong> or have an approved <strong>Leave / Holiday</strong> on these dates.
            Review the conflict decisions below before committing to prevent unintended overwrites.
        </p>
    </div>
    @endif

    <form action="{{ route('attendance.import.confirm') }}" method="POST">
        @csrf
        <input type="hidden" name="attendance_device_id" value="{{ $device_id }}">
        <input type="hidden" name="temp_path" value="{{ $temp_path }}">
        <input type="hidden" name="start_date" value="{{ $start_date }}">
        <input type="hidden" name="end_date" value="{{ $end_date }}">

        {{-- Section A: Daily Attendance Records to Commit --}}
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-calendar-check text-success me-2"></i> Proposed Daily Attendance Records ({{ count($daily_records) }})
                </h5>
                @if(auth()->user()->canShowAction('attendance_import.create'))
                <button type="submit" class="btn btn-success shadow-sm">
                    <i class="fa-solid fa-circle-check me-1"></i> Confirm &amp; Commit to Attendance
                </button>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Staff Member</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Clock In</th>
                                <th>Clock Out</th>
                                <th>Punches</th>
                                <th>Proposed Status</th>
                                <th>Existing State / Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daily_records as $rec)
                            @php
                                $rowKey = $rec['staff_id'] . '_' . $rec['attendance_date'];
                            @endphp
                            <tr class="{{ $rec['has_conflict'] ? 'table-warning' : '' }}">
                                <td class="ps-4 fw-semibold">{{ $rec['staff_name'] }}</td>
                                <td class="text-muted small">{{ $rec['department'] }}</td>
                                <td class="fw-semibold">{{ \Carbon\Carbon::parse($rec['attendance_date'])->format('M d, Y') }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ \Carbon\Carbon::parse($rec['clock_in'])->format('h:i A') }}</span>
                                </td>
                                <td>
                                    @if($rec['clock_out'])
                                        <span class="badge bg-light text-dark border">{{ \Carbon\Carbon::parse($rec['clock_out'])->format('h:i A') }}</span>
                                    @else
                                        <span class="text-muted small">Single Punch (—)</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary">{{ $rec['punch_count'] }}</span></td>
                                <td>
                                    <span class="badge bg-info text-dark text-capitalize">{{ str_replace('_', ' ', $rec['proposed_status']) }}</span>
                                    @if($rec['hours_worked'])
                                        <span class="small text-muted ms-1">({{ $rec['hours_worked'] }} hrs)</span>
                                    @endif
                                </td>
                                <td>
                                    @if($rec['conflict_type'] === 'manual_absent')
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge bg-danger small">Manual Absent Present</span>
                                            <select name="decisions[{{ $rowKey }}]" class="form-select form-select-sm border-danger">
                                                <option value="import">Use Machine Attendance (Overwrite)</option>
                                                <option value="keep_manual" selected>Keep Manual Absent (Do Not Overwrite)</option>
                                            </select>
                                        </div>
                                    @elseif($rec['conflict_type'] === 'protected_status')
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge bg-secondary small">On {{ ucfirst($rec['existing_status']) }} (Protected)</span>
                                            <span class="small text-muted">Clock times will be attached while preserving {{ ucfirst($rec['existing_status']) }} status.</span>
                                            <input type="hidden" name="decisions[{{ $rowKey }}]" value="import">
                                        </div>
                                    @elseif($rec['existing_status'])
                                        <span class="badge bg-light text-dark border small">Existing {{ ucfirst($rec['existing_status']) }} (Will Update Times)</span>
                                        <input type="hidden" name="decisions[{{ $rowKey }}]" value="import">
                                    @else
                                        <span class="text-success small fw-semibold"><i class="fa-solid fa-plus me-1"></i> New Record</span>
                                        <input type="hidden" name="decisions[{{ $rowKey }}]" value="import">
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-calendar-xmark fa-2x mb-2 d-block text-secondary opacity-50"></i>
                                    No daily attendance records could be formed from the mapped punches in this date range.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if(count($daily_records) > 0 && auth()->user()->canShowAction('attendance_import.create'))
            <div class="card-footer bg-white border-top py-3 text-end">
                <button type="submit" class="btn btn-success shadow-sm px-4">
                    <i class="fa-solid fa-circle-check me-1"></i> Confirm &amp; Commit to Attendance
                </button>
            </div>
            @endif
        </div>
    </form>

    {{-- Section B: Raw Punches Audit Sample --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-list-check text-secondary me-2"></i> Raw Punch Inspection Sample (Showing first {{ count($preview_punches) }} rows)
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th class="ps-3">External User PIN</th>
                            <th>Timestamp</th>
                            <th>Resolved Staff</th>
                            <th>Department</th>
                            <th class="pe-3">Inspection Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($preview_punches as $p)
                        <tr>
                            <td class="ps-3"><code>{{ $p['external_user_id'] }}</code></td>
                            <td>{{ $p['punch_time'] }}</td>
                            <td>{{ $p['staff_name'] ?? '—' }}</td>
                            <td class="text-muted">{{ $p['department'] ?? '—' }}</td>
                            <td class="pe-3">
                                @if($p['status'] === 'matched')
                                    <span class="badge bg-success">Matched</span>
                                @elseif($p['status'] === 'duplicate_event')
                                    <span class="badge bg-secondary">Duplicate Event</span>
                                @elseif($p['status'] === 'out_of_range')
                                    <span class="badge bg-dark">Out of Range</span>
                                @elseif($p['status'] === 'unmapped_pin')
                                    <span class="badge bg-warning text-dark">Unmapped PIN</span>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $p['status'] }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
