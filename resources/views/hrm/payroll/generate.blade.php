@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('payroll.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Payroll
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-plus text-danger me-2"></i> Generate Monthly Payroll</h2>
        </div>
    </div>

    <!-- Month/Year Selector -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('payroll.generate') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="month" class="form-label fw-semibold text-muted small">Select Payroll Month</label>
                    <select name="month" id="month" class="form-select">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="year" class="form-label fw-semibold text-muted small">Select Payroll Year</label>
                    <select name="year" id="year" class="form-select">
                        @for($y = date('Y') + 2; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-refresh me-1"></i> Load Staff</button>
                </div>
            </form>
        </div>
    </div>

    <form action="{{ route('payroll.store') }}" method="POST">
        @csrf
        <input type="hidden" name="month" value="{{ $month }}">
        <input type="hidden" name="year" value="{{ $year }}">

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0">Payroll Run: <span class="text-danger">{{ date('F Y', mktime(0,0,0,$month, 1, $year)) }}</span></h5>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="max-width:260px;width:100%;">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="payrollStaffSearch" class="form-control border-start-0"
                               placeholder="Search employee in payroll…"
                               autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="payrollSearchClear" title="Clear search">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Process Payroll</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width: 1450px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                                <th style="min-width: 180px;">Staff &amp; Basic Salary</th>
                                <th style="min-width: 90px;">Allowances ($)</th>
                                <th style="min-width: 180px;">
                                    Overtime (Hrs × Rate)
                                    <span class="badge bg-info text-dark ms-1" style="font-size:0.6rem;" title="Auto-calculated from attendance">Auto</span>
                                    <div class="d-flex gap-1 mt-1 flex-wrap">
                                        <button type="button" class="btn btn-success btn-sm py-0 px-1" style="font-size:0.65rem;" id="bulkOtInclude" title="Set all employees to Include Overtime">
                                            <i class="fa-solid fa-check me-1"></i>Include All
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1" style="font-size:0.65rem;" id="bulkOtWaive" title="Waive overtime for all employees">
                                            <i class="fa-solid fa-ban me-1"></i>Waive All
                                        </button>
                                    </div>
                                </th>
                                <th style="min-width: 120px;">
                                    Late Ded. ($)
                                    <span class="badge bg-warning text-dark ms-1" style="font-size:0.6rem;" title="Auto-calculated from attendance">Auto</span>
                                    <div class="d-flex gap-1 mt-1 flex-wrap">
                                        <button type="button" class="btn btn-danger btn-sm py-0 px-1" style="font-size:0.65rem;" id="bulkLateApply" title="Apply late deduction for all employees">
                                            <i class="fa-solid fa-check me-1"></i>Apply All
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1" style="font-size:0.65rem;" id="bulkLateWaive" title="Waive late deduction for all employees">
                                            <i class="fa-solid fa-ban me-1"></i>Waive All
                                        </button>
                                    </div>
                                </th>
                                <th style="min-width: 90px;">Tax ($)</th>
                                <th style="min-width: 90px;">NSSF ($)</th>
                                <th style="min-width: 90px;">NHIF ($)</th>
                                <th style="min-width: 90px;">Advance Rec ($)</th>
                                <th style="min-width: 90px;">Other Ded ($)</th>
                                <th class="pe-4" style="min-width: 120px;">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($staffList as $staff)
                            @php
                                $basic       = (float)($staff->basic_salary ?? 0);
                                $advRecovery = (float)($advances[$staff->id] ?? 0);
                                $calc            = $autoCalc[$staff->id] ?? ['overtime_hours' => 0, 'overtime_rate' => 0, 'late_deduction' => 0, 'deductible_late_minutes' => 0, 'hourly_rate' => 0];
                                $otHours         = $calc['overtime_hours'];
                                $otRate          = $calc['overtime_rate'];
                                $lateDed         = $calc['late_deduction'];
                                $lateMinDisplay  = $calc['deductible_late_minutes'];

                                // Total advance for this staff (for tooltip)
                                $totalAdv    = \App\Models\SalaryAdvance::where('staff_id', $staff->id)
                                                ->where('status','approved')
                                                ->whereRaw('recovered_amount < amount')
                                                ->first();
                                $totalAdvRemaining = $totalAdv ? max(0, (float)$totalAdv->amount - (float)$totalAdv->recovered_amount) : 0;
                            @endphp
                            <tr data-staff-id="{{ $staff->id }}" class="payroll-staff-row">
                                <td class="ps-4">
                                    <input type="checkbox" name="payroll[{{ $staff->id }}][include]" value="1" class="staff-checkbox" checked>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">{{ $staff->first_name }} {{ $staff->last_name }}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">{{ $staff->designation }}</div>
                                    <div class="fw-bold text-primary" style="font-size:0.78rem;">${{ number_format($basic, 2) }}/mo</div>
                                    @if($staff->shift)
                                        <div class="text-muted" style="font-size:0.68rem;" title="Assigned shift">
                                            <i class="fa-solid fa-clock me-1"></i>{{ $staff->shift->name }}
                                        </div>
                                    @endif
                                    <input type="hidden" name="payroll[{{ $staff->id }}][basic_salary]" value="{{ $basic }}">
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][allowances]" class="form-control form-control-sm" value="0" min="0" step="0.01" style="width: 90px;">
                                </td>
                                <td>
                                    {{-- Hidden: real hours value submitted to controller for calculation --}}
                                    <input type="hidden" name="payroll[{{ $staff->id }}][overtime_hours]" id="ot_hours_{{ $staff->id }}" value="{{ $otHours }}" data-calc-hours="{{ $otHours }}">
                                    <div class="d-flex gap-1 align-items-center">
                                        <input type="number"
                                               class="form-control form-control-sm {{ $otHours > 0 ? 'border-info' : '' }}"
                                               id="ot_calc_display_{{ $staff->id }}"
                                               value="{{ number_format($otHours * $otRate, 2) }}" min="0" step="0.01" style="width: 65px;"
                                               title="Overtime payment amount (hours × rate)"
                                               readonly>
                                        <span class="small text-muted">×</span>
                                        <input type="number" name="payroll[{{ $staff->id }}][overtime_rate]"
                                               class="form-control form-control-sm {{ $otRate > 0 ? 'border-info' : '' }}"
                                               id="ot_rate_{{ $staff->id }}"
                                               value="{{ $otRate }}" min="0" step="0.01" style="width: 75px;"
                                               title="Hourly rate auto-calculated from basic salary">
                                    </div>
                                    @if($otHours > 0)
                                        @php
                                            $otWholeHours = (int) floor($otHours);
                                            $otMins       = (int) round(($otHours - $otWholeHours) * 60);
                                            $otDuration   = '';
                                            if ($otWholeHours > 0 && $otMins > 0) {
                                                $otDuration = $otWholeHours . ' ' . ($otWholeHours === 1 ? 'Hour' : 'Hours') . ' ' . $otMins . ' ' . ($otMins === 1 ? 'Minute' : 'Minutes');
                                            } elseif ($otWholeHours > 0) {
                                                $otDuration = $otWholeHours . ' ' . ($otWholeHours === 1 ? 'Hour' : 'Hours');
                                            } else {
                                                $otDuration = $otMins . ' ' . ($otMins === 1 ? 'Minute' : 'Minutes');
                                            }
                                        @endphp
                                        <div class="text-info" style="font-size:0.67rem; margin-top:2px;">
                                            <i class="fa-solid fa-clock me-1"></i>{{ $otDuration }}
                                        </div>
                                    @endif
                                    {{-- Per-Employee Overtime Apply / Waive Controls --}}
                                    <div class="d-flex gap-2 mt-1">
                                        <div class="form-check form-check-inline me-1 mb-0" style="font-size: 0.72rem;">
                                            <input class="form-check-input ot-control" type="radio"
                                                   name="ot_ctrl_{{ $staff->id }}"
                                                   id="ot_inc_{{ $staff->id }}"
                                                   value="include"
                                                   data-staff="{{ $staff->id }}"
                                                   checked>
                                            <label class="form-check-label text-success fw-semibold" for="ot_inc_{{ $staff->id }}">Include</label>
                                        </div>
                                        <div class="form-check form-check-inline mb-0" style="font-size: 0.72rem;">
                                            <input class="form-check-input ot-control" type="radio"
                                                   name="ot_ctrl_{{ $staff->id }}"
                                                   id="ot_waive_{{ $staff->id }}"
                                                   value="waive"
                                                   data-staff="{{ $staff->id }}">
                                            <label class="form-check-label text-muted" for="ot_waive_{{ $staff->id }}">Waive</label>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][late_deduction]"
                                           id="late_ded_{{ $staff->id }}"
                                           class="form-control form-control-sm {{ $lateDed > 0 ? 'border-warning text-danger' : '' }}"
                                           value="{{ $lateDed }}" min="0" step="0.01" style="width: 90px;"
                                           data-calc-late="{{ $lateDed }}"
                                           title="Auto-calculated late arrival deduction (after grace period)">
                                    @if($lateDed > 0)
                                        <div class="text-warning" style="font-size:0.67rem; margin-top:2px;">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Late: {{ number_format($lateMinDisplay, 0) }} min
                                        </div>
                                    @endif
                                    {{-- Per-Employee Late Deduction Apply / Waive Controls --}}
                                    <div class="d-flex gap-2 mt-1">
                                        <div class="form-check form-check-inline me-1 mb-0" style="font-size: 0.72rem;">
                                            <input class="form-check-input late-control" type="radio"
                                                   name="late_ctrl_{{ $staff->id }}"
                                                   id="late_apply_{{ $staff->id }}"
                                                   value="apply"
                                                   data-staff="{{ $staff->id }}"
                                                   checked>
                                            <label class="form-check-label text-danger fw-semibold" for="late_apply_{{ $staff->id }}">Apply</label>
                                        </div>
                                        <div class="form-check form-check-inline mb-0" style="font-size: 0.72rem;">
                                            <input class="form-check-input late-control" type="radio"
                                                   name="late_ctrl_{{ $staff->id }}"
                                                   id="late_waive_{{ $staff->id }}"
                                                   value="waive"
                                                   data-staff="{{ $staff->id }}">
                                            <label class="form-check-label text-muted" for="late_waive_{{ $staff->id }}">Waive</label>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][tax_deduction]" class="form-control form-control-sm" value="0.00" min="0" step="0.01" style="width: 90px;">
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][nssf_deduction]" class="form-control form-control-sm" value="0.00" min="0" step="0.01" style="width: 90px;">
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][nhif_deduction]" class="form-control form-control-sm" value="0.00" min="0" step="0.01" style="width: 90px;">
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][advance_deduction]"
                                           class="form-control form-control-sm {{ $advRecovery > 0 ? 'text-danger fw-bold' : '' }}"
                                           value="{{ $advRecovery }}" min="0" max="{{ $totalAdvRemaining }}" step="0.01" style="width: 90px;"
                                           title="Monthly installment. Total remaining: ${{ number_format($totalAdvRemaining, 2) }}">
                                    @if($advRecovery > 0)
                                        <div class="text-muted" style="font-size:0.67rem; margin-top:2px;">
                                            of ${{ number_format($totalAdvRemaining, 2) }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <input type="number" name="payroll[{{ $staff->id }}][other_deductions]" class="form-control form-control-sm" value="0" min="0" step="0.01" style="width: 90px;">
                                </td>
                                <td class="pe-4">
                                    <input type="text" name="payroll[{{ $staff->id }}][notes]" class="form-control form-control-sm" placeholder="Optional" style="min-width:110px;">
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">No active staff members found to process.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center py-3">
                <div class="text-muted small">
                    <i class="fa-solid fa-info-circle text-info me-1"></i>
                    <strong>Auto</strong> columns are pre-filled from attendance records for {{ date('F Y', mktime(0,0,0,$month,1,$year)) }}. You may adjust before processing.
                </div>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Process Payroll</button>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Select all checkbox handler
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.staff-checkbox');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
            });
        }

        // ── Overtime Per-Employee Include / Waive Controls ────────────────────
        document.querySelectorAll('.ot-control').forEach(function(radio) {
            radio.addEventListener('change', function() {
                var staffId = this.dataset.staff;
                var otHoursInput = document.getElementById('ot_hours_' + staffId);
                var otDisplay    = document.getElementById('ot_calc_display_' + staffId);
                var otRateInput  = document.getElementById('ot_rate_' + staffId);

                if (!otHoursInput) return;

                if (this.value === 'waive') {
                    otHoursInput.value = 0;
                    if (otDisplay) {
                        otDisplay.style.textDecoration = 'line-through';
                        otDisplay.style.opacity = '0.5';
                    }
                } else {
                    otHoursInput.value = otHoursInput.dataset.calcHours || 0;
                    if (otDisplay) {
                        otDisplay.style.textDecoration = 'none';
                        otDisplay.style.opacity = '1';
                    }
                }
            });
        });

        // ── Late Deduction Per-Employee Apply / Waive Controls ────────────────
        document.querySelectorAll('.late-control').forEach(function(radio) {
            radio.addEventListener('change', function() {
                var staffId   = this.dataset.staff;
                var lateInput = document.getElementById('late_ded_' + staffId);

                if (!lateInput) return;

                if (this.value === 'waive') {
                    lateInput.value = 0.00;
                    lateInput.style.textDecoration = 'line-through';
                    lateInput.style.opacity = '0.5';
                } else {
                    lateInput.value = lateInput.dataset.calcLate || 0.00;
                    lateInput.style.textDecoration = 'none';
                    lateInput.style.opacity = '1';
                }
            });
        });

        // ── Payroll Staff Table Row Search ────────────────────────────────────
        var payrollSearchInput = document.getElementById('payrollStaffSearch');
        var payrollSearchClear = document.getElementById('payrollSearchClear');
        var payrollNoResultRow = null;

        function filterPayrollRows() {
            var term = (payrollSearchInput ? payrollSearchInput.value : '').toLowerCase().trim();
            var rows = document.querySelectorAll('tbody .payroll-staff-row');
            var visibleCount = 0;

            rows.forEach(function(row) {
                var text = row.innerText.toLowerCase();
                var match = !term || text.indexOf(term) !== -1;
                row.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            if (payrollNoResultRow) payrollNoResultRow.remove();
            if (visibleCount === 0 && term) {
                var tbody = document.querySelector('tbody');
                payrollNoResultRow = document.createElement('tr');
                payrollNoResultRow.id = 'payroll-no-results';
                payrollNoResultRow.innerHTML = '<td colspan="11" class="text-center py-4 text-muted"><i class="fa-solid fa-magnifying-glass me-2"></i>No employees in payroll run match "<strong>' + payrollSearchInput.value + '</strong>".</td>';
                tbody.appendChild(payrollNoResultRow);
            }
        }

        if (payrollSearchInput) {
            payrollSearchInput.addEventListener('input', filterPayrollRows);
        }
        if (payrollSearchClear) {
            payrollSearchClear.addEventListener('click', function() {
                if (payrollSearchInput) { payrollSearchInput.value = ''; }
                filterPayrollRows();
                if (payrollSearchInput) payrollSearchInput.focus();
            });
        }

        // ── Bulk Overtime Controls ────────────────────────────────────────
        // These trigger the existing per-employee radio buttons so the existing
        // Include/Waive logic (which zeroes or restores ot_hours_X) runs normally.
        var bulkOtInclude = document.getElementById('bulkOtInclude');
        var bulkOtWaive   = document.getElementById('bulkOtWaive');

        if (bulkOtInclude) {
            bulkOtInclude.addEventListener('click', function() {
                document.querySelectorAll('.ot-control[value="include"]').forEach(function(radio) {
                    if (!radio.checked) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        }
        if (bulkOtWaive) {
            bulkOtWaive.addEventListener('click', function() {
                document.querySelectorAll('.ot-control[value="waive"]').forEach(function(radio) {
                    if (!radio.checked) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        }

        // ── Bulk Late Deduction Controls ──────────────────────────────────
        var bulkLateApply = document.getElementById('bulkLateApply');
        var bulkLateWaive = document.getElementById('bulkLateWaive');

        if (bulkLateApply) {
            bulkLateApply.addEventListener('click', function() {
                document.querySelectorAll('.late-control[value="apply"]').forEach(function(radio) {
                    if (!radio.checked) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        }
        if (bulkLateWaive) {
            bulkLateWaive.addEventListener('click', function() {
                document.querySelectorAll('.late-control[value="waive"]').forEach(function(radio) {
                    if (!radio.checked) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        }
    });
</script>
@endsection
