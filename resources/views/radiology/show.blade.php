@extends('layouts.app')

@php
    // --- 1. System Branding & Settings ---
    $hosLogo         = \App\Models\Setting::get('hospital_logo');
    $hosName         = \App\Models\Setting::get('hospital_name', 'Hospital Management System');
    $hosAddr         = \App\Models\Setting::get('hospital_address');
    $hosPhone        = \App\Models\Setting::get('hospital_phone');
    $hosEmail        = \App\Models\Setting::get('hospital_email');
    $hosWeb          = \App\Models\Setting::get('hospital_website');
    $customHeader    = \App\Models\Setting::get('print_header_text');
    $printLogo       = \App\Models\Setting::get('print_show_logo', '1') == '1';
    $printName       = \App\Models\Setting::get('print_show_name', '1') == '1';
    $printAddress    = \App\Models\Setting::get('print_show_address', '1') == '1';
    $printContact    = \App\Models\Setting::get('print_show_contact', '1') == '1';

    // --- 2. Dynamic Theme Colors ---
    $themeAccent     = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $themeDark       = \App\Models\Setting::get('theme_primary_dark', '#0f2027');
    $themeLight      = \App\Models\Setting::get('theme_primary_light', '#18725a');

    // --- 3. Base64 Hospital Logo (Reliable Print / PDF Output) ---
    $logoBase64 = '';
    if ($hosLogo && file_exists(storage_path('app/public/' . $hosLogo))) {
        $ld = @file_get_contents(storage_path('app/public/' . $hosLogo));
        if ($ld) {
            $ext  = strtolower(pathinfo($hosLogo, PATHINFO_EXTENSION));
            $mime = match($ext) { 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/jpeg' };
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode($ld);
        }
    }

    // --- 4. Patient Demographics Resolution ---
    $patient         = $radiology->patient;
    $patientName     = $patient ? trim($patient->first_name . ' ' . ($patient->last_name ?? '')) : 'N/A';
    $patientNumber   = $patient ? 'PT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT) : 'N/A';
    $patientAge      = $patient?->dob ? (\Carbon\Carbon::parse($patient->dob)->age . ' yrs') : null;
    $patientGender   = $patient?->gender ? ucfirst($patient->gender) : null;
    $patientPhone    = $patient?->phone ?: null;
    $patientBlood    = $patient?->blood_group ?: null;

    // --- 5. Clinical Staff Resolution ---
    $requestingDoctor  = $radiology->doctor
        ? 'Dr. ' . trim($radiology->doctor->first_name . ' ' . $radiology->doctor->last_name)
        : 'Self / Walk-in';
    $doctorSpecialty   = $radiology->doctor?->specialization ?: null;
    $technicianName    = $radiology->technician?->name ?: 'Assigned Technician';
    $technicianRole    = $radiology->technician?->job_title ?: 'Radiology Technician';

    // --- 6. Examination Details ---
    $serviceLabel      = $radiology->serviceTypeLabel();
    $requestDateFmt    = \Carbon\Carbon::parse($radiology->request_date)->format('F d, Y');
    $completedDateFmt  = $radiology->completed_at
        ? \Carbon\Carbon::parse($radiology->completed_at)->format('F d, Y')
        : null;
@endphp

@section('title', 'Radiology Request - ' . $radiology->request_number)

@section('content')

{{-- ══════════════════════════════════════════════════════════════════
     SCREEN / UI BLOCK — preserved Bootstrap workflow (d-print-none)
══════════════════════════════════════════════════════════════════ --}}
<div class="rad-screen-content d-print-none">
    <div class="container-fluid py-4">

        {{-- Screen Action Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-x-ray text-danger me-2"></i> Request: {{ $radiology->request_number }}
                @if(!$radiology->is_released)
                    <span class="badge bg-secondary fs-6 align-middle ms-2"><i class="fa-solid fa-lock me-1"></i> Waiting Release</span>
                @elseif($radiology->status == 'pending')
                    <span class="badge bg-warning text-dark fs-6 align-middle ms-2">Pending</span>
                @elseif($radiology->status == 'in_progress')
                    <span class="badge bg-info text-dark fs-6 align-middle ms-2">In Progress</span>
                @elseif($radiology->status == 'completed')
                    <span class="badge bg-success fs-6 align-middle ms-2">Completed</span>
                @else
                    <span class="badge bg-danger fs-6 align-middle ms-2">Cancelled</span>
                @endif
            </h2>
            <div class="d-flex gap-2">
                <a href="{{ route('radiology.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
                <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                    <i class="fa-solid fa-print me-1"></i> Print Report
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-4">
            {{-- Main Content --}}
            <div class="col-lg-8">

                {{-- Request Details Card --}}
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info me-2 rad-icon-theme"></i> Request Details</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="row g-3">
                            <div class="col-md-6 border-end">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted py-1" style="width:35%">Patient Name:</td>
                                        <td class="fw-bold py-1">
                                            <a href="{{ route('patients.show', $radiology->patient_id) }}" class="text-decoration-none text-dark">
                                                {{ $patientName }}
                                            </a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Patient ID:</td>
                                        <td class="fw-semibold py-1">{{ $patientNumber }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Age / Gender:</td>
                                        <td class="py-1">
                                            {{ $patientAge ?? '—' }} / {{ $patientGender ?? '—' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Service Type:</td>
                                        <td class="fw-semibold py-1">{{ $serviceLabel }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Service Name:</td>
                                        <td class="py-1">{{ $radiology->service_name }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0" style="table-layout:fixed;width:100%">
                                    <tr>
                                        <td class="text-muted py-1" style="width:35%">Request Date:</td>
                                        <td class="fw-semibold py-1">{{ $requestDateFmt }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Requesting Doctor:</td>
                                        <td class="py-1 text-wrap" style="word-break:break-word">{{ $requestingDoctor }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="py-1">
                                            <div class="text-muted">Technician:</div>
                                            <div style="word-break:break-word">{{ $technicianName }} ({{ $technicianRole }})</div>
                                        </td>
                                    </tr>
                                    @if(!auth()->user()->isDoctor())
                                    <tr>
                                        <td class="text-muted py-1">Cost:</td>
                                        <td class="fw-semibold py-1">${{ number_format($radiology->cost, 2) }}</td>
                                    </tr>
                                    @endif
                                    @if(auth()->user()->hasPermission('radiology.payment_status'))
                                    <tr>
                                        <td class="text-muted py-1">Payment:</td>
                                        <td class="py-1">
                                            @if($radiology->payment_status === 'paid')
                                                <span class="badge bg-success">Paid</span>
                                            @elseif($radiology->payment_status === 'partial')
                                                <span class="badge bg-warning text-dark">Partial</span>
                                            @elseif($radiology->payment_status === 'unpaid')
                                                <span class="badge bg-danger">Unpaid</span>
                                            @else
                                                <span class="badge bg-secondary">N/A</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Clinical Notes Card --}}
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-comment-medical me-2 rad-icon-theme"></i> Clinical Notes / Indication</h6>
                    </div>
                    <div class="card-body pt-0">
                        <div class="p-3 bg-light rounded-3 text-dark small">
                            {!! nl2br(e($radiology->clinical_notes ?? 'No clinical notes provided.')) !!}
                        </div>
                    </div>
                </div>

                {{-- Report Results (Only if completed) --}}
                @if($radiology->status == 'completed')
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-square-poll-horizontal me-2 rad-icon-theme"></i> Report Results</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="mb-3">
                            <h6 class="fw-bold text-secondary mb-2">Findings:</h6>
                            <div class="p-3 bg-light rounded-3 text-dark small style-preserve-whitespace">{!! nl2br(e($radiology->findings ?? '')) !!}</div>
                        </div>
                        <div class="mb-3">
                            <h6 class="fw-bold text-secondary mb-2">Impression / Conclusion:</h6>
                            <div class="p-3 bg-light rounded-3 text-dark fw-semibold small style-preserve-whitespace">{!! nl2br(e($radiology->impression ?? '')) !!}</div>
                        </div>
                        <div class="mb-3">
                            <h6 class="fw-bold text-secondary mb-2">Result Summary:</h6>
                            <div class="p-3 bg-light rounded-3 text-dark small style-preserve-whitespace">{!! nl2br(e($radiology->result_summary ?? '')) !!}</div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <h6 class="fw-bold text-secondary mb-2">Recommendations:</h6>
                                <div class="p-3 bg-light rounded-3 text-dark small style-preserve-whitespace">{!! nl2br(e($radiology->recommendations ?? '')) !!}</div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold text-secondary mb-2">Notes:</h6>
                                <div class="p-3 bg-light rounded-3 text-dark small style-preserve-whitespace">{!! nl2br(e($radiology->result_notes ?? '')) !!}</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small text-muted">
                            <span>Completed At: <strong>{{ $completedDateFmt ?? '—' }}</strong></span>
                            @if($radiology->report_file)
                            <a href="{{ asset('storage/' . $radiology->report_file) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                                <i class="fa-solid fa-download me-1"></i> Download Attachment
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Screen Signature Section (completed reports only) --}}
                <div class="rad-screen-sig-section">
                    <div class="rad-screen-sig-grid">
                        <div class="rad-screen-sig-col">
                            <div class="rad-screen-sig-line"></div>
                            <div class="rad-screen-sig-name">{{ $technicianName }}</div>
                            <div class="rad-screen-sig-role">{{ $technicianRole }}</div>
                            <div class="rad-screen-sig-date">Reported / Verified</div>
                        </div>
                        <div class="rad-screen-sig-col rad-screen-sig-right">
                            <div class="rad-screen-sig-line"></div>
                            <div class="rad-screen-sig-name">{{ $requestingDoctor }}</div>
                            <div class="rad-screen-sig-role">{{ $doctorSpecialty ?? 'Requesting Physician' }}</div>
                            <div class="rad-screen-sig-date">Authorized / Approved</div>
                        </div>
                    </div>
                </div>
                @endif

            </div>{{-- /col-lg-8 --}}

            {{-- Sidebar Actions --}}
            <div class="col-lg-4">
                @php
                    $isReceptionistRole = auth()->user()->isReceptionist() && !auth()->user()->isAdmin() && !auth()->user()->isRootAdmin();
                    $isTechRole = auth()->user()->isRadiologyTechnician() && !auth()->user()->isAdmin() && !auth()->user()->isRootAdmin();
                    $canReleaseRadiology = auth()->user()->isRootAdmin() || auth()->user()->isAdmin() || ($isReceptionistRole && !auth()->user()->isDoctor() && !$isTechRole);
                    $techCanProcess = !$isTechRole || $radiology->is_released;
                    $canProcessResults = !$isReceptionistRole && $techCanProcess && (auth()->user()->isAdmin() || auth()->user()->hasPermission('radiology.result'));
                    $canUpdateProcessingStatus = !$isReceptionistRole && $techCanProcess && auth()->user()->canShowAction('radiology.complete');
                    $canEditRadiology = $techCanProcess && auth()->user()->canShowAction('radiology.edit');
                    $canDeleteRadiology = $techCanProcess && auth()->user()->canShowAction('radiology.delete');
                @endphp

                {{-- Explicit Release to Radiology (Receptionist / Admin only, requires valid Bill, payment not required) --}}
                @if(!$radiology->is_released && $radiology->bill_id && $canReleaseRadiology)
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-paper-plane me-2 text-success"></i> Release to Radiology</h6>
                    </div>
                    <div class="card-body pt-0">
                        <p class="small text-muted mb-3">A valid bill is linked to this request. Release it so the Radiology department can view and process it.</p>
                        <form action="{{ route('radiology.release', $radiology) }}" method="POST" class="release-rad-form">
                            @csrf
                            <button type="button" class="btn btn-success btn-sm w-100 text-white release-rad-btn" data-request-number="{{ $radiology->request_number }}">
                                <i class="fa-solid fa-paper-plane me-1"></i> Release to Radiology
                            </button>
                        </form>
                    </div>
                </div>
                @endif

                {{-- Complete Report Form --}}
                @if($radiology->status != 'completed' && $canProcessResults)
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-check me-2 text-danger"></i> Enter Report Results</h6>
                    </div>
                    <div class="card-body pt-0">
                        <form action="{{ route('radiology.complete', $radiology) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="findings" class="form-label small fw-semibold">Findings <span class="text-danger">*</span></label>
                                <textarea name="findings" id="findings" class="form-control form-control-sm" rows="6" required placeholder="Detailed clinical findings..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="impression" class="form-label small fw-semibold">Impression</label>
                                <textarea name="impression" id="impression" class="form-control form-control-sm" rows="2" placeholder="Summary conclusion..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="result_summary" class="form-label small fw-semibold">Result Summary</label>
                                <textarea name="result_summary" id="result_summary" class="form-control form-control-sm" rows="2" placeholder="Brief result summary..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="recommendations" class="form-label small fw-semibold">Recommendations</label>
                                <textarea name="recommendations" id="recommendations" class="form-control form-control-sm" rows="2" placeholder="Follow-up recommendations..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="result_notes" class="form-label small fw-semibold">Notes</label>
                                <textarea name="result_notes" id="result_notes" class="form-control form-control-sm" rows="2" placeholder="Any additional notes..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="report_file" class="form-label small fw-semibold">Report File / Scan Image</label>
                                <input type="file" name="report_file" id="report_file" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                                <i class="fa-solid fa-check-double me-1"></i> Complete &amp; Submit Report
                            </button>
                        </form>
                    </div>
                </div>
                @endif

                {{-- Quick Progress Status Updates --}}
                @if($radiology->status == 'pending' && $canUpdateProcessingStatus)
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-spinner me-2 text-danger"></i> Manage Request</h6>
                    </div>
                    <div class="card-body pt-0">
                        <button type="button" class="btn btn-outline-info btn-sm w-100 text-dark" id="showMarkInProgressBtn" data-url="{{ route('radiology.updateStatus', $radiology) }}">
                            <i class="fa-solid fa-play me-1"></i> Mark as In Progress
                        </button>
                    </div>
                </div>
                @endif

                {{-- Admin / Authorized Actions --}}
                @if($canEditRadiology || $canDeleteRadiology)
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-screwdriver-wrench me-2 text-danger"></i> Actions</h6>
                    </div>
                    <div class="card-body pt-0 d-flex flex-column gap-2">
                        @if($canEditRadiology)
                        <a href="{{ route('radiology.edit', $radiology) }}" class="btn btn-outline-secondary btn-sm text-start">
                            <i class="fa-solid fa-pen me-2"></i> Edit Request
                        </a>
                        @endif
                        @if($canDeleteRadiology)
                        <form action="{{ route('radiology.destroy', $radiology) }}" method="POST" class="delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn btn-outline-danger btn-sm text-start w-100 delete-btn">
                                <i class="fa-solid fa-trash me-2"></i> Delete Request
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endif

            </div>{{-- /col-lg-4 --}}
        </div>{{-- /row --}}
    </div>{{-- /container-fluid --}}
</div>{{-- /rad-screen-content --}}


{{-- ══════════════════════════════════════════════════════════════════
     PRINT DOCUMENT BLOCK — Self-contained flowable clinical document
══════════════════════════════════════════════════════════════════ --}}
<div id="printable-radiology-report" class="d-none d-print-block">

    {{-- 1. Hospital Header Block --}}
    <div class="rad-header-block">
        <div class="rad-accent-bar"></div>
        <div class="rad-header-content">
            {{-- Logo + Hospital Info --}}
            <div class="rad-hospital-info">
                @if($printLogo)
                <div class="rad-logo-wrap">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Hospital Logo" class="rad-logo-img">
                    @elseif($hosLogo)
                        <img src="{{ asset('storage/' . $hosLogo) }}" alt="Hospital Logo" class="rad-logo-img">
                    @else
                        <div class="rad-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                    @endif
                </div>
                @endif
                <div class="rad-hospital-text">
                    @if($printName && $hosName)
                        <h1 class="rad-hospital-name">{{ $hosName }}</h1>
                    @endif
                    @if($printAddress && $hosAddr)
                        <div class="rad-detail-line"><i class="fa-solid fa-location-dot me-1"></i>{{ $hosAddr }}</div>
                    @endif
                    @if($printContact)
                        <div class="rad-detail-line">
                            @if($hosPhone)<span><i class="fa-solid fa-phone me-1"></i>{{ $hosPhone }}</span>@endif
                            @if($hosEmail)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $hosEmail }}</span>@endif
                            @if($hosWeb)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $hosWeb }}</span>@endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @if($customHeader)
            <div class="rad-custom-header-text">{!! nl2br(e($customHeader)) !!}</div>
        @endif
        <div class="rad-header-divider"></div>

        {{-- Radiology Report Heading (below divider) --}}
        <div class="rad-report-heading">RADIOLOGY REPORT</div>
        <div class="rad-doc-meta-row">
            <span class="rad-meta-date"><i class="fa-regular fa-calendar me-1"></i>Date: {{ $requestDateFmt }}</span>
            <span class="rad-meta-ref">
                <strong>{{ $radiology->request_number }}</strong>
                @if($radiology->status == 'completed')
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1" style="-webkit-print-color-adjust:exact;print-color-adjust:exact">
                        <i class="fa-solid fa-circle-check me-1"></i> Completed
                    </span>
                @elseif($radiology->status == 'in_progress')
                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 ms-1" style="-webkit-print-color-adjust:exact;print-color-adjust:exact">
                        <i class="fa-solid fa-hourglass-half me-1"></i> In Progress
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1 d-print-none" style="-webkit-print-color-adjust:exact;print-color-adjust:exact">
                        <i class="fa-solid fa-hourglass-half me-1"></i> Pending
                    </span>
                @endif
            </span>
        </div>
    </div>{{-- /rad-header-block --}}

    {{-- 2. Patient & Clinical Attribution Grid --}}
    <div class="rad-info-grid">
        {{-- Patient Card --}}
        <div class="rad-info-card">
            <div class="rad-card-header-label">
                <span><i class="fa-solid fa-user me-1 text-theme"></i> PATIENT INFORMATION</span>
                <span class="rad-patient-badge">{{ $patientNumber }}</span>
            </div>
            <div class="rad-card-name">{{ $patientName }}</div>
            <div class="rad-card-meta-line">
                @if($patientAge)<span><i class="fa-solid fa-cake-candles me-1 text-muted"></i>{{ $patientAge }}</span>@endif
                @if($patientGender)<span class="ms-2"><i class="fa-solid fa-venus-mars me-1 text-muted"></i>{{ $patientGender }}</span>@endif
                @if($patientPhone)<span class="ms-2"><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $patientPhone }}</span>@endif
                @if($patientBlood)<span class="ms-2 badge bg-danger-subtle text-danger border border-danger-subtle" style="-webkit-print-color-adjust:exact;print-color-adjust:exact">Blood: {{ $patientBlood }}</span>@endif
            </div>
        </div>
        {{-- Clinical Attribution Card --}}
        <div class="rad-info-card rad-clinical-attribution-card">
            <div class="rad-card-header-label">
                <span><i class="fa-solid fa-user-doctor me-1 text-theme"></i> CLINICAL ATTRIBUTION</span>
                <span class="rad-badge-label">REFERRAL &amp; RADIOLOGY</span>
            </div>
            <div class="rad-card-name">{{ $requestingDoctor }}</div>
            <div class="rad-card-meta-line">
                @if($doctorSpecialty)<span><i class="fa-solid fa-stethoscope me-1 text-muted"></i>{{ $doctorSpecialty }}</span><span class="mx-1 text-muted">&middot;</span>@endif
                <span><i class="fa-solid fa-x-ray me-1 text-muted"></i>Tech: <strong>{{ $technicianName }}</strong></span>
            </div>
        </div>
    </div>{{-- /rad-info-grid --}}

    {{-- 3. Examination / Study Information Bar --}}
    <div class="rad-study-bar rad-clinical-notes-block">
        <span class="rad-study-bar-label"><i class="fa-solid fa-radiation me-1"></i> Examination:</span>
        <span class="rad-study-pill">
            <i class="fa-solid fa-circle-dot me-1"></i>{{ $serviceLabel }}
        </span>
        @if($radiology->service_name && $radiology->service_name !== $serviceLabel)
        <span class="rad-study-pill-secondary">{{ $radiology->service_name }}</span>
        @endif
        <span class="ms-auto rad-study-date text-muted d-print-none">
            <i class="fa-regular fa-calendar-check me-1"></i>Requested: {{ $requestDateFmt }}
            @if($completedDateFmt)
            &nbsp;&middot;&nbsp;<i class="fa-solid fa-check me-1"></i>Completed: {{ $completedDateFmt }}
            @endif
        </span>
    </div>

    {{-- 4. Clinical Notes / Indication --}}
    @if($radiology->clinical_notes)
    <div class="rad-section rad-findings-block">
        <div class="rad-section-title-wrap">
            <span class="rad-section-title"><i class="fa-solid fa-comment-medical me-1 text-theme"></i> CLINICAL INDICATION</span>
        </div>
        <div class="rad-content-box">
            {!! nl2br(e($radiology->clinical_notes)) !!}
        </div>
    </div>
    @endif

    {{-- 5. Report Results (always shown in print document, pending note if not completed) --}}
    @if($radiology->status == 'completed')

        {{-- Findings --}}
        @if($radiology->findings)
        <div class="rad-section rad-impression-block">
            <div class="rad-section-title-wrap">
                <span class="rad-section-title"><i class="fa-solid fa-microscope me-1 text-theme"></i> FINDINGS</span>
            </div>
            <div class="rad-content-box">
                {!! nl2br(e($radiology->findings)) !!}
            </div>
        </div>
        @endif

        {{-- Impression --}}
        @if($radiology->impression)
        <div class="rad-section rad-result-summary-block">
            <div class="rad-section-title-wrap">
                <span class="rad-section-title"><i class="fa-solid fa-square-poll-horizontal me-1 text-theme"></i> IMPRESSION / CONCLUSION</span>
            </div>
            <div class="rad-content-box rad-impression-box">
                {!! nl2br(e($radiology->impression)) !!}
            </div>
        </div>
        @endif

        {{-- Result Summary --}}
        @if($radiology->result_summary)
        <div class="rad-section rad-recommendations-block">
            <div class="rad-section-title-wrap">
                <span class="rad-section-title"><i class="fa-solid fa-clipboard-list me-1 text-theme"></i> RESULT SUMMARY</span>
            </div>
            <div class="rad-content-box">
                {!! nl2br(e($radiology->result_summary)) !!}
            </div>
        </div>
        @endif

        {{-- Recommendations & Notes side-by-side --}}
        @if($radiology->recommendations || $radiology->result_notes)
        <div class="rad-section rad-reco-grid-block">
            <div class="rad-reco-grid">
                @if($radiology->recommendations)
                <div class="rad-reco-col">
                    <div class="rad-section-title-wrap">
                        <span class="rad-section-title"><i class="fa-solid fa-notes-medical me-1 text-theme"></i> RECOMMENDATIONS</span>
                    </div>
                    <div class="rad-content-box">
                        {!! nl2br(e($radiology->recommendations)) !!}
                    </div>
                </div>
                @endif
                @if($radiology->result_notes)
                <div class="rad-reco-col">
                    <div class="rad-section-title-wrap">
                        <span class="rad-section-title"><i class="fa-solid fa-pen-to-square me-1 text-theme"></i> ADDITIONAL NOTES</span>
                    </div>
                    <div class="rad-content-box">
                        {!! nl2br(e($radiology->result_notes)) !!}
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Attached File Notice (print-visible) --}}
        @if($radiology->report_file)
        <div class="rad-section rad-attachment-notice">
            <i class="fa-solid fa-file-medical me-2 text-theme"></i>
            <span class="fw-semibold">Attached Scan / Report File:</span> {{ basename($radiology->report_file) }}
        </div>
        @endif

    @else
        {{-- Pending report notice in print --}}
        <div class="rad-section rad-pending-notice">
            <i class="fa-solid fa-hourglass-half me-2"></i>
            <em>Report results are pending. This document is a preliminary request record only.</em>
        </div>
    @endif

    {{-- 6. Signature / Authorization Section --}}
    <div class="rad-sig-section">
        <div class="rad-sig-grid">
            <div class="rad-sig-col">
                <div class="rad-sig-line"></div>
                <div class="rad-sig-name">{{ $technicianName }}</div>
                <div class="rad-sig-role">{{ $technicianRole }}</div>
                <div class="rad-sig-date">Reported / Verified</div>
            </div>
            <div class="rad-sig-col rad-sig-right">
                <div class="rad-sig-line"></div>
                <div class="rad-sig-name">{{ $requestingDoctor }}</div>
                <div class="rad-sig-role">{{ $doctorSpecialty ?? 'Requesting Physician' }}</div>
                <div class="rad-sig-date">Authorized / Approved</div>
            </div>
        </div>
    </div>

    {{-- 7. Print Footer (shared partial, read-only) --}}
    @include('partials.print_footer')

</div>{{-- /printable-radiology-report --}}


<style>
/* ════════════════════════════════════════════════════════════════
   HMS RADIOLOGY REPORT — UNIFIED DESIGN SYSTEM
   All classes prefixed .rad-* — zero overlap with .lab-* classes
════════════════════════════════════════════════════════════════ */

/* ─── CSS Variables ─────────────────────────────────────────────── */
:root {
    --rad-theme:       {{ $themeAccent }};
    --rad-dark:        {{ $themeDark }};
    --rad-light:       {{ $themeLight }};
    --rad-border:      #e5e7eb;
    --rad-bg-light:    #f9fafb;
    --rad-text:        #1f2937;
    --rad-muted:       #4b5563;
    --rad-section-gap: 1.15rem;
}

/* ─── Screen & Document Body Typography ─────────────────────────── */
.rad-screen-content,
#printable-radiology-report {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
    color: var(--rad-text);
    line-height: 1.45;
}

/* ─── Screen Icon Theme Color ────────────────────────────────────── */
.rad-screen-content .rad-icon-theme {
    color: var(--rad-theme) !important;
}

/* ─── Print Document Header ──────────────────────────────────────── */
.rad-header-block {
    margin-bottom: var(--rad-section-gap);
}

.rad-accent-bar {
    height: 4px;
    background: linear-gradient(90deg, var(--rad-theme) 0%, var(--rad-light) 50%, var(--rad-theme) 100%);
    border-radius: 2px;
    margin-bottom: 0.85rem;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rad-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.rad-hospital-info {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1;
    min-width: 0;
}

.rad-logo-wrap {
    flex-shrink: 0;
    max-height: 74px;
    max-width: 170px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.rad-logo-img {
    max-height: 74px !important;
    max-width: 170px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block;
}

.rad-logo-fallback {
    font-size: 2.8rem;
    color: var(--rad-theme);
    line-height: 1;
}

.rad-hospital-text {
    flex: 1;
    min-width: 0;
}

.rad-hospital-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--rad-dark);
    margin: 0 0 0.2rem 0;
    line-height: 1.2;
}

.rad-detail-line {
    font-size: 14px;
    color: var(--rad-muted);
    margin: 0.15rem 0 0 0;
    line-height: 1.35;
}

/* ─── Radiology Report Heading & Meta Row (below divider) ─────── */
.rad-report-heading {
    font-size: 22px;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--rad-dark);
    margin-top: 0.55rem;
    margin-bottom: 0.2rem;
}

.rad-doc-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: var(--rad-muted);
    margin-bottom: 0.25rem;
}

.rad-meta-date {
    /* left-aligned by flex default */
}

.rad-meta-ref {
    font-weight: 600;
    color: var(--rad-dark);
    text-align: right;
}

.rad-custom-header-text {
    margin-top: 0.5rem;
    padding: 0.4rem 0.75rem;
    background: var(--rad-bg-light);
    border: 1px solid var(--rad-border);
    border-radius: 4px;
    font-size: 0.82rem;
    text-align: center;
    color: var(--rad-text);
}

.rad-header-divider {
    height: 2px;
    background: linear-gradient(90deg, var(--rad-theme) 0%, var(--rad-border) 100%);
    margin-top: 0.75rem;
    border-radius: 1px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ─── 2-Column Info Grid ─────────────────────────────────────────── */
.rad-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem;
    margin-bottom: var(--rad-section-gap);
}

.rad-info-card {
    border: 1.5px solid var(--rad-border);
    border-radius: 6px;
    padding: 0.65rem 0.85rem;
    background: #ffffff;
    page-break-inside: avoid;
    break-inside: avoid;
}

.rad-card-header-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    color: var(--rad-muted);
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}

.rad-patient-badge {
    background: var(--rad-bg-light);
    color: var(--rad-dark);
    font-weight: 700;
    font-size: 11px;
    padding: 0.15rem 0.45rem;
    border-radius: 3px;
    border: 1px solid var(--rad-border);
}

.rad-badge-label {
    font-size: 11px;
    color: var(--rad-muted);
    font-weight: 600;
}

.rad-card-name {
    font-size: 16px;
    font-weight: 700;
    color: var(--rad-text);
    line-height: 1.25;
    margin-bottom: 0.2rem;
}

.rad-card-meta-line {
    font-size: 14px;
    color: var(--rad-muted);
    line-height: 1.35;
}

.text-theme {
    color: var(--rad-theme) !important;
}

/* ─── Study / Examination Bar ────────────────────────────────────── */
.rad-study-bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: var(--rad-bg-light);
    border: 1px solid var(--rad-border);
    border-radius: 6px;
    margin-bottom: var(--rad-section-gap);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rad-study-bar-label {
    font-size: 16px;
    font-weight: 700;
    color: var(--rad-muted);
    text-transform: uppercase;
}

.rad-study-pill {
    background: var(--rad-theme);
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    padding: 0.2rem 0.6rem;
    border-radius: 20px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rad-study-pill-secondary {
    background: var(--rad-bg-light);
    border: 1px solid var(--rad-border);
    color: var(--rad-text);
    font-size: 14px;
    padding: 0.2rem 0.6rem;
    border-radius: 20px;
}

.rad-study-date {
    font-size: 14px;
    margin-left: auto;
}

/* ─── Section Titles & Content Boxes ────────────────────────────── */
.rad-section {
    margin-bottom: var(--rad-section-gap);
    page-break-inside: avoid;
    break-inside: avoid;
}

.rad-section-title-wrap {
    margin-bottom: 0.35rem;
}

.rad-section-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--rad-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    display: block;
    page-break-after: avoid;
    break-after: avoid;
}

.rad-content-box {
    background: var(--rad-bg-light);
    border: 1px solid var(--rad-border);
    border-radius: 6px;
    padding: 0.65rem 0.85rem;
    font-size: 14px;
    color: var(--rad-text);
    line-height: 1.45;
    white-space: pre-wrap;
}

.rad-impression-box {
    border-left: 3.5px solid var(--rad-theme);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ─── Recommendations 2-Column Grid ─────────────────────────────── */
.rad-reco-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem;
}

.rad-reco-col {
    min-width: 0;
}

/* ─── Pending & Attachment Notices ──────────────────────────────── */
.rad-pending-notice {
    background: var(--rad-bg-light);
    border: 1px dashed var(--rad-border);
    border-radius: 6px;
    padding: 0.75rem 1rem;
    color: var(--rad-muted);
    font-size: 0.88rem;
    font-style: italic;
}

.rad-attachment-notice {
    background: var(--rad-bg-light);
    border: 1px solid var(--rad-border);
    border-radius: 6px;
    padding: 0.5rem 0.85rem;
    font-size: 0.85rem;
    color: var(--rad-text);
}

/* ─── Signature Section ──────────────────────────────────────────── */
.rad-sig-section {
    border-top: 1px dashed var(--rad-border);
    margin-top: 0;
    padding-top: var(--rad-section-gap);
    margin-bottom: var(--rad-section-gap);
    page-break-inside: avoid;
    break-inside: avoid;
}

.rad-sig-grid {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    width: 100%;
}

.rad-sig-col {
    flex: 1 1 0%;
    max-width: 48%;
    min-width: 0;
}

.rad-sig-right {
    text-align: right;
}

.rad-sig-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--rad-muted);
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 2.2rem;
}

.rad-sig-line {
    border-bottom: 1.5px solid #374151;
    width: 180px;
    max-width: 100%;
    margin-bottom: 0.35rem;
}

.rad-sig-right .rad-sig-line {
    margin-left: auto;
}

.rad-sig-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--rad-text);
    line-height: 1.25;
}

.rad-sig-role {
    font-size: 12px;
    color: var(--rad-muted);
    margin-top: 0.1rem;
    line-height: 1.3;
}

.rad-sig-date {
    font-size: 12px;
    color: var(--rad-muted);
    margin-top: 0.1rem;
    line-height: 1.3;
}

/* ─── Screen Signature Section ───────────────────────────────────── */
.rad-screen-sig-section {
    border: 1.5px solid var(--rad-border);
    border-radius: 6px;
    padding: 1rem 1.25rem;
    background: var(--rad-bg-light);
    margin-top: 0.5rem;
}

.rad-screen-sig-grid {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
}

.rad-screen-sig-col {
    flex: 0 0 48%;
    max-width: 48%;
}

.rad-screen-sig-right {
    text-align: right;
}

.rad-screen-sig-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--rad-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 1.8rem;
}

.rad-screen-sig-line {
    border-bottom: 1.5px dashed #9ca3af;
    width: 160px;
    margin-bottom: 0.35rem;
}

.rad-screen-sig-right .rad-screen-sig-line {
    margin-left: auto;
}

.rad-screen-sig-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--rad-text);
}

.rad-screen-sig-role {
    font-size: 12px;
    color: var(--rad-muted);
    margin-top: 0.1rem;
}

.rad-screen-sig-date {
    font-size: 12px;
    color: var(--rad-muted);
    margin-top: 0.1rem;
}

/* ─── Utility ────────────────────────────────────────────────────── */
.style-preserve-whitespace {
    white-space: pre-wrap;
}


/* ════════════════════════════════════════════════════════════════
   PRINT MEDIA RULES — FLOWABLE MULTI-PAGE BENCHMARK ARCHITECTURE
════════════════════════════════════════════════════════════════ */
@media print {
    /* 1. Complete Screen Chrome Suppression */
    #sidebarMenu,
    #sidebarOverlay,
    .sidebar,
    #app > nav,
    .navbar,
    .navbar-custom,
    .hms-footer,
    footer,
    #globalSystemFooter,
    .d-print-none,
    .btn,
    .modal,
    .alert {
        display: none !important;
    }

    /* 2. Reset Layout Container Hierarchy */
    body, html {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        height: auto !important;
        overflow: visible !important;
    }

    #app,
    #app > main,
    main,
    .container-fluid,
    .row,
    .col-lg-8,
    .col-lg-12 {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        flex: none !important;
        display: block !important;
    }

    /* 3. Sheet Margins — Browser & Printer Control Paper Size and Orientation */
    @page {
        margin: 5mm 6mm !important;
    }

    /* 4. Flowable Document Container (NOT absolute, NOT fixed) */
    #printable-radiology-report {
        display: block !important;
        position: relative !important;
        container-type: size !important;
        height: 100vh !important;
        overflow: visible !important;
        flex: none !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 2mm 3mm !important;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        color: #000000 !important;
        box-sizing: border-box !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 12.5px !important;
        line-height: 1.45 !important;
        --rad-section-gap: 1.15rem;
    }

    /* 5. Typography & Contrast Enforcement */
    #printable-radiology-report,
    #printable-radiology-report * {
        color: #000000 !important;
    }

    /* Preserve white text on colored backgrounds */
    #printable-radiology-report .rad-title-badge,
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .text-white,
    #printable-radiology-report .badge.text-white,
    #printable-radiology-report .badge.bg-danger,
    #printable-radiology-report .badge.bg-primary,
    #printable-radiology-report .badge.bg-success,
    #printable-radiology-report .badge.bg-dark,
    #printable-radiology-report .badge.bg-secondary:not(.bg-secondary-subtle),
    #printable-radiology-report .badge.bg-info:not(.bg-info-subtle) {
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Restore dynamic icon / theme colors in print */
    #printable-radiology-report .text-theme,
    #printable-radiology-report i.fa-solid,
    #printable-radiology-report i.fa-regular,
    #printable-radiology-report i.fa,
    #printable-radiology-report .fa-solid,
    #printable-radiology-report .fa-regular {
        color: var(--rad-theme) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Muted colors in print */
    #printable-radiology-report .text-muted,
    #printable-radiology-report .text-muted i,
    #printable-radiology-report i.text-muted,
    #printable-radiology-report .rad-detail-line,
    #printable-radiology-report .rad-date-tag,
    #printable-radiology-report .rad-card-meta-line,
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date,
    #printable-radiology-report .rad-study-bar-label,
    #printable-radiology-report .rad-section-title,
    #printable-radiology-report .print-footer {
        color: #4b5563 !important;
    }

    /* System Theme Colors Preserved in print */
    .rad-accent-bar,
    .rad-title-badge,
    .rad-study-pill {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background-color: var(--rad-theme) !important;
    }

    .rad-header-divider,
    .rad-impression-box {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rad-logo-fallback,
    .text-theme {
        color: var(--rad-theme) !important;
    }

    .badge {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* 6. Major Section Spacing (Print & Screen Unified: 1.15rem) */
    #printable-radiology-report .rad-header-block,
    #printable-radiology-report .rad-info-grid,
    #printable-radiology-report .rad-clinical-notes-block,
    #printable-radiology-report .rad-findings-block,
    #printable-radiology-report .rad-impression-block,
    #printable-radiology-report .rad-result-summary-block,
    #printable-radiology-report .rad-recommendations-block,
    #printable-radiology-report .rad-reco-grid-block,
    #printable-radiology-report .rad-section {
        margin-bottom: var(--rad-section-gap) !important;
    }

    #printable-radiology-report .rad-sig-section {
        margin-top: 0 !important;
        padding-top: var(--rad-section-gap) !important;
        margin-bottom: var(--rad-section-gap) !important;
    }

    #printable-radiology-report .rad-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-radiology-report .rad-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-radiology-report .rad-doc-meta-row,
    #printable-radiology-report .rad-meta-date,
    #printable-radiology-report .rad-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    #printable-radiology-report .rad-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-study-bar-label {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date {
        font-size: 12px !important;
    }
    #printable-radiology-report .rad-section-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-content-box {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-title {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .print-footer,
    #printable-radiology-report .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
        line-height: 1.35 !important;
    }
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }

    /* Clinical attribution hidden in print, grid expands to full width */
    #printable-radiology-report .rad-clinical-attribution-card {
        display: none !important;
    }
    #printable-radiology-report .rad-info-grid {
        grid-template-columns: 1fr !important;
    }

    /* 8. Multi-page protection */
    #printable-radiology-report .rad-info-grid {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #printable-radiology-report .rad-study-bar {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #printable-radiology-report .rad-section {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #printable-radiology-report .rad-sig-section {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #printable-radiology-report .rad-section-title {
        page-break-after: avoid !important;
        break-after: avoid !important;
    }

    #printable-radiology-report .print-footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}

/* ════════════════════════════════════════════════════════════════
   ADAPTIVE TYPOGRAPHY — Container Queries (No forced paper size)
   Font-size scales with container; spacing stays 1.15rem throughout
════════════════════════════════════════════════════════════════ */
@container (max-width: 780px) {
    #printable-radiology-report {
        font-size: 11.5px !important;
    }
}

@container (max-width: 500px) {
    #printable-radiology-report {
        font-size: 10.5px !important;
    }
    #printable-radiology-report .rad-info-grid {
        grid-template-columns: 1fr !important;
    }
    #printable-radiology-report .rad-reco-grid {
        grid-template-columns: 1fr !important;
    }
    #printable-radiology-report .rad-sig-grid {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        gap: 0.75rem !important;
        width: 100% !important;
    }
    #printable-radiology-report .rad-sig-col {
        flex: 1 1 0% !important;
        max-width: 48% !important;
        min-width: 0 !important;
    }
    #printable-radiology-report .rad-sig-title {
        font-size: 0.65rem !important;
        margin-bottom: 1.2rem !important;
    }
    #printable-radiology-report .rad-sig-line {
        width: 130px !important;
        max-width: 100% !important;
    }
    #printable-radiology-report .rad-sig-right {
        text-align: right !important;
    }
    #printable-radiology-report .rad-sig-right .rad-sig-line {
        margin-left: auto !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 0.82rem !important;
        word-break: break-word !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 0.68rem !important;
        word-break: break-word !important;
    }
}

/* ─── Adaptive Typography & Spacing: 4 Distinct Paper Modes ──────── */
/* Mode 1: A5 Landscape */
@container (min-width: 170mm) and (max-width: 239mm) and (max-height: 220mm) {
    #printable-radiology-report {
        font-size: 12px !important;
        padding: 2mm 3mm !important;
    }
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }
    #printable-radiology-report .rad-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.10rem !important;
    }
    #printable-radiology-report .rad-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.25 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
    }
    #printable-radiology-report .rad-doc-meta-row,
    #printable-radiology-report .rad-meta-date,
    #printable-radiology-report .rad-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    #printable-radiology-report .rad-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-study-bar-label {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date {
        font-size: 12px !important;
    }
    #printable-radiology-report .rad-section-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-content-box {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-title {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .print-footer,
    #printable-radiology-report .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
}

/* Mode 2: A4 Portrait */
@container (min-width: 170mm) and (min-height: 240mm) {
    #printable-radiology-report {
        font-size: 14px !important;
        padding: 3mm 4mm !important;
    }
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-radiology-report .rad-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-radiology-report .rad-detail-line {
        font-size: 14px !important;
        font-weight: 400 !important;
        line-height: 1.35 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
        text-align: center !important;
    }
    #printable-radiology-report .rad-doc-meta-row,
    #printable-radiology-report .rad-meta-date,
    #printable-radiology-report .rad-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-card-header-label {
        font-size: 12px !important;
        font-weight: 600 !important;
    }
    #printable-radiology-report .rad-card-name {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-card-meta-line {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-study-bar-label {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date {
        font-size: 14px !important;
    }
    #printable-radiology-report .rad-section-title {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-content-box {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-title {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .print-footer,
    #printable-radiology-report .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
}

/* Mode 3: A4 Landscape */
@container (min-width: 240mm) {
    #printable-radiology-report {
        font-size: 14px !important;
        padding: 3mm 4mm !important;
    }
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-radiology-report .rad-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-radiology-report .rad-detail-line {
        font-size: 14px !important;
        font-weight: 400 !important;
        line-height: 1.35 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
        text-align: center !important;
    }
    #printable-radiology-report .rad-doc-meta-row,
    #printable-radiology-report .rad-meta-date,
    #printable-radiology-report .rad-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-card-header-label {
        font-size: 12px !important;
        font-weight: 600 !important;
    }
    #printable-radiology-report .rad-card-name {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-card-meta-line {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-study-bar-label {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date {
        font-size: 14px !important;
    }
    #printable-radiology-report .rad-section-title {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-content-box {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-title {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-radiology-report .print-footer,
    #printable-radiology-report .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
}

/* ─── Reliable A4 Print Overrides ─── */
@media print and (min-width: 185mm) and (max-width: 215mm) and (orientation: portrait) {
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-radiology-report .rad-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-detail-line,
    #printable-radiology-report .rad-card-meta-line,
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date,
    #printable-radiology-report .rad-content-box {
        font-size: 14px !important;
    }
    #printable-radiology-report .rad-card-name,
    #printable-radiology-report .rad-study-bar-label,
    #printable-radiology-report .rad-section-title {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 12px !important;
    }
}

@media print and (min-width: 265mm) {
    #printable-radiology-report .rad-logo-wrap,
    #printable-radiology-report .rad-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-radiology-report .rad-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-detail-line,
    #printable-radiology-report .rad-card-meta-line,
    #printable-radiology-report .rad-study-pill,
    #printable-radiology-report .rad-study-pill-secondary,
    #printable-radiology-report .rad-study-date,
    #printable-radiology-report .rad-content-box {
        font-size: 14px !important;
    }
    #printable-radiology-report .rad-card-name,
    #printable-radiology-report .rad-study-bar-label,
    #printable-radiology-report .rad-section-title {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-radiology-report .rad-sig-role,
    #printable-radiology-report .rad-sig-date {
        font-size: 12px !important;
    }
}
}
</style>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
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
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Delete Request?',
            text: "This radiology request and all associated report data will be deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

    // Status Update (Mark as In Progress via dedicated updateStatus endpoint)
    $('#showMarkInProgressBtn').on('click', function() {
        const btn = $(this);
        const url = btn.data('url');
        btn.prop('disabled', true);
        $.ajax({
            url: url,
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', status: 'in_progress' },
            success: function(res) {
                if (res && res.success) {
                    window.location.reload();
                } else {
                    btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false);
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not update status.';
                Swal.fire({ icon: 'error', title: 'Unauthorized / Failed', text: msg });
            }
        });
    });

    // Auto print if parameter exists
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('print') === 'true') {
        window.print();
    }
});
</script>
@endpush
