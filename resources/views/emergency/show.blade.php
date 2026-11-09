@extends('layouts.app')

@section('title', 'Emergency Case - ' . $emergency->case_number)

@section('content')
<div class="container-fluid py-4" id="printable-case">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <h2 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-truck-medical text-danger me-2"></i> Case Details: {{ $emergency->case_number }}
            @if($emergency->triage_level == 'critical')
                <span class="badge bg-danger fs-6 align-middle ms-2">Critical</span>
            @elseif($emergency->triage_level == 'high')
                <span class="badge bg-warning text-dark fs-6 align-middle ms-2">High Priority</span>
            @elseif($emergency->triage_level == 'moderate')
                <span class="badge bg-info text-dark fs-6 align-middle ms-2">Moderate</span>
            @else
                <span class="badge bg-success fs-6 align-middle ms-2">Low Priority</span>
            @endif
        </h2>
        <div class="d-flex gap-2">
            <a href="{{ route('emergency.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <!-- Print Header (Hidden on screen) -->
    <div class="d-none d-print-block">
        @include('partials.print_header', ['title' => 'Emergency Room Case File'])
        <h4 class="fw-bold text-center mt-3 mb-4">CASE NO: {{ $emergency->case_number }}</h4>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-print-none" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Patient & Case Info Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info me-2 text-danger"></i> Case & Patient Information</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <h6 class="fw-bold text-secondary mb-2">Patient Details</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted py-1" style="width: 35%;">Name:</td>
                                    <td class="fw-bold py-1">
                                        <a href="{{ route('patients.show', $emergency->patient_id) }}" class="text-decoration-none text-dark d-print-none">
                                            {{ $emergency->patient->first_name }} {{ $emergency->patient->last_name }}
                                        </a>
                                        <span class="d-none d-print-inline">{{ $emergency->patient->first_name }} {{ $emergency->patient->last_name }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Patient ID:</td>
                                    <td class="fw-semibold py-1">PT-{{ str_pad($emergency->patient->id, 5, '0', STR_PAD_LEFT) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Gender / Age:</td>
                                    <td class="py-1">{{ ucfirst($emergency->patient->gender) }} / {{ \Carbon\Carbon::parse($emergency->patient->date_of_birth)->age }} Yrs</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Blood Group:</td>
                                    <td class="fw-bold text-danger py-1">{{ $emergency->patient->blood_group ?? 'Not Specified' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Phone:</td>
                                    <td class="py-1">{{ $emergency->patient->phone ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-secondary mb-2">ER Details</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted py-1" style="width: 35%;">Arrival:</td>
                                    <td class="fw-semibold py-1">{{ \Carbon\Carbon::parse($emergency->arrival_at)->format('Y-m-d H:i') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Status:</td>
                                    <td class="py-1">
                                        @if($emergency->status == 'waiting')
                                            <span class="badge bg-warning text-dark">Waiting</span>
                                        @elseif($emergency->status == 'under_treatment')
                                            <span class="badge bg-info text-dark">Under Treatment</span>
                                        @elseif($emergency->status == 'admitted')
                                            <span class="badge bg-primary">Admitted</span>
                                        @elseif($emergency->status == 'referred')
                                            <span class="badge bg-secondary">Referred</span>
                                        @elseif($emergency->status == 'discharged')
                                            <span class="badge bg-success">Discharged</span>
                                        @else
                                            <span class="badge bg-dark">Deceased</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Doctor:</td>
                                    <td class="py-1">
                                        @if($emergency->staff)
                                            Dr. {{ $emergency->staff->first_name }} {{ $emergency->staff->last_name }}
                                        @else
                                            <span class="text-muted">Not Assigned</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Department:</td>
                                    <td class="py-1">{{ $emergency->department ? $emergency->department->name : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-1">Referred By:</td>
                                    <td class="py-1">{{ $emergency->referred_by ?? 'Direct Walk-in' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 rounded-3 h-100">
                        <div class="card-header bg-white py-3 border-0">
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-comment-medical me-2 text-danger"></i> Chief Complaint</h6>
                        </div>
                        <div class="card-body pt-0">
                            <div class="p-3 bg-light rounded-3 text-dark small h-100 min-h-100" style="min-height: 80px;">
                                {!! nl2br(e($emergency->chief_complaint ?? 'No complaint recorded.')) !!}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 rounded-3 h-100">
                        <div class="card-header bg-white py-3 border-0">
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-notes-medical me-2 text-danger"></i> Emergency Notes</h6>
                        </div>
                        <div class="card-body pt-0">
                            <div class="p-3 bg-light rounded-3 text-dark small h-100 min-h-100" style="min-height: 80px;">
                                {!! nl2br(e($emergency->emergency_notes ?? 'No notes recorded.')) !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Immediate Treatment -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-briefcase-medical me-2 text-danger"></i> Immediate Treatment / Interventions</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="p-3 bg-light rounded-3 text-dark small">
                        {!! nl2br(e($emergency->immediate_treatment ?? 'No immediate treatment recorded.')) !!}
                    </div>
                </div>
            </div>

            <!-- Vitals Signs Log -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-heart-pulse me-2 text-danger"></i> Vital Signs Log</h5>
                    <button class="btn btn-sm btn-danger-custom d-print-none" type="button" data-bs-toggle="collapse" data-bs-target="#addVitalsCollapse">
                        <i class="fa-solid fa-plus me-1"></i> Record Vitals
                    </button>
                </div>
                <div class="card-body pt-0">
                    <!-- Collapse Add Vitals Form -->
                    <div class="collapse mb-3 d-print-none" id="addVitalsCollapse">
                        <div class="p-3 border rounded-3 bg-light">
                            <form action="{{ route('nursing.vitals.store') }}" method="POST" id="ajax-vitals-form">
                                @csrf
                                <input type="hidden" name="patient_id" value="{{ $emergency->patient_id }}">
                                <input type="hidden" name="emergency_case_id" value="{{ $emergency->id }}">
                                <input type="hidden" name="recorded_at" value="{{ date('Y-m-d H:i:s') }}">
                                <div class="row g-2">
                                    <div class="col-sm-3">
                                        <label class="form-label small fw-semibold mb-1">Temp (°C)</label>
                                        <input type="number" step="0.1" name="temperature" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small fw-semibold mb-1">BP (e.g. 120/80)</label>
                                        <input type="text" name="blood_pressure" class="form-control form-control-sm" placeholder="120/80">
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small fw-semibold mb-1">Pulse (bpm)</label>
                                        <input type="number" name="pulse" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small fw-semibold mb-1">O2 Sat (%)</label>
                                        <input type="number" step="0.1" name="oxygen_saturation" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-sm-12">
                                        <label class="form-label small fw-semibold mb-1">Respiration & Notes</label>
                                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Respiration, annotations...">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end gap-2 mt-3">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#addVitalsCollapse">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-danger-custom">Save Vitals</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-center small">
                            <thead class="table-light">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Temp (°C)</th>
                                    <th>Blood Pressure</th>
                                    <th>Pulse (bpm)</th>
                                    <th>O2 Sat (%)</th>
                                    <th>Recorded By</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($emergency->vitalSigns->take(5) as $vital)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($vital->recorded_at)->format('Y-m-d H:i') }}</td>
                                    <td class="{{ $vital->temperature > 38 ? 'text-danger fw-bold' : '' }}">
                                        {{ $vital->temperature ? $vital->temperature . ' °C' : '-' }}
                                    </td>
                                    <td>{{ $vital->blood_pressure ?? '-' }}</td>
                                    <td>{{ $vital->pulse ? $vital->pulse . ' bpm' : '-' }}</td>
                                    <td class="{{ $vital->oxygen_saturation < 95 ? 'text-danger fw-bold' : '' }}">
                                        {{ $vital->oxygen_saturation ? $vital->oxygen_saturation . ' %' : '-' }}
                                    </td>
                                    <td>{{ $vital->recorder ? $vital->recorder->name : 'N/A' }}</td>
                                    <td class="text-start">{{ $vital->notes ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-muted py-3">No vital signs recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Actions (Hidden on print) -->
        <div class="col-lg-4 d-print-none">
            <!-- Quick Status Change -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrows-rotate me-2 text-danger"></i> Update Case Status</h6>
                </div>
                <div class="card-body pt-0">
                    <form action="{{ route('emergency.update', $emergency) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="arrival_at" value="{{ $emergency->arrival_at }}">
                        <input type="hidden" name="triage_level" value="{{ $emergency->triage_level }}">
                    <div class="mb-3">
                            <label for="status" class="form-label small fw-semibold">Emergency Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="waiting" {{ $emergency->status == 'waiting' ? 'selected' : '' }}>Waiting</option>
                                <option value="under_treatment" {{ $emergency->status == 'under_treatment' ? 'selected' : '' }}>Under Treatment</option>
                                <option value="admitted" {{ $emergency->status == 'admitted' ? 'selected' : '' }}>Admitted</option>
                                <option value="referred" {{ $emergency->status == 'referred' ? 'selected' : '' }}>Referred</option>
                                @if(auth()->user()->canShowAction('emergency.discharge'))
                                <option value="discharged" {{ $emergency->status == 'discharged' ? 'selected' : '' }}>Discharged</option>
                                <option value="deceased" {{ $emergency->status == 'deceased' ? 'selected' : '' }}>Deceased</option>
                                @elseif(in_array($emergency->status, ['discharged', 'deceased']))
                                <option value="{{ $emergency->status }}" selected>{{ ucfirst($emergency->status) }}</option>
                                @endif
                            </select>
                        </div>
                        <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                            Update Status
                        </button>
                    </form>
                </div>
            </div>

            <!-- Workflow Conversions -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-code-fork me-2 text-danger"></i> Quick Workflows</h6>
                </div>
                <div class="card-body pt-0 d-flex flex-column gap-2">
                    @if($emergency->status != 'admitted' && auth()->user()->canShowAction('emergency.convert_ipd'))
                    <button class="btn btn-outline-primary btn-sm text-start" data-bs-toggle="modal" data-bs-target="#convertToIpdModal">
                        <i class="fa-solid fa-hospital-user me-2"></i> Convert to IPD Admission
                    </button>
                    @endif

                    @if(auth()->user()->canShowAction('emergency.convert_opd'))
                    <form action="{{ route('emergency.convertAppointment', $emergency) }}" method="POST" id="convert-opd-form">
                        @csrf
                        <button type="button" class="btn btn-outline-success btn-sm text-start w-100" id="convert-opd-btn">
                            <i class="fa-solid fa-calendar-check me-2"></i> Convert to OPD Appointment
                        </button>
                    </form>
                    @endif

                    @if(auth()->user()->canShowAction('emergency.edit'))
                    <a href="{{ route('emergency.edit', $emergency) }}" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="fa-solid fa-pen me-2"></i> Edit ER Record
                    </a>
                    @endif

                    @if(auth()->user()->canShowAction('emergency.delete'))
                    <form action="{{ route('emergency.destroy', $emergency) }}" method="POST" class="delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-outline-danger btn-sm text-start w-100 delete-btn">
                            <i class="fa-solid fa-trash me-2"></i> Delete ER Record
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Convert to IPD Admission Modal -->
<div class="modal fade" id="convertToIpdModal" tabindex="-1" aria-labelledby="convertToIpdModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="convertToIpdModalLabel"><i class="fa-solid fa-hospital-user me-2"></i> Convert to IPD Admission</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('emergency.convertAdmission', $emergency) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="ward_id" class="form-label fw-semibold">Select Ward <span class="text-danger">*</span></label>
                        <select name="ward_id" id="ward_id" class="form-select" required>
                            <option value="">-- Select Ward --</option>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}">
                                    {{ $ward->name }} ({{ $ward->beds->where('status', 'available')->count() }} Free Beds)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="bed_id" class="form-label fw-semibold">Select Bed</label>
                        <select name="bed_id" id="bed_id" class="form-select">
                            <option value="">-- Select Bed --</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="diagnosis" class="form-label fw-semibold">ER Diagnosis <span class="text-danger">*</span></label>
                        <textarea name="diagnosis" id="diagnosis" class="form-control" rows="3" required placeholder="Diagnosis and reason for admission">{{ old('diagnosis', $emergency->chief_complaint) }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm Admission</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Ward & Bed dynamic filtering JS
    var wardsData = @json($wards);

    $('#ward_id').on('change', function() {
        var wardId = $(this).val();
        var bedSelect = $('#bed_id');
        bedSelect.html('<option value="">-- Select Bed --</option>');

        if (wardId) {
            var selectedWard = wardsData.find(w => w.id == wardId);
            if (selectedWard && selectedWard.beds) {
                var availableBeds = selectedWard.beds.filter(b => b.status === 'available');
                availableBeds.forEach(function(bed) {
                    bedSelect.append('<option value="' + bed.id + '">' + bed.bed_number + '</option>');
                });
            }
        }
    });

    // Convert to OPD Confirm
    $('#convert-opd-btn').on('click', function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Convert to OPD?',
            text: "This patient will be discharged from Emergency and registered as an outpatient appointment today.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, convert!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#convert-opd-form').submit();
            }
        });
    });

    // Delete confirmation
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Delete Case?',
            text: "This emergency case file will be permanently deleted!",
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

    // AJAX submit for Vitals Form
    $('#ajax-vitals-form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(resp) {
                if (resp.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: resp.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        location.reload();
                    });
                }
            },
            error: function(xhr) {
                var msg = 'Failed to save vital signs.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            }
        });
    });
});
</script>
@endpush
