@extends('layouts.app')

@section('title', 'Referral Details - ' . $referral->referral_number)

@section('content')
<div class="container-fluid py-4" id="printable-referral">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <h2 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-share-from-square text-danger me-2"></i> Referral: {{ $referral->referral_number }}
            @if($referral->status == 'pending')
                <span class="badge bg-warning text-dark fs-6 align-middle ms-2">Pending</span>
            @elseif($referral->status == 'accepted')
                <span class="badge bg-info text-dark fs-6 align-middle ms-2">Accepted</span>
            @elseif($referral->status == 'completed')
                <span class="badge bg-success fs-6 align-middle ms-2">Completed</span>
            @else
                <span class="badge bg-danger fs-6 align-middle ms-2">Cancelled</span>
            @endif
        </h2>
        <div class="d-flex gap-2">
            <a href="{{ route('referrals.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                <i class="fa-solid fa-print me-1"></i> Print Referral
            </button>
        </div>
    </div>

    <!-- Print Header (Hidden on screen) -->
    <div class="d-none d-print-block">
        @include('partials.print_header', ['title' => 'PATIENT REFERRAL LETTER'])
        <h4 class="fw-bold text-center mt-3 mb-4">REFERRAL NO: {{ $referral->referral_number }}</h4>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-print-none" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm d-print-none" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Details Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info me-2 text-danger"></i> Referral Information</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted py-1" style="width: 40%;">Patient Name:</td>
                                        <td class="fw-bold py-1">
                                            <a href="{{ route('patients.show', $referral->patient_id) }}" class="text-decoration-none text-dark d-print-none">
                                                {{ $referral->patient->first_name }} {{ $referral->patient->last_name }}
                                            </a>
                                            <span class="d-none d-print-inline">{{ $referral->patient->first_name }} {{ $referral->patient->last_name }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Patient ID:</td>
                                        <td class="py-1">PT-{{ str_pad($referral->patient->id, 6, '0', STR_PAD_LEFT) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Age / Gender:</td>
                                        <td class="py-1">{{ \Carbon\Carbon::parse($referral->patient->dob ?? $referral->patient->date_of_birth)->age }} Yrs / {{ ucfirst($referral->patient->gender) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Referral Type:</td>
                                        <td class="fw-semibold py-1">{{ ucfirst($referral->referral_type) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Sub Type:</td>
                                        <td class="py-1">{{ ucfirst(str_replace('_', ' ', $referral->sub_type)) }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted py-1" style="width: 40%;">Referral Date:</td>
                                        <td class="fw-semibold py-1">{{ \Carbon\Carbon::parse($referral->referral_date)->format('Y-m-d') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Referring Doctor:</td>
                                        <td class="py-1">
                                            @if($referral->referringStaff)
                                                Dr. {{ $referral->referringStaff->first_name }} {{ $referral->referringStaff->last_name }}
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">From Dept:</td>
                                        <td class="py-1">{{ $referral->referringDepartment ? $referral->referringDepartment->name : 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">Referred To:</td>
                                        <td class="py-1">
                                            @if($referral->referral_type == 'internal')
                                                @if($referral->receivingStaff)
                                                    Dr. {{ $referral->receivingStaff->first_name }} {{ $referral->receivingStaff->last_name }}
                                                @elseif($referral->receivingDepartment)
                                                    {{ $referral->receivingDepartment->name }}
                                                @endif
                                            @else
                                                <span class="fw-bold">{{ $referral->receiving_hospital ?? 'N/A' }}</span>
                                                @if($referral->receiving_specialist)
                                                    <span class="d-block text-muted small">Specialist: {{ $referral->receiving_specialist }}</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1">IPD Admission:</td>
                                        <td class="py-1">
                                            @if($referral->admission)
                                                <a href="{{ route('admissions.show', $referral->admission_id) }}" class="text-decoration-none d-print-none fw-semibold">
                                                    {{ $referral->admission->admission_number }}
                                                </a>
                                                <span class="d-none d-print-inline">{{ $referral->admission->admission_number }}</span>
                                            @else
                                                <span class="text-muted">None</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Clinical Reason & Notes -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-notes-medical me-2 text-danger"></i> Clinical Reason &amp; Summary</h5>
                </div>
                <div class="card-body pt-0">
                    <h6 class="fw-bold text-secondary mb-2">Reason for Referral:</h6>
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <p class="mb-0 text-dark">{{ $referral->reason }}</p>
                    </div>

                    @if($referral->notes)
                    <h6 class="fw-bold text-secondary mb-2">Clinical Notes &amp; Findings:</h6>
                    <div class="p-3 bg-light rounded-3 border">
                        <p class="mb-0 text-muted">{{ $referral->notes }}</p>
                    </div>
                    @endif
                </div>
            </div>

            @if($referral->attachment)
            <!-- Attachment Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4 d-print-none">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-paperclip me-2 text-danger"></i> Handover Document</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="d-flex align-items-center justify-content-between p-3 border rounded-3 bg-light">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fa-solid fa-file-pdf fs-2 text-danger"></i>
                            <div>
                                <h6 class="mb-0 fw-bold">Clinical Attachment</h6>
                                <small class="text-muted">Attached handover records</small>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $referral->attachment) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                            <i class="fa-solid fa-download me-1"></i> View / Download
                        </a>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar Actions (Hidden on print) -->
        <div class="col-lg-4 d-print-none">
            <!-- Status Actions card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-spinner me-2 text-danger"></i> Referral Handover</h6>
                </div>
                <div class="card-body pt-0 d-flex flex-column gap-2">
                    @php
                        $user = auth()->user();
                        $canAccept = ($user && ($user->isAdmin() || $user->isRootAdmin())) ||
                                     ($user && $user->staff && $referral->receiving_staff_id === $user->staff->id);
                    @endphp
                    @if($referral->status == 'pending' && $canAccept)
                    <form action="{{ route('referrals.accept', $referral) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="fa-solid fa-circle-check me-2"></i> Accept Referral
                        </button>
                    </form>
                    @endif

                    @if($referral->status == 'accepted')
                    <form action="{{ route('referrals.complete', $referral) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="fa-solid fa-circle-check me-2"></i> Complete Referral
                        </button>
                    </form>
                    @endif

                    @if(in_array($referral->status, ['pending', 'accepted']))
                    <form action="{{ route('referrals.cancel', $referral) }}" method="POST" id="cancel-form">
                        @csrf
                        <button type="button" class="btn btn-outline-danger btn-sm w-100" id="cancel-btn">
                            <i class="fa-solid fa-circle-xmark me-2"></i> Cancel Referral
                        </button>
                    </form>
                    @endif

                    @if(auth()->user()->canShowAction('referrals.edit'))
                    <a href="{{ route('referrals.edit', $referral) }}" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="fa-solid fa-pen me-2"></i> Edit Referral Letter
                    </a>
                    @endif

                    {{-- Issue #40: Referral Delete Rules
                         - Once accepted/completed: Delete is completely disabled for everyone.
                         - Before acceptance (pending/cancelled): ONLY creator/sender can delete. --}}
                    @php
                        $canDelete = false;
                        if ($referral->status !== 'accepted' && $referral->status !== 'completed') {
                            if ($referral->created_by_user_id) {
                                $canDelete = ($user && $user->id === (int)$referral->created_by_user_id);
                            } else {
                                $canDelete = ($user && $user->staff && (int)$referral->referring_staff_id === (int)$user->staff->id);
                            }
                        }
                    @endphp
                    @if(auth()->user()->canShowAction('referrals.delete') && $canDelete)
                    <form action="{{ route('referrals.destroy', $referral) }}" method="POST" class="delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-outline-danger btn-sm text-start w-100 delete-btn">
                            <i class="fa-solid fa-trash me-2"></i> Delete Referral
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
    #printable-referral {
        padding: 0 !important;
        margin: 0 !important;
    }
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Cancel Referral Confirm
    $('#cancel-btn').on('click', function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Cancel Referral?',
            text: "This action will cancel the patient referral handover.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#cancel-form').submit();
            }
        });
    });

    // Delete Confirmation
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Delete Referral File?',
            text: "This patient referral record will be permanently deleted!",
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
});
</script>
@endpush
