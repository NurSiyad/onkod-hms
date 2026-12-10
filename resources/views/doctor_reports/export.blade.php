@php
    $themeAccent  = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $logo         = \App\Models\Setting::get('hospital_logo');
    $hospitalName = \App\Models\Setting::get('hospital_name', 'Hospital Management System');
    $address      = \App\Models\Setting::get('hospital_address');
    $phone        = \App\Models\Setting::get('hospital_phone');
    $email        = \App\Models\Setting::get('hospital_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Performance & Financial Report — {{ $doctor ? 'Dr. ' . $doctor->first_name . ' ' . $doctor->last_name : 'Report' }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 13px; color: #1f2937; margin: 20px; line-height: 1.45; }
        .report-header-box { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; border-bottom: 2px solid {{ $themeAccent }}; padding-bottom: 12px; margin-bottom: 20px; }
        .brand-section { display: flex; align-items: center; gap: 12px; }
        .header-logo-img { max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block; }
        .hospital-name { font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 2px 0; }
        .hospital-address { font-size: 12px; color: #4b5563; margin: 0 0 2px 0; }
        .hospital-contact { font-size: 11px; color: #6b7280; margin: 0; }
        .report-meta-right { text-align: right; }
        .report-title-badge { display: inline-block; background: {{ $themeAccent }}; color: #fff; font-size: 13px; font-weight: 700; padding: 4px 10px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
        .report-gen-date { font-size: 11px; color: #6b7280; }
        .meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 20px; background: #f9fafb; padding: 12px 16px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 8px; margin-bottom: 25px; }
        .kpi-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px; text-align: center; }
        .kpi-val { font-size: 16px; font-weight: bold; margin-top: 4px; color: #111827; }
        .kpi-lbl { font-size: 10px; color: #6b7280; text-transform: uppercase; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 7px 10px; text-align: left; }
        th { background: transparent !important; color: #111827 !important; border-top: 1.5px solid #374151 !important; border-bottom: 1.5px solid #374151 !important; border-left: none !important; border-right: none !important; text-transform: uppercase; font-size: 11px; font-weight: 700; letter-spacing: 0.04em; }
        .text-end { text-align: right; }
        .section-title { font-size: 13px; font-weight: bold; margin: 16px 0 8px 0; color: #111827; text-transform: uppercase; border-left: 3px solid {{ $themeAccent }}; padding-left: 8px; letter-spacing: 0.04em; }
        .no-print { margin-bottom: 16px; }
        .btn-print { padding: 6px 14px; background: {{ $themeAccent }}; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-back { margin-left: 10px; color: #4b5563; text-decoration: none; font-size: 13px; }
        @media print {
            body { margin: 0; padding: 0; }
            .no-print, button, a { display: none !important; }
            @page { size: auto; margin: 10mm; }
            table thead { display: table-header-group; }
            table tr { page-break-inside: avoid; break-inside: avoid; }
            th { border-top: 1.5px solid #374151 !important; border-bottom: 1.5px solid #374151 !important; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn-print">Print / Save as PDF</button>
        <a href="{{ route('doctor.my_report') }}" class="btn-back">← Back to My Report</a>
    </div>

    <div class="report-header-box">
        <div class="brand-section">
            @if($logo && file_exists(storage_path('app/public/' . $logo)))
                <img src="{{ asset('storage/' . $logo) }}" alt="Hospital Logo" class="header-logo-img" style="max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block;">
            @endif
            <div>
                <h1 class="hospital-name">{{ $hospitalName }}</h1>
                @if($address)<p class="hospital-address">{{ $address }}</p>@endif
                @if($phone || $email)<p class="hospital-contact">@if($phone)Phone: {{ $phone }}@endif @if($email)| Email: {{ $email }}@endif</p>@endif
            </div>
        </div>
        <div class="report-meta-right">
            <div class="report-title-badge">Doctor Performance &amp; Financials</div>
            <div class="report-gen-date">Generated: {{ date('d M Y H:i') }}</div>
        </div>
    </div>

    @if($doctor)
    <div class="meta-grid">
        <div><strong>Doctor:</strong> Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}</div>
        <div><strong>Department:</strong> {{ $doctor->department?->name ?? 'General' }}</div>
        <div><strong>Period:</strong> {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-lbl">Unique Patients</div>
            <div class="kpi-val">{{ number_format($uniquePatientsCount) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Completed Consults</div>
            <div class="kpi-val">{{ number_format($completedConsultationsCount) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Consult Billed</div>
            <div class="kpi-val">${{ number_format($consultationBilled, 2) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Consult Collected</div>
            <div class="kpi-val">${{ number_format($consultationPaid, 2) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Consult Outstanding</div>
            <div class="kpi-val">${{ number_format($consultationOutstanding, 2) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Diagnostic Value</div>
            <div class="kpi-val">${{ number_format($diagnosticReferralValue, 2) }}</div>
        </div>
    </div>

    {{-- Consultations --}}
    <div class="section-title">Consultations &amp; Visits ({{ $appointments->count() }})</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Token</th>
                <th>Patient</th>
                <th>Status</th>
                <th class="text-end">Billed Fee</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($appointments as $apt)
            @php
                $bTotal = $apt->bill_total !== null ? (float)$apt->bill_total : (float)$apt->card_fee;
                $bPaid  = $apt->paid_amount !== null ? (float)$apt->paid_amount : 0.0;
                $bBal   = max(0.0, $bTotal - $bPaid);
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</td>
                <td>#{{ $apt->token_card_no ?? $apt->appointment_id }}</td>
                <td>{{ $apt->patient_name }} (PID-{{ $apt->patient_id }})</td>
                <td>{{ ucfirst($apt->apt_status) }}</td>
                <td class="text-end">${{ number_format($bTotal, 2) }}</td>
                <td class="text-end">${{ number_format($bPaid, 2) }}</td>
                <td class="text-end">${{ number_format($bBal, 2) }}</td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;">No records</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- IPD Admissions --}}
    <div class="section-title">IPD Inpatient Admissions ({{ $admissions->count() }})</div>
    <table>
        <thead>
            <tr>
                <th>Admission Date</th>
                <th>Patient</th>
                <th>Ward &amp; Bed</th>
                <th>Status</th>
                <th>Discharge Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse($admissions as $adm)
            <tr>
                <td>{{ \Carbon\Carbon::parse($adm->admission_date)->format('d M Y') }}</td>
                <td>{{ $adm->patient_name }} (PID-{{ $adm->patient_id }})</td>
                <td>{{ $adm->ward_name ?? 'Ward' }} — Bed #{{ $adm->bed_number ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $adm->adm_status)) }}</td>
                <td>{{ $adm->actual_discharge_date ? \Carbon\Carbon::parse($adm->actual_discharge_date)->format('d M Y') : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" style="text-align:center;">No records</td></tr>
            @endforelse
        </tbody>
    </table>

    @else
    <p>No doctor profile linked.</p>
    @endif

@include('layouts.partials.browser_protection')
</body>
</html>