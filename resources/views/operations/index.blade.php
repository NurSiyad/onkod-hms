@extends('layouts.app')

@section('title', 'Operation Theater')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-scalpel text-danger me-2"></i> Operation Theater</h2>
        @if(auth()->user()->canShowAction('operations.create'))
        <a href="{{ route('operations.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Schedule Operation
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
                            <h6 class="text-muted mb-1">Total Scheduled</h6>
                            <h3 class="fw-bold mb-0">{{ $operations->count() }}</h3>
                        </div>
                        <div class="p-3 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-list fa-lg"></i>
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
                            <h6 class="text-muted mb-1">Scheduled</h6>
                            <h3 class="fw-bold mb-0 text-info">{{ $operations->where('status', 'scheduled')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-calendar-days fa-lg"></i>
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
                            <h6 class="text-muted mb-1">In Progress</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $operations->where('status', 'in_progress')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-spinner fa-spin-pulse fa-lg"></i>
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
                            <h6 class="text-muted mb-1">Completed</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $operations->where('status', 'completed')->count() }}</h3>
                        </div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-square-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Operations Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-check me-2"></i> Operation Schedules & Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order='[[4,"desc"]]'>
                    <thead class="table-light">
                        <tr>
                            <th>Operation No</th>
                            <th>Patient</th>
                            <th>Operation Type</th>
                            <th>Surgeon</th>
                            <th>Schedule Date & Time</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('operations.view', 'operations.edit', 'operations.delete'))
                            <th class="text-end">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($operations as $op)
                        <tr>
                            <td class="fw-bold">{{ $op->operation_number }}</td>
                            <td>
                                <a href="{{ route('patients.show', $op->patient_id) }}" class="text-decoration-none text-dark fw-semibold">
                                    {{ $op->patient->first_name }} {{ $op->patient->last_name }}
                                </a>
                                <span class="d-block text-muted small">PT-{{ str_pad($op->patient->id, 6, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $op->operation_type }}</span>
                                <span class="d-block text-muted small">Dept: {{ $op->department ? $op->department->name : 'Surgery' }}</span>
                            </td>
                            <td>
                                Dr. {{ $op->surgeon->first_name }} {{ $op->surgeon->last_name }}
                            </td>
                            <td>
                                <span class="fw-semibold">{{ \Carbon\Carbon::parse($op->operation_date)->format('Y-m-d') }}</span>
                                <span class="d-block text-muted small">{{ \Carbon\Carbon::parse($op->operation_date)->format('H:i') }}</span>
                            </td>
                            <td>
                                @if($op->status == 'scheduled')
                                    <span class="badge bg-info text-dark">Scheduled</span>
                                @elseif($op->status == 'in_progress')
                                    <span class="badge bg-warning text-dark">In Progress</span>
                                @elseif($op->status == 'completed')
                                    <span class="badge bg-success">Completed</span>
                                @else
                                    <span class="badge bg-danger">Cancelled</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('operations.view', 'operations.edit', 'operations.delete'))
                            <td class="text-end">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('operations.view'))
                                    <a href="{{ route('operations.show', $op) }}" class="btn btn-sm btn-light border text-primary text-decoration-none" title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('operations.edit'))
                                    <a href="{{ route('operations.edit', $op) }}" class="btn btn-sm btn-light border text-success text-decoration-none" title="Edit Schedule">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endif
                                    {{-- Completed operations must NOT have delete action (#33) --}}
                                    @if(auth()->user()->canShowAction('operations.delete') && $op->status !== 'completed')
                                    <form action="{{ route('operations.destroy', $op) }}" method="POST" class="delete-form d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-light border text-danger delete-btn" title="Delete Schedule">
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
                searchPlaceholder: "Search operations...",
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
            text: "This operation schedule will be permanently deleted!",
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
