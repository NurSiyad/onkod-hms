@extends('layouts.app')

@section('title', 'Emergency Department')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-truck-medical text-danger me-2"></i> Emergency Department</h2>
        @if(auth()->user()->canShowAction('emergency.create'))
        <a href="{{ route('emergency.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register Emergency Case
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Today</h6>
                            <h3 class="fw-bold mb-0">{{ $cases->filter(fn($c) => \Carbon\Carbon::parse($c->arrival_at)->isToday())->count() }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-calendar-day fa-lg"></i>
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
                            <h6 class="text-muted mb-1">Waiting</h6>
                            <h3 class="fw-bold mb-0">{{ $cases->where('status', 'waiting')->count() }}</h3>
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
                            <h6 class="text-muted mb-1">Under Treatment</h6>
                            <h3 class="fw-bold mb-0">{{ $cases->where('status', 'under_treatment')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-user-doctor fa-lg"></i>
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
                            <h6 class="text-muted mb-1">Critical Cases</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $cases->where('triage_level', 'critical')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Cases Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list me-2"></i> All Emergency Cases</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order='[[0,"desc"]]'>
                    <thead class="table-light">
                        <tr>
                            <th>Case No</th>
                            <th>Patient</th>
                            <th>Triage Level</th>
                            <th>Arrival Time</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('emergency.view', 'emergency.edit', 'emergency.delete'))
                            <th class="text-end">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cases as $case)
                        <tr>
                            <td class="fw-bold">{{ $case->case_number }}</td>
                            <td>
                                <a href="{{ route('patients.show', $case->patient_id) }}" class="text-decoration-none text-dark fw-semibold">
                                    {{ $case->patient->first_name }} {{ $case->patient->last_name }}
                                </a>
                                <span class="d-block text-muted small">PT-{{ str_pad($case->patient_id, 5, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                @if($case->triage_level == 'critical')
                                    <span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Critical</span>
                                @elseif($case->triage_level == 'high')
                                    <span class="badge bg-warning text-dark px-2 py-1"><i class="fa-solid fa-circle-exclamation me-1"></i> High Priority</span>
                                @elseif($case->triage_level == 'moderate')
                                    <span class="badge bg-info text-dark px-2 py-1"><i class="fa-solid fa-circle-info me-1"></i> Moderate</span>
                                @else
                                    <span class="badge bg-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Low Priority</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold">{{ \Carbon\Carbon::parse($case->arrival_at)->format('Y-m-d') }}</span>
                                <span class="d-block text-muted small">{{ \Carbon\Carbon::parse($case->arrival_at)->format('H:i') }}</span>
                            </td>
                            <td>
                                @if($case->staff)
                                    Dr. {{ $case->staff->first_name }} {{ $case->staff->last_name }}
                                    <span class="d-block text-muted small">{{ $case->department ? $case->department->name : 'Emergency' }}</span>
                                @else
                                    <span class="text-muted small">Not Assigned</span>
                                @endif
                            </td>
                            <td>
                                @if($case->status == 'waiting')
                                    <span class="badge bg-warning text-dark px-2 py-1 rounded-pill">Waiting</span>
                                @elseif($case->status == 'under_treatment')
                                    <span class="badge bg-info text-dark px-2 py-1 rounded-pill">Under Treatment</span>
                                @elseif($case->status == 'admitted')
                                    <span class="badge bg-primary px-2 py-1 rounded-pill">Admitted</span>
                                @elseif($case->status == 'referred')
                                    <span class="badge bg-secondary px-2 py-1 rounded-pill">Referred</span>
                                @elseif($case->status == 'discharged')
                                    <span class="badge bg-success px-2 py-1 rounded-pill">Discharged</span>
                                @else
                                    <span class="badge bg-dark px-2 py-1 rounded-pill">Deceased</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('emergency.view', 'emergency.edit', 'emergency.delete'))
                            <td class="text-end">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('emergency.view'))
                                    <a href="{{ route('emergency.show', $case) }}" class="btn btn-sm btn-light border text-primary" title="View Case">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('emergency.edit'))
                                    <a href="{{ route('emergency.edit', $case) }}" class="btn btn-sm btn-light border text-success" title="Edit Case">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('emergency.delete'))
                                    <form action="{{ route('emergency.destroy', $case) }}" method="POST" class="delete-form d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-light border text-danger delete-btn" title="Delete Case">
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
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5] }
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5] }
                },
                {
                    extend: 'print',
                    text: '<i class="fa-solid fa-print me-1"></i> Print',
                    className: 'btn btn-outline-secondary btn-sm',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5] }
                }
            ],
            language: {
                searchPlaceholder: "Search cases...",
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
            text: "This emergency case record will be permanently deleted!",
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
