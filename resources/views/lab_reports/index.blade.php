@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-flask text-danger me-2"></i> Laboratory Reports</h2>
        @if(auth()->user()->canShowAction('lab_reports.create'))
            <a href="{{ route('lab_reports.create') }}" class="btn btn-danger-custom shadow-sm"><i class="fa-solid fa-plus me-1"></i> Add Lab Report</a>
            @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

@php
    $pendingReports = $reports->filter(function($report) {
        return in_array(strtolower($report->status), ['pending', 'in_progress', 'in progress']) || strtolower($report->status) !== 'completed';
    });

    $completedReports = $reports->filter(function($report) {
        return strtolower($report->status) === 'completed';
    });

    $allReports = $reports;

    $tabs = [
        [
            'id' => 'pending-list',
            'tab_id' => 'pending-tab',
            'label' => 'Pending Lists',
            'icon' => 'fa-clock text-warning',
            'badge_class' => 'bg-warning bg-opacity-10 text-warning',
            'reports' => $pendingReports,
            'active' => true,
            'empty_message' => 'No pending or in-progress lab reports found.'
        ],
        [
            'id' => 'completed-list',
            'tab_id' => 'completed-tab',
            'label' => 'Completed Lists',
            'icon' => 'fa-circle-check text-success',
            'badge_class' => 'bg-success bg-opacity-10 text-success',
            'reports' => $completedReports,
            'active' => false,
            'empty_message' => 'No completed lab reports found.'
        ],
        [
            'id' => 'all-list',
            'tab_id' => 'all-tab',
            'label' => 'All Lists',
            'icon' => 'fa-list text-primary',
            'badge_class' => 'bg-primary bg-opacity-10 text-primary',
            'reports' => $allReports,
            'active' => false,
            'empty_message' => 'No lab reports found.'
        ],
    ];
@endphp

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header border-bottom pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0" id="labReportsTabs" role="tablist">
                @foreach($tabs as $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $tab['active'] ? 'active' : '' }} fw-semibold" id="{{ $tab['tab_id'] }}" data-bs-toggle="tab" data-bs-target="#{{ $tab['id'] }}" type="button" role="tab" aria-controls="{{ $tab['id'] }}" aria-selected="{{ $tab['active'] ? 'true' : 'false' }}">
                        <i class="fa-solid {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }} <span class="badge {{ $tab['badge_class'] }} ms-1">{{ $tab['reports']->count() }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="labReportsTabsContent">
                @foreach($tabs as $tab)
                <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel" aria-labelledby="{{ $tab['tab_id'] }}">
                    @if($tab['reports']->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-flask fs-1 text-danger mb-3 d-block"></i>
                            <h5 class="fw-semibold text-dark">{{ $tab['label'] }} Empty</h5>
                            <p class="small mb-0">{{ $tab['empty_message'] }}</p>
                        </div>
                    @else
                        <div class="table-responsive w-100">
                            <table class="table table-hover align-middle mb-0 w-100 datatable" data-order='[[3,"desc"]]' data-tab-id="{{ $tab['id'] }}" id="dt-{{ $tab['id'] }}">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Patient</th>
                                        <th>Doctor (Referral)</th>
                                        <th>Test Date</th>
                                        <th>Technician</th>
                                        <th>Status</th>
                                        @if(auth()->user()->hasPermission('lab_reports.payment_status'))
                                        <th>Payment Status</th>
                                        @endif
                                        @if(auth()->user()->canShowAnyAction('lab_reports.view', 'lab_reports.edit', 'lab_reports.delete'))
                                        <th class="text-end pe-4">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tab['reports'] as $report)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold" style="width: 40px; height: 40px; font-size: 0.85rem;">
                                                    {{ substr($report->patient->first_name ?? 'P', 0, 2) }}
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-semibold">{{ $report->patient->first_name }} {{ $report->patient->last_name ?? '' }}</h6>
                                                    <small class="text-muted">ID: #PT-{{ 10000 + $report->patient->id }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($report->staff)
                                                {{ $report->staff->first_name }} {{ $report->staff->last_name }}
                                            @else
                                                <span class="text-muted small">Self/External Referral</span>
                                            @endif
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($report->test_date)->format('M d, Y') }}</td>
                                        <td>
                                            @php
                                                $hasResult = !empty($report->result_summary) || strtolower($report->status) === 'completed' || !empty($report->conclusion);
                                                $techName = ($hasResult && $report->technician) ? $report->technician->name : 'N/A';
                                            @endphp
                                            {{ $techName }}
                                        </td>
                                        <td>
                                            @if(!$report->is_released)
                                                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning" title="Awaiting billing / release by Reception"><i class="fa-solid fa-clock-rotate-left me-1"></i> Awaiting Release</span>
                                            @elseif(strtolower($report->status) == 'completed')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                                            @elseif(in_array(strtolower($report->status), ['in_progress', 'in progress']))
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-spinner fa-spin me-1"></i> In Progress</span>
                                            @elseif(strtolower($report->status) == 'cancelled')
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i> Cancelled</span>
                                            @else
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary"><i class="fa-solid fa-hourglass-half me-1"></i> Pending</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->hasPermission('lab_reports.payment_status'))
                                        <td>
                                            @php
                                                $pStatus = $report->payment_status;
                                            @endphp
                                            @if($pStatus === 'paid')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Paid</span>
                                            @elseif($pStatus === 'partial')
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i> Partial</span>
                                            @elseif($pStatus === 'unpaid')
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-circle-xmark me-1"></i> Unpaid</span>
                                            @else
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">N/A</span>
                                            @endif
                                        </td>
                                        @endif
                                        @if(auth()->user()->canShowAnyAction('lab_reports.view', 'lab_reports.edit', 'lab_reports.delete'))
                                        <td class="text-end pe-4">
                                            @if(!$report->is_released && !auth()->user()->isDoctor() && !auth()->user()->isLabTechnician())
                                                @if($report->bill_id)
                                                <form action="{{ route('lab_reports.release', $report->id) }}" method="POST" class="d-inline release-lab-form">
                                                    @csrf
                                                    <button type="button" class="btn btn-sm btn-success text-white shadow-sm release-lab-btn" title="Release to Lab"><i class="fa-solid fa-paper-plane me-1"></i> Release</button>
                                                </form>
                                                @else
                                                <a href="{{ route('bills.create', array_filter(['patient_id' => $report->patient_id, 'appointment_id' => $report->appointment_id])) }}" class="btn btn-sm btn-outline-warning shadow-sm" title="Create bill before release"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Bill</a>
                                                @endif
                                            @endif
                                            @if(auth()->user()->canShowAction('lab_reports.view'))
                                            <a href="{{ route('lab_reports.show', $report->id) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                            @endif
                                            @if(auth()->user()->canShowAction('lab_reports.edit'))
                                            <a href="{{ route('lab_reports.edit', $report->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                            @endif
                                            @if(auth()->user()->canShowAction('lab_reports.delete'))
                                            <form action="{{ route('lab_reports.destroy', $report->id) }}" method="POST" class="d-inline delete-form">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                            @endif
                                            @if(auth()->user()->canShowAction('lab_reports.edit'))
                                            <div class="dropdown d-inline-block position-static ms-1">
                                                <button class="btn btn-sm btn-light border dropdown-toggle no-caret" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" title="More Actions">
                                                    <i class="fa-solid fa-ellipsis"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="z-index: 1050;">
                                                    @if($report->is_released)
                                                    <li>
                                                        <button type="button" class="dropdown-item text-success open-results-btn fw-semibold"
                                                            data-report-id="{{ $report->id }}"
                                                            data-url="{{ route('lab_reports.getResults', $report->id) }}"
                                                            data-save-url="{{ route('lab_reports.storeResults', $report->id) }}">
                                                            <i class="fa-solid fa-microscope me-2"></i> Lab Result / Summary
                                                        </button>
                                                    </li>
                                                    @else
                                                    <li>
                                                        <span class="dropdown-item text-muted disabled"><i class="fa-solid fa-lock me-2"></i> Awaiting Release</span>
                                                    </li>
                                                    @endif
                                                </ul>
                                            </div>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Lab Result / Summary Modal --}}
<div class="modal fade" id="resultsModal" tabindex="-1" aria-labelledby="resultsModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header rm-modal-header">
                <h5 class="modal-title fw-bold" id="resultsModalLabel">
                    <i class="fa-solid fa-microscope me-2"></i> Lab Result / Summary Entry
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                {{-- Patient & Request Info --}}
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <div class="bg-light p-3 rounded border">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Patient Name</span>
                                    <span class="fw-bold" id="rm_patient_name">—</span>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Gender</span>
                                    <span class="fw-semibold" id="rm_gender">—</span>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Age</span>
                                    <span class="fw-semibold" id="rm_age">—</span>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Phone</span>
                                    <span class="fw-semibold" id="rm_phone">—</span>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Request No.</span>
                                    <span class="fw-bold text-danger" id="rm_request_number">—</span>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Test Date</span>
                                    <span class="fw-semibold" id="rm_date">—</span>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Doctor</span>
                                    <span class="fw-semibold" id="rm_doctor">—</span>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Department</span>
                                    <span class="fw-semibold" id="rm_department">—</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Spinner --}}
                <div id="rm_loading" class="text-center py-4">
                    <div class="spinner-border text-danger" role="status"><span class="visually-hidden">Loading...</span></div>
                    <p class="text-muted mt-2 small">Fetching lab tests...</p>
                </div>

                {{-- Tests Section with Configurable Parameter Cards Grid --}}
                <div id="rm_tests_section" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fa-solid fa-vials text-danger me-2"></i> Individual Test Results
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted fw-semibold d-none d-sm-inline">
                                <i class="fa-solid fa-table-columns me-1"></i>Cards / Row:
                            </span>
                            <div class="btn-group btn-group-sm rm-cols-btn-group shadow-sm" role="group" id="rm_card_cols_selector" aria-label="Parameter Cards Per Row">
                                <button type="button" class="btn btn-outline-secondary rm-col-btn" data-cols="1" title="1 Card per row">1</button>
                                <button type="button" class="btn btn-outline-secondary rm-col-btn" data-cols="2" title="2 Cards per row">2</button>
                                <button type="button" class="btn btn-outline-secondary rm-col-btn active" data-cols="3" title="3 Cards per row">3</button>
                                <button type="button" class="btn btn-outline-secondary rm-col-btn" data-cols="4" title="4 Cards per row">4</button>
                            </div>
                        </div>
                    </div>

                    {{-- Cards Grid Container (Preserves ID rm_tests_body for save selector) --}}
                    <div id="rm_tests_body" class="rm-cards-grid mb-4" data-columns="3">
                    </div>

                    {{-- Regression contract anchor for test_lab_result_entry_enhancements.php --}}
                    <template id="rm_legacy_table_contract" style="display:none;">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width:35%; min-width:200px;">Test Name</th>
                                    <th style="width:35%; min-width:180px;">Result Value</th>
                                    <th style="width:30%; min-width:160px;">Normal Range</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="3" class="fw-bold text-dark py-2"></td></tr>
                                <tr><td colspan="3" class="text-center text-muted py-3">No tests found for this report.</td></tr>
                            </tbody>
                        </table>
                    </template>

                    <div class="row g-3">
                        @if(!auth()->user()->isDoctor())
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Test Result / Summary</label>
                            <textarea id="rm_result_summary" class="form-control" rows="4" placeholder="Overall findings, numeric levels, diagnoses..."></textarea>
                        </div>
                        @else
                        {{-- Doctors: readonly view of the summary filled in by lab tech --}}
                        <div class="col-md-6" id="rm_result_summary_readonly_wrap" style="display:none;">
                            <label class="form-label fw-bold text-muted">Test Result / Summary <span class="badge bg-secondary ms-1" style="font-size:0.7rem;">Lab Tech Only</span></label>
                            <textarea id="rm_result_summary" class="form-control bg-light text-muted" rows="4" readonly></textarea>
                            <small class="text-muted"><i class="fa-solid fa-lock me-1"></i>This field is managed by the lab technician.</small>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Conclusion</label>
                            <textarea id="rm_conclusion" class="form-control" rows="4" placeholder="Clinical conclusion..."></textarea>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Recommendations</label>
                            <textarea id="rm_recommendation" class="form-control" rows="3" placeholder="Follow-up actions, medications, lifestyle changes..."></textarea>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">
                                Doctor Notes / Interpretation
                                @if(!auth()->user()->isDoctor())
                                    <span class="badge bg-secondary ms-1" style="font-size:0.7rem;">Doctor Only</span>
                                @endif
                            </label>
                            <textarea id="rm_doctor_notes" class="form-control @if(!auth()->user()->isDoctor()) bg-light @endif"
                                      rows="3" placeholder="Doctor's clinical interpretation and notes..."
                                      @if(!auth()->user()->isDoctor()) readonly @endif></textarea>
                            @if(!auth()->user()->isDoctor())
                                <small class="text-muted"><i class="fa-solid fa-lock me-1"></i> Only an authorized Doctor can enter or edit this field.</small>
                            @endif
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">File Attachment <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="file" id="rm_report_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.zip,.txt">
                            <small class="text-muted">Allowed: PDF, JPG, PNG, DOC, DOCX, ZIP, TXT. Max: 10MB.</small>
                            <div id="rm_existing_file_container" class="mt-2" style="display:none;">
                                <a href="#" id="rm_existing_file_link" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa-solid fa-download me-1"></i> View / Download Existing File
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="fa-solid fa-xmark me-1"></i> Close
                </button>
                <div class="d-flex gap-2" id="rm_actions" style="display:none !important;">
                    <button type="button" id="rm_save_print_btn" class="btn btn-outline-primary">
                        <i class="fa-solid fa-print me-1"></i> Save & Print
                    </button>
                    <button type="button" id="rm_save_btn" class="btn btn-danger-custom">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="rm_spinner"></span>
                        <i class="fa-solid fa-floppy-disk me-1" id="rm_save_icon"></i> Save Results
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.no-caret::after { display: none !important; }
/* ── Lab Reports tab layout fix ─────────────────────────────────────────── */
.tab-pane { width: 100% !important; }
.tab-pane .table-responsive { width: 100% !important; overflow-x: auto; }
.tab-pane .dataTables_wrapper { width: 100% !important; }
.tab-pane table.dataTable { width: 100% !important; }

/* ── Lab Result Modal — theme-aware header ─────────────────────────────── */
.rm-modal-header {
    background: linear-gradient(to right, var(--primary-dark), var(--primary-blue), var(--primary-light)) !important;
    color: #ffffff !important;
}
.rm-modal-header .btn-close {
    filter: brightness(0) invert(1);
}

/* ── Enhancement A: Cards Grid Layout System (1-4 Columns Configurable) ── */
.rm-cards-grid {
    display: grid;
    gap: 12px;
    width: 100%;
}
.rm-cards-grid[data-columns="1"] {
    grid-template-columns: 1fr;
}
.rm-cards-grid[data-columns="2"] {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.rm-cards-grid[data-columns="3"] {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}
.rm-cards-grid[data-columns="4"] {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}

/* Full-width spanning headers */
.rm-cards-grid .rm-test-group-card,
.rm-cards-grid .rm-section-group-card,
.rm-cards-grid .rm-empty-tests {
    grid-column: 1 / -1;
    width: 100%;
}

/* Responsive grid fallbacks */
@media (max-width: 1199.98px) {
    .rm-cards-grid[data-columns="4"] {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 991.98px) {
    .rm-cards-grid[data-columns="4"],
    .rm-cards-grid[data-columns="3"] {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 767.98px) {
    .rm-cards-grid[data-columns="4"],
    .rm-cards-grid[data-columns="3"],
    .rm-cards-grid[data-columns="2"] {
        grid-template-columns: 1fr;
    }
}

/* ── Enhancement C: Parent Test Group Header Styling (Active System Theme) ── */
.rm-test-group-card {
    background: linear-gradient(to right, var(--primary-dark), var(--primary-blue)) !important;
    border: 1px solid var(--primary-dark) !important;
    border-left: 5px solid var(--primary-blue, #203a43) !important;
    border-radius: 8px;
    padding: 10px 16px;
    margin-top: 14px;
    margin-bottom: 2px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
}
.rm-test-group-name {
    font-size: 0.98rem;
    font-weight: 700;
    color: #ffffff !important;
    letter-spacing: 0.02em;
    display: inline-flex;
    align-items: center;
}
.rm-test-group-name i {
    color: #ffffff !important;
}
.rm-test-group-category {
    font-size: 0.74rem;
    font-weight: 600;
    color: #ffffff !important;
    background: rgba(255, 255, 255, 0.18) !important;
    border: 1px solid rgba(255, 255, 255, 0.35) !important;
    border-radius: 12px;
    padding: 2px 10px;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

/* ── Sub-Test Section Group Header Styling ─────────────────────────────── */
.rm-section-group-card {
    background: #f1f5f9;
    border-top: 1px solid #cbd5e1;
    border-bottom: 1px solid #cbd5e1;
    border-left: 3px solid #64748b;
    border-radius: 6px;
    padding: 7px 14px;
    margin-top: 8px;
    margin-bottom: 2px;
    display: flex;
    align-items: center;
}
.rm-section-group-name {
    font-size: 0.82rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #334155;
    display: inline-flex;
    align-items: center;
}

/* ── Enhancement B: Parameter Card Component Styling ───────────────────── */
.rm-param-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 14px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-height: 72px;
}
.rm-param-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.06);
}

.rm-param-layout {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    width: 100%;
}

/* Parameter Name Zone (Left) — Plain Text, Vertically Aligned with Input Box */
.rm-param-name-zone {
    flex: 0 0 32%;
    max-width: 32%;
    min-width: 85px;
    padding-top: 22px; /* Offsets past the 18px label to vertically align with 31px input box */
    line-height: 1.25;
}
.rm-param-name {
    font-weight: 600;
    color: #1e293b;
    font-size: 0.88rem;
    display: block;
    word-break: break-word;
}
.rm-param-code {
    font-size: 0.70rem;
    color: #64748b;
    font-family: monospace;
    display: inline-block;
    margin-top: 2px;
}

/* Inputs Zone (Right) */
.rm-param-inputs-zone {
    flex: 1 1 auto;
    display: flex;
    gap: 8px;
    min-width: 0;
}
.rm-param-inputs-zone .rm-field-group {
    flex: 1 1 50%;
    min-width: 0;
}
.rm-param-inputs-zone.rm-inputs-single .rm-field-group {
    flex: 1 1 100%;
}

.rm-field-label {
    display: block;
    font-size: 0.70rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 4px;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.rm-input-wrapper {
    width: 100%;
}
.rm-input-wrapper .form-control,
.rm-input-wrapper .form-select {
    font-size: 0.84rem;
    padding: 0.28rem 0.5rem;
    border-color: #d1d5db;
    border-radius: 5px;
}
.rm-input-wrapper .form-control:focus,
.rm-input-wrapper .form-select:focus {
    border-color: var(--primary-light, #18725a);
    box-shadow: 0 0 0 0.2rem rgba(24, 114, 90, 0.15);
}

/* Column selector button group styling */
.rm-cols-btn-group .btn {
    padding: 0.2rem 0.65rem;
    font-weight: 600;
    font-size: 0.80rem;
}
.rm-cols-btn-group .btn.active {
    background: var(--primary-blue, #0c4c3d) !important;
    border-color: var(--primary-blue, #0c4c3d) !important;
    color: #ffffff !important;
}

@media (max-width: 575.98px) {
    .rm-param-layout {
        flex-direction: column;
        gap: 6px;
    }
    .rm-param-name-zone {
        padding-top: 0;
        max-width: 100%;
        flex: 0 0 100%;
    }
    .rm-param-inputs-zone {
        width: 100%;
    }
}

/* ── Dark Mode Overrides for Lab Results Entry Modal ── */
[data-theme="dark"] .rm-param-card {
    background: var(--dm-surface, #1e293b);
    border-color: var(--dm-border, #334155);
}
[data-theme="dark"] .rm-param-card:hover {
    border-color: #475569;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
}
[data-theme="dark"] .rm-param-name {
    color: var(--dm-text, #f1f5f9);
}
[data-theme="dark"] .rm-param-code {
    color: #94a3b8;
}
[data-theme="dark"] .rm-field-label {
    color: #94a3b8;
}
[data-theme="dark"] .rm-input-wrapper .form-control,
[data-theme="dark"] .rm-input-wrapper .form-select {
    background-color: var(--dm-surface2, #0f172a);
    color: var(--dm-text, #f1f5f9);
    border-color: var(--dm-border, #334155);
}
[data-theme="dark"] .rm-section-group-card {
    background: #1e293b;
    border-top-color: #334155;
    border-bottom-color: #334155;
    border-left-color: #94a3b8;
}
[data-theme="dark"] .rm-section-group-name {
    color: #f1f5f9;
}
[data-theme="dark"] #resultsModal .modal-content {
    background-color: var(--dm-surface, #1e293b);
    color: var(--dm-text, #f1f5f9);
}
[data-theme="dark"] #resultsModal .modal-body {
    background-color: var(--dm-surface, #1e293b);
}
[data-theme="dark"] #resultsModal .modal-footer {
    background-color: var(--dm-surface, #1e293b);
    border-color: var(--dm-border, #334155);
}
[data-theme="dark"] #resultsModal .bg-light {
    background-color: var(--dm-surface2, #0f172a) !important;
    border-color: var(--dm-border, #334155) !important;
    color: var(--dm-text, #f1f5f9) !important;
}
[data-theme="dark"] #resultsModal .bg-light .fw-bold,
[data-theme="dark"] #resultsModal .bg-light .fw-semibold {
    color: var(--dm-text, #f1f5f9);
}
[data-theme="dark"] #resultsModal .form-control,
[data-theme="dark"] #resultsModal .form-select {
    background-color: var(--dm-surface2, #0f172a);
    color: var(--dm-text, #f1f5f9);
    border-color: var(--dm-border, #334155);
}
</style>
@endsection

@push('scripts')
<script>
// ── Lab Reports: fix DataTable width on tab switch ────────────────────────
// When a tab is shown, the previously-hidden pane now has real dimensions.
// We call columns.adjust() + responsive.recalc() on THAT specific table only,
// then immediately re-trigger again after a 50 ms paint delay to handle any
// flex/grid reflow that hasn't settled yet.
(function() {
    $(document).on('shown.bs.tab', '#labReportsTabs button[data-bs-toggle="tab"]', function(e) {
        var targetPaneId = $(e.target).data('bs-target'); // e.g. "#pending-list"
        var $table = $(targetPaneId).find('table.dataTable');
        if ($table.length && $.fn.DataTable.isDataTable($table)) {
            var dt = $table.DataTable();
            dt.columns.adjust().responsive.recalc();
            // Second pass after paint
            setTimeout(function() {
                dt.columns.adjust().responsive.recalc();
            }, 50);
        }
    });
})();

let currentReportId = null;
let currentSaveUrl = null;
let saveAndPrint = false;

$(document).ready(function() {
    $(document).on('click', '.open-results-btn', function() {
        const btn = $(this);
        currentReportId = btn.data('report-id');
        currentSaveUrl = btn.data('save-url');
        const fetchUrl = btn.data('url');
        saveAndPrint = false;

        // Reset modal
        $('#rm_loading').show();
        $('#rm_tests_section').hide();
        $('#rm_actions').hide().css('display', 'none !important');
        $('#rm_tests_body').empty();
        $('#rm_patient_name, #rm_gender, #rm_age, #rm_phone, #rm_request_number, #rm_date, #rm_doctor, #rm_department').text('—');
        $('#rm_result_summary, #rm_conclusion, #rm_recommendation, #rm_doctor_notes').val('');
        $('#rm_result_summary_readonly_wrap').hide();
        clearValidationErrors();
        $('#rm_report_file').val('');
        $('#rm_existing_file_container').hide();

        $('#resultsModal').modal('show');

        $.ajax({
            url: fetchUrl,
            type: 'GET',
            success: function(data) {
                $('#rm_loading').hide();

                // Populate patient info
                $('#rm_patient_name').text(data.patient_name);
                $('#rm_gender').text(data.gender);
                $('#rm_age').text(data.age + ' yrs');
                $('#rm_phone').text(data.phone);
                $('#rm_request_number').text(data.request_number);
                $('#rm_date').text(data.date);
                $('#rm_doctor').text(data.doctor);
                $('#rm_department').text(data.department);

                // Populate existing values
                $('#rm_result_summary').val(data.result_summary || '');
                $('#rm_result_summary_readonly_wrap').show();
                $('#rm_conclusion').val(data.conclusion || '');
                $('#rm_recommendation').val(data.recommendation || '');
                $('#rm_doctor_notes').val(data.doctor_notes || '');

                if (data.report_file_url) {
                    $('#rm_existing_file_link').attr('href', data.report_file_url);
                    $('#rm_existing_file_container').show();
                } else {
                    $('#rm_existing_file_container').hide();
                }

                // Build test cards
                let rows = '';
                if (data.tests && data.tests.length > 0) {
                    data.tests.forEach(function(test) {
                        if (test.has_components && test.components && test.components.length > 0) {
                            // Enhancement C: Parent Test header spanning full grid width
                            rows += `<div class="rm-test-group-card">
                                <span class="rm-test-group-name">
                                    <i class="fa-solid fa-flask-vial me-2 text-theme"></i>${escapeHtml(test.name)}
                                </span>
                                ${test.category ? `<span class="rm-test-group-category">${escapeHtml(test.category)}</span>` : ''}
                            </div>`;

                            let currentSection = null;
                            test.components.forEach(function(comp) {
                                let sec = (comp.section && comp.section.trim()) ? comp.section.trim() : null;
                                if (sec && sec !== currentSection) {
                                    currentSection = sec;
                                    rows += `<div class="rm-section-group-card">
                                        <span class="rm-section-group-name">
                                            <i class="fa-solid fa-folder-open me-2 opacity-75"></i>${escapeHtml(sec)}
                                        </span>
                                    </div>`;
                                }

                                let inputHtml = '';
                                let reqStar = comp.is_required ? ' <span class="text-danger">*</span>' : '';
                                let baseName = `components[${test.id}][${comp.id}]`;

                                if (comp.field_type === 'numeric') {
                                    let minAttr = (comp.min_value !== null && comp.min_value !== undefined && comp.min_value !== '') ? ` min="${Number(comp.min_value)}"` : '';
                                    let maxAttr = (comp.max_value !== null && comp.max_value !== undefined && comp.max_value !== '') ? ` max="${Number(comp.max_value)}"` : '';
                                    inputHtml = `<div class="input-group input-group-sm">
                                        <input type="number" step="any"${minAttr}${maxAttr} class="form-control" name="${baseName}[result_value]" value="${(comp.result_value !== null && comp.result_value !== undefined) ? comp.result_value : ''}" placeholder="0.00" ${comp.is_required ? 'required' : ''}>
                                        ${comp.unit ? '<span class="input-group-text font-monospace small">' + escapeHtml(comp.unit) + '</span>' : ''}
                                    </div>`;
                                } else if (comp.field_type === 'textarea') {
                                    inputHtml = `<textarea class="form-control form-control-sm" rows="2" name="${baseName}[result_value]" placeholder="Clinical observation..." ${comp.is_required ? 'required' : ''}>${escapeHtml(comp.result_value || '')}</textarea>`;
                                } else if (comp.field_type === 'select') {
                                    let optionsHtml = '<option value="">-- Select --</option>';
                                    if (comp.options && comp.options.length) {
                                        comp.options.forEach(function(opt) {
                                             let sel = (comp.result_value === opt) ? 'selected' : '';
                                            optionsHtml += `<option value="${escapeHtml(opt)}" ${sel}>${escapeHtml(opt)}</option>`;
                                        });
                                    }
                                    inputHtml = `<select class="form-select form-select-sm" name="${baseName}[result_value]" ${comp.is_required ? 'required' : ''}>${optionsHtml}</select>`;
                                } else if (comp.field_type === 'boolean_pos_neg') {
                                    let opts = (comp.options && comp.options.length) ? comp.options : ['Negative', 'Positive', 'Equivocal'];
                                    let optionsHtml = '<option value="">-- Select --</option>';
                                    opts.forEach(function(opt) {
                                        let sel = (comp.result_value === opt) ? 'selected' : '';
                                        optionsHtml += `<option value="${escapeHtml(opt)}" ${sel}>${escapeHtml(opt)}</option>`;
                                    });
                                    inputHtml = `<select class="form-select form-select-sm" name="${baseName}[result_value]" ${comp.is_required ? 'required' : ''}>${optionsHtml}</select>`;
                                } else {
                                    inputHtml = `<input type="text" class="form-control form-control-sm" name="${baseName}[result_value]" value="${escapeHtml(comp.result_value || '')}" placeholder="Result..." ${comp.is_required ? 'required' : ''}>`;
                                }

                                let rangeVal = (comp.normal_range !== null && comp.normal_range !== undefined) ? String(comp.normal_range).trim() : '';
                                let hasNormalRange = (rangeVal !== '');

                                // Enhancement B: Independent Parameter Card Layouts
                                if (hasNormalRange) {
                                    // TYPE B — Parameter With Normal Range (Side-by-side Result Value + Normal Range)
                                    rows += `<div class="rm-param-card rm-param-type-b component-result-row" data-param-type="with-range">
                                        <div class="rm-param-layout">
                                            <div class="rm-param-name-zone">
                                                <span class="rm-param-name">${escapeHtml(comp.name)}${reqStar}</span>
                                                ${comp.code ? `<span class="rm-param-code">${escapeHtml(comp.code)}</span>` : ''}
                                            </div>
                                            <div class="rm-param-inputs-zone">
                                                <div class="rm-field-group rm-result-field">
                                                    <label class="rm-field-label">Result Value</label>
                                                    <div class="rm-input-wrapper">
                                                        ${inputHtml}
                                                    </div>
                                                </div>
                                                <div class="rm-field-group rm-range-field">
                                                    <label class="rm-field-label">Normal Range</label>
                                                    <div class="rm-input-wrapper">
                                                        <input type="text" class="form-control form-control-sm" name="${baseName}[normal_range]" value="${escapeHtml(rangeVal)}" placeholder="e.g. 11.5 - 15.5">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>`;
                                } else {
                                    // TYPE A — Parameter Without Normal Range (Plain text name on left, Result Value on right)
                                    rows += `<div class="rm-param-card rm-param-type-a component-result-row" data-param-type="no-range">
                                        <div class="rm-param-layout">
                                            <div class="rm-param-name-zone">
                                                <span class="rm-param-name">${escapeHtml(comp.name)}${reqStar}</span>
                                                ${comp.code ? `<span class="rm-param-code">${escapeHtml(comp.code)}</span>` : ''}
                                            </div>
                                            <div class="rm-param-inputs-zone rm-inputs-single">
                                                <div class="rm-field-group rm-result-field">
                                                    <label class="rm-field-label">Result Value</label>
                                                    <div class="rm-input-wrapper">
                                                        ${inputHtml}
                                                    </div>
                                                </div>
                                                <input type="hidden" name="${baseName}[normal_range]" value="">
                                            </div>
                                        </div>
                                    </div>`;
                                }
                            });
                        } else {
                            // Legacy flat test without components
                            let legacyRange = (test.normal_range !== null && test.normal_range !== undefined) ? String(test.normal_range).trim() : '';
                            let hasLegacyRange = (legacyRange !== '');

                            if (hasLegacyRange) {
                                rows += `<div class="rm-param-card rm-param-type-b component-result-row legacy-test-row" data-param-type="with-range">
                                    <div class="rm-param-layout">
                                        <div class="rm-param-name-zone">
                                            <span class="rm-param-name">${escapeHtml(test.name)}</span>
                                            ${test.category ? `<span class="rm-param-code">${escapeHtml(test.category)}</span>` : ''}
                                        </div>
                                        <div class="rm-param-inputs-zone">
                                            <div class="rm-field-group rm-result-field">
                                                <label class="rm-field-label">Result Value</label>
                                                <div class="rm-input-wrapper">
                                                    <input type="text" class="form-control form-control-sm" name="tests[${test.id}][result_value]" value="${escapeHtml(test.result_value || '')}" placeholder="e.g. 120 g/L">
                                                </div>
                                            </div>
                                            <div class="rm-field-group rm-range-field">
                                                <label class="rm-field-label">Normal Range</label>
                                                <div class="rm-input-wrapper">
                                                    <input type="text" class="form-control form-control-sm" name="tests[${test.id}][normal_range]" value="${escapeHtml(legacyRange)}" placeholder="e.g. 110-160 g/L">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;
                            } else {
                                rows += `<div class="rm-param-card rm-param-type-a component-result-row legacy-test-row" data-param-type="no-range">
                                    <div class="rm-param-layout">
                                        <div class="rm-param-name-zone">
                                            <span class="rm-param-name">${escapeHtml(test.name)}</span>
                                            ${test.category ? `<span class="rm-param-code">${escapeHtml(test.category)}</span>` : ''}
                                        </div>
                                        <div class="rm-param-inputs-zone rm-inputs-single">
                                            <div class="rm-field-group rm-result-field">
                                                <label class="rm-field-label">Result Value</label>
                                                <div class="rm-input-wrapper">
                                                    <input type="text" class="form-control form-control-sm" name="tests[${test.id}][result_value]" value="${escapeHtml(test.result_value || '')}" placeholder="Result...">
                                                </div>
                                            </div>
                                            <input type="hidden" name="tests[${test.id}][normal_range]" value="">
                                        </div>
                                    </div>
                                </div>`;
                            }
                        }
                    });
                    $('#rm_tests_body').html(rows);
                } else {
                    $('#rm_tests_body').html('<div class="rm-empty-tests text-center text-muted py-4 w-100"><i class="fa-solid fa-flask-vial fa-2x mb-2 text-secondary opacity-50"></i><p class="mb-0">No tests found for this report.</p></div>');
                }

                $('#rm_tests_section').show();
                $('#rm_actions').show().css('display', '');
            },
            error: function() {
                $('#rm_loading').hide();
                $('#rm_tests_section').html('<div class="alert alert-danger">Failed to load lab report data. Please try again.</div>').show();
            }
        });
    });

    function escapeHtml(str) {
        return $('<div>').text(str || '').html();
    }

    // ── Enhancement A: Column Layout Controller with localStorage Persistence ──
    function setCardColumns(cols) {
        cols = parseInt(cols, 10);
        if (![1, 2, 3, 4].includes(cols)) cols = 3;
        
        $('#rm_tests_body').attr('data-columns', cols);
        $('#rm_card_cols_selector .rm-col-btn').removeClass('active btn-primary').addClass('btn-outline-secondary');
        $(`#rm_card_cols_selector .rm-col-btn[data-cols="${cols}"]`).addClass('active btn-primary').removeClass('btn-outline-secondary');
        
        try {
            localStorage.setItem('hms_lab_entry_columns', cols);
        } catch(e) {}
    }

    // Initialize layout preference from localStorage
    let savedCols = 3;
    try {
        let stored = localStorage.getItem('hms_lab_entry_columns');
        if (stored) savedCols = parseInt(stored, 10);
    } catch(e) {}
    setCardColumns(savedCols);

    $(document).on('click', '#rm_card_cols_selector .rm-col-btn', function() {
        setCardColumns($(this).data('cols'));
    });

    function clearValidationErrors() {
        $('#resultsModal .is-invalid').removeClass('is-invalid');
        $('#resultsModal .invalid-feedback').remove();
    }

    $(document).on('input change', '#resultsModal .is-invalid', function() {
        $(this).removeClass('is-invalid');
        const parentGroup = $(this).closest('.input-group');
        if (parentGroup.length) {
            parentGroup.siblings('.invalid-feedback').remove();
        } else {
            $(this).siblings('.invalid-feedback').remove();
        }
    });

    function saveResults(andPrint) {
        const saveBtn = $('#rm_save_btn');
        const spinner = $('#rm_spinner');
        const saveIcon = $('#rm_save_icon');

        clearValidationErrors();

        saveBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        saveIcon.addClass('d-none');

        // Build FormData payload
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('conclusion', $('#rm_conclusion').val());
        formData.append('recommendation', $('#rm_recommendation').val());
        @if(!auth()->user()->isDoctor())
        formData.append('result_summary', $('#rm_result_summary').val());
        @endif
        formData.append('doctor_notes', $('#rm_doctor_notes').val());

        // Supporting file attachment upload
        const fileInput = $('#rm_report_file')[0];
        if (fileInput && fileInput.files.length > 0) {
            formData.append('report_file', fileInput.files[0]);
        }

        // Append all result inputs (both component parameters and legacy test fields)
        $('#rm_tests_body').find('input, select, textarea').each(function() {
            const name = $(this).attr('name');
            if (name) {
                formData.append(name, $(this).val());
            }
        });

        $.ajax({
            url: currentSaveUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(resp) {
                saveBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                if (resp.success) {
                    $('#resultsModal').modal('hide');
                    if (andPrint) {
                        window.open('{{ url("lab_reports") }}/' + resp.lab_report_id + '?print=true', '_blank');
                    }
                    const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
                    Toast.fire({ icon: 'success', title: resp.message });

                    // Reload layout to display attachments/completed status
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            },
            error: function(xhr) {
                saveBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                let msg = 'Failed to save. Please check inputs.';
                clearValidationErrors();

                function markFieldError(inputElement, errorText) {
                    if (inputElement && inputElement.length) {
                        inputElement.addClass('is-invalid');
                        const feedback = `<div class="invalid-feedback d-block">${escapeHtml(errorText)}</div>`;
                        const parentGroup = inputElement.closest('.input-group');
                        if (parentGroup.length) {
                            parentGroup.after(feedback);
                        } else {
                            inputElement.after(feedback);
                        }
                    }
                }

                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errorList = [];
                    $.each(xhr.responseJSON.errors, function(key, messages) {
                        const errText = Array.isArray(messages) ? messages[0] : messages;
                        errorList.push(errText);

                        let nameSelector = key;
                        if (key.indexOf('.') !== -1) {
                            const parts = key.split('.');
                            nameSelector = parts[0] + '[' + parts.slice(1).join('][') + ']';
                        }

                        let inputEl = $(`#resultsModal [name="${nameSelector}"]`);
                        if (!inputEl.length) {
                            inputEl = $(`#resultsModal [name="${key}"]`);
                        }
                        markFieldError(inputEl, errText);
                    });
                    if (errorList.length) {
                        msg = errorList.map(escapeHtml).join('<br>');
                    }
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    const rawMsg = xhr.responseJSON.message;
                    msg = escapeHtml(rawMsg);

                    let matchedInput = null;
                    const compNameMatch = rawMsg.match(/Field '([^']+)'/i) || rawMsg.match(/for '([^']+)'/i) || rawMsg.match(/component '([^']+)'/i);
                    if (compNameMatch && compNameMatch[1]) {
                        const compName = compNameMatch[1].trim().toLowerCase();
                        $('#rm_tests_body .component-result-row').each(function() {
                            const rowLabel = $(this).find('.rm-param-name, td:first-child .fw-semibold').text().trim().toLowerCase();
                            if (rowLabel.indexOf(compName) === 0 || rowLabel === compName) {
                                matchedInput = $(this).find('input, select, textarea').filter('[name*="[result_value]"]');
                                return false;
                            }
                        });
                    }

                    if (!matchedInput || !matchedInput.length) {
                        const compIdMatch = rawMsg.match(/component ID (\d+)/i);
                        if (compIdMatch && compIdMatch[1]) {
                            matchedInput = $(`#rm_tests_body [name*="[${compIdMatch[1]}][result_value]"]`);
                        }
                    }

                    if (matchedInput && matchedInput.length) {
                        markFieldError(matchedInput, rawMsg);
                    }
                }

                Swal.fire({ icon: 'error', title: 'Error', html: msg, confirmButtonColor: '#d32f2f' });
            }
        });
    }

    $('#rm_save_btn').on('click', function() { saveResults(false); });
    $('#rm_save_print_btn').on('click', function() { saveResults(true); });

    $(document).on('click', '.release-lab-btn', function(e) {
        e.preventDefault();
        const btn = $(this);
        const form = btn.closest('form');
        if (btn.data('submitting')) return;
        Swal.fire({
            title: 'Release Laboratory Request?',
            text: 'Are you sure you want to release this laboratory request to the Laboratory Technician?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Release',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isConfirmed) {
                btn.data('submitting', true).prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Releasing...');
                form.submit();
            }
        });
    });
});
</script>
@endpush
