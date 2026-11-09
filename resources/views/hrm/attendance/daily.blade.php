@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Logs
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-day text-danger me-2"></i> Daily Attendance Sheet</h2>
            <p class="text-muted small mb-0 mt-1">
                <i class="fa-solid fa-magic me-1 text-info"></i>
                Status is determined <strong>automatically</strong> based on clock-in/out vs. each staff member's configured working schedule.
                You may override to <strong>Leave</strong>, <strong>Holiday</strong>, <strong>Absent</strong>, or <strong>Sick</strong>.
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('attendance.daily') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="date" class="form-label fw-semibold text-muted small">Select Date</label>
                    <input type="date" name="date" id="date" class="form-control" value="{{ $date }}" max="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-check me-1"></i> Load Sheet</button>
                </div>
            </form>
        </div>
    </div>

    <form action="{{ route('attendance.markBulk') }}" method="POST">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0">
                    Staff Attendance for <span class="text-danger">{{ \Carbon\Carbon::parse($date)->format('F d, Y') }}</span>
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="max-width:260px;width:100%;">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="dailyAttendanceSearch" class="form-control border-start-0"
                               placeholder="Search staff name or department…"
                               autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="dailySearchClear" title="Clear search">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-1"></i> Save Attendance</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Staff Member</th>
                                <th>Department &amp; Designation</th>
                                <th>
                                    Status
                                    <span class="badge bg-info text-dark ms-1" style="font-size:0.65rem;" title="Auto-determined based on clock-in/out">Auto</span>
                                </th>
                                <th>Clock In</th>
                                <th>Clock Out</th>
                                <th>Override</th>
                                <th class="pe-4">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($staffList as $staff)
                            @php
                                $att = $staff->attendances->first();
                                $savedStatus  = $att ? $att->status : null;
                                $currentIn    = $att ? ($att->clock_in  ? \Carbon\Carbon::parse($att->clock_in)->format('H:i')  : $staff->schedule_clock_in)  : $staff->schedule_clock_in;
                                $currentOut   = $att ? ($att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('H:i') : $staff->schedule_clock_out) : $staff->schedule_clock_out;
                                $currentNotes = $att ? $att->notes : '';

                                $statusLabels = [
                                    'present'         => ['label'=>'Present',        'class'=>'success'],
                                    'late'            => ['label'=>'Late',            'class'=>'warning text-dark'],
                                    'half_day'        => ['label'=>'Half Day',        'class'=>'info text-dark'],
                                    'overtime'        => ['label'=>'Overtime',        'style'=>'background-color:#6f42c1; color:#fff;'],
                                    'early_departure' => ['label'=>'Early Departure', 'style'=>'background-color:#fd7e14; color:#fff;'],
                                    'absent'          => ['label'=>'Absent',          'class'=>'danger'],
                                    'leave'           => ['label'=>'On Leave',        'class'=>'secondary'],
                                    'holiday'         => ['label'=>'Holiday',         'class'=>'dark'],
                                    'sick'            => ['label'=>'Sick',            'style'=>'background-color:#dc3545; color:#fff;'],
                                ];
                                $statusInfo = $statusLabels[$savedStatus] ?? null;
                            @endphp
                            <tr data-staff-id="{{ $staff->id }}"
                                data-sched-in="{{ $staff->schedule_clock_in }}"
                                data-sched-out="{{ $staff->schedule_clock_out }}"
                                data-grace="{{ $staff->late_grace_period ?? 15 }}">
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $staff->first_name }} {{ $staff->last_name }}</div>
                                    <div class="mt-1">
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;" title="Configured Working Schedule">
                                            <i class="fa-regular fa-clock me-1 text-danger"></i>Sched: {{ $staff->formatted_working_schedule }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-muted">{{ $staff->department->name ?? 'N/A' }}</div>
                                    <div class="small text-muted" style="font-size: 0.78rem;">{{ $staff->designation }}</div>
                                </td>
                                <td>
                                    <div class="auto-status-badge" id="status-badge-{{ $staff->id }}">
                                        @if($statusInfo)
                                            @if(isset($statusInfo['style']))
                                                <span class="badge" style="{{ $statusInfo['style'] }}">{{ $statusInfo['label'] }}</span>
                                            @else
                                                <span class="badge bg-{{ $statusInfo['class'] }}">{{ $statusInfo['label'] }}</span>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary">—</span>
                                        @endif
                                    </div>
                                    <input type="hidden" name="attendance[{{ $staff->id }}]" id="auto-status-{{ $staff->id }}"
                                           value="{{ $savedStatus ?? '' }}">
                                </td>
                                <td>
                                    <input type="time" name="clock_in[{{ $staff->id }}]"
                                           class="form-control form-control-sm"
                                           id="clock-in-{{ $staff->id }}"
                                           value="{{ $currentIn }}"
                                           style="max-width: 110px;"
                                           data-staff="{{ $staff->id }}">
                                </td>
                                <td>
                                    <input type="time" name="clock_out[{{ $staff->id }}]"
                                           class="form-control form-control-sm"
                                           id="clock-out-{{ $staff->id }}"
                                           value="{{ $currentOut }}"
                                           style="max-width: 110px;"
                                           data-staff="{{ $staff->id }}">
                                </td>
                                <td>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input override-radio" type="radio"
                                                   name="override[{{ $staff->id }}]"
                                                   id="ov_auto_{{ $staff->id }}"
                                                   value=""
                                                   {{ !in_array($savedStatus, ['leave','holiday','absent', 'sick']) ? 'checked' : '' }}>
                                            <label class="form-check-label small text-muted" for="ov_auto_{{ $staff->id }}">Auto</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input override-radio" type="radio"
                                                   name="override[{{ $staff->id }}]"
                                                   id="ov_absent_{{ $staff->id }}"
                                                   value="absent"
                                                   {{ $savedStatus === 'absent' ? 'checked' : '' }}>
                                            <label class="form-check-label small text-danger fw-semibold" for="ov_absent_{{ $staff->id }}">Absent</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input override-radio" type="radio"
                                                   name="override[{{ $staff->id }}]"
                                                   id="ov_leave_{{ $staff->id }}"
                                                   value="leave"
                                                   {{ $savedStatus === 'leave' ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="ov_leave_{{ $staff->id }}">Leave</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input override-radio" type="radio"
                                                   name="override[{{ $staff->id }}]"
                                                   id="ov_holiday_{{ $staff->id }}"
                                                   value="holiday"
                                                   {{ $savedStatus === 'holiday' ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="ov_holiday_{{ $staff->id }}">Holiday</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input override-radio" type="radio"
                                                   name="override[{{ $staff->id }}]"
                                                   id="ov_sick_{{ $staff->id }}"
                                                   value="sick"
                                                   {{ $savedStatus === 'sick' ? 'checked' : '' }}>
                                            <label class="form-check-label small text-danger fw-semibold" for="ov_sick_{{ $staff->id }}"><i class="fa-solid fa-kit-medical me-1"></i>Sick</label>
                                        </div>
                                    </div>
                                </td>
                                <td class="pe-4">
                                    <input type="text" name="notes[{{ $staff->id }}]" class="form-control form-control-sm" value="{{ $currentNotes }}" placeholder="Optional notes">
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No active staff members found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 d-flex justify-content-end py-3">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-1"></i> Save Attendance</button>
            </div>
        </div>
    </form>
</div>

<script>
/**
 * Auto-determine attendance status from clock-in / clock-out fields.
 * Thresholds match server-side determineStatus() in AttendanceController.
 */
function computeStatus(staffId, clockIn, clockOut) {
    var row      = document.querySelector('[data-staff-id="' + staffId + '"]');
    var schedIn  = row.dataset.schedIn;
    var schedOut = row.dataset.schedOut;
    var grace    = parseInt(row.dataset.grace || '15', 10);

    function toMins(t) {
        if (!t) return null;
        var parts = t.split(':');
        return parseInt(parts[0]) * 60 + parseInt(parts[1]);
    }

    var cin  = toMins(clockIn);
    var cout = toMins(clockOut);
    var sin  = toMins(schedIn);
    var sout = toMins(schedOut);
    var scheduledMins = Math.max(30, ((sout - sin) + 1440) % 1440);

    if (cin === null) return { status: 'absent',  label: 'Absent',  cls: 'danger' };

    // Employee is late ONLY if clock-in exceeds scheduled clock-in + grace period
    var isLate = cin > (sin + grace);

    if (cout === null) {
        return isLate
            ? { status: 'late',    label: 'Late',    cls: 'warning' }
            : { status: 'present', label: 'Present', cls: 'success' };
    }

    var workedMins = ((cout - cin) + 1440) % 1440;
    var halfDay    = scheduledMins * 0.50;

    if (workedMins < halfDay) {
        return { status: 'half_day', label: 'Half Day', cls: 'info' };
    }

    if (cout > sout) {
        return { status: 'overtime', label: 'Overtime', style: 'background-color:#6f42c1; color:#fff;' };
    }

    if (cout < sout) {
        return { status: 'early_departure', label: 'Early Departure', style: 'background-color:#fd7e14; color:#fff;' };
    }

    return isLate
        ? { status: 'late',    label: 'Late',    cls: 'warning text-dark' }
        : { status: 'present', label: 'Present', cls: 'success' };
}

function refreshStatus(staffId) {
    var cinField   = document.getElementById('clock-in-'    + staffId);
    var coutField  = document.getElementById('clock-out-'   + staffId);
    var hidden     = document.getElementById('auto-status-' + staffId);
    var badge      = document.getElementById('status-badge-' + staffId);

    var overrideEl = document.querySelector('input[name="override[' + staffId + ']"]:checked');
    var override   = overrideEl ? overrideEl.value : '';

    if (override === 'leave' || override === 'holiday' || override === 'absent' || override === 'sick') {
        hidden.value = override;
        var labels = {
            leave:   { label: 'On Leave', cls: 'secondary', style: null },
            holiday: { label: 'Holiday',  cls: 'dark',      style: null },
            absent:  { label: 'Absent',   cls: 'danger',    style: null },
            sick:    { label: 'Sick',     cls: null,        style: 'background-color:#dc3545; color:#fff;' }
        };
        var l = labels[override];
        if (l.style) {
            badge.innerHTML = '<span class="badge" style="' + l.style + '">' + l.label + '</span>';
        } else {
            badge.innerHTML = '<span class="badge bg-' + l.cls + '">' + l.label + '</span>';
        }
        return;
    }

    var result      = computeStatus(staffId, cinField ? cinField.value : '', coutField ? coutField.value : '');
    hidden.value    = result.status;
    if (result.style) {
        badge.innerHTML = '<span class="badge" style="' + result.style + '">' + result.label + '</span>';
    } else {
        badge.innerHTML = '<span class="badge bg-' + result.cls + '">' + result.label + '</span>';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-staff-id]').forEach(function(row) {
        var staffId = row.dataset.staffId;

        // Compute status on page load
        refreshStatus(staffId);

        // Re-compute on time changes
        var cinField  = document.getElementById('clock-in-'  + staffId);
        var coutField = document.getElementById('clock-out-' + staffId);
        if (cinField)  cinField.addEventListener('change',  function() { refreshStatus(staffId); });
        if (coutField) coutField.addEventListener('change', function() { refreshStatus(staffId); });

        // Override radio changes
        document.querySelectorAll('input[name="override[' + staffId + ']"]').forEach(function(radio) {
            radio.addEventListener('change', function() { refreshStatus(staffId); });
        });
    });

    // ── Daily Attendance Row Search ─────────────────────────────────────────
    var dailySearchInput = document.getElementById('dailyAttendanceSearch');
    var dailySearchClear = document.getElementById('dailySearchClear');
    var noResultRow      = null; // placeholder row shown when nothing matches

    function filterDailyRows() {
        var term = (dailySearchInput ? dailySearchInput.value : '').toLowerCase().trim();
        var rows = document.querySelectorAll('tbody [data-staff-id]');
        var visibleCount = 0;

        rows.forEach(function(row) {
            // Search in all text content of the row (name, dept, designation)
            var text = row.innerText.toLowerCase();
            var match = !term || text.indexOf(term) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });

        // Show "no results" placeholder
        if (noResultRow) noResultRow.remove();
        if (visibleCount === 0 && term) {
            var tbody = document.querySelector('tbody');
            noResultRow = document.createElement('tr');
            noResultRow.id = 'daily-no-results';
            noResultRow.innerHTML = '<td colspan="7" class="text-center py-4 text-muted"><i class="fa-solid fa-magnifying-glass me-2"></i>No staff members match "<strong>' + dailySearchInput.value + '</strong>".</td>';
            tbody.appendChild(noResultRow);
        }
    }

    if (dailySearchInput) {
        dailySearchInput.addEventListener('input', filterDailyRows);
    }
    if (dailySearchClear) {
        dailySearchClear.addEventListener('click', function() {
            if (dailySearchInput) { dailySearchInput.value = ''; }
            filterDailyRows();
            if (dailySearchInput) dailySearchInput.focus();
        });
    }
});
</script>
@endsection
