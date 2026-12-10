@extends('layouts.app')

@section('title', 'Radiology Department')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-x-ray text-danger me-2"></i> Radiology Department</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('ra.radiology.view'))
            <a href="{{ route('radiology_service_types.index') }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-gears me-1"></i> Manage Service Types
            </a>
            @endif
            @if(auth()->user()->canShowAction('radiology.create'))
            <a href="{{ route('radiology.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> New Request
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Requests</h6>
                            <h3 class="fw-bold mb-0">{{ $requests->count() }}</h3>
                        </div>
                        <div class="p-3 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-list-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending</h6>
                            <h3 class="fw-bold mb-0">{{ $requests->where('status', 'pending')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-hourglass-start fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">In Progress</h6>
                            <h3 class="fw-bold mb-0">{{ $requests->where('status', 'in_progress')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-spinner fa-spin-pulse fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Completed</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $requests->where('status', 'completed')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-square-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@php
    $pendingRequests = $requests->filter(function($req) {
        return in_array(strtolower($req->status), ['pending', 'in_progress', 'in progress']) || strtolower($req->status) !== 'completed';
    });

    $completedRequests = $requests->filter(function($req) {
        return strtolower($req->status) === 'completed';
    });

    $allRequests = $requests;

    $tabs = [
        [
            'id' => 'rad-pending-list',
            'tab_id' => 'rad-pending-tab',
            'label' => 'Pending Lists',
            'icon' => 'fa-clock text-warning',
            'badge_class' => 'bg-warning bg-opacity-10 text-warning',
            'requests' => $pendingRequests,
            'active' => true,
            'empty_message' => 'No pending or in-progress radiology requests found.'
        ],
        [
            'id' => 'rad-completed-list',
            'tab_id' => 'rad-completed-tab',
            'label' => 'Completed Lists',
            'icon' => 'fa-circle-check text-success',
            'badge_class' => 'bg-success bg-opacity-10 text-success',
            'requests' => $completedRequests,
            'active' => false,
            'empty_message' => 'No completed radiology requests found.'
        ],
        [
            'id' => 'rad-all-list',
            'tab_id' => 'rad-all-tab',
            'label' => 'All Lists',
            'icon' => 'fa-list text-primary',
            'badge_class' => 'bg-primary bg-opacity-10 text-primary',
            'requests' => $allRequests,
            'active' => false,
            'empty_message' => 'No radiology requests found.'
        ],
    ];
@endphp

    <!-- Radiology Requests Tabs -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header border-bottom pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0" id="radiologyTabs" role="tablist">
                @foreach($tabs as $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $tab['active'] ? 'active' : '' }} fw-semibold" id="{{ $tab['tab_id'] }}" data-bs-toggle="tab" data-bs-target="#{{ $tab['id'] }}" type="button" role="tab" aria-controls="{{ $tab['id'] }}" aria-selected="{{ $tab['active'] ? 'true' : 'false' }}">
                        <i class="fa-solid {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }} <span class="badge {{ $tab['badge_class'] }} ms-1">{{ $tab['requests']->count() }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="radiologyTabsContent">
                @foreach($tabs as $tab)
                <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel" aria-labelledby="{{ $tab['tab_id'] }}">
                    @if($tab['requests']->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-x-ray fs-1 text-danger mb-3 d-block"></i>
                            <h5 class="fw-semibold text-dark">{{ $tab['label'] }} Empty</h5>
                            <p class="small mb-0">{{ $tab['empty_message'] }}</p>
                        </div>
                    @else
                        <div class="table-responsive w-100">
                            <table class="table table-hover align-middle mb-0 w-100 datatable" data-order='[[0,"desc"]]' id="dt-{{ $tab['id'] }}">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Req No</th>
                                        <th>Patient</th>
                                        <th>Service Info</th>
                                        <th>Requesting Doctor</th>
                                        <th>Technician</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        @if(auth()->user()->hasPermission('radiology.payment_status'))
                                        <th>Payment</th>
                                        @endif
                                        @if(auth()->user()->isReceptionist() || auth()->user()->isAdmin() || auth()->user()->isRootAdmin() || auth()->user()->isRadiologyTechnician() || auth()->user()->canShowAnyAction('radiology.complete', 'radiology.view', 'radiology.edit', 'radiology.delete'))
                                        <th class="text-end pe-4">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tab['requests'] as $req)
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary">{{ $req->request_number }}</td>
                                        <td>
                                            @if($req->patient)
                                            <a href="{{ route('patients.show', $req->patient_id) }}" class="text-decoration-none text-dark fw-semibold">
                                                {{ $req->patient->first_name }} {{ $req->patient->last_name }}
                                            </a>
                                            <span class="d-block text-muted small">PT-{{ str_pad($req->patient->id, 5, '0', STR_PAD_LEFT) }}</span>
                                            @else
                                            <span class="text-muted fw-semibold">Unknown Patient</span>
                                            <span class="d-block text-muted small">PT-{{ str_pad($req->patient_id ?? 0, 5, '0', STR_PAD_LEFT) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $req->service_type == 'xray' ? 'bg-secondary' : ($req->service_type == 'ultrasound' ? 'bg-info text-dark' : ($req->service_type == 'ct_scan' ? 'bg-primary' : ($req->service_type == 'mri' ? 'bg-danger' : ($req->service_type == 'ecg' ? 'bg-success' : ($req->service_type == 'echo' ? 'bg-warning text-dark' : 'bg-dark'))))) }}">
                                                {{ strtoupper(str_replace('_', ' ', $req->service_type)) }}
                                            </span>
                                            <span class="d-block fw-semibold mt-1 small">{{ $req->service_name }}</span>
                                        </td>
                                        <td>
                                            @if($req->doctor)
                                                Dr. {{ $req->doctor->first_name }} {{ $req->doctor->last_name }}
                                            @else
                                                <span class="text-muted small">Self / External Referral</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($req->technician)
                                                {{ $req->technician->name }}
                                            @else
                                                <span class="text-muted small">Unassigned</span>
                                            @endif
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($req->request_date)->format('Y-m-d') }}</td>
                                        <td id="status-badge-{{ $req->id }}">
                                            @if(!$req->is_released)
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary"><i class="fa-solid fa-lock me-1"></i> Waiting Release</span>
                                            @elseif($req->status == 'pending')
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-hourglass-half me-1"></i> Pending</span>
                                            @elseif($req->status == 'in_progress')
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-spinner fa-spin me-1"></i> In Progress</span>
                                            @elseif($req->status == 'completed')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                                            @else
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i> Cancelled</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->hasPermission('radiology.payment_status'))
                                        <td>
                                            @php
                                                $radPaymentStatus = $req->payment_status;
                                            @endphp
                                            @if($radPaymentStatus === 'paid')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-30"><i class="fa-solid fa-circle-check me-1"></i> Paid</span>
                                            @elseif($radPaymentStatus === 'partial')
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-30"><i class="fa-solid fa-triangle-exclamation me-1"></i> Partial</span>
                                            @elseif($radPaymentStatus === 'unpaid')
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-30"><i class="fa-solid fa-circle-xmark me-1"></i> Unpaid</span>
                                            @else
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-30">N/A</span>
                                            @endif
                                        </td>
                                        @endif
                                        @if(auth()->user()->isReceptionist() || auth()->user()->isAdmin() || auth()->user()->isRootAdmin() || auth()->user()->isRadiologyTechnician() || auth()->user()->canShowAnyAction('radiology.complete', 'radiology.view', 'radiology.edit', 'radiology.delete'))
                                        <td class="text-end pe-4" id="actions-row-{{ $req->id }}">
                                            @php
                                                $canReleaseRadiology = auth()->user()->isRootAdmin()
                                                    || auth()->user()->isAdmin()
                                                    || (auth()->user()->isReceptionist() && !auth()->user()->isDoctor() && !auth()->user()->isRadiologyTechnician());
                                            @endphp
                                            <div class="d-inline-flex gap-1">
                                                @if(!$req->is_released)
                                                    @if($req->bill_id && $canReleaseRadiology)
                                                    <form action="{{ route('radiology.release', $req->id) }}" method="POST" class="d-inline release-rad-form me-1">
                                                        @csrf
                                                        <button type="button" class="btn btn-sm btn-success text-white shadow-sm release-rad-btn" data-request-number="{{ $req->request_number }}" title="Release to Radiology"><i class="fa-solid fa-paper-plane me-1"></i> Release</button>
                                                    </form>
                                                    @elseif(!$req->bill_id && !auth()->user()->isDoctor() && !auth()->user()->isRadiologyTechnician())
                                                    <a href="{{ route('bills.create', array_filter(['patient_id' => $req->patient_id, 'appointment_id' => $req->appointment_id])) }}" class="btn btn-sm btn-outline-warning shadow-sm me-1" title="Create bill before release"><i class="fa-solid fa-file-invoice-dollar me-1"></i> Bill</a>
                                                    @endif
                                                @endif
                                                <div class="btn-group">
                                                    @if(!auth()->user()->isReceptionist() && (!auth()->user()->isRadiologyTechnician() || $req->is_released) && auth()->user()->canShowAction('radiology.complete'))
                                                        @if($req->status == 'pending')
                                                         <button type="button"
                                                            class="btn btn-sm btn-light border text-info rad-status-btn"
                                                            title="Mark as In Progress"
                                                            data-id="{{ $req->id }}"
                                                            data-new-status="in_progress"
                                                            data-url="{{ route('radiology.updateStatus', $req) }}">
                                                            <i class="fa-solid fa-play"></i>
                                                        </button>
                                                        @elseif($req->status == 'in_progress')
                                                        <button type="button"
                                                            class="btn btn-sm btn-light border text-success rad-status-btn"
                                                            title="Mark as Completed"
                                                            data-id="{{ $req->id }}"
                                                            data-new-status="completed"
                                                            data-url="{{ route('radiology.updateStatus', $req) }}">
                                                            <i class="fa-solid fa-circle-check"></i>
                                                        </button>
                                                        @endif
                                                    @endif

                                                    @if(auth()->user()->canShowAction('radiology.view'))
                                                    <a href="{{ route('radiology.show', $req) }}" class="btn btn-sm btn-light border text-primary text-decoration-none" title="View Report">
                                                        <i class="fa-solid fa-eye"></i>
                                                    </a>
                                                    @endif
                                                    @if((!auth()->user()->isRadiologyTechnician() || $req->is_released) && auth()->user()->canShowAction('radiology.edit'))
                                                    <a href="{{ route('radiology.edit', $req) }}" class="btn btn-sm btn-light border text-success text-decoration-none" title="Edit Request">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </a>
                                                    @endif
                                                    @if((!auth()->user()->isRadiologyTechnician() || $req->is_released) && auth()->user()->canShowAction('radiology.delete'))
                                                    <form action="{{ route('radiology.destroy', $req) }}" method="POST" class="delete-form d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn btn-sm btn-light border text-danger delete-btn" title="Delete Request">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                    @endif
                                                </div>

                                                <!-- 3-dot actions menu for additional options -->
                                                @if(!auth()->user()->isReceptionist() && (!auth()->user()->isRadiologyTechnician() || $req->is_released) && auth()->user()->canShowAction('radiology.edit') && (auth()->user()->isAdmin() || auth()->user()->canShowAction('radiology.complete')))
                                                <div class="dropdown d-inline-block position-static ms-1">
                                                    <button class="btn btn-sm btn-light border dropdown-toggle no-caret" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" title="More Actions">
                                                        <i class="fa-solid fa-ellipsis"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="dropdown-menu-{{ $req->id }}" style="z-index: 1050;">
                                                        @if(auth()->user()->isAdmin() || auth()->user()->canShowAction('radiology.complete'))
                                                        <li>
                                                            <button type="button" class="dropdown-item text-danger-custom fw-semibold open-radiology-result-btn"
                                                                data-id="{{ $req->id }}"
                                                                data-request-number="{{ $req->request_number }}"
                                                                data-patient-id="{{ $req->patient?->id ?? $req->patient_id }}"
                                                                data-patient-name="{{ $req->patient ? ($req->patient->first_name . ' ' . ($req->patient->last_name ?? '')) : 'Unknown Patient' }}"
                                                                data-patient-age="{{ $req->patient && $req->patient->dob ? \Carbon\Carbon::parse($req->patient->dob)->age : 'N/A' }}"
                                                                data-patient-gender="{{ $req->patient && $req->patient->gender ? ucfirst($req->patient->gender) : 'N/A' }}"
                                                                data-service-type="{{ $req->serviceTypeLabel() }}"
                                                                data-service-name="{{ $req->service_name }}"
                                                                data-doctor-name="{{ $req->doctor ? $req->doctor->first_name . ' ' . $req->doctor->last_name : 'N/A' }}"
                                                                data-date="{{ \Carbon\Carbon::parse($req->request_date)->format('Y-m-d') }}"
                                                                data-clinical-notes="{{ $req->clinical_notes ?? 'N/A' }}"
                                                                data-findings="{{ $req->findings ?? '' }}"
                                                                data-impression="{{ $req->impression ?? '' }}"
                                                                data-result-summary="{{ $req->result_summary ?? '' }}"
                                                                data-recommendations="{{ $req->recommendations ?? '' }}"
                                                                data-result-notes="{{ $req->result_notes ?? '' }}"
                                                                data-report-file="{{ $req->report_file ? asset('storage/' . $req->report_file) : '' }}">
                                                                <i class="fa-solid fa-square-poll-horizontal me-2"></i> Radiology Result
                                                            </button>
                                                        </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                                @endif
                                            </div>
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

<!-- Radiology Result Modal -->
<div class="modal fade" id="radiologyResultModal" tabindex="-1" aria-labelledby="radiologyResultModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="radiologyResultModalLabel">
                    <i class="fa-solid fa-square-poll-horizontal me-2"></i> Radiology Result
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="radiologyResultForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4 bg-light p-3 rounded border">
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Patient Name</span>
                            <span class="fw-bold text-dark" id="res_patient_name">-</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Patient ID</span>
                            <span class="fw-bold text-dark" id="res_patient_id">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Age</span>
                            <span class="fw-bold text-dark" id="res_patient_age">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Gender</span>
                            <span class="fw-bold text-dark" id="res_patient_gender">-</span>
                        </div>
                        <div class="col-md-4 mt-3">
                            <span class="text-muted small d-block">Request No</span>
                            <span class="fw-bold text-dark" id="res_request_number">-</span>
                        </div>
                        <div class="col-md-4 mt-3">
                            <span class="text-muted small d-block">Service Type</span>
                            <span class="fw-bold text-dark" id="res_service_type">-</span>
                        </div>
                        <div class="col-md-4 mt-3">
                            <span class="text-muted small d-block">Service Name</span>
                            <span class="fw-bold text-dark" id="res_service_name">-</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="res_findings" class="form-label fw-bold text-dark">Findings <span class="text-danger">*</span></label>
                        <textarea name="findings" id="res_findings" class="form-control" rows="4" placeholder="Detailed report findings..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="res_impression" class="form-label fw-bold text-dark">Impression / Conclusion</label>
                        <textarea name="impression" id="res_impression" class="form-control" rows="2" placeholder="Summary conclusion..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="res_result_summary" class="form-label fw-bold text-dark">Result Summary</label>
                        <textarea name="result_summary" id="res_result_summary" class="form-control" rows="2" placeholder="Brief result summary..."></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="res_recommendations" class="form-label fw-bold text-dark">Recommendations</label>
                            <textarea name="recommendations" id="res_recommendations" class="form-control" rows="3" placeholder="Follow-up recommendations..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="res_result_notes" class="form-label fw-bold text-dark">Notes</label>
                            <textarea name="result_notes" id="res_result_notes" class="form-control" rows="3" placeholder="Any additional notes..."></textarea>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="res_report_file" class="form-label fw-bold text-dark">Upload File (Images, PDF, Scan report)</label>
                        <input type="file" name="report_file" id="res_report_file" class="form-control">
                        <div id="res_existing_file_container" class="mt-2" style="display:none;">
                            <span class="text-muted small d-block">Existing File:</span>
                            <a href="#" id="res_existing_file_link" target="_blank" class="btn btn-sm btn-outline-danger mt-1">
                                <i class="fa-solid fa-download me-1"></i> View / Download Report File
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom" id="submitRadiologyResultBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="res_spinner"></span>
                        <i class="fa-solid fa-floppy-disk me-1" id="res_save_icon"></i> Save Result
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('.datatable')) {
        $('.datatable').DataTable({
            responsive: true,
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel text-success me-1"></i> Excel',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: ':not(:last-child)' }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: ':not(:last-child)' }
                },
                {
                    extend: 'print',
                    text: '<i class="fa-solid fa-print me-1"></i> Print',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: ':not(:last-child)' }
                }
            ],
            language: {
                searchPlaceholder: "Search requests...",
                search: ""
            }
        });
        $('.dt-buttons').addClass('mb-3 ms-3 mt-3');
        $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
    }

    // Release Confirmation (matching Lab release confirmation pattern)
    $(document).on('click', '.release-rad-btn', function(e) {
        e.preventDefault();
        const btn = $(this);
        const form = btn.closest('form');
        if (btn.data('submitting')) return;
        const reqNo = btn.data('request-number') || '';
        Swal.fire({
            title: reqNo ? `Release Radiology Request #${reqNo}?` : 'Release Radiology Request?',
            text: 'Are you sure you want to release this radiology request to the Radiology department?',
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

    // Delete Confirmation
    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Are you sure?',
            text: "This radiology request and report will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

    // AJAX Status Update (pending → in_progress → completed)
    $(document).on('click', '.rad-status-btn', function() {
        const btn       = $(this);
        const id        = btn.data('id');
        const newStatus = btn.data('new-status');
        const url       = btn.data('url');
        const label     = newStatus === 'in_progress' ? 'In Progress' : 'Completed';

        btn.prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: newStatus
            },
            success: function(res) {
                if (res.success) {
                    // Update sequential workflow status badge (already released)
                    const badgeCell = $(`#status-badge-${id}`);
                    if (newStatus === 'in_progress') {
                        badgeCell.html('<span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-spinner fa-spin me-1"></i> In Progress</span>');
                    } else if (newStatus === 'completed') {
                        badgeCell.html('<span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>');
                    } else if (newStatus === 'pending') {
                        badgeCell.html('<span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-hourglass-half me-1"></i> Pending</span>');
                    } else {
                        badgeCell.html('<span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i> Cancelled</span>');
                    }

                    // Update main btn-group action button
                    const actionsCell = $(`#actions-row-${id}`);
                    const btnGroup    = actionsCell.find('.btn-group');
                    // Remove old status button(s)
                    btnGroup.find('.rad-status-btn').remove();

                    if (newStatus === 'in_progress') {
                        // Replace with Complete button
                        const completeBtn = $(`<button type="button"
                            class="btn btn-sm btn-light border text-success rad-status-btn"
                            title="Mark as Completed"
                            data-id="${id}"
                            data-new-status="completed"
                            data-url="${url}">
                            <i class="fa-solid fa-circle-check"></i>
                        </button>`);
                        btnGroup.prepend(completeBtn);
                    }

                    // Toast notification
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: `Status updated to ${label}`
                    });
                }
            },
            error: function() {
                btn.prop('disabled', false);
                Swal.fire({ icon: 'error', title: 'Failed', text: 'Could not update status. Please try again.' });
            }
        });
    });

    // Handle Radiology Result Button Click
    $(document).on('click', '.open-radiology-result-btn', function() {
        const btn = $(this);
        const id = btn.data('id');

        $('#res_patient_name').text(btn.data('patient-name'));
        $('#res_patient_id').text('PT-' + String(btn.data('patient-id')).padStart(5, '0'));
        $('#res_patient_age').text(btn.data('patient-age'));
        $('#res_patient_gender').text(btn.data('patient-gender'));
        $('#res_request_number').text(btn.data('request-number'));
        $('#res_service_type').text(btn.data('service-type'));
        $('#res_service_name').text(btn.data('service-name'));

        $('#res_findings').val(btn.data('findings'));
        $('#res_impression').val(btn.data('impression'));
        $('#res_result_summary').val(btn.data('result-summary'));
        $('#res_recommendations').val(btn.data('recommendations'));
        $('#res_result_notes').val(btn.data('result-notes'));

        // Reset file input
        $('#res_report_file').val('');

        // Handle existing report file display
        const existingFile = btn.data('report-file');
        if (existingFile) {
            $('#res_existing_file_link').attr('href', existingFile);
            $('#res_existing_file_container').show();
        } else {
            $('#res_existing_file_container').hide();
        }

        $('#radiologyResultForm').attr('action', `{{ url('radiology') }}/${id}/result`);

        bootstrap.Modal.getOrCreateInstance(document.getElementById('radiologyResultModal')).show();
    });

    // Submit Radiology Result Form
    $('#radiologyResultForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const url = form.attr('action');
        const submitBtn = $('#submitRadiologyResultBtn');
        const spinner = $('#res_spinner');
        const saveIcon = $('#res_save_icon');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        saveIcon.addClass('d-none');

        // Use FormData for file upload support
        const formData = new FormData(this);

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                if (response.success) {
                    $('#radiologyResultModal').modal('hide');

                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });

                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                let errorMsg = 'Something went wrong. Please check fields.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).map(err => err.join('<br>')).join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Error', html: errorMsg });
            }
        });
    });

    // Real-time polling updates every 15 seconds (#19)
    setInterval(function() {
        if ($('.modal.show').length === 0) {
            $.get(window.location.href, function(html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newTabs = $(doc).find('#radiologyTabs').html();
                const newContent = $(doc).find('#radiologyTabsContent').html();
                if (newTabs && newContent) {
                    const activeTabId = $('#radiologyTabs .nav-link.active').attr('id');
                    $('#radiologyTabs').html(newTabs);
                    $('#radiologyTabsContent').html(newContent);
                    if (activeTabId) {
                        $('#' + activeTabId).tab('show');
                    }
                }
            });
        }
    }, 15000);
});
</script>
@endpush
