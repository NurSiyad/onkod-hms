@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-box text-danger me-2"></i> Medicine Units</h2>
        <a href="{{ route('medicines.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Inventory
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Add Unit Form -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-plus text-danger me-1"></i> Add Unit</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('units.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Unit Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Box, Vial, Ampoule" required value="{{ old('name') }}">
                            <small class="text-muted">Unique identifier for medicine packaging.</small>
                        </div>
                        <button type="submit" class="btn btn-danger-custom w-100 shadow-sm mt-2">
                            <i class="fa-solid fa-save me-1"></i> Save Unit
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Units Table List -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list text-danger me-1"></i> Medicine Packaging Units</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">#</th>
                                    <th>Unit Name</th>
                                    <th>Medicines Count</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAction('medicines.units'))
                                    <th class="text-end pe-4">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($units as $unit)
                                <tr>
                                    <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                    <td class="fw-semibold text-dark">{{ $unit->name }}</td>
                                    <td>
                                        <span class="badge bg-primary rounded-pill">
                                            {{ $unit->medicines()->count() }}
                                        </span>
                                    </td>
                                    <td>
                                        <form action="{{ route('units.toggle', $unit) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            @if($unit->status)
                                                <button type="submit" class="btn btn-sm btn-success bg-opacity-10 text-success border border-success px-2 py-1 rounded" title="Click to deactivate">
                                                    <i class="fa-solid fa-circle-check me-1"></i> Active
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-danger bg-opacity-10 text-danger border border-danger px-2 py-1 rounded" title="Click to activate">
                                                    <i class="fa-solid fa-circle-minus me-1"></i> Inactive
                                                </button>
                                            @endif
                                        </form>
                                    </td>
                                    @if(auth()->user()->canShowAction('medicines.units'))
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-sm btn-light border text-success edit-unit-btn" 
                                            data-id="{{ $unit->id }}" 
                                            data-name="{{ $unit->name }}"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editUnitModal" 
                                            title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route('units.destroy', $unit) }}" method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete" {{ $unit->medicines()->count() > 0 ? 'disabled' : '' }}>
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->canShowAction('medicines.units') ? 5 : 4 }}" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-box-open fs-1 text-light mb-3 d-block"></i>
                                        No units found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Unit Modal -->
<div class="modal fade" id="editUnitModal" tabindex="-1" aria-labelledby="editUnitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="editUnitModalLabel">
                    <i class="fa-solid fa-pen me-2"></i> Edit Unit
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUnitForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_unit_name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary shadow-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger-custom shadow-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.edit-unit-btn').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        $('#edit_unit_name').val(name);
        $('#editUnitForm').attr('action', `/units/${id}`);
    });
});
</script>
@endpush
