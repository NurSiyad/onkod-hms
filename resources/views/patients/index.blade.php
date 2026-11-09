@extends('layouts.app')

@section('title', 'Patients')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-users text-danger me-2"></i> Patients Directory</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('patients.medical_report'))
            <a href="{{ route('reports.medical') }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-file-medical me-1"></i> Medical Report
            </a>
            @endif
            @if(auth()->user()->canShowAction('patients.quick_create'))
            <button type="button" class="btn btn-outline-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                <i class="fa-solid fa-file-import me-1"></i> Bulk Import
            </button>
            <a href="{{ route('patients.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add New Patient
            </a>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($patients->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-folder-open fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Patients Found</h5>
                    <p class="small mb-0">Click "Add New Patient" to register someone.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatable" data-order='[[0,"asc"]]' data-can-export="{{ auth()->user()->canShowAction('patients.export') ? 'true' : 'false' }}" data-can-print="{{ auth()->user()->canShowAction('patients.print') ? 'true' : 'false' }}">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 50px;">#</th>
                                <th>Patient Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Gender</th>
                                <th>Blood Group</th>
                                <th>Address</th>
                                <th class="d-none">Appointment Number</th>
                                <th class="d-none">Registration Date</th>
                                @if(auth()->user()->canShowAnyAction('patients.medical_report', 'patients.view', 'patients.edit', 'patients.delete'))
                                <th class="text-end pe-4">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($patients as $patient)
                            <tr>
                                <td class="ps-4 text-muted small fw-semibold">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold" style="width:40px;height:40px;font-size:.75rem;">
                                            {{ substr($patient->first_name, 0, 1) }}{{ substr($patient->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-semibold">{{ $patient->first_name }} {{ $patient->last_name }}</h6>
                                            <span class="text-muted small">PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $patient->email ?? '—' }}</td>
                                <td>{{ $patient->phone ?? '—' }}</td>
                                <td>
                                    @if($patient->gender == 'Male')
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-mars me-1"></i> Male</span>
                                    @elseif($patient->gender == 'Female')
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-venus me-1"></i> Female</span>
                                    @else
                                        <span class="badge bg-secondary">Other</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-danger text-white">{{ $patient->blood_group ?? 'Unknown' }}</span></td>
                                <td>{{ $patient->address ?? '—' }}</td>
                                <td class="d-none">
                                    @foreach($patient->appointments as $apt)
                                        APT-{{ str_pad($apt->id, 5, '0', STR_PAD_LEFT) }}
                                    @endforeach
                                </td>
                                <td class="d-none">{{ $patient->created_at->format('M d, Y') }} {{ $patient->created_at->format('Y-m-d') }}</td>
                                @if(auth()->user()->canShowAnyAction('patients.medical_report', 'patients.view', 'patients.edit', 'patients.delete'))
                                <td class="text-end pe-4">
                                    @if(auth()->user()->canShowAction('patients.medical_report'))
                                    <a href="{{ route('reports.medical', ['patient_id' => $patient->id]) }}" class="btn btn-sm btn-light border text-danger" title="Medical Report"><i class="fa-solid fa-file-medical"></i></a>
                                    @endif
                                    @if(auth()->user()->canShowAction('patients.view'))
                                    <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    @if(auth()->user()->canShowAction('patients.edit'))
                                    <a href="{{ route('patients.edit', $patient->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                    @if(auth()->user()->canShowAction('patients.delete'))
                                    <form action="{{ route('patients.destroy', $patient->id) }}" method="POST" class="d-inline delete-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Bulk Import Modal -->
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-labelledby="bulkImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="bulkImportModalLabel">
                    <i class="fa-solid fa-file-import me-2"></i> Bulk Import Patients
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('patients.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    @if($errors->any() && session('error') === 'Bulk import failed due to validation errors.')
                        <div class="alert alert-danger mb-3">
                            <h6 class="fw-bold mb-2 small"><i class="fa-solid fa-triangle-exclamation me-1"></i> Import Errors:</h6>
                            <ul class="mb-0 small" style="max-height: 150px; overflow-y: auto;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-bold">Upload CSV Template File <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" class="form-control" required accept=".csv,.txt">
                        <div class="form-text small">Only standard CSV (.csv) files are supported. Maximum file size: 2MB.</div>
                    </div>

                    <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                        <i class="fa-solid fa-download fs-5 text-muted"></i>
                        <div class="w-100">
                            <span class="small d-block text-muted">Download template structure:</span>
                            <a href="{{ route('patients.import_template') }}" class="fw-bold text-danger small"><i class="fa-solid fa-file-csv me-1"></i>Download Template File</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-check me-1"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    @if($errors->any() && session('error') === 'Bulk import failed due to validation errors.')
        $('#bulkImportModal').modal('show');
    @endif
});
</script>
@endpush
@endsection
