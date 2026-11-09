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
    $disclaimer      = \App\Models\Setting::get('print_disclaimer', 'This prescription is valid only with the doctor\'s authorized stamp and signature.');
    $customFooter    = \App\Models\Setting::get('print_footer_text');
    $sysTitle        = \App\Models\Setting::get('system_title', 'HMS');

    // Visibility Toggles
    $printLogo       = \App\Models\Setting::get('print_show_logo', '1') == '1';
    $printName       = \App\Models\Setting::get('print_show_name', '1') == '1';
    $printAddress    = \App\Models\Setting::get('print_show_address', '1') == '1';
    $printContact    = \App\Models\Setting::get('print_show_contact', '1') == '1';

    // --- 2. Dynamic Theme Colors ---
    $themeAccent     = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $themeDark       = \App\Models\Setting::get('theme_primary_dark', '#062e24');
    $themeLight      = \App\Models\Setting::get('theme_primary_light', '#18725a');

    // --- 3. Base64 Hospital Logo (100% Reliable Print Dialog Rendering) ---
    $logoBase64 = '';
    if ($hosLogo && file_exists(storage_path('app/public/' . $hosLogo))) {
        $ld = @file_get_contents(storage_path('app/public/' . $hosLogo));
        if ($ld) {
            $ext  = strtolower(pathinfo($hosLogo, PATHINFO_EXTENSION));
            $mime = match($ext) { 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/jpeg' };
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode($ld);
        }
    }

    // --- 4. Paper Size & Orientation ---
    // Delegated 100% to the user's browser / printer print settings (A4, A5, Portrait, Landscape)
    // No hardcoded dimensions or @page size overrides are injected.

    // --- 5. Patient Data Resolution ---
    $patient         = $prescription->patient;
    $patientName     = $patient ? ($patient->first_name . ' ' . ($patient->last_name ?? '')) : 'N/A';
    $patientNumber   = $patient?->patient_number ?: ($patient ? 'PT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT) : 'N/A');
    $patientAge      = $patient?->dob ? (\Carbon\Carbon::parse($patient->dob)->age . ' yrs') : null;
    $patientGender   = $patient?->gender ? ucfirst($patient->gender) : null;
    $patientPhone    = $patient?->phone ?: null;
    $patientBlood    = $patient?->blood_group ?: null;

    // --- 6. Doctor Data & Specialty Deduplication ---
    $doctor          = $prescription->staff;
    $doctorName      = $doctor ? ($doctor->first_name . ' ' . ($doctor->last_name ?? '')) : 'N/A';
    $designation     = trim($doctor?->designation ?? 'Doctor');
    $specialization  = trim($doctor?->specialization ?? '');
    $department      = trim($doctor?->department?->name ?? '');

    $docSubDetails = [];
    if ($specialization) {
        $docSubDetails[] = $specialization;
    }
    if ($department && strcasecmp($department, $specialization) !== 0) {
        $docSubDetails[] = $department;
    }

    // --- 7. Medicine Regimen Parsing ---
    $rawMedicines    = trim($prescription->medicines ?? '');
    $parsedMedicines = [];
    if ($rawMedicines) {
        $lines = preg_split('/\r\n|\r|\n/', $rawMedicines);
        $idxCounter = 1;
        foreach ($lines as $line) {
            $line = trim($line);
            if (!$line) continue;
            
            $itemNum = $idxCounter;
            $cleanLine = $line;
            if (preg_match('/^(\d+)[\.\)]\s*(.*)$/u', $line, $m)) {
                $itemNum = $m[1];
                $cleanLine = $m[2];
            }

            $drugName = $cleanLine;
            $instructions = '';
            if (preg_match('/^(.*?)\s*[\—\–\-]\s*(.*)$/u', $cleanLine, $dm)) {
                $drugName = trim($dm[1]);
                $instructions = trim($dm[2]);
            }

            $parsedMedicines[] = [
                'num'          => $itemNum,
                'name'         => $drugName,
                'instructions' => $instructions,
                'raw'          => $cleanLine
            ];
            $idxCounter++;
        }
    }
@endphp

@section('content')
<div class="container-fluid py-4 rx-page-container">

    <!-- Screen-Only Action & Control Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <a href="{{ route('prescriptions.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Prescriptions
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-prescription me-2" style="color: {{ $themeAccent }};"></i> Prescription: RX-{{ str_pad($prescription->id, 5, '0', STR_PAD_LEFT) }}
            </h2>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">

            <!-- Operational Actions -->
            @if($prescription->status === 'active')
                @if(auth()->user()->isPharmacist() || auth()->user()->isAdmin())
                <form action="{{ route('prescriptions.dispense', $prescription) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success shadow-sm">
                        <i class="fa-solid fa-pills me-1"></i> Mark as Dispensed
                    </button>
                </form>
                @endif

                @if(auth()->user()->isDoctor() || auth()->user()->isAdmin())
                <form action="{{ route('prescriptions.cancel', $prescription) }}" method="POST" class="d-inline delete-form">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger shadow-sm">
                        <i class="fa-solid fa-ban me-1"></i> Cancel
                    </button>
                </form>
                @endif
            @endif

            @if(auth()->user()->canShowAction('prescriptions.edit'))
            <a href="{{ route('prescriptions.edit', $prescription) }}" class="btn btn-sm btn-outline-primary shadow-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
            </a>
            @endif

            <button onclick="downloadPDF('printable-rx', 'Prescription_RX-{{ str_pad($prescription->id, 5, '0', STR_PAD_LEFT) }}.pdf')" class="btn btn-sm btn-danger-custom shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </button>
            <button onclick="window.print()" class="btn btn-sm btn-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Prescription
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-print-none mb-4">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- ============================================================
         PRINTABLE PRESCRIPTION DOCUMENT (Multi-Page Flowable)
    ============================================================ -->
    <div class="card shadow-sm border-0 rounded-3 rx-main-card" id="printable-rx">
        <div class="card-body rx-card-body">

            <!-- 1. Hospital Header Block -->
            <div class="rx-header-block">
                <div class="rx-accent-bar"></div>
                <div class="rx-header-content">
                    <div class="rx-hospital-info">
                        @if($printLogo)
                            <div class="rx-logo-wrap">
                                @if($logoBase64)
                                    <img src="{{ $logoBase64 }}" alt="Hospital Logo" class="rx-logo-img">
                                @elseif($hosLogo)
                                    <img src="{{ asset('storage/' . $hosLogo) }}" alt="Hospital Logo" class="rx-logo-img">
                                @else
                                    <div class="rx-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                                @endif
                            </div>
                        @endif

                        <div class="rx-hospital-text">
                            @if($printName && $hosName)
                                <h1 class="rx-hospital-name">{{ $hosName }}</h1>
                            @endif
                            @if($printAddress && $hosAddr)
                                <div class="rx-detail-line"><i class="fa-solid fa-location-dot me-1"></i>{{ $hosAddr }}</div>
                            @endif
                            @if($printContact)
                                <div class="rx-detail-line">
                                    @if($hosPhone)<span><i class="fa-solid fa-phone me-1"></i>{{ $hosPhone }}</span>@endif
                                    @if($hosEmail)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $hosEmail }}</span>@endif
                                    @if($hosWeb)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $hosWeb }}</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($customHeader)
                    <div class="rx-custom-header-text">{!! nl2br(e($customHeader)) !!}</div>
                @endif
                <div class="rx-header-divider"></div>

                {{-- Prescription Heading (below divider) --}}
                <div class="rx-report-heading">PRESCRIPTION</div>
                <div class="rx-doc-meta-row">
                    <span class="rx-meta-date"><i class="fa-regular fa-calendar me-1"></i>Date: {{ $prescription->prescribed_date ? $prescription->prescribed_date->format('F d, Y') : now()->format('F d, Y') }}</span>
                    <span class="rx-meta-ref">
                        <strong>RX-{{ str_pad($prescription->id, 5, '0', STR_PAD_LEFT) }}</strong>
                        @if($prescription->status === 'dispensed')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1"><i class="fa-solid fa-check me-1"></i>Dispensed</span>
                        @elseif($prescription->status === 'cancelled')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 ms-1"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                        @else
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 ms-1"><i class="fa-solid fa-stethoscope me-1"></i>Active</span>
                        @endif
                        @if($prescription->appointment)
                            <span class="badge bg-light text-dark border ms-1">APT-{{ $prescription->appointment_id }}</span>
                        @endif
                    </span>
                </div>
            </div>

            <!-- 2. Patient & Prescribing Doctor Cards (Balanced 2-Column Grid) -->
            <div class="rx-patient-doctor-row">
                <!-- Patient Card -->
                <div class="rx-info-card rx-patient-card">
                    <div class="rx-card-header-label">
                        <span><i class="fa-solid fa-user me-1 text-theme"></i> PATIENT INFORMATION</span>
                        <span class="rx-patient-badge">{{ $patientNumber }}</span>
                    </div>
                    <div class="rx-card-name">{{ $patientName }}</div>
                    <div class="rx-card-meta-line">
                        @if($patientAge)<span><i class="fa-solid fa-cake-candles me-1 text-muted"></i>{{ $patientAge }}</span>@endif
                        @if($patientGender)<span class="ms-2"><i class="fa-solid fa-venus-mars me-1 text-muted"></i>{{ $patientGender }}</span>@endif
                        @if($patientPhone)<span class="ms-2"><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $patientPhone }}</span>@endif
                        @if($patientBlood)<span class="ms-2 badge bg-danger-subtle text-danger border border-danger-subtle">Blood: {{ $patientBlood }}</span>@endif
                    </div>
                </div>

                <!-- Prescribing Doctor Card -->
                <div class="rx-info-card rx-doctor-card">
                    <div class="rx-card-header-label">
                        <span><i class="fa-solid fa-user-doctor me-1 text-theme"></i> PRESCRIBING PHYSICIAN</span>
                        <span class="rx-doctor-badge">{{ $designation }}</span>
                    </div>
                    <div class="rx-card-name">{{ $doctorName }}</div>
                    <div class="rx-card-meta-line">
                        @if(count($docSubDetails) > 0)
                            <span><i class="fa-solid fa-stethoscope me-1 text-muted"></i>{{ implode(' • ', $docSubDetails) }}</span>
                        @endif
                        @if($doctor?->phone)
                            <span class="ms-2"><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $doctor->phone }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 3. Prescribed Medications & Dosage Regimen (Core Clinical Section) -->
            <div class="rx-medications-section">
                <div class="rx-regimen-header">
                    <span class="rx-symbol">℞</span>
                    <div class="rx-regimen-title-wrap">
                        <h4 class="rx-regimen-title">Prescribed Medication &amp; Dosage Instructions</h4>
                        <span class="rx-regimen-subtitle">Follow strictly as directed by the prescribing physician</span>
                    </div>
                </div>

                @if($prescription->items->count() > 0)
                    {{-- ── STRUCTURED MEDICATION TABLE (New Architecture) ── --}}
                    <div class="rx-items-table-wrapper">
                        <table class="rx-print-table">
                            <thead>
                                <tr>
                                    <th style="width: 38px;" class="text-center rx-col-num">#</th>
                                    <th style="min-width: 140px;" class="rx-col-med">Medication</th>
                                    <th style="width: 110px;" class="rx-col-qty"><span class="d-print-none">Quantity</span><span class="d-none d-print-inline">QTY</span></th>
                                    <th style="width: 150px;" class="rx-col-freq">Frequency</th>
                                    <th style="min-width: 140px;" class="rx-col-route">Route / Instruction</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($prescription->items as $item)
                                    <tr class="rx-item-print-row">
                                        <td class="text-center rx-table-num">{{ $loop->iteration }}</td>
                                        <td class="rx-table-med-name">{{ $item->medication_name }}</td>
                                        <td class="rx-table-qty">{{ $item->quantity ?: '—' }}</td>
                                        <td class="rx-table-freq">{{ $item->frequency ?: '—' }}</td>
                                        <td class="rx-table-route">{{ $item->route_instruction ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    {{-- ── LEGACY FREE-TEXT FALLBACK (Historical Prescriptions) ── --}}
                    <div class="rx-medicines-list">
                        @forelse($parsedMedicines as $med)
                            <div class="rx-med-row">
                                <div class="rx-med-num">{{ $med['num'] }}</div>
                                <div class="rx-med-body">
                                    <div class="rx-med-name">{{ $med['name'] }}</div>
                                    @if($med['instructions'])
                                        <div class="rx-med-instructions">
                                            <i class="fa-regular fa-clock me-1 text-muted"></i> {{ $med['instructions'] }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rx-med-empty">
                                <i class="fa-solid fa-prescription-bottle-medical me-2 text-muted"></i> No specific medication records entered.
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>

            <!-- 4. Clinical Advice & Doctor's Notes (Omitted cleanly if empty) -->
            @if(trim($prescription->notes ?? ''))
                <div class="rx-notes-block">
                    <div class="rx-notes-title">
                        <i class="fa-solid fa-clipboard-user me-1 text-theme"></i> Advice &amp; Additional Instructions
                    </div>
                    <div class="rx-notes-content">{!! nl2br(e($prescription->notes)) !!}</div>
                </div>
            @endif

            <!-- 5. Signatures & Stamps Block (Protected against awkward page breaks) -->
            <div class="rx-sig-block">
                <div class="rx-sig-grid">
                    <div class="rx-sig-col">
                        <div class="rx-sig-line"></div>
                        <div class="rx-sig-role">Pharmacist Stamp / Dispensed Signature</div>
                        <div class="rx-sig-date">Date: ________________________</div>
                    </div>

                    <div class="rx-sig-col rx-sig-right">
                        <div class="rx-sig-line"></div>
                        <div class="rx-sig-role">Doctor's Signature &amp; Stamp</div>
                        <div class="rx-sig-name">{{ $doctorName }}</div>
                    </div>
                </div>
            </div>

            <!-- 6. Footer Block -->
            <div class="rx-footer-block">
                @if($disclaimer)
                    <div class="rx-disclaimer"><strong>Notice:</strong> {{ $disclaimer }}</div>
                @endif
                @if($customFooter)
                    <div class="rx-custom-footer">{{ $customFooter }}</div>
                @endif
                <div class="rx-meta-footer">
                    <span>{{ $sysTitle }}</span>
                    <span>&middot;</span>
                    <span>Printed: {{ now()->format('M d, Y – h:i A') }}</span>
                    <span>&middot;</span>
                    <span>CONFIDENTIAL MEDICAL RECORD</span>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- ============================================================
     PRESCRIPTION PRINT & SCREEN CSS
============================================================ -->
<style>
/* ─── CSS Variables Scoped to Prescription ────────────────────── */
#printable-rx {
    --rx-theme: {{ $themeAccent }};
    --rx-dark: {{ $themeDark }};
    --rx-light: {{ $themeLight }};
    --rx-border: #dde1e7;
    --rx-text: #000000;
    --rx-muted: #374151;
    --rx-bg-light: #f8fafc;
    color: var(--rx-text);
    background: #ffffff;
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

.text-theme { color: var(--rx-theme) !important; }

/* ─── Screen Card Presentation ────────────────────────────────── */
.rx-card-body {
    padding: 2.25rem 2.5rem;
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

#printable-rx {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* ─── Header Block ────────────────────────────────────────────── */
.rx-header-block {
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-accent-bar {
    height: 4px;
    background: linear-gradient(90deg, var(--rx-theme) 0%, var(--rx-light) 50%, var(--rx-theme) 100%);
    border-radius: 2px;
    margin-bottom: 0.85rem;
}

.rx-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.rx-hospital-info {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1;
    min-width: 0;
}

.rx-logo-wrap {
    flex-shrink: 0;
    max-height: 74px;
    max-width: 170px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.rx-logo-img {
    max-height: 74px !important;
    max-width: 170px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block !important;
}

.rx-logo-fallback {
    font-size: 2.8rem;
    color: var(--rx-theme);
    line-height: 1;
}

.rx-hospital-text {
    flex: 1;
    min-width: 0;
}

.rx-hospital-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--rx-dark);
    margin: 0 0 .2rem 0;
    line-height: 1.2;
}

.rx-detail-line {
    font-size: 14px;
    color: var(--rx-muted);
    margin: .15rem 0 0 0;
    line-height: 1.35;
}

.rx-custom-header-text {
    margin-top: 0.5rem;
    padding: 0.35rem 0.65rem;
    background: var(--rx-bg-light);
    border: 1px solid var(--rx-border);
    border-radius: 4px;
    font-size: 0.8rem;
    text-align: center;
    color: var(--rx-muted);
}

.rx-header-divider {
    height: 2px;
    background: linear-gradient(90deg, var(--rx-theme) 0%, var(--rx-border) 100%);
    margin-top: 0.75rem;
    border-radius: 1px;
}

/* ─── Prescription Heading & Meta Row (below divider) ───────── */
.rx-report-heading {
    font-size: 22px;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--rx-dark);
    margin-top: 0.55rem;
    margin-bottom: 0.2rem;
}

.rx-doc-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: var(--rx-muted);
    margin-bottom: 0.25rem;
}

.rx-meta-date {
    /* left-aligned by flex default */
}

.rx-meta-ref {
    font-weight: 600;
    color: var(--rx-dark);
    text-align: right;
}

/* ─── Patient & Doctor Cards ──────────────────────────────────── */
.rx-patient-doctor-row {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-info-card {
    border: 1.5px solid var(--rx-border);
    border-radius: 8px;
    padding: 0.65rem 0.85rem;
    background: #ffffff;
}

.rx-card-header-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--rx-muted);
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}

.rx-patient-badge, .rx-doctor-badge {
    background: var(--rx-bg-light);
    border: 1px solid var(--rx-border);
    border-radius: 4px;
    padding: 1px 6px;
    font-size: 11px;
    font-weight: 700;
    color: var(--rx-dark);
}

.rx-card-name {
    font-size: 16px;
    font-weight: 700;
    color: var(--rx-text);
    line-height: 1.2;
    margin-bottom: 0.2rem;
}

.rx-card-meta-line {
    font-size: 14px;
    color: var(--rx-muted);
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.2rem 0.5rem;
}

/* ─── Prescription Core Regimen ──────────────────────────────── */
.rx-medications-section {
    margin-bottom: 1.15rem;
}

.rx-regimen-header {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding-bottom: 0.4rem;
    border-bottom: 1.5px solid var(--rx-border);
    margin-bottom: 0.75rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-symbol {
    font-family: "Times New Roman", Times, serif;
    font-size: 2.2rem;
    font-weight: 900;
    font-style: italic;
    color: var(--rx-theme);
    line-height: 0.9;
    user-select: none;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rx-regimen-title-wrap {
    flex: 1;
}

.rx-regimen-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--rx-text);
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.rx-regimen-subtitle {
    font-size: 12px;
    color: var(--rx-muted);
    display: block;
}

.rx-medicines-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.rx-med-row {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.6rem 0.75rem;
    border: 1px solid var(--rx-border);
    border-radius: 6px;
    background: #ffffff;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-med-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: var(--rx-bg-light);
    border: 1px solid var(--rx-border);
    color: var(--rx-dark);
    font-weight: 700;
    font-size: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
}

.rx-med-body {
    flex: 1;
    min-width: 0;
}

.rx-med-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--rx-text);
    line-height: 1.3;
}

.rx-med-instructions {
    font-size: 14px;
    color: var(--rx-muted);
    margin-top: 0.2rem;
    line-height: 1.35;
}

.rx-med-empty {
    padding: 1.5rem;
    text-align: center;
    color: var(--rx-muted);
    border: 1px dashed var(--rx-border);
    border-radius: 6px;
    font-size: 14px;
}

/* ─── Structured Prescription Items Table (Screen Styling) ────── */
.rx-items-table-wrapper {
    width: 100%;
    margin-bottom: 0.75rem;
    overflow-x: auto;
}

.rx-print-table {
    width: 100%;
    border-collapse: collapse;
    background: #ffffff;
}

.rx-print-table thead th {
    background-color: var(--rx-bg-light);
    color: var(--rx-dark);
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    border: 1px solid var(--rx-border);
    padding: 6px 10px;
    vertical-align: middle;
}

.rx-print-table tbody td {
    border: 1px solid var(--rx-border);
    padding: 7px 10px;
    font-size: 14px;
    color: var(--rx-text);
    vertical-align: top;
}

.rx-item-print-row:nth-child(even) td {
    background-color: #fafbfc;
}

.rx-table-num {
    font-weight: 600;
    color: var(--rx-muted);
}

.rx-table-med-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--rx-text);
}

.rx-table-qty {
    color: var(--rx-text);
}

.rx-table-freq {
    font-weight: 600;
    color: var(--rx-dark);
}

.rx-table-route {
    color: var(--rx-text);
}

/* ─── Notes Block ─────────────────────────────────────────────── */
.rx-notes-block {
    border: 1.5px solid var(--rx-border);
    border-left: 4px solid var(--rx-theme);
    border-radius: 6px;
    padding: 0.6rem 0.85rem;
    background: #ffffff;
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-notes-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--rx-text);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 0.25rem;
}

.rx-notes-content {
    font-size: 14px;
    color: var(--rx-text);
    line-height: 1.4;
    white-space: pre-line;
}

/* ─── Signatures Block ────────────────────────────────────────── */
.rx-sig-block {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-sig-grid {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 2rem;
}

.rx-sig-col {
    min-width: 200px;
}

.rx-sig-right {
    text-align: right;
}

.rx-sig-line {
    width: 180px;
    border-top: 1.5px solid #000000;
    margin-bottom: 0.35rem;
}

.rx-sig-right .rx-sig-line {
    margin-left: auto;
    width: 200px;
}

.rx-sig-role {
    font-size: 12px;
    font-weight: 600;
    color: var(--rx-muted);
    text-transform: uppercase;
}

.rx-sig-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--rx-text);
    margin-top: 0.1rem;
}

.rx-sig-date {
    font-size: 12px;
    color: var(--rx-muted);
    margin-top: 0.1rem;
}

/* ─── Footer Block ────────────────────────────────────────────── */
.rx-footer-block {
    border-top: 1px solid var(--rx-border);
    padding-top: 0.6rem;
    text-align: center;
    font-size: 10px;
    color: var(--rx-muted);
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-disclaimer {
    margin-bottom: 0.2rem;
    font-style: italic;
    font-size: 10px;
}

.rx-custom-footer {
    margin-bottom: 0.2rem;
    font-size: 10px;
}

.rx-meta-footer {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.3rem 0.5rem;
    font-size: 10px;
    color: #6b7280;
}

/* ============================================================
   PRINT MEDIA RULES (FLOWABLE MULTI-PAGE ARCHITECTURE)
============================================================ */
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
    .card-header-actions,
    .btn-group {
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
    .container-fluid.rx-page-container {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        flex: none !important;
        display: block !important;
    }

    /* 3. Flowable Multi-Page Document Container (NOT absolute, NOT fixed) */
    #printable-rx {
        position: relative !important;
        display: block !important;
        container-type: size !important;
        height: 100vh !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        color: #000000 !important;
        box-sizing: border-box !important;
        overflow: visible !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 12.5px !important;
        line-height: 1.45 !important;
    }

    .rx-card-body {
        padding: 0 !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        line-height: 1.45 !important;
    }

    /* Optimized Prescription Page Margins — browser controls paper size & orientation */
    @page {
        margin: 5mm 6mm !important;
    }

    /* 4. Natural Document Insets & Proportional Typography (A5 Portrait Baseline) */
    #printable-rx {
        padding: 2mm 3mm !important;
    }

    /* 5. Typography & High-Contrast Enforcement */
    #printable-rx,
    #printable-rx * {
        color: #000000 !important;
    }

    #printable-rx .rx-logo-wrap,
    #printable-rx .rx-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }
    #printable-rx .rx-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-rx .rx-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-rx .rx-report-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-rx .rx-doc-meta-row,
    #printable-rx .rx-meta-date,
    #printable-rx .rx-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-rx .rx-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    #printable-rx .rx-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-rx .rx-regimen-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-regimen-subtitle {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    #printable-rx .rx-accent-bar,
    #printable-rx .rx-header-divider {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #printable-rx .rx-symbol {
        color: {{ $themeAccent }} !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #printable-rx .rx-notes-block {
        border-left: 4px solid {{ $themeAccent }} !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Print-Only: Doctor Card Hidden & Patient Card Expanded */
    .rx-patient-doctor-row {
        grid-template-columns: 1fr !important;
    }
    .rx-doctor-card {
        display: none !important;
    }

    /* 6. Structured Medication Table Print Rules */
    .rx-print-table {
        width: 100% !important;
        border-collapse: collapse !important;
        margin-top: 4px !important;
        margin-bottom: 8px !important;
    }

    .rx-print-table thead {
        display: table-header-group !important;
    }

    .rx-print-table th {
        background-color: #f1f5f9 !important;
        color: #000000 !important;
        border: 1px solid #94a3b8 !important;
        padding: 3.5px 7px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rx-print-table th.rx-col-qty,
    .rx-print-table td.rx-table-qty {
        width: 55px !important;
        min-width: 55px !important;
        max-width: 65px !important;
        text-align: center !important;
    }

    .rx-print-table th.rx-col-med,
    .rx-print-table td.rx-table-med-name {
        width: auto !important;
        min-width: 160px !important;
    }

    .rx-print-table td {
        border: 1px solid #cbd5e1 !important;
        padding: 3.5px 7px !important;
        font-size: 12px !important;
        font-weight: 400 !important;
        vertical-align: top !important;
        color: #000000 !important;
    }

    .rx-item-print-row {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .rx-item-print-row:nth-child(even) td {
        background-color: #f8fafc !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rx-table-med-name,
    .rx-med-name {
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #000000 !important;
    }

    .rx-med-instructions {
        font-size: 12px !important;
        font-weight: 400 !important;
    }

    .rx-notes-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }

    .rx-notes-content {
        font-size: 12px !important;
        font-weight: 400 !important;
    }

    .rx-sig-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }

    .rx-sig-role,
    .rx-sig-date {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    .rx-footer-block,
    .rx-footer-block * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    /* 7. Page Break Controls (Natural Flow Without Broken Elements) */
    .rx-header-block,
    .rx-patient-doctor-row,
    .rx-regimen-header,
    .rx-notes-block,
    .rx-sig-block,
    .rx-footer-block {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .rx-med-row {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        border-color: #c8ced3 !important;
    }

    /* ─── Adaptive Typography: 4 Distinct Paper Modes ───────────── */
    /* Mode 1: A5 Landscape */
    @container (min-width: 170mm) and (max-width: 239mm) and (max-height: 220mm) {
        #printable-rx {
            font-size: 12px !important;
            padding: 2mm 3mm !important;
        }
        #printable-rx .rx-logo-wrap,
        #printable-rx .rx-logo-img {
            max-height: 60px !important;
            max-width: 145px !important;
        }
        #printable-rx .rx-hospital-name {
            font-size: 22px !important;
            font-weight: 700 !important;
            margin-bottom: 0.10rem !important;
        }
        #printable-rx .rx-detail-line {
            font-size: 12px !important;
            font-weight: 400 !important;
            line-height: 1.25 !important;
        }
        #printable-rx .rx-report-heading {
            font-size: 18px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-rx .rx-doc-meta-row,
        #printable-rx .rx-meta-date,
        #printable-rx .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-card-header-label {
            font-size: 11px !important;
            font-weight: 600 !important;
        }
        #printable-rx .rx-card-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-card-meta-line {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-regimen-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-print-table th {
            font-size: 12px !important;
            font-weight: 700 !important;
            padding: 3.5px 7px !important;
        }
        #printable-rx .rx-print-table td {
            font-size: 12px !important;
            font-weight: 400 !important;
            padding: 3.5px 7px !important;
        }
        #printable-rx .rx-table-med-name,
        #printable-rx .rx-med-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-med-instructions {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-notes-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-notes-content {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-sig-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-sig-role,
        #printable-rx .rx-sig-date {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-footer-block,
        #printable-rx .rx-footer-block * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 2: A4 Portrait */
    @container (min-width: 170mm) and (min-height: 240mm) {
        #printable-rx {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-rx .rx-logo-wrap,
        #printable-rx .rx-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-rx .rx-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-rx .rx-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-rx .rx-report-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-rx .rx-doc-meta-row,
        #printable-rx .rx-meta-date,
        #printable-rx .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-rx .rx-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-regimen-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-print-table th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-rx .rx-print-table td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-rx .rx-table-med-name,
        #printable-rx .rx-med-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-med-instructions {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-notes-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-notes-content {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-sig-name {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-sig-role,
        #printable-rx .rx-sig-date {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-footer-block,
        #printable-rx .rx-footer-block * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 3: A4 Landscape */
    @container (min-width: 240mm) {
        #printable-rx {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-rx .rx-logo-wrap,
        #printable-rx .rx-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-rx .rx-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-rx .rx-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-rx .rx-report-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-rx .rx-doc-meta-row,
        #printable-rx .rx-meta-date,
        #printable-rx .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-rx .rx-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-regimen-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-print-table th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-rx .rx-print-table td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-rx .rx-table-med-name,
        #printable-rx .rx-med-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-med-instructions {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-notes-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-notes-content {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-sig-name {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-rx .rx-sig-role,
        #printable-rx .rx-sig-date {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-rx .rx-footer-block,
        #printable-rx .rx-footer-block * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }
}

/* ─── Reliable A4 Print Overrides ─── */
@media print and (min-width: 185mm) and (max-width: 215mm) and (orientation: portrait) {
    #printable-rx .rx-logo-wrap,
    #printable-rx .rx-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-rx .rx-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-detail-line,
    #printable-rx .rx-card-meta-line,
    #printable-rx .rx-print-table td,
    #printable-rx .rx-med-instructions,
    #printable-rx .rx-notes-content {
        font-size: 14px !important;
    }
    #printable-rx .rx-card-name,
    #printable-rx .rx-regimen-title,
    #printable-rx .rx-notes-title,
    #printable-rx .rx-table-med-name,
    #printable-rx .rx-med-name {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-print-table th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-sig-role,
    #printable-rx .rx-sig-date {
        font-size: 12px !important;
    }
}

@media print and (min-width: 265mm) {
    #printable-rx .rx-logo-wrap,
    #printable-rx .rx-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-rx .rx-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-detail-line,
    #printable-rx .rx-card-meta-line,
    #printable-rx .rx-print-table td,
    #printable-rx .rx-med-instructions,
    #printable-rx .rx-notes-content {
        font-size: 14px !important;
    }
    #printable-rx .rx-card-name,
    #printable-rx .rx-regimen-title,
    #printable-rx .rx-notes-title,
    #printable-rx .rx-table-med-name,
    #printable-rx .rx-med-name {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-print-table th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-rx .rx-sig-role,
    #printable-rx .rx-sig-date {
        font-size: 12px !important;
    }
}

/* PDF Mode Specific Styling (Used by html2pdf.js) */
.pdf-mode #printable-rx {
    padding: 8mm 10mm !important;
    border: none !important;
    box-shadow: none !important;
}
.pdf-mode .rx-card-body {
    padding: 0 !important;
}
</style>

@push('scripts')
<script>
(function() {
    'use strict';

    // Paper size and orientation are controlled exclusively by the user's browser / printer dialog.
    // No hardcoded @page dimensions are injected, allowing seamless A4, A5, Portrait, and Landscape printing.

    // Auto-Print Trigger (Used by Queue hidden iframe or redirect_to=print)
    @if(request('print') == 'true')
        setTimeout(function() {
            window.print();
        }, 500);
    @endif
})();
</script>
@endpush

@endsection

