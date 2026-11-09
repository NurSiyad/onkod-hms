@extends('layouts.app')

@section('title', 'Referral Management')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-share-from-square text-danger me-2"></i> Referral Management</h2>
        @if(auth()->user()->canShowAction('referrals.create'))
        <a href="{{ route('referrals.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Referral
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Referrals</h6>
                            <h3 class="fw-bold mb-0">{{ $referrals->count() }}</h3>
                        </div>
                        <div class="p-3 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-share-nodes fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $referrals->where('status', 'pending')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-clock fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Internal</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ $referrals->where('referral_type', 'internal')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="fa-solid fa-arrow-right-arrow-left fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">External</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $referrals->where('referral_type', 'external')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-building-circle-arrow-right fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Referrals Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list me-2"></i> Referral Cases</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order='[[0,"desc"]]'>
                    <thead class="table-light">
                        <tr>
                            <th>Ref No</th>
                            <th>Patient</th>
                            <th>Type</th>
                            <th>Sub Type</th>
                            <th>From (Doctor/Dept)</th>
                            <th>To (Hospital/Dept)</th>
                            <th>Referral Date</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('referrals.view', 'referrals.edit', 'referrals.delete', 'referrals.accept'))
                            <th class="text-end">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($referrals as $ref)
                        <tr>
                            <td class="fw-bold">{{ $ref->referral_number }}</td>
                            <td>
                                <a href="{{ route('patients.show', $ref->patient_id) }}" class="text-decoration-none text-dark fw-semibold">
                                    {{ $ref->patient->first_name }} {{ $ref->patient->last_name }}
                                </a>
                                <span class="d-block text-muted small">PT-{{ str_pad($ref->patient->id, 6, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                @if($ref->referral_type == 'internal')
                                    <span class="badge bg-primary">Internal</span>
                                @else
                                    <span class="badge bg-warning text-dark">External</span>
                                @endif
                            </td>
                            <td class="small">{{ ucfirst(str_replace('_', ' ', $ref->sub_type)) }}</td>
                            <td>
                                @if($ref->referringStaff)
                                    Dr. {{ $ref->referringStaff->first_name }} {{ $ref->referringStaff->last_name }}
                                @endif
                                @if($ref->referringDepartment)
                                    <span class="d-block text-muted small">{{ $ref->referringDepartment->name }}</span>
                                @endif
                            </td>
                            <td>
                                @if($ref->referral_type == 'internal')
                                    @if($ref->receivingStaff)
                                        Dr. {{ $ref->receivingStaff->first_name }} {{ $ref->receivingStaff->last_name }}
                                    @endif
                                    @if($ref->receivingDepartment)
                                        <span class="d-block text-muted small">{{ $ref->receivingDepartment->name }}</span>
                                    @endif
                                @else
                                    <span class="fw-semibold text-dark">{{ $ref->receiving_hospital ?? 'N/A' }}</span>
                                    @if($ref->receiving_specialist)
                                        <span class="d-block text-muted small">{{ $ref->receiving_specialist }}</span>
                                    @endif
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($ref->referral_date)->format('Y-m-d') }}</td>
                            <td>
                                @if($ref->status == 'pending')
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @elseif($ref->status == 'accepted')
                                    <span class="badge bg-info text-dark">Accepted</span>
                                @elseif($ref->status == 'completed')
                                    <span class="badge bg-success">Completed</span>
                                @else
                                    <span class="badge bg-danger">Cancelled</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('referrals.view', 'referrals.edit', 'referrals.delete', 'referrals.accept'))
                            <td class="text-end">
                                <div class="btn-group">
                                    @php
                                        $user = auth()->user();
                                        $canAccept = ($user && ($user->isAdmin() || $user->isRootAdmin())) ||
                                                     ($user && $user->staff && $ref->receiving_staff_id === $user->staff->id);
                                    @endphp
                                    @if($ref->status == 'pending' && $canAccept)
                                    <form action="{{ route('referrals.accept', $ref) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-success" title="Accept Referral">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </form>
                                    @endif
                                    @if(auth()->user()->canShowAction('referrals.view'))
                                    <a href="{{ route('referrals.show', $ref) }}" class="btn btn-sm btn-light border text-primary text-decoration-none" title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('referrals.edit'))
                                    <a href="{{ route('referrals.edit', $ref) }}" class="btn btn-sm btn-light border text-success text-decoration-none" title="Edit Referral">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endif
                                    {{-- Issue #40: Referral Delete Rules
                                         - Once accepted/completed: Delete is completely disabled for everyone.
                                         - Before acceptance (pending/cancelled): ONLY creator/sender can delete. --}}
                                    @php
                                        $canDelete = false;
                                        if ($ref->status !== 'accepted' && $ref->status !== 'completed') {
                                            if ($ref->created_by_user_id) {
                                                $canDelete = ($user && $user->id === (int)$ref->created_by_user_id);
                                            } else {
                                                $canDelete = ($user && $user->staff && (int)$ref->referring_staff_id === (int)$user->staff->id);
                                            }
                                        }
                                    @endphp
                                    @if(auth()->user()->canShowAction('referrals.delete') && $canDelete)
                                    <form action="{{ route('referrals.destroy', $ref) }}" method="POST" class="delete-form d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-light border text-danger delete-btn" title="Delete Referral">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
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
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel text-success me-1"></i> Excel',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
                },
                {
                    extend: 'print',
                    text: '<i class="fa-solid fa-print me-1"></i> Print',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
                }
            ],
            language: {
                searchPlaceholder: "Search referrals...",
                search: ""
            }
        });
        $('.dt-buttons').addClass('mb-3 ms-3 mt-3');
        $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
    }

    // Delete Confirmation
    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Are you sure?',
            text: "This referral file will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});
</script>
@endpush
