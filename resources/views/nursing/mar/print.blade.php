@php
    $hospitalName = \App\Models\Setting::get('hospital_name', 'HOSPITAL MANAGEMENT SYSTEM');
    $themeAccent  = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $logo         = \App\Models\Setting::get('hospital_logo');
    $address      = \App\Models\Setting::get('hospital_address');
    $phone        = \App\Models\Setting::get('hospital_phone');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAR Sheet — {{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }} — {{ $date }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1f2937;
            background: #fff;
            font-size: 12px;
            line-height: 1.4;
        }
        .header-logo-img {
            max-height: 48px !important;
            max-width: 120px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            display: block;
        }
        .mar-table th, .mar-table td {
            padding: 6px 8px !important;
            border: 1px solid #d1d5db !important;
            vertical-align: middle;
        }
        .mar-table thead th {
            background-color: transparent !important;
            background: transparent !important;
            color: #111827 !important;
            border-top: 1.5px solid #374151 !important;
            border-bottom: 1.5px solid #374151 !important;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.04em;
        }
        .header-box {
            border-bottom: 2px solid {{ $themeAccent }};
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .patient-box {
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
            padding: 10px 14px;
            margin-bottom: 14px;
            border-radius: 6px;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
        }
        .status-given { background-color: #d1e7dd; color: #0f5132; border: 1px solid #a3cfbb; }
        .status-not_given { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        .status-refused { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
        .status-held { background-color: #e2e3e5; color: #41464b; border: 1px solid #d3d6d8; }
        @media print {
            .no-print, button, a { display: none !important; }
            body { padding: 0; }
            @page { size: landscape; margin: 10mm; }
            table thead { display: table-header-group; }
            table tr { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body class="p-3">

    <div class="no-print mb-3 text-end">
        <button onclick="window.print()" class="btn btn-sm text-white" style="background-color: {{ $themeAccent }};">
            <i class="fa-solid fa-print me-1"></i> Print MAR Sheet
        </button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm">
            Close
        </button>
    </div>

    <!-- Hospital Header -->
    <div class="header-box d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            @if($logo && file_exists(storage_path('app/public/' . $logo)))
                <img src="{{ asset('storage/' . $logo) }}" alt="Hospital Logo" class="header-logo-img" style="max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block;">
            @endif
            <div>
                <h3 class="fw-bold mb-0 text-dark" style="font-size: 18px;">{{ strtoupper($hospitalName) }}</h3>
                @if($address)<div class="text-muted small">{{ $address }}</div>@endif
                <div class="text-muted small">CLINICAL NURSING DEPARTMENT — MEDICATION ADMINISTRATION RECORD (MAR)</div>
            </div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-0" style="color: {{ $themeAccent }};">24-HOUR MEDICATION SHEET</h5>
            <div class="small text-muted">Chart Date: <strong>{{ \Carbon\Carbon::parse($date)->format('l, F d, Y') }}</strong></div>
        </div>
    </div>

    <!-- Patient Demographics Header -->
    <div class="patient-box">
        <div class="row g-2">
            <div class="col-3">
                <strong>Patient Name:</strong> {{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}
            </div>
            <div class="col-2">
                <strong>Patient ID:</strong> #{{ $patient->id }}
            </div>
            <div class="col-2">
                <strong>Age / Gender:</strong> {{ $patient->age ? $patient->age . ' yrs' : 'N/A' }} / {{ ucfirst($patient->gender ?? 'N/A') }}
            </div>
            <div class="col-2">
                <strong>Blood Group:</strong> {{ $patient->blood_group ?? 'N/A' }}
            </div>
            <div class="col-3">
                <strong>Ward / Bed:</strong> {{ $admission->ward->name ?? 'OPD' }} / Bed {{ $admission->bed->bed_number ?? 'N/A' }}
            </div>
            <div class="col-3">
                <strong>Admission No:</strong> {{ $admission->admission_number ?? 'N/A' }}
            </div>
            <div class="col-3">
                <strong>Attending Doctor:</strong> Dr. {{ $admission->staff->name ?? ($admission->staff->user->name ?? 'N/A') }}
            </div>
            <div class="col-6">
                <strong>Allergies / Precautions:</strong> {{ $patient->medical_history ?: 'No known drug allergies recorded' }}
            </div>
        </div>
    </div>

    <!-- Medication Schedule & Administration Table -->
    <table class="table table-bordered mar-table w-100 mb-4">
        <thead>
            <tr>
                <th style="width: 25%;">Prescribed Medication Order</th>
                <th style="width: 10%;">Dose & Route</th>
                <th style="width: 12%;">Frequency</th>
                <th style="width: 15%;">Scheduled Times</th>
                <th style="width: 38%;">Actual Bedside Administration Log ({{ \Carbon\Carbon::parse($date)->format('M d') }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $sch)
                @php
                    $times = is_array($sch->scheduled_times) ? $sch->scheduled_times : (json_decode($sch->scheduled_times, true) ?: []);
                @endphp
                <tr>
                    <td>
                        <div class="fw-bold">{{ $sch->medicine_name }}</div>
                        @if($sch->instructions)
                            <div class="text-muted" style="font-size: 10px;">{{ $sch->instructions }}</div>
                        @endif
                        <div style="font-size: 10px; color: #666;">
                            Rx: {{ $sch->prescription->prescription_number ?? 'RX-#' . $sch->prescription_id }}
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="fw-bold">{{ $sch->dose }}</div>
                        <div style="font-size: 10px;">{{ $sch->route }}</div>
                    </td>
                    <td class="text-center">
                        <div>{{ $sch->frequency }}</div>
                        <div style="font-size: 9px; color: #666;">
                            {{ \Carbon\Carbon::parse($sch->start_date)->format('M d') }} - {{ $sch->end_date ? \Carbon\Carbon::parse($sch->end_date)->format('M d') : 'Ongoing' }}
                        </div>
                    </td>
                    <td class="text-center">
                        @foreach($times as $t)
                            <span class="badge bg-light text-dark border me-1">{{ $t }}</span>
                        @endforeach
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($times as $t)
                                @php
                                    $key = $sch->id . '_' . $t;
                                    $admin = $administrations->get($key);
                                @endphp
                                <div class="p-1 border rounded" style="font-size: 10px; min-width: 110px; background: #fafafa;">
                                    <strong>Slot {{ $t }}:</strong>
                                    @if($admin)
                                        <div class="status-pill status-{{ $admin->status }} mt-1">
                                            {{ strtoupper(str_replace('_', ' ', $admin->status)) }}
                                        </div>
                                        <div style="font-size: 9px; color: #555;">
                                            By: {{ $admin->administrator->name ?? 'Staff' }}
                                            @if($admin->administered_at)
                                                ({{ \Carbon\Carbon::parse($admin->administered_at)->format('H:i') }})
                                            @endif
                                        </div>
                                        @if($admin->remarks)
                                            <div style="font-size: 9px; color: #777; font-style: italic;">"{{ $admin->remarks }}"</div>
                                        @endif
                                    @else
                                        <div class="text-muted" style="font-size: 10px; font-style: italic;">[ Pending / Not recorded ]</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        No active medication schedules recorded for this patient.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Clinical Verification & Signatures -->
    <div class="row mt-5 pt-3" style="border-top: 1px solid #ccc;">
        <div class="col-4">
            <div style="border-top: 1px solid #333; width: 80%; padding-top: 5px; margin-top: 40px;" class="text-center">
                <strong>Primary Attending Nurse Signature</strong>
                <div class="small text-muted">Date & Time</div>
            </div>
        </div>
        <div class="col-4">
            <div style="border-top: 1px solid #333; width: 80%; padding-top: 5px; margin-top: 40px;" class="text-center">
                <strong>Charge Nurse / Shift In-Charge</strong>
                <div class="small text-muted">Verification</div>
            </div>
        </div>
        <div class="col-4">
            <div style="border-top: 1px solid #333; width: 80%; padding-top: 5px; margin-top: 40px;" class="text-center">
                <strong>Attending Physician Signature</strong>
                <div class="small text-muted">Medical Review</div>
            </div>
        </div>
    </div>

@include('layouts.partials.browser_protection')
</body>
</html>
