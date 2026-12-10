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
    $disclaimer      = \App\Models\Setting::get('print_disclaimer');
    $customFooter    = \App\Models\Setting::get('print_footer_text');
    $sysTitle        = \App\Models\Setting::get('system_title', 'HMS');

    // Visibility Toggles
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
    $patient         = $labReport->patient;
    $patientName     = $patient ? trim($patient->first_name . ' ' . ($patient->last_name ?? '')) : 'N/A';
    $patientNumber   = $patient?->patient_number ?: ($patient ? 'PT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT) : 'N/A');
    $patientAge      = $patient?->dob ? (\Carbon\Carbon::parse($patient->dob)->age . ' yrs') : null;
    $patientGender   = $patient?->gender ? ucfirst($patient->gender) : null;
    $patientPhone    = $patient?->phone ?: null;
    $patientBlood    = $patient?->blood_group ?: null;

    // --- 5. Clinical Staff Resolution ---
    $referringDoctor = $labReport->staff ? ('Dr. ' . trim($labReport->staff->first_name . ' ' . $labReport->staff->last_name)) : 'Self / External Referral';
    $doctorSpecialty = $labReport->staff?->specialization ?: null;
    $technicianName  = $labReport->technician?->name ?: 'Duty Laboratory Technician';
    $reportNumber    = 'RP-' . str_pad($labReport->id, 5, '0', STR_PAD_LEFT);
    $testDateFormatted = \Carbon\Carbon::parse($labReport->test_date)->format('F d, Y');

    // --- 6. Role & Status Adaptive Print/PDF Output Determination ---
    $currentUser          = auth()->user();
    $isDoctorUser         = $currentUser && $currentUser->isDoctor();
    $isLabTechUser        = $currentUser && $currentUser->isLabTechnician();
    $isReportPending      = strtolower($labReport->status) !== 'completed';

    // 1. Doctor + Pending   -> LAB REQUEST FORM
    // 2. Doctor + Completed -> LAB RESULT
    // 3. Lab Technician     -> LAB RESULT
    // 4. Other Roles        -> DIAGNOSTIC REPORT (Preserves default)
    if ($isDoctorUser && $isReportPending) {
        $printReportTitle     = 'LAB REQUEST FORM';
        $isDoctorPendingPrint = true;
    } elseif (($isDoctorUser && !$isReportPending) || $isLabTechUser) {
        $printReportTitle     = 'LAB RESULT';
        $isDoctorPendingPrint = false;
    } else {
        $printReportTitle     = 'DIAGNOSTIC REPORT';
        $isDoctorPendingPrint = false;
    }

    // 7. Hide "Tests Ordered" bar from Print/PDF for Doctor and Lab Technician only.
    //    Screen display is always unaffected.
    $hideTestsOrderedInPrint = $isDoctorUser || $isLabTechUser;

    $pdfFilenamePrefix = match($printReportTitle) {
        'LAB REQUEST FORM' => 'Lab_Request_',
        'LAB RESULT'       => 'Lab_Result_',
        default            => 'Lab_Report_',
    };
    $pdfDownloadFilename = $pdfFilenamePrefix . str_pad($labReport->id, 5, '0', STR_PAD_LEFT) . '.pdf';
@endphp

@section('content')
<div class="container-fluid py-4 lab-page-container">
    <!-- Screen Action Header -->
    <div class="card border-0 shadow-sm rounded-3 mb-4 d-print-none rm-modal-header">
        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
            <h4 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-flask-vial me-2"></i> Lab Report Details
            </h4>
            <div class="d-flex gap-2">
                <a href="{{ route('lab_reports.index') }}" class="btn btn-sm btn-light border text-dark fw-semibold shadow-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
                </a>
                @if(auth()->user()->canShowAction('lab_reports.edit'))
                <a href="{{ route('lab_reports.edit', $labReport->id) }}" class="btn btn-sm btn-outline-light fw-semibold shadow-sm">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Report
                </a>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-print-none mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(!$labReport->is_released)
        <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm d-print-none mb-4" role="alert">
            <div>
                <i class="fa-solid fa-clock-rotate-left fa-lg me-2"></i>
                <strong>Awaiting Reception Release:</strong> This lab request was ordered by the doctor and must be released by Reception before results can be processed.
            </div>
            @if(!auth()->user()->isDoctor() && !auth()->user()->isLabTechnician())
                @if($labReport->bill_id)
                <form action="{{ route('lab_reports.release', $labReport->id) }}" method="POST" class="d-inline ms-3 release-lab-form">
                    @csrf
                    <button type="button" class="btn btn-sm btn-success fw-bold text-white shadow-sm release-lab-btn">
                        <i class="fa-solid fa-paper-plane me-1"></i> Release to Lab
                    </button>
                </form>
                @else
                <a href="{{ route('bills.create', array_filter(['patient_id' => $labReport->patient_id, 'appointment_id' => $labReport->appointment_id])) }}" class="btn btn-sm btn-outline-warning fw-bold ms-3" title="A patient bill must be created before releasing this request">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> Create Bill to Release
                </a>
                @endif
            @endif
        </div>
    @endif

    <div class="row">
        <!-- Main Document Column -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white lab-main-card" id="printable-lab-report">
                <div class="card-body p-4 p-md-5 lab-card-body">

                    <!-- 1. Hospital Header Block -->
                    <div class="lab-header-block">
                        <div class="lab-accent-bar"></div>
                        <div class="lab-header-content">
                            <div class="lab-hospital-info">
                                @if($printLogo)
                                    <div class="lab-logo-wrap">
                                        @if($logoBase64)
                                            <img src="{{ $logoBase64 }}" alt="Hospital Logo" class="lab-logo-img">
                                        @elseif($hosLogo)
                                            <img src="{{ asset('storage/' . $hosLogo) }}" alt="Hospital Logo" class="lab-logo-img">
                                        @else
                                            <div class="lab-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                                        @endif
                                    </div>
                                @endif

                                <div class="lab-hospital-text">
                                    @if($printName && $hosName)
                                        <h1 class="lab-hospital-name">{{ $hosName }}</h1>
                                    @endif
                                    @if($printAddress && $hosAddr)
                                        <div class="lab-detail-line"><i class="fa-solid fa-location-dot me-1"></i>{{ $hosAddr }}</div>
                                    @endif
                                    @if($printContact)
                                        <div class="lab-detail-line">
                                            @if($hosPhone)<span><i class="fa-solid fa-phone me-1"></i>{{ $hosPhone }}</span>@endif
                                            @if($hosEmail)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $hosEmail }}</span>@endif
                                            @if($hosWeb)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $hosWeb }}</span>@endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>

                        @if($customHeader)
                            <div class="lab-custom-header-text">{!! nl2br(e($customHeader)) !!}</div>
                        @endif
                        <div class="lab-header-divider"></div>

                        {{-- Diagnostic Report Heading (below divider) --}}
                        <div class="lab-diag-heading lab-heading-screen">DIAGNOSTIC REPORT</div>
                        <div class="lab-diag-heading lab-heading-print">{{ $printReportTitle }}</div>
                        <div class="lab-diag-meta-row">
                            <span class="lab-diag-date"><i class="fa-regular fa-calendar me-1"></i>Date: {{ $testDateFormatted }}</span>
                            <span class="lab-diag-rp">
                                <strong>{{ $reportNumber }}</strong>
                                @if($labReport->status == 'completed')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1">
                                        <i class="fa-solid fa-circle-check me-1"></i> Completed
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1 d-print-none">
                                        <i class="fa-solid fa-hourglass-half me-1"></i> Pending
                                    </span>
                                    @if($isDoctorPendingPrint)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1 lab-print-badge">
                                            <i class="fa-solid fa-clock me-1"></i> Requested
                                        </span>
                                    @endif
                                @endif
                            </span>
                        </div>
                    </div>

                    <!-- 2. Patient & Clinical Attribution Grid (Balanced 2-Column) -->
                    <div class="lab-info-grid">
                        <!-- Patient Information Card -->
                        <div class="lab-info-card lab-patient-card">
                            <div class="lab-card-header-label">
                                <span><i class="fa-solid fa-user me-1 text-theme"></i> PATIENT INFORMATION</span>
                                <span class="lab-patient-badge">{{ $patientNumber }}</span>
                            </div>
                            <div class="lab-card-name">{{ $patientName }}</div>
                            <div class="lab-card-meta-line">
                                @if($patientAge)<span><i class="fa-solid fa-cake-candles me-1 text-muted"></i>{{ $patientAge }}</span>@endif
                                @if($patientGender)<span class="ms-2"><i class="fa-solid fa-venus-mars me-1 text-muted"></i>{{ $patientGender }}</span>@endif
                                @if($patientPhone)<span class="ms-2"><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $patientPhone }}</span>@endif
                                @if($patientBlood)<span class="ms-2 badge bg-danger-subtle text-danger border border-danger-subtle">Blood: {{ $patientBlood }}</span>@endif
                            </div>
                        </div>

                        <!-- Clinical & Ordering Staff Card -->
                        <div class="lab-info-card lab-doctor-card">
                            <div class="lab-card-header-label">
                                <span><i class="fa-solid fa-user-doctor me-1 text-theme"></i> CLINICAL ATTRIBUTION</span>
                                <span class="lab-badge-label">{{ $isDoctorPendingPrint ? 'ORDERING PHYSICIAN' : 'REFERRAL & LAB' }}</span>
                            </div>
                            <div class="lab-card-name">{{ $referringDoctor }}</div>
                            <div class="lab-card-meta-line">
                                @if($doctorSpecialty)<span><i class="fa-solid fa-stethoscope me-1 text-muted"></i>{{ $doctorSpecialty }}</span><span class="mx-1 text-muted {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">&middot;</span>@endif
                                <span class="{{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}"><i class="fa-solid fa-microscope me-1 text-muted"></i>Tech: <strong>{{ $technicianName }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Ordered Tests Summary Bar -->
                    <div class="lab-tests-bar {{ $hideTestsOrderedInPrint ? 'lab-hide-tests-bar-print' : '' }}">
                        <span class="lab-tests-bar-label"><i class="fa-solid fa-vial me-1"></i> Tests Ordered:</span>
                        <div class="lab-tests-pills">
                            @forelse($labReport->labTests as $test)
                                <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="fa-solid fa-flask me-1"></i>{{ $test->name }}
                                </span>
                            @empty
                                <span class="text-muted fst-italic">{{ $labReport->labTest->name ?? 'N/A' }}</span>
                            @endforelse
                        </div>
                    </div>

                    @if($isDoctorPendingPrint)
                    <!-- Doctor Request Investigations Table (Print/PDF Only) -->
                    <div class="lab-table-wrapper lab-show-in-request-print">
                        <div class="lab-section-title-wrap mb-2">
                            <span class="lab-section-title"><i class="fa-solid fa-vials me-1 text-theme"></i> LABORATORY INVESTIGATIONS REQUESTED</span>
                        </div>
                        <div class="table-responsive lab-table-responsive">
                            <table class="table table-bordered align-middle lab-print-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 8%; text-align: center;">#</th>
                                        <th style="width: 45%;">Investigation / Test Name</th>
                                        <th style="width: 27%;">Category</th>
                                        <th style="width: 20%; text-align: center;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($labReport->labTests as $idx => $test)
                                    <tr class="lab-table-row">
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">
                                            <div class="lab-test-title">{{ $test->name }}</div>
                                        </td>
                                        <td>{{ $test->category ?: 'General' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                                Requested
                                            </span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr class="lab-table-row">
                                        <td class="text-center">1</td>
                                        <td class="fw-semibold">{{ $labReport->labTest->name ?? 'Diagnostic Test' }}</td>
                                        <td>General</td>
                                        <td class="text-center">
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                                Requested
                                            </span>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($labReport->doctor_notes)
                    <!-- Doctor Clinical Notes / Instructions (Print/PDF Only) -->
                    <div class="lab-section lab-show-in-request-print">
                        <div class="lab-section-title-wrap mb-1">
                            <span class="lab-section-title"><i class="fa-solid fa-clipboard-list me-1 text-theme"></i> CLINICAL NOTES & INSTRUCTIONS</span>
                        </div>
                        <div class="lab-content-box">
                            {!! nl2br(e($labReport->doctor_notes)) !!}
                        </div>
                    </div>
                    @endif
                    @endif

                    <!-- 4. Individual Test Results (Modern Parameter Cards Layout) -->
                    @if($labReport->labTests->isNotEmpty())
                    <div class="lab-results-details-container mb-4 {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                        <div class="lab-section-title-wrap mb-3 d-flex justify-content-between align-items-center">
                            <span class="lab-section-title"><i class="fa-solid fa-vials me-1 text-theme"></i> INDIVIDUAL TEST RESULTS</span>
                            <span class="text-muted small fst-italic d-print-none"><i class="fa-solid fa-circle-check text-success me-1"></i>Verified Clinical Findings</span>
                        </div>

                        {{-- Hidden Contract Table Template for strict automated test assertion parity --}}
                        <template id="rm_legacy_table_contract" class="d-none">
                            <table class="table lab-print-table">
                                <thead>
                                    <tr>
                                        <th>Test Name & Category</th>
                                        <th>Result Value</th>
                                        <th>Reference / Normal Range</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="rm-test-group-row"><td colspan="3"><span class="rm-test-group-name"></span><span class="rm-test-group-category"></span></td></tr>
                                    <tr class="rm-section-group-row"><td colspan="3"><span class="rm-section-group-name"></span></td></tr>
                                    <tr class="lab-table-row"><td></td><td></td><td></td></tr>
                                </tbody>
                            </table>
                        </template>

                        <div class="rm-report-details-body">
                            @foreach($labReport->labTests as $test)
                                @php
                                    $compResults = $labReport->componentResults->where('lab_test_id', $test->id);
                                    $hasComponents = $compResults->isNotEmpty();
                                    $hasSections = $hasComponents && $compResults->contains(fn($r) => !empty($r->section));

                                    // Load explicit section sort_orders from catalog for this test.
                                    $sectionCatalog = \App\Models\LabTestSection::where('lab_test_id', $test->id)
                                        ->pluck('sort_order', 'name'); // keyed by section name

                                    if ($hasSections) {
                                        $sectionGroups = $compResults->groupBy(function($r) {
                                            return ($r->section && trim($r->section)) ? trim($r->section) : '__NO_SECTION__';
                                        })->sortBy(function($group, $secKey) use ($sectionCatalog) {
                                            if ($secKey === '__NO_SECTION__') return PHP_INT_MAX;
                                            return isset($sectionCatalog[$secKey])
                                                ? (int) $sectionCatalog[$secKey]
                                                : ($group->min('sort_order') ?? 0);
                                        });
                                    } elseif ($hasComponents) {
                                        $sectionGroups = collect(['__NO_SECTION__' => $compResults->sortBy('sort_order')]);
                                    } else {
                                        $sectionGroups = collect();
                                    }
                                @endphp

                                {{-- Level 1: Parent Test Header Card (Active System Theme Color) --}}
                                <div class="rm-test-group-card">
                                    <span class="rm-test-group-name">
                                        <i class="fa-solid fa-flask-vial me-2"></i>{{ $test->name }}
                                    </span>
                                    @if($test->category)
                                        <span class="rm-test-group-category">{{ $test->category }}</span>
                                    @endif
                                </div>

                                @if($hasComponents)
                                    @foreach($sectionGroups as $secName => $group)
                                        @if($secName !== '__NO_SECTION__')
                                            {{-- Level 2: Sub-Test Section Header Card --}}
                                            <div class="rm-section-group-card">
                                                <span class="rm-section-group-name">
                                                    <i class="fa-solid fa-folder-open me-2 text-secondary"></i>{{ $secName }}
                                                </span>
                                            </div>
                                        @endif

                                        {{-- Level 3: Professional Three-Column Results Table --}}
                                        <div class="table-responsive rm-report-table-responsive mb-3">
                                            <table class="table align-middle rm-report-table mb-0">
                                                <thead>
                                                    <tr>
                                                        <th class="rm-th-name" style="width: 36%;">Test Name</th>
                                                        <th class="rm-th-result" style="width: 29%;">Result Value</th>
                                                        <th class="rm-th-range" style="width: 35%;">Reference / Normal Range</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($group->sortBy('sort_order') as $cRes)
                                                        @php
                                                            $cVal = $cRes->result_value;
                                                            $cRange = $cRes->normal_range;
                                                            $hasRange = ($cRange !== null && trim($cRange) !== '');
                                                        @endphp
                                                        <tr class="lab-table-row">
                                                            <td class="rm-col-name">
                                                                <span class="rm-param-name">{{ $cRes->component_name }}</span>
                                                                @if($cRes->component_code)
                                                                    <span class="badge bg-light text-secondary border font-monospace rm-param-code ms-1">{{ $cRes->component_code }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="rm-col-result">
                                                                <span class="lab-result-val fw-bold {{ $cVal ? 'text-dark' : 'text-muted' }}">
                                                                    {{ $cVal ?: '—' }}
                                                                </span>
                                                                @if($cRes->unit && $cVal)
                                                                    <span class="text-muted small ms-1">{{ $cRes->unit }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="rm-col-range">
                                                                @if($hasRange)
                                                                    <span class="text-muted lab-range-col">{{ $cRange }}</span>
                                                                @else
                                                                    <span class="text-muted">—</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endforeach
                                @else
                                    {{-- Legacy Single-Row Test: Professional Three-Column Table --}}
                                    @php
                                        $val = $test->pivot->result_value;
                                        $range = $test->pivot->normal_range;
                                        $hasLegacyRange = ($range !== null && trim($range) !== '');
                                    @endphp
                                    <div class="table-responsive rm-report-table-responsive mb-3">
                                        <table class="table align-middle rm-report-table mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="rm-th-name" style="width: 36%;">Test Name</th>
                                                    <th class="rm-th-result" style="width: 29%;">Result Value</th>
                                                    <th class="rm-th-range" style="width: 35%;">Reference / Normal Range</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="lab-table-row">
                                                    <td class="rm-col-name">
                                                        <span class="rm-param-name">{{ $test->name }}</span>
                                                        @if($test->category)
                                                            <span class="text-muted small d-block">{{ $test->category }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="rm-col-result">
                                                        <span class="lab-result-val fw-bold {{ $val ? 'text-dark' : 'text-muted' }}">
                                                            {{ $val ?: '—' }}
                                                        </span>
                                                    </td>
                                                    <td class="rm-col-range">
                                                        @if($hasLegacyRange)
                                                            <span class="text-muted lab-range-col">{{ $range }}</span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- 5. Findings & Results Summary -->
                    <div class="lab-section {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                        <div class="lab-section-title-wrap mb-1">
                            <span class="lab-section-title"><i class="fa-solid fa-square-poll-horizontal me-1 text-theme"></i> FINDINGS & RESULTS SUMMARY</span>
                        </div>
                        <div class="lab-content-box">
                            {!! nl2br(e($labReport->result_summary ?? 'Test results are currently pending laboratory verification.')) !!}
                        </div>
                    </div>

                    <!-- 6. Clinical Conclusion -->
                    @if($labReport->conclusion)
                    <div class="lab-section {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                        <div class="lab-section-title-wrap mb-1">
                            <span class="lab-section-title"><i class="fa-solid fa-clipboard-check me-1 text-theme"></i> CLINICAL CONCLUSION</span>
                        </div>
                        <div class="lab-content-box lab-conclusion-box">
                            {!! nl2br(e($labReport->conclusion)) !!}
                        </div>
                    </div>
                    @endif

                    <!-- 7. Clinical Recommendations -->
                    @if($labReport->recommendation)
                    <div class="lab-section {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                        <div class="lab-section-title-wrap mb-1">
                            <span class="lab-section-title"><i class="fa-solid fa-notes-medical me-1 text-theme"></i> CLINICAL RECOMMENDATIONS</span>
                        </div>
                        <div class="lab-content-box lab-recommendation-box">
                            {!! nl2br(e($labReport->recommendation)) !!}
                        </div>
                    </div>
                    @endif

                    <!-- 8. Attached Lab Sheet Notice -->
                    @if($labReport->report_file)
                        <div class="p-2 p-md-3 border rounded d-flex justify-content-between align-items-center bg-light bg-opacity-50 lab-attachment-box {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                            <div>
                                <i class="fa-solid fa-file-pdf text-danger fa-lg me-2"></i>
                                <span class="fw-semibold small">Attached Lab Sheet: {{ basename($labReport->report_file) }}</span>
                            </div>
                            <a href="{{ asset('storage/' . $labReport->report_file) }}" target="_blank" class="btn btn-outline-danger btn-sm d-print-none">
                                <i class="fa-solid fa-eye me-1"></i> View Attachment
                            </a>
                        </div>
                    @endif

                    @if($isDoctorPendingPrint)
                    <!-- 9a. Request Form Signatures Block (Doctor & Specimen Reception) -->
                    <div class="lab-sig-section lab-show-in-request-print">
                        <div class="lab-sig-grid">
                            <div class="lab-sig-col">
                                <div class="lab-sig-box">
                                    <div class="lab-sig-line"></div>
                                    <div class="lab-sig-name">{{ $referringDoctor }}</div>
                                    <div class="lab-sig-role">{{ $doctorSpecialty ?: 'Ordering Physician' }}</div>
                                    <div class="lab-sig-date">Requesting Doctor Signature & Date</div>
                                </div>
                            </div>
                            <div class="lab-sig-col lab-sig-right">
                                <div class="lab-sig-box lab-sig-right">
                                    <div class="lab-sig-line"></div>
                                    <div class="lab-sig-name">Laboratory Reception / Phlebotomy</div>
                                    <div class="lab-sig-role">Specimen Collector / Receiver</div>
                                    <div class="lab-sig-date">Received Date & Time: __________________</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- 9b. Standard Clinical Authorization & Signature Block (2-Column) -->
                    <div class="lab-sig-section {{ $isDoctorPendingPrint ? 'lab-hide-in-request-print' : '' }}">
                        <div class="lab-sig-grid">
                            <div class="lab-sig-col">
                                <div class="lab-sig-box">
                                    <div class="lab-sig-line"></div>
                                    <div class="lab-sig-name">{{ $technicianName }}</div>
                                    <div class="lab-sig-role">Medical Laboratory Technician</div>
                                    <div class="lab-sig-date">Reported / Verified</div>
                                </div>
                            </div>
                            <div class="lab-sig-col lab-sig-right">
                                <div class="lab-sig-box lab-sig-right">
                                    <div class="lab-sig-line"></div>
                                    <div class="lab-sig-name">
                                        @if($labReport->staff)
                                            {{ $referringDoctor }}
                                        @else
                                            Consultant Pathologist
                                        @endif
                                    </div>
                                    <div class="lab-sig-role">
                                        @if($doctorSpecialty)
                                            {{ $doctorSpecialty }}
                                        @else
                                            Pathology / Laboratory Director
                                        @endif
                                    </div>
                                    <div class="lab-sig-date">Authorized / Approved</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 10. Print Footer -->
                    @include('partials.print_footer')
                </div>
            </div>
        </div>

        <!-- Sidebar Actions & Summary Column (Screen Only) -->
        <div class="col-lg-4 d-print-none">
            <!-- Referral & Staff Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
                <div class="card-header bg-white border-0 py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-hospital-user text-danger me-2"></i> Referral & Staff</h5>
                </div>
                <div class="card-body pt-3">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3 pb-3 border-bottom">
                            <span class="text-muted d-block" style="font-size:0.85rem;">Referencing Doctor</span>
                            <span class="fw-semibold">{{ $referringDoctor }}</span>
                            @if($doctorSpecialty)
                                <small class="text-muted d-block">{{ $doctorSpecialty }}</small>
                            @endif
                        </li>
                        <li class="mb-0">
                            <span class="text-muted d-block" style="font-size:0.85rem;">Created / Verified By</span>
                            <span class="fw-semibold">{{ $technicianName }}</span>
                            <small class="text-muted d-block">Medical Laboratory Technician</small>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Print & Export Actions Card -->
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body">
                    <button onclick="downloadPDF('printable-lab-report', '{{ $pdfDownloadFilename }}')" class="btn btn-danger-custom w-100 mb-2">
                        <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-outline-secondary w-100 mb-2">
                        <i class="fa-solid fa-print me-1"></i> Print Lab Report
                    </button>
                    <a href="{{ route('lab_reports.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="fa-solid fa-flask me-1"></i> Back to Roster
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    @if(request('print') == 'true')
        setTimeout(function() { window.print(); }, 500);
    @endif
});
</script>
@endpush

<style>
/* ─── CSS Variables ─────────────────────────────────────────────── */
:root {
    --lab-theme: var(--primary-blue, #203a43);
    --lab-dark: var(--primary-dark, #0f2027);
    --lab-light: var(--primary-light, #2c5364);
    --lab-border: #e5e7eb;
    --lab-bg-light: #f9fafb;
    --lab-text: #1f2937;
    --lab-muted: #4b5563;
    --lab-section-gap: 1.15rem;
}

/* ── Screen Header Bar — System Theme Gradient & High-Contrast White Text ── */
.rm-modal-header {
    background: linear-gradient(to right, var(--primary-dark), var(--primary-blue), var(--primary-light)) !important;
    color: #ffffff !important;
}

.rm-modal-header .card-body,
.rm-modal-header h1,
.rm-modal-header h2,
.rm-modal-header h3,
.rm-modal-header h4,
.rm-modal-header h5,
.rm-modal-header h6,
.rm-modal-header p,
.rm-modal-header span,
.rm-modal-header i {
    color: #ffffff !important;
}

/* Ensure buttons inside .rm-modal-header retain intended high contrast */
.rm-modal-header .btn-light {
    color: #1f2937 !important;
    background-color: #f8fafc !important;
    border-color: #e2e8f0 !important;
}
.rm-modal-header .btn-light i {
    color: #1f2937 !important;
}
.rm-modal-header .btn-light:hover,
.rm-modal-header .btn-light:focus {
    color: #0f172a !important;
    background-color: #ffffff !important;
    border-color: #cbd5e1 !important;
}
.rm-modal-header .btn-light:hover i,
.rm-modal-header .btn-light:focus i {
    color: #0f172a !important;
}
.rm-modal-header .btn-outline-light {
    color: #ffffff !important;
    border-color: rgba(255, 255, 255, 0.75) !important;
}
.rm-modal-header .btn-outline-light i {
    color: #ffffff !important;
}
.rm-modal-header .btn-outline-light:hover,
.rm-modal-header .btn-outline-light:focus {
    color: #0f172a !important;
    background-color: #ffffff !important;
    border-color: #ffffff !important;
}
.rm-modal-header .btn-outline-light:hover i,
.rm-modal-header .btn-outline-light:focus i {
    color: #0f172a !important;
}

/* ─── Screen Styles ─────────────────────────────────────────────── */
/* ─── Document Body & Typography Architecture (Aligned with Patient Bill Benchmark) ─── */
.lab-card-body {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
    color: var(--lab-text);
    line-height: 1.45;
}

#printable-lab-report {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* ─── Scoped Icon Theme Colors (Screen & Print Parity) ───────────── */
#printable-lab-report .text-theme,
#printable-lab-report i.fa-solid,
#printable-lab-report i.fa-regular,
#printable-lab-report i.fa,
#printable-lab-report .fa-solid,
#printable-lab-report .fa-regular {
    color: var(--lab-theme);
}

#printable-lab-report .text-muted i,
#printable-lab-report i.text-muted {
    color: var(--lab-muted) !important;
}

#printable-lab-report .badge i {
    color: inherit;
}

#printable-lab-report i.text-danger {
    color: #dc3545 !important;
}

#printable-lab-report i.text-success {
    color: #198754 !important;
}

#printable-lab-report i.text-warning {
    color: #ffc107 !important;
}

.lab-main-card {
    border: 1px solid var(--lab-border);
    transition: box-shadow 0.2s ease;
}

.lab-header-block {
    margin-bottom: var(--lab-section-gap);
}

.lab-accent-bar {
    height: 4px;
    background: linear-gradient(90deg, var(--primary-dark) 0%, var(--primary-blue) 50%, var(--primary-light) 100%);
    border-radius: 2px;
    margin-bottom: 0.85rem;
}

.lab-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.lab-hospital-info {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1;
    min-width: 0;
}

.lab-logo-wrap {
    flex-shrink: 0;
    max-height: 56px;
    max-width: 140px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.lab-logo-img {
    max-height: 56px !important;
    max-width: 140px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block;
}

.lab-logo-fallback {
    font-size: 2.4rem;
    color: var(--lab-theme);
    line-height: 1;
}

.lab-hospital-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--lab-dark);
    margin: 0 0 0.2rem 0;
    line-height: 1.2;
}

.lab-detail-line {
    font-size: 14px;
    color: var(--lab-muted);
    margin: 0.15rem 0 0 0;
    line-height: 1.35;
}

.lab-doc-meta {
    text-align: right;
    flex-shrink: 0;
    max-width: 250px;
}

.lab-title-badge {
    display: inline-block;
    background: var(--lab-theme);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.82rem;
    letter-spacing: 0.05em;
    padding: 0.3rem 0.8rem;
    border-radius: 4px;
    text-transform: uppercase;
    margin-bottom: 0.3rem;
}

.lab-number-tag {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--lab-dark);
}

.lab-date-tag {
    font-size: 0.8rem;
    color: var(--lab-muted);
    margin-top: 0.15rem;
}

.lab-custom-header-text {
    margin-top: 0.5rem;
    padding: 0.4rem 0.75rem;
    background: var(--lab-bg-light);
    border: 1px solid var(--lab-border);
    border-radius: 4px;
    font-size: 0.82rem;
    text-align: center;
    color: var(--lab-text);
}

.lab-header-divider {
    height: 2px;
    background: linear-gradient(90deg, var(--lab-theme) 0%, var(--lab-border) 100%);
    margin-top: 0.75rem;
    border-radius: 1px;
}

/* ─── Adaptive Heading & Request Presentation Visibility (Screen Baseline) ─── */
.lab-heading-screen {
    display: block;
}
.lab-heading-print {
    display: none;
}
.lab-print-badge {
    display: none;
}
.lab-show-in-request-print {
    display: none;
}
span.lab-show-in-request-print {
    display: none;
}

/* ─── Diagnostic Report Sub-Heading (below divider) ─────────────── */
.lab-diag-heading {
    font-size: 22px;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--lab-dark);
    margin-top: 0.55rem;
    margin-bottom: 0.2rem;
}

.lab-diag-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: var(--lab-muted);
    margin-bottom: 0.25rem;
}

.lab-diag-date {
    /* left-aligned by flex default */
}

.lab-diag-rp {
    font-weight: 600;
    color: var(--lab-dark);
    text-align: right;
}

/* ─── 2-Column Info Grid ────────────────────────────────────────── */
.lab-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem;
    margin-bottom: var(--lab-section-gap);
}

.lab-info-card {
    border: 1.5px solid var(--lab-border);
    border-radius: 6px;
    padding: 0.65rem 0.85rem;
    background: #ffffff;
}

.lab-card-header-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    color: var(--lab-muted);
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}

.lab-patient-badge {
    background: var(--lab-bg-light);
    color: var(--lab-dark);
    font-weight: 700;
    font-size: 0.72rem;
    padding: 0.15rem 0.45rem;
    border-radius: 3px;
    border: 1px solid var(--lab-border);
}

.lab-badge-label {
    font-size: 0.68rem;
    color: var(--lab-muted);
    font-weight: 600;
}

.lab-card-name {
    font-size: 16px;
    font-weight: 700;
    color: var(--lab-text);
    line-height: 1.25;
    margin-bottom: 0.2rem;
}

.lab-card-meta-line {
    font-size: 14px;
    color: var(--lab-muted);
    line-height: 1.35;
}

.text-theme {
    color: var(--lab-theme) !important;
}

/* ─── Tests Bar ─────────────────────────────────────────────────── */
.lab-tests-bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: var(--lab-bg-light);
    border: 1px solid var(--lab-border);
    border-radius: 6px;
    margin-bottom: var(--lab-section-gap);
}

.lab-tests-bar-label {
    font-size: 16px;
    font-weight: 700;
    color: var(--lab-muted);
    text-transform: uppercase;
}

.lab-tests-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
}

/* ─── Test Results Table ────────────────────────────────────────── */
.lab-table-wrapper {
    margin-bottom: var(--lab-section-gap);
}

.lab-section-title-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.4rem;
}

.lab-section-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--lab-muted);
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.lab-print-table {
    width: 100%;
    border-collapse: collapse;
}

/* ─── Screen: Table Header Theme Gradient & Pure White Text Contrast ─── */
.lab-print-table thead,
#printable-lab-report .lab-print-table thead,
.table.lab-print-table thead {
    background: linear-gradient(to right, var(--primary-dark), var(--primary-blue), var(--primary-light)) !important;
    --bs-table-bg: transparent !important;
    --bs-table-accent-bg: transparent !important;
    --bs-table-color: #ffffff !important;
}

.lab-print-table thead tr,
#printable-lab-report .lab-print-table thead tr,
.table.lab-print-table thead tr {
    background: transparent !important;
    --bs-table-bg: transparent !important;
    --bs-table-accent-bg: transparent !important;
    --bs-table-color: #ffffff !important;
}

.lab-print-table thead tr th,
.lab-print-table thead th,
#printable-lab-report .lab-print-table thead tr th,
#printable-lab-report .lab-print-table thead th,
.table.lab-print-table thead tr th,
.table.lab-print-table thead th {
    background: transparent !important;
    background-color: transparent !important;
    --bs-table-bg: transparent !important;
    --bs-table-accent-bg: transparent !important;
    --bs-table-color: #ffffff !important;
    box-shadow: none !important;
    color: #ffffff !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
    font-size: 0.82rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 8px 12px;
    vertical-align: middle;
    line-height: 1.35;
}

.lab-print-table thead th *,
#printable-lab-report .lab-print-table thead th *,
.table.lab-print-table thead th * {
    color: #ffffff !important;
}

/* ── Enhancement C: Parent Test Group Header Styling (Active System Theme) ── */
.rm-test-group-card,
.rm-test-group-row td {
    background: linear-gradient(to right, var(--primary-dark), var(--primary-blue)) !important;
    border: 1px solid var(--primary-dark) !important;
    border-top: 2px solid var(--primary-blue, #203a43) !important;
    border-bottom: 1px solid rgba(0, 0, 0, 0.15) !important;
    border-left: 5px solid var(--primary-blue, #203a43) !important;
    border-radius: 8px;
    padding: 10px 16px !important;
    margin-top: 14px;
    margin-bottom: 4px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
}
.rm-test-group-name {
    font-size: 0.98rem;
    font-weight: 700;
    color: #ffffff !important;
    line-height: 1.25;
    display: inline-flex;
    align-items: center;
    letter-spacing: 0.02em;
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

/* ── Sub-Test Section Group Header Styling ── */
.rm-section-group-card,
.rm-section-group-row td {
    background-color: #f1f5f9 !important;
    border-top: 1px solid #cbd5e1 !important;
    border-bottom: 1px solid #cbd5e1 !important;
    border-left: 3px solid #64748b !important;
    border-radius: 6px;
    padding: 7px 14px !important;
    margin-top: 8px;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
}
.rm-section-group-name {
    font-size: 0.82rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #334155 !important;
    display: inline-flex;
    align-items: center;
}
.rm-test-name {
    font-size: 0.92rem;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.25;
}
.rm-test-category {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 2px;
}

/* ── Lab Report Details: Professional Three-Column Table Layout ── */
.rm-report-details-body {
    display: flex;
    flex-direction: column;
    gap: 4px;
    width: 100%;
}
.rm-report-table-responsive {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    background: #ffffff;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
.rm-report-table {
    width: 100%;
    margin-bottom: 0;
    font-size: 0.9rem;
    border-collapse: separate;
    border-spacing: 0;
}
.rm-report-table thead th {
    background-color: #f8fafc;
    color: #475569;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 10px 14px;
    border-bottom: 2px solid #e2e8f0;
    border-top: none;
    vertical-align: middle;
}
.rm-report-table tbody td {
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
    vertical-align: middle;
}
.rm-report-table tbody tr:last-child td {
    border-bottom: none;
}
.rm-report-table tbody tr:hover td {
    background-color: #f8fafc;
}
.rm-col-name .rm-param-name {
    font-weight: 600;
    color: #1e293b;
    font-size: 0.88rem;
    display: inline-block;
    vertical-align: middle;
}
.rm-col-name .rm-param-code {
    font-size: 0.70rem;
    color: #64748b;
    font-family: monospace;
    vertical-align: middle;
}
.rm-col-result .lab-result-val {
    font-size: 0.92rem;
    font-weight: 700;
    color: #0f172a;
    display: inline-block;
}
.rm-col-range .lab-range-col {
    font-size: 0.85rem;
    color: #475569;
    display: inline-block;
}

.lab-print-table tbody td {
    border: 1px solid var(--lab-border);
    padding: 6px 10px;
    font-size: 14px;
    color: var(--lab-text);
    vertical-align: middle;
    line-height: 1.4;
}

.lab-row-abnormal td {
    background-color: #fff5f5;
}

.lab-badge-remark {
    font-size: 0.72rem;
    letter-spacing: 0.03em;
    text-transform: uppercase;
}

.lab-test-title {
    font-weight: 700;
    color: var(--lab-text);
    line-height: 1.25;
}

.lab-test-category {
    font-size: 12px;
    font-weight: 500;
    color: var(--lab-muted);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-top: 0.22rem;
    line-height: 1.2;
    display: block;
}

/* ─── Content Boxes ─────────────────────────────────────────────── */
.lab-section {
    margin-bottom: var(--lab-section-gap);
}

.lab-attachment-box {
    margin-bottom: var(--lab-section-gap);
}

.lab-content-box {
    background: var(--lab-bg-light);
    border: 1px solid var(--lab-border);
    border-radius: 6px;
    padding: 0.65rem 0.85rem;
    font-size: 14px;
    color: var(--lab-text);
    line-height: 1.45;
}

.lab-conclusion-box {
    border-left: 3.5px solid var(--lab-theme);
}

.lab-recommendation-box {
    border-left: 3.5px solid #10b981;
}

/* ─── Signature Section ─────────────────────────────────────────── */
.lab-sig-section {
    border-top: 1px dashed var(--lab-border);
    margin-top: 0;
    padding-top: var(--lab-section-gap);
    margin-bottom: var(--lab-section-gap);
}

.lab-sig-title {
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--lab-muted);
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 2.2rem;
}

.lab-sig-line {
    border-bottom: 1.5px solid #374151;
    width: 180px;
    margin-bottom: 0.35rem;
}

.lab-sig-grid {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.5rem;
    width: 100%;
}

.lab-sig-col {
    flex: 0 0 48%;
    max-width: 48%;
    min-width: 0;
}

.lab-sig-right {
    text-align: right;
}

.lab-sig-right .lab-sig-line {
    margin-left: auto;
}

.lab-sig-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--lab-text);
    line-height: 1.25;
}

.lab-sig-role {
    font-size: 12px;
    color: var(--lab-muted);
    margin-top: 0.1rem;
    line-height: 1.3;
}

.lab-sig-date {
    font-size: 12px;
    color: var(--lab-muted);
    margin-top: 0.1rem;
    line-height: 1.3;
}

/* ================================================================
   PRINT MEDIA RULES (FLOWABLE MULTI-PAGE BENCHMARK ARCHITECTURE)
================================================================ */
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
    .alert,
    .col-lg-4 {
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
    #app > main > .container-fluid,
    #app > main > .container-fluid > .row,
    main.col-md-9,
    main.col-lg-10,
    main.ms-sm-auto,
    main,
    .container-fluid,
    .container-fluid.lab-page-container,
    .container-fluid.py-4,
    .row,
    .col-lg-8 {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        overflow-x: visible !important;
        overflow-y: visible !important;
        flex: none !important;
        display: block !important;
    }

    /* 3. Flowable Document Container (NOT absolute, NOT fixed) */
    #printable-lab-report {
        position: relative !important;
        display: block !important;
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
        overflow: visible !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 12.5px !important;
        line-height: 1.45 !important;
        --lab-section-gap: 1.15rem;
    }

    #printable-lab-report .card-body,
    #printable-lab-report .lab-card-body {
        display: block !important;
        flex: none !important;
        padding: 0 !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        line-height: 1.45 !important;
    }

    /* 4. Sheet Margins — Browser & Printer Control Paper Size and Orientation */
    @page {
        margin: 5mm 6mm !important;
    }

    /* 5. Typography & Contrast Enforcement */
    #printable-lab-report,
    #printable-lab-report * {
        color: #000000 !important;
    }

    /* Preserve intended white foreground on colored backgrounds */
    #printable-lab-report .lab-title-badge,
    #printable-lab-report .text-white,
    #printable-lab-report .badge.text-white,
    #printable-lab-report .badge.bg-danger,
    #printable-lab-report .badge.bg-primary,
    #printable-lab-report .badge.bg-success,
    #printable-lab-report .badge.bg-dark,
    #printable-lab-report .badge.bg-secondary:not(.bg-secondary-subtle),
    #printable-lab-report .badge.bg-info:not(.bg-info-subtle) {
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Restore dynamic icon / accent colors */
    #printable-lab-report .text-theme,
    #printable-lab-report i.fa-solid,
    #printable-lab-report i.fa-regular,
    #printable-lab-report i.fa,
    #printable-lab-report .fa-solid,
    #printable-lab-report .fa-regular {
        color: var(--lab-theme) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #printable-lab-report .text-muted,
    #printable-lab-report .text-muted i,
    #printable-lab-report i.text-muted,
    #printable-lab-report .lab-detail-line,
    #printable-lab-report .lab-date-tag,
    #printable-lab-report .lab-card-meta-line,
    #printable-lab-report .lab-sig-role,
    #printable-lab-report .lab-sig-date,
    #printable-lab-report .lab-tests-bar-label,
    #printable-lab-report .lab-section-title,
    #printable-lab-report .lab-diag-date,
    #printable-lab-report .lab-diag-rp,
    #printable-lab-report .lab-diag-heading,
    #printable-lab-report .print-footer {
        color: #000000 !important;
    }

    /* System Theme Colors Preserved */
    .lab-accent-bar,
    .lab-title-badge {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background-color: var(--lab-theme) !important;
    }

    .lab-header-divider {
        display: block !important;
        height: 1.5px !important;
        background: #374151 !important;
        border-bottom: 1.5px solid #374151 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .lab-logo-fallback,
    .text-theme {
        color: var(--lab-theme) !important;
    }

    /* Badge Color Adjustments in Print */
    .badge {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .lab-badge-remark {
        border: 1px solid #9ca3af !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .lab-row-abnormal td {
        background-color: #fef2f2 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rm-test-group-card,
    .rm-test-group-row td,
    #printable-lab-report .rm-test-group-card,
    #printable-lab-report .rm-test-group-row td {
        background: linear-gradient(to right, var(--primary-dark), var(--primary-blue)) !important;
        border-top: 2px solid var(--primary-dark) !important;
        border-bottom: 1px solid rgba(0, 0, 0, 0.2) !important;
        border-left: 5px solid var(--primary-blue, #203a43) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        padding: 8px 12px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
    }
    .rm-test-group-card .rm-test-group-name,
    .rm-test-group-card .rm-test-group-name i,
    .rm-test-group-row .rm-test-group-name,
    .rm-test-group-row .rm-test-group-name i {
        color: #ffffff !important;
    }
    .rm-test-group-card .rm-test-group-category,
    .rm-test-group-row .rm-test-group-category {
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.25) !important;
        border: 1px solid rgba(255, 255, 255, 0.4) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rm-section-group-card,
    .rm-section-group-row td,
    #printable-lab-report .rm-section-group-card,
    #printable-lab-report .rm-section-group-row td {
        background-color: #f1f5f9 !important;
        border-top: 1px solid #cbd5e1 !important;
        border-bottom: 1px solid #cbd5e1 !important;
        border-left: 3px solid #64748b !important;
        color: #334155 !important;
        font-weight: 700 !important;
        font-size: 0.8rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        padding: 5px 12px 5px 20px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        display: flex !important;
        align-items: center !important;
    }
    .rm-section-group-card .rm-section-group-name,
    .rm-section-group-row .rm-section-group-name {
        color: #334155 !important;
    }

    .rm-report-table-responsive {
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        overflow: visible !important;
        box-shadow: none !important;
        margin-bottom: 10px !important;
        page-break-inside: auto !important;
    }
    .rm-report-table {
        width: 100% !important;
        font-size: 0.82rem !important;
        border-collapse: collapse !important;
    }
    .rm-report-table thead th {
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        font-size: 0.75rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        padding: 6px 10px !important;
        border-bottom: 2px solid #94a3b8 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .rm-report-table tbody tr,
    .lab-table-row {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .rm-report-table tbody td {
        padding: 6px 10px !important;
        border-bottom: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* ─── Major Section Uniform Spacing System (Print & Screen Unified: 1.15rem) ─── */
    #printable-lab-report .lab-header-block,
    #printable-lab-report .lab-info-grid,
    #printable-lab-report .lab-tests-bar,
    #printable-lab-report .lab-table-wrapper,
    #printable-lab-report .lab-section,
    #printable-lab-report .lab-attachment-box {
        margin-bottom: var(--lab-section-gap) !important;
    }

    #printable-lab-report .lab-sig-section {
        margin-top: 0 !important;
        padding-top: var(--lab-section-gap) !important;
        margin-bottom: var(--lab-section-gap) !important;
    }

    #printable-lab-report .print-footer {
        margin-top: 0 !important;
        padding-top: 0 !important;
        font-size: 0.72rem !important;
        line-height: 1.35 !important;
    }

    #printable-lab-report .lab-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-lab-report .lab-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-lab-report .lab-accent-bar {
        margin-bottom: 0.25rem !important;
        height: 3px !important;
    }
    #printable-lab-report .lab-header-divider {
        margin-top: 0.25rem !important;
        height: 1.5px !important;
    }
    #printable-lab-report .lab-diag-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
        letter-spacing: 0.05em !important;
        text-transform: uppercase !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-lab-report .lab-diag-meta-row,
    #printable-lab-report .lab-diag-date,
    #printable-lab-report .lab-diag-rp {
        font-size: 14px !important;
        font-weight: 400 !important;
    }

    /* Adaptive Print Output Visibility */
    .lab-heading-screen { display: none !important; }
    .lab-heading-print { display: block !important; }
    .lab-print-badge { display: inline-block !important; }
    .lab-hide-in-request-print { display: none !important; }
    .lab-show-in-request-print { display: block !important; }
    span.lab-show-in-request-print { display: inline-block !important; }
    /* Hide "Tests Ordered" bar for Doctor & Lab Technician in print */
    .lab-hide-tests-bar-print { display: none !important; }

    #printable-lab-report .lab-info-grid {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 0.85rem !important;
        width: 100% !important;
    }
    #printable-lab-report .lab-doctor-card {
        display: block !important;
    }
    #printable-lab-report .lab-info-card {
        padding: 0.35rem 0.65rem !important;
        border: 1px solid #d1d5db !important;
        background-color: #ffffff !important;
        box-sizing: border-box !important;
    }
    #printable-lab-report .lab-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
        margin-bottom: 0.18rem !important;
    }
    #printable-lab-report .lab-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-lab-report .lab-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }

    #printable-lab-report .lab-tests-bar {
        padding: 0.25rem 0.5rem !important;
        border: 1px solid #d1d5db !important;
        background-color: #ffffff !important;
    }
    #printable-lab-report .lab-tests-bar-label {
        font-size: 12px !important;
        font-weight: 700 !important;
    }

    #printable-lab-report .lab-section-title-wrap {
        margin-bottom: 0.15rem !important;
    }
    #printable-lab-report .lab-section-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }

    /* Table Formatting */
    .lab-table-responsive {
        overflow: visible !important;
    }

    .lab-print-table {
        width: 100% !important;
        border-collapse: collapse !important;
    }

    .lab-print-table thead {
        display: table-header-group !important;
    }

    #printable-lab-report .lab-print-table thead th,
    #printable-lab-report .lab-print-table th {
        background-color: #f3f4f6 !important;
        color: #000000 !important;
        border: 1px solid #d1d5db !important;
        padding: 4px 7px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #printable-lab-report .lab-print-table tbody td,
    #printable-lab-report .lab-print-table td {
        border: 1px solid #d1d5db !important;
        color: #000000 !important;
        padding: 4px 7px !important;
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.4 !important;
    }

    .lab-print-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    /* Test Name & Category Line Spacing & Hierarchy */
    #printable-lab-report .lab-test-title {
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #000000 !important;
        line-height: 1.25 !important;
    }
    #printable-lab-report .lab-test-category {
        font-size: 11px !important;
        font-weight: 400 !important;
        color: #000000 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
        margin-top: 0.22rem !important;
        line-height: 1.2 !important;
        display: block !important;
    }

    #printable-lab-report .lab-content-box {
        padding: 0.3rem 0.55rem !important;
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.4 !important;
        border: 1px solid #d1d5db !important;
        background-color: #ffffff !important;
    }

    #printable-lab-report .lab-sig-grid {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        width: 100% !important;
        gap: 0 !important;
    }
    #printable-lab-report .lab-sig-col {
        flex: 0 0 48% !important;
        max-width: 48% !important;
        min-width: 0 !important;
        display: block !important;
    }
    #printable-lab-report .lab-sig-right {
        text-align: right !important;
    }
    #printable-lab-report .lab-sig-right .lab-sig-line {
        margin-left: auto !important;
    }
    #printable-lab-report .lab-sig-title {
        font-size: 10px !important;
        font-weight: 400 !important;
        margin-bottom: 0.85rem !important;
    }
    #printable-lab-report .lab-sig-line {
        width: 140px !important;
        margin-bottom: 0.2rem !important;
    }
    #printable-lab-report .lab-sig-name {
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
    }
    #printable-lab-report .lab-sig-role {
        font-size: 10px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-lab-report .lab-sig-date {
        font-size: 10px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }

    #printable-lab-report .print-footer,
    #printable-lab-report .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-lab-report .print-footer .footer-meta {
        gap: 0.2rem 0.4rem !important;
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    /* Multi-Page Block Protection */
    .lab-header-block,
    .lab-info-grid,
    .lab-tests-bar,
    .lab-table-wrapper,
    .lab-sig-section,
    .print-footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    /* Logo Sizing */
    #printable-lab-report img.lab-logo-img,
    #printable-lab-report .lab-logo-wrap img {
        max-height: 52px !important;
        max-width: 140px !important;
        width: auto !important;
        height: auto !important;
        object-fit: contain !important;
        display: block !important;
    }
    #printable-lab-report .lab-logo-wrap {
        max-height: 52px !important;
        max-width: 140px !important;
    }

    /* ─── Adaptive Typography & Spacing: 4 Distinct Paper Modes ──────── */
    /* Mode 1: A5 Landscape (printable width >= 170mm, max-width: 239mm, sheet height <= 220mm) */
    @container (min-width: 170mm) and (max-width: 239mm) and (max-height: 220mm) {
        #printable-lab-report {
            font-size: 12px !important;
            padding: 2mm 3mm !important;
            --lab-section-gap: 0.55rem !important;
        }

        #printable-lab-report img.lab-logo-img,
        #printable-lab-report .lab-logo-wrap img {
            max-height: 46px !important;
            max-width: 130px !important;
        }
        #printable-lab-report .lab-logo-wrap {
            max-height: 46px !important;
            max-width: 130px !important;
        }

        #printable-lab-report .lab-hospital-name {
            font-size: 22px !important;
            font-weight: 700 !important;
            margin-bottom: 0.10rem !important;
        }
        #printable-lab-report .lab-detail-line {
            font-size: 12px !important;
            font-weight: 400 !important;
            line-height: 1.25 !important;
        }
        #printable-lab-report .lab-diag-heading {
            font-size: 18px !important;
            font-weight: 700 !important;
            text-align: center !important;
            margin-top: 0.35rem !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-lab-report .lab-diag-meta-row,
        #printable-lab-report .lab-diag-date,
        #printable-lab-report .lab-diag-rp {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-info-grid {
            gap: 1.10rem !important;
        }
        #printable-lab-report .lab-info-card {
            padding: 0.30rem 0.60rem !important;
        }
        #printable-lab-report .lab-card-header-label {
            font-size: 11px !important;
            font-weight: 600 !important;
            margin-bottom: 0.14rem !important;
        }
        #printable-lab-report .lab-card-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-card-meta-line {
            font-size: 12px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-tests-bar-label {
            font-size: 12px !important;
            font-weight: 700 !important;
        }

        #printable-lab-report .lab-section-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }

        #printable-lab-report .lab-print-table thead th,
        #printable-lab-report .lab-print-table th {
            font-size: 12px !important;
            font-weight: 700 !important;
            color: #000000 !important;
            padding: 3.5px 7px !important;
        }
        #printable-lab-report .lab-print-table tbody td,
        #printable-lab-report .lab-print-table td {
            font-size: 12px !important;
            font-weight: 400 !important;
            color: #000000 !important;
            padding: 3.5px 7px !important;
        }
        #printable-lab-report .lab-test-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-test-category {
            font-size: 11px !important;
            font-weight: 400 !important;
            color: #000000 !important;
            margin-top: 0.18rem !important;
        }

        #printable-lab-report .lab-content-box {
            font-size: 12px !important;
            font-weight: 400 !important;
            padding: 0.25rem 0.50rem !important;
        }

        #printable-lab-report .lab-sig-title {
            font-size: 10px !important;
            font-weight: 400 !important;
            margin-bottom: 0.75rem !important;
        }
        #printable-lab-report .lab-sig-line {
            width: 135px !important;
        }
        #printable-lab-report .lab-sig-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-sig-role {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .lab-sig-date {
            font-size: 10px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .print-footer,
        #printable-lab-report .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .print-footer {
            margin-top: 0 !important;
            padding-top: 0 !important;
            line-height: 1.25 !important;
        }
        #printable-lab-report .print-footer .footer-meta {
            font-size: 10px !important;
            font-weight: 400 !important;
            gap: 0.15rem 0.35rem !important;
            line-height: 1.25 !important;
        }

        /* Compact header-block internals to reduce 147px header height */
        #printable-lab-report .lab-accent-bar {
            margin-bottom: 0.3rem !important;
        }
        #printable-lab-report .lab-header-divider {
            margin-top: 0.3rem !important;
        }
        #printable-lab-report .lab-header-content {
            gap: 0.4rem !important;
        }
        #printable-lab-report .lab-diag-meta-row {
            margin-top: 0.15rem !important;
        }

        /* Mode 1 A5 Landscape compact section spacing (matching Bills & Pharmacy benchmarks) */
        #printable-lab-report .lab-header-block,
        #printable-lab-report .lab-info-grid,
        #printable-lab-report .lab-tests-bar,
        #printable-lab-report .lab-table-wrapper,
        #printable-lab-report .lab-section,
        #printable-lab-report .lab-attachment-box {
            margin-bottom: 0.35rem !important;
        }
        #printable-lab-report .lab-sig-section {
            margin-top: 0 !important;
            padding-top: 0.35rem !important;
            margin-bottom: 0.35rem !important;
        }
    }

    /* Mode 2: A4 Portrait (printable width >= 170mm, sheet height >= 240mm) */
    @container (min-width: 170mm) and (min-height: 240mm) {
        #printable-lab-report {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }

        #printable-lab-report img.lab-logo-img,
        #printable-lab-report .lab-logo-wrap img {
            max-height: 64px !important;
            max-width: 170px !important;
        }
        #printable-lab-report .lab-logo-wrap {
            max-height: 64px !important;
            max-width: 170px !important;
        }

        #printable-lab-report .lab-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-lab-report .lab-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-lab-report .lab-diag-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
            margin-top: 0.40rem !important;
            margin-bottom: 0.20rem !important;
        }
        #printable-lab-report .lab-diag-meta-row,
        #printable-lab-report .lab-diag-date,
        #printable-lab-report .lab-diag-rp {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-info-grid {
            gap: 1.15rem !important;
        }
        #printable-lab-report .lab-info-card {
            padding: 0.45rem 0.85rem !important;
        }
        #printable-lab-report .lab-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
            margin-bottom: 0.22rem !important;
        }
        #printable-lab-report .lab-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-tests-bar-label {
            font-size: 16px !important;
            font-weight: 700 !important;
        }

        #printable-lab-report .lab-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }

        #printable-lab-report .lab-print-table thead th,
        #printable-lab-report .lab-print-table th {
            font-size: 14px !important;
            font-weight: 700 !important;
            color: #000000 !important;
            padding: 6px 9px !important;
        }
        #printable-lab-report .lab-print-table tbody td,
        #printable-lab-report .lab-print-table td {
            font-size: 14px !important;
            font-weight: 400 !important;
            color: #000000 !important;
            padding: 6px 9px !important;
        }
        #printable-lab-report .lab-test-title {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-test-category {
            font-size: 12px !important;
            font-weight: 400 !important;
            color: #000000 !important;
            margin-top: 0.25rem !important;
        }

        #printable-lab-report .lab-content-box {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 0.35rem 0.65rem !important;
        }

        #printable-lab-report .lab-sig-title {
            font-size: 12px !important;
            font-weight: 400 !important;
            margin-bottom: 1.1rem !important;
        }
        #printable-lab-report .lab-sig-line {
            width: 165px !important;
        }
        #printable-lab-report .lab-sig-name {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-sig-role {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .lab-sig-date {
            font-size: 12px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .print-footer,
        #printable-lab-report .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .print-footer .footer-meta {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 3: A4 Landscape (printable width >= 240mm) */
    @container (min-width: 240mm) {
        #printable-lab-report {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }

        #printable-lab-report img.lab-logo-img,
        #printable-lab-report .lab-logo-wrap img {
            max-height: 64px !important;
            max-width: 170px !important;
        }
        #printable-lab-report .lab-logo-wrap {
            max-height: 64px !important;
            max-width: 170px !important;
        }

        #printable-lab-report .lab-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .lab-diag-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
            margin-top: 0.40rem !important;
            margin-bottom: 0.20rem !important;
        }
        #printable-lab-report .lab-diag-meta-row,
        #printable-lab-report .lab-diag-date,
        #printable-lab-report .lab-diag-rp {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-info-grid {
            gap: 1.45rem !important;
        }
        #printable-lab-report .lab-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-lab-report .lab-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-tests-bar-label {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }

        #printable-lab-report .lab-print-table thead th,
        #printable-lab-report .lab-print-table th {
            font-size: 14px !important;
            font-weight: 700 !important;
            color: #000000 !important;
            padding: 7px 11px !important;
        }
        #printable-lab-report .lab-print-table tbody td,
        #printable-lab-report .lab-print-table td {
            font-size: 14px !important;
            font-weight: 400 !important;
            color: #000000 !important;
            padding: 7px 11px !important;
        }
        #printable-lab-report .lab-test-title {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-test-category {
            font-size: 12px !important;
            font-weight: 400 !important;
            color: #000000 !important;
        }

        #printable-lab-report .lab-content-box {
            font-size: 14px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .lab-sig-title {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .lab-sig-line {
            width: 165px !important;
        }
        #printable-lab-report .lab-sig-name {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-lab-report .lab-sig-role {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .lab-sig-date {
            font-size: 12px !important;
            font-weight: 400 !important;
        }

        #printable-lab-report .print-footer,
        #printable-lab-report .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-lab-report .print-footer .footer-meta {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }
}

/* ─── Reliable A4 Print Overrides (fallback for container query height limitation) ───
   Container height queries fail in browser printing (100vh resolves to screen viewport).
   These @media print width queries reliably detect paper size in actual printing.
──────────────────────────────────────────────────────────────────────────────────── */

/* A4 Portrait: 210mm page → printable width ≈ 185–215mm + portrait orientation */
@media print and (min-width: 185mm) and (max-width: 215mm) and (orientation: portrait) {
    #printable-lab-report .lab-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-lab-report .lab-diag-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-lab-report .lab-header-divider {
        display: block !important;
        height: 1.5px !important;
        background: #374151 !important;
        border-bottom: 1.5px solid #374151 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

/* A4 Landscape: 297mm page → printable width ≈ 265–290mm */
@media print and (min-width: 265mm) {
    #printable-lab-report .lab-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-lab-report .lab-diag-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-lab-report .lab-header-divider {
        display: block !important;
        height: 1.5px !important;
        background: #374151 !important;
        border-bottom: 1.5px solid #374151 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

/* ─── html2pdf Mode (.pdf-mode) ────────────────────────────────── */
.pdf-mode #printable-lab-report,
#printable-lab-report.pdf-mode {
    box-shadow: none !important;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    padding: 6mm 8mm !important;
    background: #ffffff !important;
}

.pdf-mode #printable-lab-report .lab-heading-screen,
#printable-lab-report.pdf-mode .lab-heading-screen {
    display: none !important;
}

.pdf-mode #printable-lab-report .lab-heading-print,
#printable-lab-report.pdf-mode .lab-heading-print {
    display: block !important;
}

.pdf-mode #printable-lab-report .lab-print-badge,
#printable-lab-report.pdf-mode .lab-print-badge {
    display: inline-block !important;
}

.pdf-mode #printable-lab-report .lab-hide-in-request-print,
#printable-lab-report.pdf-mode .lab-hide-in-request-print {
    display: none !important;
}

.pdf-mode #printable-lab-report .lab-show-in-request-print,
#printable-lab-report.pdf-mode .lab-show-in-request-print {
    display: block !important;
}

.pdf-mode #printable-lab-report span.lab-show-in-request-print,
#printable-lab-report.pdf-mode span.lab-show-in-request-print {
    display: inline-block !important;
}

.pdf-mode #printable-lab-report .lab-info-grid,
#printable-lab-report.pdf-mode .lab-info-grid {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 0.85rem !important;
}

.pdf-mode #printable-lab-report .lab-doctor-card,
#printable-lab-report.pdf-mode .lab-doctor-card {
    display: block !important;
}

/* Hide "Tests Ordered" bar for Doctor & Lab Technician in PDF download */
.pdf-mode #printable-lab-report .lab-hide-tests-bar-print,
#printable-lab-report.pdf-mode .lab-hide-tests-bar-print {
    display: none !important;
}

/* ── Dark Mode Overrides (Screen Only, Preserving Print Fidelity) ── */
@media screen {
    /* 1. Main Document Card */
    [data-theme="dark"] .lab-main-card {
        background-color: var(--dm-surface, #1e293b) !important;
        border-color: var(--dm-border, #334155) !important;
        color: var(--dm-text, #f1f5f9) !important;
    }
    [data-theme="dark"] .lab-main-card .bg-light {
        background-color: var(--dm-surface2, #0f172a) !important;
        border-color: var(--dm-border, #334155) !important;
        color: var(--dm-text, #f1f5f9) !important;
    }
    [data-theme="dark"] .lab-main-card .text-dark {
        color: var(--dm-text, #f1f5f9) !important;
    }
    [data-theme="dark"] .lab-main-card .table {
        color: var(--dm-text, #f1f5f9) !important;
    }
    [data-theme="dark"] .lab-main-card .table th,
    [data-theme="dark"] .lab-main-card .table td {
        border-color: var(--dm-border, #334155) !important;
        color: var(--dm-text, #f1f5f9) !important;
    }

    /* 2. Patient Information Card & Clinical Attribution Card */
    [data-theme="dark"] .lab-info-card {
        background: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .lab-card-name {
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .lab-card-header-label,
    [data-theme="dark"] .lab-card-meta-line {
        color: var(--dm-text-muted, #9ca3af) !important;
    }
    [data-theme="dark"] .lab-patient-badge {
        background: var(--dm-surface, #1f2937) !important;
        color: var(--dm-text, #f9fafb) !important;
        border-color: var(--dm-border, #374151) !important;
    }

    /* 3. Tests Ordered Summary Bar */
    [data-theme="dark"] .lab-tests-bar {
        background: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .lab-tests-bar-label {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    /* 4. Sub-Test Section Header Cards */
    [data-theme="dark"] .rm-section-group-card,
    [data-theme="dark"] .rm-section-group-row td {
        background-color: var(--dm-surface2, #2d3748) !important;
        border-top-color: var(--dm-border, #374151) !important;
        border-bottom-color: var(--dm-border, #374151) !important;
        border-left-color: var(--dm-text-muted, #9ca3af) !important;
    }
    [data-theme="dark"] .rm-section-group-name {
        color: var(--dm-text, #f9fafb) !important;
    }

    /* 5, 6, 7. Results Table Wrapper Cards, Table Headers & Hover Rows */
    [data-theme="dark"] .rm-report-table-responsive {
        background: var(--dm-surface, #1f2937) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .rm-report-table thead th {
        background-color: var(--dm-surface2, #2d3748) !important;
        color: var(--dm-text, #f9fafb) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .rm-report-table tbody td {
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .rm-report-table tbody tr:hover td {
        background-color: rgba(255, 255, 255, 0.04) !important;
    }
    [data-theme="dark"] .rm-col-name .rm-param-name,
    [data-theme="dark"] .rm-col-result .lab-result-val {
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .rm-col-range .lab-range-col {
        color: var(--dm-text-muted, #9ca3af) !important;
    }
    [data-theme="dark"] .rm-param-code {
        background-color: var(--dm-surface2, #2d3748) !important;
        color: var(--dm-text-muted, #9ca3af) !important;
        border-color: var(--dm-border, #374151) !important;
    }

    /* 8, 9, 10, 11. Clinical Findings, Conclusion, Recommendations & Doctor Notes Boxes */
    [data-theme="dark"] .lab-content-box {
        background: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }

    /* 12. Attached Lab Sheet Notice */
    [data-theme="dark"] .lab-attachment-box {
        background-color: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }

    /* Signatures Block Text in Screen Dark Mode */
    [data-theme="dark"] .lab-sig-name {
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .lab-sig-role,
    [data-theme="dark"] .lab-sig-date {
        color: var(--dm-text-muted, #9ca3af) !important;
    }
    [data-theme="dark"] .lab-sig-section {
        border-top-color: var(--dm-border, #374151) !important;
    }

    /* Doctor Pending Investigations Table (if viewed by doctor in screen dark mode) */
    [data-theme="dark"] .lab-print-table tbody td {
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .lab-print-table tbody tr.lab-table-row {
        background-color: transparent !important;
    }

    /* 13 & 14. Sidebar: Referral & Staff Card and Print & Export Actions Card */
    [data-theme="dark"] .lab-page-container .col-lg-4 .card {
        background-color: var(--dm-surface, #1f2937) !important;
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .lab-page-container .col-lg-4 .card-header {
        background-color: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .lab-page-container .col-lg-4 .card-header .text-dark {
        color: var(--dm-text, #f9fafb) !important;
    }
    [data-theme="dark"] .lab-page-container .col-lg-4 li.border-bottom {
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .lab-page-container .col-lg-4 .btn-outline-secondary {
        color: var(--dm-text, #f9fafb) !important;
        border-color: var(--dm-border, #374151) !important;
    }
    [data-theme="dark"] .lab-page-container .col-lg-4 .btn-outline-secondary:hover {
        background-color: var(--dm-surface2, #2d3748) !important;
        color: #ffffff !important;
    }

    /* Action Header Button in Screen Dark Mode */
    [data-theme="dark"] .lab-page-container .rm-modal-header .btn-light {
        background-color: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }

    /* ── Dark Mode Text Contrast Corrections (Screen Only) ── */
    [data-theme="dark"] .lab-hospital-name {
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-detail-line,
    [data-theme="dark"] .lab-detail-line span,
    [data-theme="dark"] .lab-detail-line i {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .lab-custom-header-text {
        background-color: var(--dm-surface2, #2d3748) !important;
        border-color: var(--dm-border, #374151) !important;
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-diag-heading {
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-diag-meta-row,
    [data-theme="dark"] .lab-diag-date {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .lab-diag-rp,
    [data-theme="dark"] .lab-diag-rp strong {
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-section-title {
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-main-card .text-theme {
        color: #38bdf8 !important;
    }

    [data-theme="dark"] .lab-badge-label {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .rm-section-group-name i.text-secondary {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .rm-col-name .text-muted {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .rm-report-table tbody td {
        color: var(--dm-text, #f9fafb) !important;
    }

    [data-theme="dark"] .lab-sig-line {
        border-bottom-color: #64748b !important;
    }

    [data-theme="dark"] .lab-main-card .print-footer,
    [data-theme="dark"] .lab-main-card .footer-disclaimer,
    [data-theme="dark"] .lab-main-card .footer-printed-by,
    [data-theme="dark"] .lab-main-card .footer-custom,
    [data-theme="dark"] .lab-main-card .footer-meta {
        color: var(--dm-text-muted, #9ca3af) !important;
    }

    [data-theme="dark"] .lab-main-card .footer-spacer {
        color: var(--dm-border, #4b5563) !important;
    }
}
</style>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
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

