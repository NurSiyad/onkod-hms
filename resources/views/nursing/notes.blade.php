@extends('layouts.app')

@section('title', 'Nursing Notes')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-notes-medical text-danger me-2"></i> Nursing Notes: {{ $patient->first_name }} {{ $patient->last_name }}</h2>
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
        <!-- Add New Note Column -->
        <div class="col-lg-4">
            <!-- Patient Info Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4 bg-light border-start border-danger border-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-2 text-dark">{{ $patient->first_name }} {{ $patient->last_name }}</h5>
                    <p class="text-muted mb-2 small">Patient No: PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</p>
                    <div class="row small mt-3">
                        <div class="col-6 mb-2"><strong>Blood Group:</strong> <span class="text-danger fw-bold">{{ $patient->blood_group ?? 'N/A' }}</span></div>
                        <div class="col-6 mb-2"><strong>Gender/Age:</strong> {{ ucfirst($patient->gender) }} / {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age . ' Yrs' : 'N/A' }}</div>
                        @if($admission)
                        <div class="col-12 mb-2"><strong>Ward & Bed:</strong> {{ $admission->ward ? $admission->ward->name : 'N/A' }} / Bed {{ $admission->bed ? $admission->bed->bed_number : 'N/A' }}</div>
                        <div class="col-12"><strong>Status:</strong> <span class="badge bg-primary rounded-pill">{{ ucfirst($admission->status) }}</span></div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Add Note Card -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-plus me-2 text-danger"></i> Add New Note</h5>
                </div>
                <div class="card-body pt-0">
                    <form action="{{ route('nursing.notes.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                        <input type="hidden" name="admission_id" value="{{ $admission ? $admission->id : '' }}">

                        <div class="mb-3">
                            <label for="note_type" class="form-label small fw-semibold">Note Type <span class="text-danger">*</span></label>
                            <select name="note_type" id="note_type" class="form-select form-select-sm" required>
                                <option value="nursing_note">Nursing Note</option>
                                <option value="bedside_note">Bedside Note</option>
                                <option value="shift_report">Shift Report</option>
                                <option value="intake_output">Intake & Output</option>
                                <option value="medication_administration">Medication Admin</option>
                                <option value="general">General</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="shift" class="form-label small fw-semibold">Shift <span class="text-danger">*</span></label>
                                <select name="shift" id="shift" class="form-select form-select-sm" required>
                                    <option value="morning">Morning</option>
                                    <option value="afternoon">Afternoon</option>
                                    <option value="night">Night</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label for="noted_at" class="form-label small fw-semibold">Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="noted_at" id="noted_at" class="form-control form-control-sm" 
                                       value="{{ date('Y-m-d\TH:i') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="note" class="form-label small fw-semibold">Observation / Note <span class="text-danger">*</span></label>
                            <textarea name="note" id="note" class="form-control form-control-sm" rows="5" required placeholder="Enter nursing note..."></textarea>
                        </div>

                        <div class="mb-3 d-none" id="intake_output_section">
                            <label for="intake_output_details" class="form-label small fw-semibold">Intake & Output Details</label>
                            <textarea name="intake_output_details" id="intake_output_details" class="form-control form-control-sm" rows="3" placeholder="e.g. Oral fluids 500ml, Urine 300ml..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Note
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- History Notes Column -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-danger"></i> Note History</h5>
                </div>
                <div class="card-body p-4 pt-0">
                    @forelse($notes as $n)
                    <div class="card border border-light shadow-none mb-3 bg-light bg-opacity-40">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bg-secondary me-1">
                                        {{ str_replace('_', ' ', ucfirst($n->note_type)) }}
                                    </span>
                                    @if($n->shift == 'morning')
                                        <span class="badge bg-warning text-dark">Morning Shift</span>
                                    @elseif($n->shift == 'afternoon')
                                        <span class="badge bg-info text-dark">Afternoon Shift</span>
                                    @else
                                        <span class="badge bg-primary">Night Shift</span>
                                    @endif
                                </div>
                                <div class="text-muted small">
                                    <i class="fa-solid fa-clock me-1"></i>{{ \Carbon\Carbon::parse($n->noted_at)->format('Y-m-d H:i') }}
                                </div>
                            </div>
                            <p class="mb-2 text-dark small style-preserve-whitespace">{!! nl2br(e($n->note)) !!}</p>
                            
                            @if($n->intake_output_details)
                            <div class="p-2 border rounded-3 bg-white mt-2 small text-dark">
                                <strong>Intake/Output:</strong> {!! nl2br(e($n->intake_output_details)) !!}
                            </div>
                            @endif

                            <div class="d-flex justify-content-end text-muted small mt-2 pt-2 border-top">
                                <span>Recorded by: <strong>Nurse {{ $n->nurse ? $n->nurse->name : 'N/A' }}</strong></span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-notes-medical fa-3x mb-3 text-secondary bg-opacity-10 p-3 bg-secondary rounded-circle"></i>
                        <p class="mb-0">No nursing notes registered for this patient.</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.style-preserve-whitespace {
    white-space: pre-wrap;
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#note_type').on('change', function() {
        if ($(this).val() === 'intake_output') {
            $('#intake_output_section').removeClass('d-none');
        } else {
            $('#intake_output_section').addClass('d-none');
            $('#intake_output_details').val('');
        }
    });
});
</script>
@endpush
