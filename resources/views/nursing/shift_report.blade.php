@extends('layouts.app')

@section('title', 'Shift Report')

@section('content')
<div class="container-fluid py-4" id="printable-report">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-list text-danger me-2"></i> Shift Report</h2>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                <i class="fa-solid fa-print me-1"></i> Print Report
            </button>
            <a href="{{ route('nursing.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Print Header (Hidden on screen) -->
    <div class="d-none d-print-block">
        @include('partials.print_header', ['title' => 'Nursing Shift Report'])
        <h4 class="fw-bold text-center mt-3 mb-4">Shift: {{ ucfirst($shift) }} | Date: {{ $date }}</h4>
    </div>

    <!-- Filter Form -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 d-print-none">
        <div class="card-body py-3">
            <form action="{{ route('nursing.shift_report') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="date" class="form-label small fw-semibold">Report Date</label>
                    <input type="date" name="date" id="date" class="form-control form-control-sm" value="{{ $date }}">
                </div>
                <div class="col-md-4">
                    <label for="shift" class="form-label small fw-semibold">Select Shift</label>
                    <select name="shift" id="shift" class="form-select form-select-sm">
                        <option value="morning" {{ $shift == 'morning' ? 'selected' : '' }}>Morning</option>
                        <option value="afternoon" {{ $shift == 'afternoon' ? 'selected' : '' }}>Afternoon</option>
                        <option value="night" {{ $shift == 'night' ? 'selected' : '' }}>Night</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                        <i class="fa-solid fa-filter me-1"></i> Filter Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Info header on screen -->
    <div class="mb-4 d-print-none">
        <h5 class="fw-bold text-muted">Showing Shift: <span class="text-danger">{{ ucfirst($shift) }}</span> | Date: <span class="text-danger">{{ $date }}</span></h5>
    </div>

    <!-- Section 1: Shift Notes -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-invoice-dollar me-2 text-danger"></i> Shift Handover / Notes</h5>
        </div>
        <div class="card-body pt-0">
            @forelse($notes as $note)
            <div class="p-3 border rounded-3 mb-3 bg-light bg-opacity-40">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">
                        Patient: {{ $note->patient->first_name }} {{ $note->patient->last_name }} ({{ $note->patient->patient_number }})
                    </h6>
                    <span class="text-muted small">{{ \Carbon\Carbon::parse($note->noted_at)->format('H:i') }}</span>
                </div>
                <p class="mb-0 text-dark small style-preserve-whitespace">{!! nl2br(e($note->note)) !!}</p>
                @if($note->intake_output_details)
                <div class="mt-2 p-2 rounded bg-white small">
                    <strong>Intake/Output:</strong> {{ $note->intake_output_details }}
                </div>
                @endif
                <div class="text-end text-muted small mt-2 pt-2 border-top">
                    Reported by: <strong>Nurse {{ $note->nurse ? $note->nurse->name : 'N/A' }}</strong>
                </div>
            </div>
            @empty
            <div class="text-center py-4 text-muted small">
                No shift handover notes submitted for this shift.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Section 2: Vitals Log -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-heart-pulse me-2 text-danger"></i> Vital Signs Recorded on This Day</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center small">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Time</th>
                            <th>Temp (°C)</th>
                            <th>BP (mmHg)</th>
                            <th>Pulse (bpm)</th>
                            <th>SpO2 (%)</th>
                            <th>Recorded By</th>
                            <th class="text-start">Clinical Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vitals as $vital)
                        <tr>
                            <td class="fw-bold">
                                {{ $vital->patient->first_name }} {{ $vital->patient->last_name }}
                                <span class="d-block text-muted small fs-7">{{ $vital->patient->patient_number }}</span>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($vital->recorded_at)->format('H:i') }}</td>
                            <td class="{{ $vital->temperature > 38 ? 'text-danger fw-bold' : '' }}">
                                {{ $vital->temperature ? $vital->temperature . ' °C' : '-' }}
                            </td>
                            <td>{{ $vital->blood_pressure ?? '-' }}</td>
                            <td>{{ $vital->pulse ? $vital->pulse . ' bpm' : '-' }}</td>
                            <td class="{{ $vital->oxygen_saturation < 95 ? 'text-danger fw-bold' : '' }}">
                                {{ $vital->oxygen_saturation ? $vital->oxygen_saturation . ' %' : '-' }}
                            </td>
                            <td>{{ $vital->recorder ? $vital->recorder->name : 'N/A' }}</td>
                            <td class="text-start small">{{ $vital->notes ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-muted py-4">No vital signs recorded on this date.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.style-preserve-whitespace {
    white-space: pre-wrap;
}
@media print {
    body {
        background-color: #fff !important;
    }
    #printable-report {
        padding: 0 !important;
        margin: 0 !important;
    }
}
</style>
@endsection
