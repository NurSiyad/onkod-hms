@extends('layouts.app')

@section('title', 'Patient Vital Signs')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-heart-pulse text-danger me-2"></i> Vital Signs: {{ $patient->first_name }} {{ $patient->last_name }}</h2>
        <a href="{{ route('nursing.dashboard') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Nursing Station
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Record New Vitals Column -->
        <div class="col-lg-4">
            <!-- Patient Info Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4 bg-light border-start border-danger border-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-2 text-dark">{{ $patient->first_name }} {{ $patient->last_name }}</h5>
                    {{-- Item 8: patient_number column does not exist on the patients table.
                         The application-wide convention (bills/edit, pharmacy_sales/create, etc.)
                         is to display the patient as "PT-{zero-padded ID}". --}}
                    <p class="text-muted mb-2 small">Patient No: PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</p>
                    <div class="row small mt-3">
                        <div class="col-6 mb-2"><strong>Blood Group:</strong> <span class="text-danger fw-bold">{{ $patient->blood_group ?? 'N/A' }}</span></div>
                        {{-- Item 8: model column is `dob` (cast to date), not `date_of_birth`.
                             Guard against null DOB to avoid Carbon parse exceptions. --}}
                        <div class="col-6 mb-2"><strong>Gender/Age:</strong> {{ ucfirst($patient->gender) }} / {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age . ' Yrs' : 'N/A' }}</div>
                        @if($admission)
                        <div class="col-12 mb-2"><strong>Ward & Bed:</strong> {{ $admission->ward ? $admission->ward->name : 'N/A' }} / Bed {{ $admission->bed ? $admission->bed->bed_number : 'N/A' }}</div>
                        <div class="col-12"><strong>Status:</strong> <span class="badge bg-primary rounded-pill">{{ ucfirst($admission->status) }}</span></div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Form Card -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-plus me-2 text-danger"></i> Record Vital Signs</h5>
                </div>
                <div class="card-body pt-0">
                    <form action="{{ route('nursing.vitals.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                        <input type="hidden" name="admission_id" value="{{ $admission ? $admission->id : '' }}">

                        <div class="mb-3">
                            <label for="recorded_at" class="form-label small fw-semibold">Recorded At <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="recorded_at" id="recorded_at" class="form-control form-control-sm" 
                                   value="{{ date('Y-m-d\TH:i') }}" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="temperature" class="form-label small fw-semibold">Temperature (°C)</label>
                                <input type="number" step="0.1" name="temperature" id="temperature" class="form-control form-control-sm" placeholder="e.g. 36.8">
                            </div>
                            <div class="col-6">
                                <label for="blood_pressure" class="form-label small fw-semibold">BP (mmHg)</label>
                                <input type="text" name="blood_pressure" id="blood_pressure" class="form-control form-control-sm" placeholder="e.g. 120/80">
                            </div>
                            <div class="col-6">
                                <label for="pulse" class="form-label small fw-semibold">Pulse (bpm)</label>
                                <input type="number" name="pulse" id="pulse" class="form-control form-control-sm" placeholder="e.g. 72">
                            </div>
                            <div class="col-6">
                                <label for="respiration" class="form-label small fw-semibold">Respiration (/min)</label>
                                <input type="number" name="respiration" id="respiration" class="form-control form-control-sm" placeholder="e.g. 16">
                            </div>
                            <div class="col-6">
                                <label for="oxygen_saturation" class="form-label small fw-semibold">SpO2 (%)</label>
                                <input type="number" step="0.1" name="oxygen_saturation" id="oxygen_saturation" class="form-control form-control-sm" placeholder="e.g. 98">
                            </div>
                            <div class="col-6">
                                <label for="weight" class="form-label small fw-semibold">Weight (kg)</label>
                                <input type="number" step="0.1" name="weight" id="weight" class="form-control form-control-sm" placeholder="e.g. 70">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="height" class="form-label small fw-semibold">Height (cm)</label>
                            <input type="number" step="0.1" name="height" id="height" class="form-control form-control-sm" placeholder="e.g. 175">
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label small fw-semibold">Notes / Clinical Signs</label>
                            <textarea name="notes" id="notes" class="form-control form-control-sm" rows="3" placeholder="Any symptoms or patient complaints..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Vitals
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- History Log Column -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-danger"></i> Vital Signs History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-center datatable">
                            <thead class="table-light">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Temp (°C)</th>
                                    <th>BP (mmHg)</th>
                                    <th>Pulse (bpm)</th>
                                    <th>Resp (/min)</th>
                                    <th>SpO2 (%)</th>
                                    <th>Weight/Height</th>
                                    <th>Recorded By</th>
                                    <th class="text-start">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vitals as $vital)
                                <tr>
                                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($vital->recorded_at)->format('Y-m-d H:i') }}</td>
                                    <td class="{{ $vital->temperature > 38 ? 'text-danger fw-bold' : '' }}">
                                        {{ $vital->temperature ? $vital->temperature . ' °C' : '-' }}
                                    </td>
                                    <td>{{ $vital->blood_pressure ?? '-' }}</td>
                                    <td>{{ $vital->pulse ? $vital->pulse . ' bpm' : '-' }}</td>
                                    <td>{{ $vital->respiration ? $vital->respiration . ' /m' : '-' }}</td>
                                    <td class="{{ $vital->oxygen_saturation < 95 ? 'text-danger fw-bold' : '' }}">
                                        {{ $vital->oxygen_saturation ? $vital->oxygen_saturation . ' %' : '-' }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ $vital->weight ? $vital->weight . ' kg' : '-' }}<br>
                                        {{ $vital->height ? $vital->height . ' cm' : '-' }}
                                    </td>
                                    <td class="small">{{ $vital->recorder ? $vital->recorder->name : 'N/A' }}</td>
                                    <td class="text-start small">{{ $vital->notes ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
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
            order: [[0, "desc"]],
            language: {
                searchPlaceholder: "Search records...",
                search: ""
            }
        });
        $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
    }
});
</script>
@endpush
