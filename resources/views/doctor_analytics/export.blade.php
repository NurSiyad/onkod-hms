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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Doctor Performance Report — {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 13px; color: #1f2937; margin: 0; padding: 20px; line-height: 1.45; }
        .report-header-box { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; border-bottom: 2px solid {{ $themeAccent }}; padding-bottom: 12px; margin-bottom: 20px; }
        .brand-section { display: flex; align-items: center; gap: 12px; }
        .header-logo-img { max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block; }
        .hospital-name { font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 2px 0; }
        .hospital-address { font-size: 12px; color: #4b5563; margin: 0 0 2px 0; }
        .hospital-contact { font-size: 11px; color: #6b7280; margin: 0; }
        .report-meta-right { text-align: right; }
        .report-title-badge { display: inline-block; background: {{ $themeAccent }}; color: #fff; font-size: 13px; font-weight: 700; padding: 4px 10px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
        .report-meta-text { font-size: 11px; color: #6b7280; margin: 0; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 20px; }
        .summary-card { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 14px; background: #fff; }
        .summary-card .val { font-size: 18px; font-weight: 700; color: #111827; }
        .summary-card .lbl { font-size: 11px; color: #6b7280; text-transform: uppercase; font-weight: 600; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12px; }
        thead th { background: transparent !important; color: #111827 !important; border-top: 1.5px solid #374151 !important; border-bottom: 1.5px solid #374151 !important; border-left: none !important; border-right: none !important; padding: 8px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; text-align: left; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e5e7eb; }
        tfoot td { font-weight: 700; background: #f9fafb; padding: 8px 10px; border-top: 1.5px solid #374151; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .disclaimer { font-size: 11px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px; margin-top: 10px; }
        .no-print { margin-bottom: 16px; }
        .btn-print { padding: 6px 14px; background: {{ $themeAccent }}; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-back { margin-left: 10px; color: #4b5563; text-decoration: none; font-size: 13px; }
        @media print {
            body { padding: 0; margin: 0; }
            .no-print, button, a { display: none !important; }
            @page { size: auto; margin: 10mm; }
            table thead { display: table-header-group; }
            table tr { page-break-inside: avoid; break-inside: avoid; }
            thead th { border-top: 1.5px solid #374151 !important; border-bottom: 1.5px solid #374151 !important; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()" class="btn-print">Print / Save as PDF</button>
    <a href="{{ route('doctor-analytics.index') }}" class="btn-back">← Back to Dashboard</a>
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
        <div class="report-title-badge">Doctor Performance &amp; Analytics</div>
        <p class="report-meta-text">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</p>
        <p class="report-meta-text">Generated: {{ now()->format('d M Y H:i') }}</p>
    </div>
</div>

{{-- Summary Cards --}}
<div class="summary-grid">
    <div class="summary-card"><div class="val">{{ $summary['totalDoctors'] }}</div><div class="lbl">Total Doctors</div></div>
    <div class="summary-card"><div class="val">{{ number_format($summary['totalPatients']) }}</div><div class="lbl">Patients Seen</div></div>
    <div class="summary-card"><div class="val">${{ number_format($summary['totalRev'], 2) }}</div><div class="lbl">Total Revenue</div></div>
    <div class="summary-card"><div class="val">${{ number_format($summary['avgRevPerDoctor'], 2) }}</div><div class="lbl">Avg Rev / Doctor</div></div>
    <div class="summary-card"><div class="val">${{ number_format($summary['totalConsultRev'], 2) }}</div><div class="lbl">Consult Revenue</div></div>
    <div class="summary-card"><div class="val">${{ number_format($summary['totalLabRev'], 2) }}</div><div class="lbl">Lab Revenue</div></div>
    <div class="summary-card"><div class="val">${{ number_format($summary['totalRadRev'], 2) }}</div><div class="lbl">Radiology Revenue</div></div>
    <div class="summary-card"><div class="val">{{ number_format($summary['avgPatientsPerDoctor'], 1) }}</div><div class="lbl">Avg Patients / Doctor</div></div>
</div>

{{-- Performance Table --}}
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Doctor</th>
            <th>Department</th>
            <th class="text-center">Patients</th>
            <th class="text-center">Consults</th>
            <th class="text-right">Consult Rev</th>
            <th class="text-center">Lab Refs</th>
            <th class="text-right">Lab Rev</th>
            <th class="text-center">Radiology</th>
            <th class="text-right">Radiology Rev</th>
            <th class="text-center">Prescriptions</th>
            <th class="text-right">Total Revenue</th>
            <th class="text-right">Avg/Patient</th>
        </tr>
    </thead>
    <tbody>
        @forelse($performanceData as $i => $row)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $row['name'] }}</strong></td>
            <td>{{ $row['department'] }}</td>
            <td class="text-center">{{ $row['patients_seen'] }}</td>
            <td class="text-center">{{ $row['consultations'] }}</td>
            <td class="text-right">${{ number_format($row['consultation_billed'], 2) }}</td>
            <td class="text-center">{{ $row['lab_count'] }}</td>
            <td class="text-right">${{ number_format($row['lab_billed'], 2) }}</td>
            <td class="text-center">{{ $row['radiology_count'] }}</td>
            <td class="text-right">${{ number_format($row['radiology_billed'], 2) }}</td>
            <td class="text-center">{{ $row['prescription_count'] }}</td>
            <td class="text-right"><strong>${{ number_format($row['total_billed'], 2) }}</strong></td>
            <td class="text-right">${{ number_format($row['avg_per_patient'], 2) }}</td>
        </tr>
        @empty
        <tr><td colspan="13" class="text-center">No data for selected period.</td></tr>
        @endforelse
    </tbody>
    @if(count($performanceData) > 0)
    <tfoot>
        <tr>
            <td colspan="3">TOTALS</td>
            <td class="text-center">{{ $summary['totalPatients'] }}</td>
            <td></td>
            <td class="text-right">${{ number_format($summary['totalConsultRev'], 2) }}</td>
            <td></td>
            <td class="text-right">${{ number_format($summary['totalLabRev'], 2) }}</td>
            <td></td>
            <td class="text-right">${{ number_format($summary['totalRadRev'], 2) }}</td>
            <td></td>
            <td class="text-right">${{ number_format($summary['totalRev'], 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>

<div class="disclaimer">
    <strong>Disclaimer:</strong> Revenue figures represent associated hospital revenue billed in the HMS system. This is not a payroll or personal income report.
    No records were created or modified to generate this report. Data sourced directly from appointments, billing, lab reports, and radiology requests tables.
</div>

@include('layouts.partials.browser_protection')
</body>
</html>
