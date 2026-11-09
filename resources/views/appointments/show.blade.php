@extends('layouts.app')
@section('title', 'Appointment Slip – APT-' . str_pad($appointment->id, 5, '0', STR_PAD_LEFT))

@php
    $hosLogo       = \App\Models\Setting::get('hospital_logo');
    $hosName       = \App\Models\Setting::get('hospital_name', 'Hospital');
    $hosAddress    = \App\Models\Setting::get('hospital_address');
    $hosPhone      = \App\Models\Setting::get('hospital_phone');
    $hosEmail      = \App\Models\Setting::get('hospital_email');
    $hosWebsite    = \App\Models\Setting::get('hospital_website');
    $sysTitle      = \App\Models\Setting::get('system_title', 'HMS');
    $disclaimer    = \App\Models\Setting::get('print_disclaimer');
    $customFooter  = \App\Models\Setting::get('print_footer_text');
    $themeAccent   = \App\Models\Setting::get('theme_accent_red', '#d32f2f');
    $themeDark     = \App\Models\Setting::get('theme_primary_dark', '#0f2027');
    $themeLight    = \App\Models\Setting::get('theme_primary_light', '#18725a');
    $printedByName = auth()->check() ? auth()->user()->name : 'Guest';
    $printedByRole = auth()->check() ? ucwords(str_replace('_', ' ', auth()->user()->role)) : '';
    $printedOn     = now()->format('F d, Y – h:i A');
    $printNow      = now()->format('F d, Y H:i');
    $apptBill      = $appointment->bills()->latest()->first();

    /* Embed logo as base64 so it renders in print dialogs */
    $logoBase64 = '';
    if ($hosLogo && file_exists(storage_path('app/public/' . $hosLogo))) {
        $ld = @file_get_contents(storage_path('app/public/' . $hosLogo));
        if ($ld) {
            $ext  = strtolower(pathinfo($hosLogo, PATHINFO_EXTENSION));
            $mime = match($ext) { 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/jpeg' };
            $logoBase64 = 'data:'.$mime.';base64,'.base64_encode($ld);
        }
    }

    /* Read paper size & orientation from Print Settings (Single Source of Truth) */
    $rawPaperSize       = strtoupper(\App\Models\Setting::get('print_paper_size', 'A4'));
    $rawOrientation     = strtolower(\App\Models\Setting::get('print_orientation', 'portrait'));
    $printPaper         = in_array($rawPaperSize, ['A4', 'A5', 'A6']) ? $rawPaperSize : 'A4';
    $printOrient        = in_array($rawOrientation, ['portrait', 'landscape']) ? $rawOrientation : 'portrait';
    $defaultPaperKey    = strtolower($printPaper) . '-' . $printOrient;

    /* Appointment Slip print rotation */
    $aptPrintRotation = \App\Models\Setting::get('apt_print_rotation', '0');
    $aptPrintRotation = in_array($aptPrintRotation, ['0', '90', '270', '180']) ? $aptPrintRotation : '0';
@endphp

@section('content')

{{-- ══════════════════════════════════════════════════════════
     SCREEN-ONLY: action bar with paper-size selector
══════════════════════════════════════════════════════════ --}}
<div class="container-fluid py-4 d-print-none" id="apt-screen-bar">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-calendar-check text-danger me-2"></i> Appointment Slip
        </h2>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('appointments.index') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Appointments
            </a>
            <button id="apt-print-btn" class="btn btn-outline-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Slip
            </button>
        </div>
    </div>
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
</div>

{{-- ══════════════════════════════════════════════════════════
     PRINTABLE APPOINTMENT SLIP (CANVAS CONTAINER)
══════════════════════════════════════════════════════════ --}}
<div id="apt-outer">
<div id="apt-print-sheet">
<div id="printable-appointment">

    {{-- ── HEADER ──────────────────────────────────────────── --}}
    <div class="sl-header">
        <div class="sl-header-left">
            <div class="sl-logo-box">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="{{ $hosName }}" class="sl-logo-img">
                @else
                    <div class="sl-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                @endif
            </div>
            <div class="sl-hosp-block">
                <div class="sl-hosp-name">{{ $hosName }}</div>
                @if($hosAddress)
                <div class="sl-hosp-line">
                    <i class="fa-solid fa-location-dot sl-teal-icon"></i>{{ $hosAddress }}
                </div>
                @endif
                <div class="sl-hosp-line sl-hosp-contact">
                    @if($hosPhone)
                    <span><i class="fa-solid fa-phone sl-teal-icon"></i>{{ $hosPhone }}</span>
                    @endif
                    @if($hosEmail)
                    <span><i class="fa-solid fa-envelope sl-teal-icon"></i>{{ $hosEmail }}</span>
                    @endif
                    @if($hosWebsite && !$hosPhone && !$hosEmail)
                    <span><i class="fa-solid fa-globe sl-teal-icon"></i>{{ $hosWebsite }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>{{-- /.sl-header --}}

    {{-- Main horizontal divider --}}
    <div class="sl-main-divider"></div>

    {{-- Centered Appointment Slip Title --}}
    <div class="sl-report-heading">APPOINTMENT SLIP</div>

    {{-- Date (Left) + Reference / Appointment Number (Right) --}}
    <div class="sl-doc-meta-row">
        <div class="sl-meta-date">
            <i class="fa-regular fa-clock sl-teal-icon me-1"></i><strong>Date:</strong>&nbsp;{{ $printNow }}
            @if($appointment->time_slot)
                <span class="ms-3"><i class="fa-regular fa-clock sl-teal-icon me-1"></i><strong>Time:</strong>&nbsp;{{ $appointment->time_slot }}</span>
            @endif
        </div>
        <div class="sl-meta-ref">
            <span class="sl-badge-ref">
                <i class="fa-regular fa-rectangle-list sl-teal-icon me-1"></i>APT-{{ str_pad($appointment->id, 5, '0', STR_PAD_LEFT) }}
            </span>
            @php
                $headerPStatus = $apptBill ? $apptBill->payment_status : ($appointment->card_fee > 0 ? 'unpaid' : 'paid');
            @endphp
            <span class="sl-badge-status ms-2">
                @if($headerPStatus==='paid') Paid @elseif($headerPStatus==='partial') Partial @else Unpaid @endif
            </span>
        </div>
    </div>

    {{-- ── PATIENT + DOCTOR ROW ────────────────────────────── --}}
    <div class="sl-pd-row">

        {{-- Patient card: left = patient info, right = token card no. --}}
        <div class="sl-patient-card">

            <div class="sl-patient-info">
                <div class="sl-card-label">
                    <i class="fa-solid fa-user sl-teal-icon"></i>&nbsp;PATIENT
                </div>
                <div class="sl-person-name">
                    {{ $appointment->patient->first_name }} {{ $appointment->patient->last_name ?? '' }}
                </div>

                {{-- Combined single horizontal line: PT ID, Phone & Blood Type --}}
                <div class="sl-patient-inline-row">
                    <span class="sl-patient-inline-item">
                        <i class="fa-regular fa-id-card"></i>PT-{{ str_pad($appointment->patient->id, 5, '0', STR_PAD_LEFT) }}
                    </span>
                    @if($appointment->patient->phone)
                    <span class="sl-patient-inline-item">
                        <i class="fa-solid fa-phone"></i>{{ $appointment->patient->phone }}
                    </span>
                    @endif
                    @if($appointment->patient->blood_group)
                    <span class="sl-patient-inline-item">
                        <i class="fa-solid fa-droplet"></i>{{ $appointment->patient->blood_group }}
                    </span>
                    @endif
                    @if($appointment->patient->email)
                    <span class="sl-patient-inline-item">
                        <i class="fa-solid fa-envelope"></i>{{ $appointment->patient->email }}
                    </span>
                    @endif
                </div>

                {{-- Bill Number on its own separate line below the combined details --}}
                @if($apptBill)
                <div class="sl-bill-no-row">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span class="sl-bill-no-lbl">Bill Number:</span>
                    <span class="sl-bill-no-val">BIL-{{ str_pad($apptBill->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
                @endif
            </div>

            {{-- Token Card No. — inside patient card, right column --}}
            @if($appointment->token_card_no)
            <div class="sl-token-col">
                <div class="sl-token-label">TOKEN CARD NO.</div>
                <div class="sl-token-num">#{{ $appointment->token_card_no }}</div>
            </div>
            @endif

        </div>{{-- /.sl-patient-card --}}

        {{-- Assigned Doctor card --}}
        <div class="sl-doctor-card">
            <div class="sl-card-label">
                <i class="fa-solid fa-user-doctor sl-teal-icon"></i>&nbsp;ASSIGNED DOCTOR
            </div>
            <div class="sl-person-name">
                {{ $appointment->staff->first_name ?? 'N/A' }} {{ $appointment->staff->last_name ?? '' }}
            </div>
            @php
                $docSpecialization = trim($appointment->staff?->specialization ?? '');
                $docDepartment     = trim($appointment->department?->name ?? $appointment->staff?->department?->name ?? '');
            @endphp
            @if($docSpecialization)
            <div class="sl-person-detail">
                <i class="fa-solid fa-bookmark"></i>{{ $docSpecialization }}
            </div>
            @endif
            @if($docDepartment && strcasecmp($docSpecialization, $docDepartment) !== 0)
            <div class="sl-person-detail">
                <i class="fa-solid fa-bookmark"></i>{{ $docDepartment }}
            </div>
            @endif
            @if($appointment->time_slot)
            <div class="sl-person-detail">
                <i class="fa-regular fa-clock"></i>{{ $appointment->time_slot }}
            </div>
            @endif
        </div>

    </div>{{-- /.sl-pd-row --}}

    {{-- ── BILLING CARD (Strict Vertical Order) ──────────────── --}}
    <div class="sl-billing-card">

        {{-- 1. Consultation Fee --}}
        <div class="sl-bill-row">
            <span class="sl-bill-lbl">CONSULTATION FEE:</span>
            <span class="sl-bill-val sl-val-red">
                <i class="fa-solid fa-circle-dollar-sign"></i>
                ${{ number_format($appointment->card_fee ?? ($apptBill ? $apptBill->total : 0), 2) }}
            </span>
        </div>

        {{-- 2. Amount Paid --}}
        <div class="sl-bill-dash"></div>
        <div class="sl-bill-row">
            <span class="sl-bill-lbl">AMOUNT PAID:</span>
            <span class="sl-bill-val sl-val-green">
                <i class="fa-solid fa-circle-check"></i>
                ${{ number_format($apptBill ? $apptBill->paid_amount : 0, 2) }}
            </span>
        </div>

        {{-- 3. Payment Status --}}
        <div class="sl-bill-dash"></div>
        <div class="sl-bill-row">
            <span class="sl-bill-lbl">PAYMENT STATUS:</span>
            @php
                $pStatus = $apptBill ? $apptBill->payment_status : ($appointment->card_fee > 0 ? 'unpaid' : 'paid');
            @endphp
            <span class="sl-bill-val @if($pStatus==='paid') sl-val-green @elseif($pStatus==='partial') sl-val-orange @else sl-val-gray @endif">
                <i class="fa-solid fa-wallet"></i>
                @if($pStatus==='paid') Paid in Full
                @elseif($pStatus==='partial') Partial Payment
                @else Unpaid @endif
            </span>
        </div>

        {{-- 4. Booked On --}}
        <div class="sl-bill-dash"></div>
        <div class="sl-bill-row">
            <span class="sl-bill-lbl">BOOKED ON:</span>
            <span class="sl-bill-val">
                <i class="fa-regular fa-calendar"></i>
                {{ $appointment->created_at->format('M d, Y H:i') }}
            </span>
        </div>

    </div>{{-- /.sl-billing-card --}}

    {{-- ── NOTES (conditional) ─────────────────────────────── --}}
    @if($appointment->notes)
    <div class="sl-notes-card">
        <div class="sl-notes-lbl"><i class="fa-solid fa-note-sticky"></i>&nbsp;NOTES / SYMPTOMS</div>
        <div class="sl-notes-body">{{ $appointment->notes }}</div>
    </div>
    @endif

    {{-- ── SIGNATURE (Enhanced Visibility & Space) ─────────── --}}
    <div class="sl-sig-card">

        <div class="sl-sig-col">
            <div class="sl-sig-row">
                <i class="fa-solid fa-pen-nib sl-teal-icon sl-sig-ico"></i>
                <span class="sl-sig-lbl">Patient Signature:</span>
                <span class="sl-sig-line"></span>
            </div>
            <div class="sl-sig-date-row">
                <span class="sl-sig-date-lbl">Date:</span>
                <span class="sl-sig-date-line"></span>
            </div>
        </div>

        <div class="sl-sig-col">
            <div class="sl-sig-row">
                <i class="fa-solid fa-pen-nib sl-teal-icon sl-sig-ico"></i>
                <span class="sl-sig-lbl">Receptionist / Staff:</span>
                <span class="sl-sig-line"></span>
            </div>
            <div class="sl-sig-date-row">
                <span class="sl-sig-date-lbl">Date:</span>
                <span class="sl-sig-date-line"></span>
            </div>
        </div>

    </div>{{-- /.sl-sig-card --}}

    {{-- ── FOOTER ────────────────────────────────────────────── --}}
    @if($disclaimer)
    <div class="sl-disclaimer">{{ $disclaimer }}</div>
    @endif
    @if($customFooter)
    <div class="sl-custom-footer">{{ $customFooter }}</div>
    @endif
    <div class="sl-footer">
        <span class="sl-ft-item">
            <i class="fa-solid fa-shield-halved"></i>&nbsp;{{ $sysTitle }}
        </span>
        <span class="sl-ft-sep">|</span>
        <span class="sl-ft-item">
            Printed By:&nbsp;<strong>{{ $printedByName }}{{ $printedByRole ? ' ('.$printedByRole.')' : '' }}</strong>
        </span>
        <span class="sl-ft-sep">|</span>
        <span class="sl-ft-item">
            Printed On:&nbsp;{{ $printedOn }}
        </span>
        <span class="sl-ft-sep">|</span>
        <span class="sl-ft-item sl-ft-conf">
            <i class="fa-solid fa-lock"></i>&nbsp;CONFIDENTIAL — For authorised personnel only
        </span>
    </div>

</div>{{-- /#printable-appointment --}}
</div>{{-- /#apt-print-sheet --}}
</div>{{-- /#apt-outer --}}


{{-- ══════════════════════════════════════════════════════════
     STYLES  (NORMALIZED BLACK TEXT, BALANCED SPACING)
══════════════════════════════════════════════════════════ --}}
<style>

/* ── CSS Variables (pulled from HMS theme settings) ────── */
#printable-appointment {
    --sl-teal : {{ $themeLight }};   /* teal: badge bg, borders, icons, labels  */
    --sl-dark : {{ $themeDark }};    /* dark: accent backgrounds                 */
    --sl-red  : {{ $themeAccent }};  /* accent: amounts / amounts outstanding    */
    --sl-gray : #6b7280;
    --sl-bl   : #dde1e7;             /* border-light: patient/sig cards          */
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
    background : #fff;
    color      : #000000;
    line-height: 1.4;
    font-size  : 14px;
}

/* ── Screen wrapper ─────────────────────────────────────── */
#apt-outer {
    max-width : {{ $printOrient === 'landscape' ? '1000px' : '880px' }};
    margin    : 0 auto 2.5rem;
    padding   : 0 1rem;
}
#apt-print-sheet {
    width: 100%;
    display: block;
}
#printable-appointment {
    width        : 100%;
    max-width    : {{ $printOrient === 'landscape' ? '940px' : '820px' }};
    margin       : 0 auto;
    box-sizing   : border-box;
    padding      : 1.4em 1.8em;
    border-radius: 10px;
    border       : 1px solid #e5e7eb;
    box-shadow   : 0 4px 22px rgba(0,0,0,.09);
    font-size    : 14px;
}

/* ── Teal icon helper ───────────────────────────────────── */
.sl-teal-icon { color: var(--sl-teal); }

/* ════════════════════════════════════════════════════════
   HEADER
════════════════════════════════════════════════════════ */
.sl-header {
    display        : flex;
    align-items    : center;
    margin-bottom  : .38em;
}

.sl-header-left {
    display    : flex;
    align-items: center;
    gap        : 1rem;
    flex       : 1 1 auto;
    width      : 100%;
    min-width  : 0;
}
.sl-logo-box {
    flex-shrink    : 0;
    max-height     : 74px;
    max-width      : 170px;
    display        : flex;
    align-items    : center;
    justify-content: center;
}
.sl-logo-img {
    max-height : 74px !important;
    max-width  : 170px !important;
    width      : auto !important;
    height     : auto !important;
    object-fit : contain !important;
    display    : block !important;
}
.sl-logo-fallback {
    font-size  : 2.8rem;
    color      : var(--sl-teal);
    line-height: 1;
}
.sl-hosp-block {
    min-width  : 0;
    flex       : 1 1 auto;
}
.sl-hosp-name {
    font-size     : 28px;
    font-weight   : 700;
    color         : #000000;
    line-height   : 1.2;
    margin-bottom : .15rem;
    word-break    : break-word;
}
.sl-hosp-line {
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
    margin-top : .1rem;
    display    : flex;
    align-items: center;
    flex-wrap  : wrap;
    gap        : .1em .6em;
    line-height: 1.35;
}
.sl-hosp-contact { gap: .1em 1em; }
.sl-hosp-line i  { margin-right: .25rem; font-size: 1em; }

/* ════════════════════════════════════════════════════════
   MAIN HORIZONTAL DIVIDER
════════════════════════════════════════════════════════ */
.sl-main-divider {
    height       : 2px;
    background   : linear-gradient(90deg, var(--sl-teal) 0%, #c8d0d8 100%);
    margin       : .45rem 0 .55rem;
    border-radius: 1px;
}

/* ════════════════════════════════════════════════════════
   APPOINTMENT SLIP HEADING & METADATA ROW
════════════════════════════════════════════════════════ */
.sl-report-heading {
    font-size     : 22px;
    font-weight   : 700;
    text-align    : center;
    letter-spacing: .06em;
    text-transform: uppercase;
    color         : #000000;
    margin-top    : .35rem;
    margin-bottom : .35rem;
}
.sl-doc-meta-row {
    display        : flex;
    justify-content: space-between;
    align-items    : center;
    font-size      : 14px;
    font-weight    : 400;
    color          : #000000;
    margin-bottom  : .65rem;
    padding-bottom : .4rem;
    border-bottom  : 1px solid #e5e7eb;
    width          : 100%;
}
.sl-meta-date {
    display    : flex;
    align-items: center;
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
}
.sl-meta-ref {
    display    : flex;
    align-items: center;
    gap        : .4rem;
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
}
.sl-badge-ref {
    font-weight: 700;
    color      : #000000;
}
.sl-badge-status {
    display      : inline-block;
    padding      : .15em .55em;
    font-size    : 12px;
    font-weight  : 600;
    border-radius: 4px;
    background   : #e0f2fe;
    color        : #0369a1;
    border       : 1px solid #bae6fd;
}

/* ════════════════════════════════════════════════════════
   PATIENT + DOCTOR ROW
════════════════════════════════════════════════════════ */
.sl-pd-row {
    display              : grid;
    grid-template-columns: 1.28fr 1fr;
    gap                  : .6em;
    margin-bottom        : .65em;
}

/* Patient card (left portion = patient info, right portion = token) */
.sl-patient-card {
    display      : flex;
    border       : 1.5px solid var(--sl-bl);
    border-radius: 8px;
    overflow     : hidden;
    background   : #fff;
}
.sl-patient-info {
    flex        : 1 1 auto;
    padding     : .55em .75em;
    min-width   : 0;
    border-right: 1.5px solid var(--sl-bl);
}
.sl-token-col {
    flex-shrink    : 0;
    width          : 5.4em;
    display        : flex;
    flex-direction : column;
    align-items    : center;
    justify-content: center;
    padding        : .35em .3em;
    background     : #f8fafc;
}
.sl-token-label {
    font-size     : 12px;
    font-weight   : 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color         : var(--sl-teal);
    text-align    : center;
    margin-bottom : .12em;
    line-height   : 1.3;
}
.sl-token-num {
    font-size  : 24px;
    font-weight: 700;
    color      : #000000;
    line-height: 1;
    text-align : center;
}

/* Single-line horizontal patient details */
.sl-patient-inline-row {
    display      : flex;
    align-items  : center;
    flex-wrap    : wrap;
    gap          : .35em 1.2em;
    margin-top   : .25em;
    margin-bottom: .22em;
    font-size    : 14px;
    font-weight  : 400;
    color        : #000000;
    line-height  : 1.35;
}
.sl-patient-inline-item {
    display    : inline-flex;
    align-items: center;
    gap        : .35em;
    white-space: nowrap;
    font-size  : 14px;
    font-weight: 400;
}
.sl-patient-inline-item i {
    color    : var(--sl-teal);
    font-size: 14px;
}

/* Bill Number row in Patient card */
.sl-bill-no-row {
    display    : flex;
    align-items: center;
    gap        : .35em;
    margin-top : .2em;
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
    line-height: 1.35;
}
.sl-bill-no-row i {
    color    : var(--sl-teal);
    font-size: 14px;
}
.sl-bill-no-lbl {
    font-weight: 400;
    color      : #000000;
}
.sl-bill-no-val {
    font-weight: 700;
    color      : #000000;
}

/* Doctor card (right) */
.sl-doctor-card {
    border       : 1.5px solid var(--sl-bl);
    border-radius: 8px;
    padding      : .55em .75em;
    background   : #fff;
}

/* Shared: section label (PATIENT / ASSIGNED DOCTOR) */
.sl-card-label {
    font-size     : 16px;
    font-weight   : 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    color         : var(--sl-teal);
    margin-bottom : .22em;
    display       : flex;
    align-items   : center;
}

/* Shared: person name */
.sl-person-name {
    font-size    : 16px;
    font-weight  : 700;
    color        : #000000;
    margin-bottom: .16em;
    line-height  : 1.25;
}

/* Shared: person detail row */
.sl-person-detail {
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
    margin-top : .12em;
    display    : flex;
    align-items: center;
    gap        : .35em;
    line-height: 1.35;
}
.sl-person-detail i {
    color      : var(--sl-teal);
    font-size  : 14px;
    flex-shrink: 0;
    width      : 14px;
    text-align : center;
}

/* ════════════════════════════════════════════════════════
   BILLING CARD (Strict Vertical Order)
════════════════════════════════════════════════════════ */
.sl-billing-card {
    border       : 1.5px solid var(--sl-teal);
    border-radius: 8px;
    padding      : .04em .75em;
    margin-bottom: .65em;
    background   : #fff;
}
.sl-bill-row {
    display        : flex;
    align-items    : center;
    justify-content: space-between;
    padding        : .34em 0;
    gap            : 1em;
}
.sl-bill-lbl {
    font-size     : 14px;
    font-weight   : 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color         : #000000;
    white-space   : nowrap;
}
.sl-bill-val {
    font-size  : 14px;
    color      : #000000;
    font-weight: 700;
    display    : flex;
    align-items: center;
    gap        : .35em;
    white-space: nowrap;
}
.sl-bill-val i { color: var(--sl-teal); font-size: 14px; }
.sl-bill-dash  { border-top: 1.5px dashed #d1d9e0; margin: 0; }

/* Value colour modifiers */
.sl-val-red    { color: var(--sl-red) !important; font-weight: 700; }
.sl-val-red  i { color: var(--sl-red) !important; }
.sl-val-green  { color: #059669 !important; font-weight: 700; }
.sl-val-green i{ color: #059669 !important; }
.sl-val-orange { color: #d97706 !important; }
.sl-val-gray   { color: var(--sl-gray) !important; }
.sl-val-teal   { color: var(--sl-teal) !important; font-weight: 700; }
.sl-val-teal i { color: var(--sl-teal) !important; }

/* ════════════════════════════════════════════════════════
   NOTES CARD  (conditional)
════════════════════════════════════════════════════════ */
.sl-notes-card {
    border       : 1.5px solid var(--sl-bl);
    border-radius: 8px;
    padding      : .42em .75em;
    margin-bottom: .65em;
    background   : #f8fafc;
}
.sl-notes-lbl {
    font-size     : 16px;
    font-weight   : 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    color         : var(--sl-teal);
    margin-bottom : .14em;
}
.sl-notes-body {
    font-size  : 14px;
    font-weight: 400;
    color      : #000000;
    line-height: 1.45;
}

/* ════════════════════════════════════════════════════════
   SIGNATURE CARD (Enhanced Visibility & Space)
════════════════════════════════════════════════════════ */
.sl-sig-card {
    display              : grid;
    grid-template-columns: 1fr 1fr;
    border               : 1.5px solid var(--sl-bl);
    border-radius        : 8px;
    overflow             : hidden;
    margin-bottom        : .65em;
    background           : #fff;
}
.sl-sig-col {
    padding        : .85em 1.1em;
    display        : flex;
    flex-direction : column;
    justify-content: space-between;
    min-height     : 4.8em;
}
.sl-sig-col:first-child { border-right: 1.5px solid var(--sl-bl); }

.sl-sig-row {
    display        : flex;
    align-items    : center;
    gap            : .4em;
    margin-bottom  : .65em;
}
.sl-sig-ico  { font-size: 14px; flex-shrink: 0; color: var(--sl-teal); }
.sl-sig-lbl  { font-size: 14px; color: #000000; white-space: nowrap; font-weight: 700; }
.sl-sig-line {
    flex         : 1;
    border-bottom: 1.5px solid #000000;
    min-width    : 2em;
    height       : 1px;
    margin-bottom: -1px;
}

.sl-sig-date-row {
    display     : flex;
    align-items : center;
    gap         : .4em;
    padding-left: 1.35em; /* aligns under text label, after icon */
}
.sl-sig-date-lbl  { font-size: 12px; font-weight: 400; color: #000000; white-space: nowrap; }
.sl-sig-date-line { width: 8.5em; border-bottom: 1.5px solid #000000; height: 1px; }

/* ════════════════════════════════════════════════════════
   FOOTER
════════════════════════════════════════════════════════ */
.sl-disclaimer, .sl-custom-footer {
    font-size    : 10px;
    font-weight  : 400;
    color        : #000000;
    text-align   : center;
    margin-bottom: .22em;
    font-style   : italic;
    line-height  : 1.35;
}
.sl-footer {
    display        : flex;
    align-items    : center;
    justify-content: center;
    flex-wrap      : wrap;
    gap            : .12em .55em;
    padding-top    : .45em;
    border-top     : 1.5px solid #e5e7eb;
    font-size      : 10px;
    font-weight    : 400;
    color          : #000000;
}
.sl-ft-sep  { color: #888888; }
.sl-ft-item { white-space: nowrap; font-size: 10px; font-weight: 400; }
.sl-ft-conf { color: var(--sl-teal); font-weight: 700; }

/* A4 Portrait Screen/Print Standard Section Spacing */
body.apt-print-a4-portrait .sl-header {
    margin-bottom: 0.45rem !important;
}
body.apt-print-a4-portrait .sl-title-bar {
    margin-bottom: 0.45rem !important;
}
body.apt-print-a4-portrait .sl-pd-row {
    margin-bottom: 0.45rem !important;
}
body.apt-print-a4-portrait .sl-patient-info,
body.apt-print-a4-portrait .sl-doctor-card {
    padding: 0.4em 0.65em !important;
}
body.apt-print-a4-portrait .sl-billing-card {
    margin-bottom: 0.45rem !important;
    padding: 0.03em 0.65em !important;
}
body.apt-print-a4-portrait .sl-bill-row {
    padding: 0.22em 0 !important;
}
body.apt-print-a4-portrait .sl-notes-card {
    margin-bottom: 0.45rem !important;
    padding: 0.3em 0.65em !important;
}
body.apt-print-a4-portrait .sl-sig-card {
    margin-bottom: 0.45rem !important;
}
body.apt-print-a4-portrait .sl-sig-col {
    padding: 0.55em 0.85em !important;
    min-height: 4em !important;
}
body.apt-print-a4-portrait .sl-footer {
    padding-top: 0.3em !important;
}


/* ════════════════════════════════════════════════════════
   PRINT STYLES — CLEAN FULL-PAGE FIT, ZERO CLIPPING
════════════════════════════════════════════════════════ */
@media print {

    /* 1. Force exact browser color printing */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* 2. html & body: zero margins, no overflow */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        background: #fff !important;
        width: 100% !important;
        height: 100% !important;
    }

    /* 3. Hide all screen chrome */
    body * { visibility: hidden !important; }

    #apt-print-sheet,
    #apt-print-sheet * { visibility: visible !important; }

    #apt-screen-bar,
    #sidebarMenu, #app > nav, .navbar, .sidebar, nav, header, footer,
    .modal, .modal-backdrop, .btn, .dropdown-menu,
    [class*="d-print-none"] { display: none !important; }

    /* 4. Reset all structural wrappers */
    #app, .py-4, .container-fluid, #apt-outer, #apt-print-sheet {
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        max-width: none !important;
        overflow: visible !important;
    }

    /* 5. The printable appointment anchors to the full physical page. */
    #printable-appointment {
        position: fixed !important;
        margin: 0 !important;
        width: auto !important;
        height: auto !important;
        max-width: none !important;
        max-height: none !important;
        box-shadow: none !important;
        border: 1.5px solid #dde1e7 !important;
        border-radius: 8px !important;
        background: #fff !important;
        box-sizing: border-box !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        overflow: visible !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

    /* 5. Typography & High-Contrast Enforcement (All text, numbers, calculations BLACK) */
    #printable-appointment,
    #printable-appointment * {
        color: #000000 !important;
    }

    /* EXCEPTION: ONLY ICONS may retain color */
    #printable-appointment i,
    #printable-appointment svg,
    #printable-appointment .sl-teal-icon,
    #printable-appointment .sl-sig-ico {
        color: var(--sl-teal) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #printable-appointment .sl-val-red i {
        color: var(--sl-red) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #printable-appointment .sl-val-green i {
        color: #059669 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #printable-appointment .sl-val-orange i {
        color: #d97706 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #printable-appointment .sl-badge-status {
        background: #f1f5f9 !important;
        color: #000000 !important;
        border: 1px solid #cbd5e1 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* 6. Per-paper safe margins and container sizes via body class */
    body.apt-print-a4-portrait  #printable-appointment {
        top: 5mm !important; left: 5mm !important; right: 5mm !important; bottom: 5mm !important;
        padding: 0.9em 1.2em 0.8em !important;
        justify-content: flex-start !important;
    }
    body.apt-print-a4-portrait .sl-header {
        margin-bottom: 0.45rem !important;
    }
    body.apt-print-a4-portrait .sl-title-bar {
        margin-bottom: 0.45rem !important;
    }
    body.apt-print-a4-portrait .sl-pd-row {
        margin-bottom: 0.45rem !important;
    }
    body.apt-print-a4-portrait .sl-patient-info,
    body.apt-print-a4-portrait .sl-doctor-card {
        padding: 0.4em 0.65em !important;
    }
    body.apt-print-a4-portrait .sl-billing-card {
        margin-bottom: 0.45rem !important;
        padding: 0.03em 0.65em !important;
    }
    body.apt-print-a4-portrait .sl-bill-row {
        padding: 0.22em 0 !important;
    }
    body.apt-print-a4-portrait .sl-notes-card {
        margin-bottom: 0.45rem !important;
        padding: 0.3em 0.65em !important;
    }
    body.apt-print-a4-portrait .sl-sig-card {
        margin-bottom: 0.45rem !important;
    }
    body.apt-print-a4-portrait .sl-sig-col {
        padding: 0.55em 0.85em !important;
        min-height: 4em !important;
    }
    body.apt-print-a4-portrait .sl-footer {
        padding-top: 0.3em !important;
    }
    body.apt-print-a4-landscape #printable-appointment {
        top: 5mm !important; left: 5mm !important; right: 5mm !important; bottom: 5mm !important;
        padding: 0.8em 1.1em 0.7em !important;
    }
    body.apt-print-a5-portrait  #printable-appointment {
        top: 3.5mm !important; left: 3.5mm !important; right: 3.5mm !important; bottom: 3.5mm !important;
        padding: 0.7em 0.9em 0.6em !important;
    }
    body.apt-print-a5-landscape #printable-appointment {
        top: 2mm !important;
        left: 2.5mm !important;
        right: 2.5mm !important;
        bottom: 2mm !important;
        padding: 0.3em 0.6em 0.25em !important;
    }
    body.apt-print-a5-landscape .sl-header {
        margin-bottom: 0.22em !important;
    }
    body.apt-print-a5-landscape .sl-title-bar {
        margin-bottom: 0.22em !important;
    }
    body.apt-print-a5-landscape .sl-pd-row {
        margin-bottom: 0.32em !important;
    }
    body.apt-print-a5-landscape .sl-patient-info,
    body.apt-print-a5-landscape .sl-doctor-card {
        padding: 0.35em 0.55em !important;
    }
    body.apt-print-a5-landscape .sl-billing-card {
        margin-bottom: 0.32em !important;
        padding: 0.02em 0.55em !important;
    }
    body.apt-print-a5-landscape .sl-bill-row {
        padding: 0.18em 0 !important;
    }
    body.apt-print-a5-landscape .sl-notes-card {
        margin-bottom: 0.32em !important;
        padding: 0.28em 0.55em !important;
    }
    body.apt-print-a5-landscape .sl-sig-card {
        margin-bottom: 0.32em !important;
    }
    body.apt-print-a5-landscape .sl-sig-col {
        padding: 0.45em 0.75em !important;
        min-height: 3.5em !important;
    }
    body.apt-print-a5-landscape .sl-footer {
        padding-top: 0.22em !important;
    }
    body.apt-print-a6-portrait  #printable-appointment {
        top: 2.5mm !important; left: 2.5mm !important; right: 2.5mm !important; bottom: 2.5mm !important;
        padding: 0.5em 0.7em 0.45em !important;
    }
    body.apt-print-a6-landscape #printable-appointment {
        top: 2.5mm !important; left: 2.5mm !important; right: 2.5mm !important; bottom: 2.5mm !important;
        padding: 0.45em 0.65em 0.4em !important;
    }

    /* ─── A4 Typography (Portrait & Landscape) ─── */
    body.apt-print-a4-portrait .sl-logo-box,
    body.apt-print-a4-portrait .sl-logo-img,
    body.apt-print-a4-landscape .sl-logo-box,
    body.apt-print-a4-landscape .sl-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    body.apt-print-a4-portrait .sl-hosp-name,
    body.apt-print-a4-landscape .sl-hosp-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-hosp-line,
    body.apt-print-a4-portrait .sl-hosp-contact,
    body.apt-print-a4-landscape .sl-hosp-line,
    body.apt-print-a4-landscape .sl-hosp-contact {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a4-portrait .sl-report-heading,
    body.apt-print-a4-landscape .sl-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-doc-meta-row,
    body.apt-print-a4-portrait .sl-meta-date,
    body.apt-print-a4-portrait .sl-meta-ref,
    body.apt-print-a4-landscape .sl-doc-meta-row,
    body.apt-print-a4-landscape .sl-meta-date,
    body.apt-print-a4-landscape .sl-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a4-portrait .sl-patient-card .sl-person-name,
    body.apt-print-a4-portrait .sl-doctor-card .sl-person-name,
    body.apt-print-a4-portrait .sl-card-label,
    body.apt-print-a4-portrait .sl-notes-lbl,
    body.apt-print-a4-landscape .sl-patient-card .sl-person-name,
    body.apt-print-a4-landscape .sl-doctor-card .sl-person-name,
    body.apt-print-a4-landscape .sl-card-label,
    body.apt-print-a4-landscape .sl-notes-lbl {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-patient-inline-row,
    body.apt-print-a4-portrait .sl-patient-inline-item,
    body.apt-print-a4-portrait .sl-bill-no-row,
    body.apt-print-a4-portrait .sl-bill-no-lbl,
    body.apt-print-a4-portrait .sl-doctor-card .sl-person-detail,
    body.apt-print-a4-portrait .sl-notes-body,
    body.apt-print-a4-landscape .sl-patient-inline-row,
    body.apt-print-a4-landscape .sl-patient-inline-item,
    body.apt-print-a4-landscape .sl-bill-no-row,
    body.apt-print-a4-landscape .sl-bill-no-lbl,
    body.apt-print-a4-landscape .sl-doctor-card .sl-person-detail,
    body.apt-print-a4-landscape .sl-notes-body {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a4-portrait .sl-bill-no-val,
    body.apt-print-a4-landscape .sl-bill-no-val,
    body.apt-print-a4-portrait .sl-bill-lbl,
    body.apt-print-a4-landscape .sl-bill-lbl,
    body.apt-print-a4-portrait .sl-bill-val,
    body.apt-print-a4-landscape .sl-bill-val,
    body.apt-print-a4-portrait .sl-sig-lbl,
    body.apt-print-a4-landscape .sl-sig-lbl {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-token-label,
    body.apt-print-a4-landscape .sl-token-label {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-token-num,
    body.apt-print-a4-landscape .sl-token-num {
        font-size: 24px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a4-portrait .sl-sig-date-lbl,
    body.apt-print-a4-landscape .sl-sig-date-lbl,
    body.apt-print-a4-portrait .sl-sig-date-row,
    body.apt-print-a4-landscape .sl-sig-date-row {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a4-portrait .sl-disclaimer,
    body.apt-print-a4-portrait .sl-custom-footer,
    body.apt-print-a4-portrait .sl-footer,
    body.apt-print-a4-portrait .sl-footer *,
    body.apt-print-a4-landscape .sl-disclaimer,
    body.apt-print-a4-landscape .sl-custom-footer,
    body.apt-print-a4-landscape .sl-footer,
    body.apt-print-a4-landscape .sl-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    /* ─── A5 Typography (Portrait & Landscape) ─── */
    body.apt-print-a5-portrait .sl-logo-box,
    body.apt-print-a5-portrait .sl-logo-img,
    body.apt-print-a5-landscape .sl-logo-box,
    body.apt-print-a5-landscape .sl-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }
    body.apt-print-a5-portrait .sl-hosp-name,
    body.apt-print-a5-landscape .sl-hosp-name {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-hosp-line,
    body.apt-print-a5-portrait .sl-hosp-contact,
    body.apt-print-a5-landscape .sl-hosp-line,
    body.apt-print-a5-landscape .sl-hosp-contact {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a5-portrait .sl-report-heading,
    body.apt-print-a5-landscape .sl-report-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-doc-meta-row,
    body.apt-print-a5-portrait .sl-meta-date,
    body.apt-print-a5-portrait .sl-meta-ref,
    body.apt-print-a5-landscape .sl-doc-meta-row,
    body.apt-print-a5-landscape .sl-meta-date,
    body.apt-print-a5-landscape .sl-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a5-portrait .sl-patient-card .sl-person-name,
    body.apt-print-a5-portrait .sl-doctor-card .sl-person-name,
    body.apt-print-a5-portrait .sl-card-label,
    body.apt-print-a5-portrait .sl-notes-lbl,
    body.apt-print-a5-landscape .sl-patient-card .sl-person-name,
    body.apt-print-a5-landscape .sl-doctor-card .sl-person-name,
    body.apt-print-a5-landscape .sl-card-label,
    body.apt-print-a5-landscape .sl-notes-lbl {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-patient-inline-row,
    body.apt-print-a5-portrait .sl-patient-inline-item,
    body.apt-print-a5-portrait .sl-bill-no-row,
    body.apt-print-a5-portrait .sl-bill-no-lbl,
    body.apt-print-a5-portrait .sl-doctor-card .sl-person-detail,
    body.apt-print-a5-portrait .sl-notes-body,
    body.apt-print-a5-landscape .sl-patient-inline-row,
    body.apt-print-a5-landscape .sl-patient-inline-item,
    body.apt-print-a5-landscape .sl-bill-no-row,
    body.apt-print-a5-landscape .sl-bill-no-lbl,
    body.apt-print-a5-landscape .sl-doctor-card .sl-person-detail,
    body.apt-print-a5-landscape .sl-notes-body {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a5-portrait .sl-bill-no-val,
    body.apt-print-a5-landscape .sl-bill-no-val,
    body.apt-print-a5-portrait .sl-bill-lbl,
    body.apt-print-a5-landscape .sl-bill-lbl,
    body.apt-print-a5-portrait .sl-bill-val,
    body.apt-print-a5-landscape .sl-bill-val,
    body.apt-print-a5-portrait .sl-sig-lbl,
    body.apt-print-a5-landscape .sl-sig-lbl {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-token-label,
    body.apt-print-a5-landscape .sl-token-label {
        font-size: 11px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-token-num,
    body.apt-print-a5-landscape .sl-token-num {
        font-size: 18px !important;
        font-weight: 700 !important;
    }
    body.apt-print-a5-portrait .sl-sig-date-lbl,
    body.apt-print-a5-landscape .sl-sig-date-lbl,
    body.apt-print-a5-portrait .sl-sig-date-row,
    body.apt-print-a5-landscape .sl-sig-date-row {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    body.apt-print-a5-portrait .sl-disclaimer,
    body.apt-print-a5-portrait .sl-custom-footer,
    body.apt-print-a5-portrait .sl-footer,
    body.apt-print-a5-portrait .sl-footer *,
    body.apt-print-a5-landscape .sl-disclaimer,
    body.apt-print-a5-landscape .sl-custom-footer,
    body.apt-print-a5-landscape .sl-footer,
    body.apt-print-a5-landscape .sl-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    /* ─── Direct Media Query Overrides (fallback) ─── */
    @media (min-width: 185mm) and (orientation: portrait), (min-width: 265mm) {
        #printable-appointment .sl-logo-box,
        #printable-appointment .sl-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-appointment .sl-hosp-name {
            font-size: 28px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-hosp-line,
        #printable-appointment .sl-hosp-contact {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-report-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-doc-meta-row,
        #printable-appointment .sl-meta-date,
        #printable-appointment .sl-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-patient-card .sl-person-name,
        #printable-appointment .sl-doctor-card .sl-person-name,
        #printable-appointment .sl-card-label,
        #printable-appointment .sl-notes-lbl {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-patient-inline-row,
        #printable-appointment .sl-patient-inline-item,
        #printable-appointment .sl-bill-no-row,
        #printable-appointment .sl-bill-no-lbl,
        #printable-appointment .sl-doctor-card .sl-person-detail,
        #printable-appointment .sl-notes-body {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-bill-no-val,
        #printable-appointment .sl-bill-lbl,
        #printable-appointment .sl-bill-val,
        #printable-appointment .sl-sig-lbl {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-token-label {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-token-num {
            font-size: 24px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-sig-date-lbl,
        #printable-appointment .sl-sig-date-row {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-disclaimer,
        #printable-appointment .sl-custom-footer,
        #printable-appointment .sl-footer,
        #printable-appointment .sl-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    @media (max-width: 184mm), (max-width: 264mm) and (orientation: landscape) {
        #printable-appointment .sl-logo-box,
        #printable-appointment .sl-logo-img {
            max-height: 60px !important;
            max-width: 145px !important;
        }
        #printable-appointment .sl-hosp-name {
            font-size: 22px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-hosp-line,
        #printable-appointment .sl-hosp-contact {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-report-heading {
            font-size: 18px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-doc-meta-row,
        #printable-appointment .sl-meta-date,
        #printable-appointment .sl-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-patient-card .sl-person-name,
        #printable-appointment .sl-doctor-card .sl-person-name,
        #printable-appointment .sl-card-label,
        #printable-appointment .sl-notes-lbl {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-patient-inline-row,
        #printable-appointment .sl-patient-inline-item,
        #printable-appointment .sl-bill-no-row,
        #printable-appointment .sl-bill-no-lbl,
        #printable-appointment .sl-doctor-card .sl-person-detail,
        #printable-appointment .sl-notes-body {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-bill-no-val,
        #printable-appointment .sl-bill-lbl,
        #printable-appointment .sl-bill-val,
        #printable-appointment .sl-sig-lbl {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-token-label {
            font-size: 11px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-token-num {
            font-size: 18px !important;
            font-weight: 700 !important;
        }
        #printable-appointment .sl-sig-date-lbl,
        #printable-appointment .sl-sig-date-row {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-appointment .sl-disclaimer,
        #printable-appointment .sl-custom-footer,
        #printable-appointment .sl-footer,
        #printable-appointment .sl-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* 7. Prevent page breaks inside sections */
    .sl-header, .sl-main-divider, .sl-report-heading, .sl-doc-meta-row, .sl-pd-row,
    .sl-patient-card, .sl-doctor-card,
    .sl-billing-card, .sl-notes-card,
    .sl-sig-card, .sl-footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    /* 8. Logo print safety */
    .sl-logo-img {
        max-width : 100% !important;
        max-height: 100% !important;
        width     : auto !important;
        height    : auto !important;
        object-fit: contain !important;
    }

}
</style>


{{-- ══════════════════════════════════════════════════════════
     SCRIPTS: INJECT @PAGE SIZE + BODY CLASS FOR PAPER FITTING
══════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    /* Physical paper dimensions (w × h) in mm */
    var PAGE_CONFIG = {
        'a4-portrait' : { w: 210, h: 297 },
        'a4-landscape': { w: 297, h: 210 },
        'a5-portrait' : { w: 148, h: 210 },
        'a5-landscape': { w: 210, h: 148 },
        'a6-portrait' : { w: 105, h: 148 },
        'a6-landscape': { w: 148, h: 105 }
    };

    /* All body size classes (for cleanup before applying new one) */
    var SIZE_CLASSES = Object.keys(PAGE_CONFIG).map(function(k) {
        return 'apt-print-' + k;
    });

    /* Dynamic <style> tag for @page rule */
    var pageStyle = document.getElementById('apt-page-rule');
    if (!pageStyle) {
        pageStyle    = document.createElement('style');
        pageStyle.id = 'apt-page-rule';
        document.head.appendChild(pageStyle);
    }

    /* Paper key from Print Settings (single source of truth) */
    var SETTING_PAPER_KEY = "{{ $defaultPaperKey }}";

    /* Appointment Slip print rotation in degrees (0 | 90 | 180 | 270) */
    var APT_PRINT_ROTATION = parseInt("{{ $aptPrintRotation }}", 10) || 0;

    /**
     * Injects the correct @page size rule, applies the body class for
     * per-paper font-size rules, and applies CSS rotation transform to
     * #printable-appointment when a non-zero rotation is configured.
     *
     * Rotation math:
     *   position:fixed with top/left/right/bottom fills the viewport/page.
     *   For 90° / 270°: the element must be sized as if it were the
     *   rotated orientation (w/h swapped), then translated so it stays
     *   inside the page bounds after CSS transform is applied.
     *   For 180°: simple rotation around centre — no size swap needed.
     *   margin:0 on @page suppresses the browser's own header/footer chrome.
     */
    function applyPaperKey(key) {
        var cfg = PAGE_CONFIG[key] || PAGE_CONFIG['a4-portrait'];

        /* Inject @page rule — margin:0 tells the browser to suppress its
           own header/footer chrome (date, URL, title).
           Note: some browsers require the user to uncheck "Headers and footers"
           in their print dialog if they override this setting. */
        pageStyle.textContent =
            '@media print {' +
            '  @page { size: ' + cfg.w + 'mm ' + cfg.h + 'mm; margin: 0; }' +
            '}';

        /* Apply body class for font-size (per-paper CSS rules in @media print) */
        document.body.classList.remove.apply(document.body.classList, SIZE_CLASSES);
        document.body.classList.add('apt-print-' + key);

        /* Apply rotation transform to the printable slip */
        applyRotation(cfg.w, cfg.h);
    }

    /**
     * Applies (or clears) the CSS rotation on #printable-appointment.
     * @param {number} pageW  - physical page width in mm (before rotation)
     * @param {number} pageH  - physical page height in mm (before rotation)
     */
    function applyRotation(pageW, pageH) {
        var el = document.getElementById('printable-appointment');
        if (!el) return;

        if (APT_PRINT_ROTATION === 0) {
            /* No rotation — clear any previously applied transform styles */
            el.style.transform       = '';
            el.style.transformOrigin = '';
            el.style.width           = '';
            el.style.height          = '';
            el.style.top             = '';
            el.style.left            = '';
            el.style.right           = '';
            el.style.bottom          = '';
            return;
        }

        if (APT_PRINT_ROTATION === 180) {
            /* 180° — same w/h, rotate around centre */
            el.style.transform       = 'rotate(180deg)';
            el.style.transformOrigin = '50% 50%';
            el.style.width           = '';
            el.style.height          = '';
            el.style.top             = '';
            el.style.left            = '';
            el.style.right           = '';
            el.style.bottom          = '';
            return;
        }

        /* 90° clockwise or 90° counter-clockwise (270°).
           After a 90° rotation the element's visual width = page height and
           visual height = page width — dimensions are swapped.
           We set explicit px dimensions on the element based on the mm values,
           then translate to re-centre it inside the page. */
        var MM_TO_PX = 3.7795275591;  /* 1 mm ≈ 3.78 px at 96 dpi */

        /* Safe margin (matches per-paper CSS) — keep consistent with CSS rules */
        var marginMm = pageW <= 150 ? 2.5 : pageW <= 200 ? 3.5 : 5; /* A6 / A5 / A4 */

        var innerW_mm = pageW - 2 * marginMm;
        var innerH_mm = pageH - 2 * marginMm;

        /* After 90° rotation the element is visually (innerH × innerW).
           To fill the page correctly we size it as (innerH × innerW) and
           translate by (offset on the rotated axis). */
        var wPx = innerH_mm * MM_TO_PX;  /* visual width after rotation */
        var hPx = innerW_mm * MM_TO_PX;  /* visual height after rotation */

        /* Translation: move so that top-left of rotated element aligns with
           the page safe area.
           For 90° CW  (rotate +90°): translate( (W-H)/2, (H-W)/2 ) px approx.
           For 90° CCW (rotate -90°): translate( -(W-H)/2, (H-W)/2 ) px approx. */
        var pageWpx = pageW * MM_TO_PX;
        var pageHpx = pageH * MM_TO_PX;
        var tx = (pageWpx - pageHpx) / 2;
        var ty = (pageHpx - pageWpx) / 2;

        var deg = (APT_PRINT_ROTATION === 90) ? 90 : -90;

        el.style.width           = wPx + 'px';
        el.style.height          = hPx + 'px';
        el.style.transform       = 'rotate(' + deg + 'deg) translate(' + (APT_PRINT_ROTATION === 90 ? tx : -tx) + 'px, ' + ty + 'px)';
        el.style.transformOrigin = 'center center';
        el.style.top             = marginMm * MM_TO_PX + 'px';
        el.style.left            = marginMm * MM_TO_PX + 'px';
        el.style.right           = 'auto';
        el.style.bottom          = 'auto';
    }

    /* Apply on page load */
    applyPaperKey(SETTING_PAPER_KEY);

    /* Re-apply immediately before any print dialog (Ctrl+P or button) */
    window.addEventListener('beforeprint', function () {
        applyPaperKey(SETTING_PAPER_KEY);
    });

    /* Print button */
    var btn = document.getElementById('apt-print-btn');
    if (btn) {
        btn.addEventListener('click', function () {
            applyPaperKey(SETTING_PAPER_KEY);
            setTimeout(function () { window.print(); }, 80);
        });
    }

    /* Auto-print when ?print=true is in URL */
    @if(request('print') == 'true')
    setTimeout(function () {
        applyPaperKey(SETTING_PAPER_KEY);
        window.print();
    }, 500);
    @endif

})();
</script>

@endpush

@endsection
