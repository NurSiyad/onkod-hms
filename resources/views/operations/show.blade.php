@extends('layouts.app')

@section('title', 'Operation Record - ' . $operation->operation_number)

@section('content')
<div class="container-fluid py-4" id="printable-operation">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <h2 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-scalpel text-danger me-2"></i> Operation: {{ $operation->operation_number }}
            @if($operation->status == 'scheduled')
                <span class="badge bg-info text-dark fs-6 align-middle ms-2">Scheduled</span>
            @elseif($operation->status == 'in_progress')
                <span class="badge bg-warning text-dark fs-6 align-middle ms-2">In Progress</span>
            @elseif($operation->status == 'completed')
                <span class="badge bg-success fs-6 align-middle ms-2">Completed</span>
            @else
                <span class="badge bg-danger fs-6 align-middle ms-2">Cancelled</span>
            @endif
        </h2>
        <div class="d-flex gap-2">
            <a href="{{ route('operations.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                <i class="fa-solid fa-print me-1"></i> Print Record
            </button>
        </div>
    </div>

    <!-- Print Header (Hidden on screen) -->
    <div class="d-none d-print-block">
        @include('partials.print_header', ['title' => 'OPERATION THEATER RECORD'])
        <h4 class="fw-bold text-center mt-3 mb-4">OPERATION NO: {{ $operation->operation_number }}</h4>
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
            <!-- Details Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info me-2 text-danger"></i> Surgery details</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted py-1" style="width: 40%;">Patient Name:</td>
                                        <td class="fw-bold py-1">
                                            <a href="{{ route('patients.show', $operation->patient_id) }}" class="text-decoration-none text-dark d-print-none">
                                                {{ $operation->patient->first_name }} {{ $operation->patient->last_name }}
                                            </a>
                                            <span class="d-none d-print-inline">{{ $operation->patient->first_name }} {{ $operation->patient->last_name }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Patient ID:</td>
                                        <td class="py-1">PT-{{ str_pad($operation->patient->id, 6, '0', STR_PAD_LEFT) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Age / Gender:</td>
                                        <td class="py-1">{{ \Carbon\Carbon::parse($operation->patient->date_of_birth)->age }} Yrs / {{ ucfirst($operation->patient->gender) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Operation Type:</td>
                                        <td class="fw-bold text-danger py-1">{{ $operation->operation_type }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Department:</td>
                                        <td class="py-1">{{ $operation->department ? $operation->department->name : 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">IPD Admission:</td>
                                        <td class="py-1">
                                            @if($operation->admission)
                                                <a href="{{ route('admissions.show', $operation->admission_id) }}" class="text-decoration-none d-print-none fw-semibold">
                                                    {{ $operation->admission->admission_number }}
                                                </a>
                                                <span class="d-none d-print-inline">{{ $operation->admission->admission_number }}</span>
                                            @else
                                                <span class="text-muted">Outpatient</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted py-1" style="width: 40%;">Schedule Date:</td>
                                        <td class="fw-semibold py-1">{{ \Carbon\Carbon::parse($operation->operation_date)->format('Y-m-d H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Primary Surgeon:</td>
                                        <td class="fw-bold py-1">Dr. {{ $operation->surgeon->first_name }} {{ $operation->surgeon->last_name }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Assistant Surgeon:</td>
                                        <td class="py-1">
                                            @if($operation->assistantSurgeon)
                                                Dr. {{ $operation->assistantSurgeon->first_name }} {{ $operation->assistantSurgeon->last_name }}
                                            @else
                                                <span class="text-muted">None Assigned</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Anesthetist:</td>
                                        <td class="py-1">
                                            @if($operation->anesthetist)
                                                Dr. {{ $operation->anesthetist->first_name }} {{ $operation->anesthetist->last_name }}
                                            @else
                                                <span class="text-muted">None Assigned</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Nurse Team:</td>
                                        <td class="py-1">
                                            @if($operation->nurse_team)
                                                {{ is_array($operation->nurse_team) ? implode(', ', $operation->nurse_team) : $operation->nurse_team }}
                                            @else
                                                <span class="text-muted">None</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($operation->completed_at)
                                    <tr>
                                        <td class="text-muted py-1">Completed At:</td>
                                        <td class="fw-semibold py-1">{{ \Carbon\Carbon::parse($operation->completed_at)->format('Y-m-d H:i') }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pre-Op Notes -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-notes-medical me-2 text-danger"></i> Pre-Operative Preparation Notes</h6>
                </div>
                <div class="card-body pt-0">
                    <div class="p-3 bg-light rounded-3 text-dark small">
                        {!! nl2br(e($operation->pre_op_notes ?? 'No pre-operative notes recorded.')) !!}
                    </div>
                </div>
            </div>

            <!-- Post-Op Notes -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-heart-pulse me-2 text-danger"></i> Post-Operative & Recovery Notes</h6>
                </div>
                <div class="card-body pt-0">
                    <div class="p-3 bg-light rounded-3 text-dark small">
                        {!! nl2br(e($operation->post_op_notes ?? 'No post-operative notes recorded.')) !!}
                    </div>
                </div>
            </div>

            <!-- General Notes -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-comment me-2 text-danger"></i> General Notes / Instructions</h6>
                </div>
                <div class="card-body pt-0">
                    <div class="p-3 bg-light rounded-3 text-dark small">
                        {!! nl2br(e($operation->notes ?? 'No special notes recorded.')) !!}
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Actions (Hidden on print) -->
        <div class="col-lg-4 d-print-none">
            <!-- Update Status form -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-arrows-rotate me-2 text-danger"></i> Update Status</h6>
                </div>
                <div class="card-body pt-0">
                    <form action="{{ route('operations.update', $operation) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <!-- Hidden inputs for validation requirements -->
                        <input type="hidden" name="patient_id" value="{{ $operation->patient_id }}">
                        <input type="hidden" name="surgeon_id" value="{{ $operation->surgeon_id }}">
                        <input type="hidden" name="operation_date" value="{{ $operation->operation_date }}">
                        <input type="hidden" name="operation_type" value="{{ $operation->operation_type }}">

                        <div class="mb-3">
                            <label for="status" class="form-label small fw-semibold">Surgery Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="scheduled" {{ $operation->status == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                                <option value="in_progress" {{ $operation->status == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                @if(auth()->user()->canShowAction('operations.complete'))
                                <option value="completed" {{ $operation->status == 'completed' ? 'selected' : '' }}>Completed</option>
                                @elseif($operation->status == 'completed')
                                <option value="completed" selected>Completed</option>
                                @endif
                                @if(auth()->user()->canShowAction('operations.cancel'))
                                <option value="cancelled" {{ $operation->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                @elseif($operation->status == 'cancelled')
                                <option value="cancelled" selected>Cancelled</option>
                                @endif
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="post_op_notes" class="form-label small fw-semibold">Add Post-Op Notes (Optional)</label>
                            <textarea name="post_op_notes" id="post_op_notes" class="form-control form-control-sm" rows="3">{{ $operation->post_op_notes }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                            Update Status & Notes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Admin Actions -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-screwdriver-wrench me-2 text-danger"></i> Admin Actions</h6>
                </div>
                <div class="card-body pt-0 d-flex flex-column gap-2">
                    @if(auth()->user()->canShowAction('operations.edit'))
                    <a href="{{ route('operations.edit', $operation) }}" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="fa-solid fa-pen me-2"></i> Edit Schedule
                    </a>
                    @endif

                    @if(auth()->user()->canShowAction('operations.delete'))
                    <form action="{{ route('operations.destroy', $operation) }}" method="POST" class="delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-outline-danger btn-sm text-start w-100 delete-btn">
                            <i class="fa-solid fa-trash me-2"></i> Delete Schedule
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body {
        background-color: #fff !important;
    }
    #printable-operation {
        padding: 0 !important;
        margin: 0 !important;
    }
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Delete Confirmation
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Delete Schedule?',
            text: "This operation theatre schedule will be permanently deleted!",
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

    // Auto print if parameter exists
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('print') === 'true') {
        window.print();
    }
});
</script>
@endpush
