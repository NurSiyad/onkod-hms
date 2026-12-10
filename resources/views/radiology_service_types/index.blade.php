@extends('layouts.app')

@section('title', 'Manage Radiology Service Types')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-gears text-danger me-2"></i> Manage Radiology Service Types</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('radiology.index') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Radiology
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.radiology.create') || auth()->user()->canShowAction('radiology.service_types'))
            <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#createServiceTypeModal">
                <i class="fa-solid fa-plus me-1"></i> Add Service Type
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Please correct the errors below:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Table Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list me-2"></i> Radiology Service Types</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Service Type Name</th>
                            <th>System Code (Slug)</th>
                            <th>Price ($)</th>
                            <th>Status</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.radiology.edit', 'ra.radiology.delete', 'radiology.service_types'))
                            <th class="text-end">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($serviceTypes as $type)
                        <tr id="row-{{ $type->id }}">
                            <td>{{ $type->id }}</td>
                            <td class="fw-bold text-dark service-name-{{ $type->id }}">{{ $type->name }}</td>
                            <td><code>{{ $type->code }}</code></td>
                            <td class="fw-semibold service-price-{{ $type->id }}">${{ number_format((float) ($type->price ?? 0), 2) }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.radiology.edit') || auth()->user()->canShowAction('radiology.service_types'))
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input status-toggle-switch" type="checkbox" role="switch"
                                               id="toggle-{{ $type->id }}"
                                               data-id="{{ $type->id }}"
                                               {{ $type->status ? 'checked' : '' }}>
                                    </div>
                                    @endif
                                    <span class="badge {{ $type->status ? 'bg-success' : 'bg-secondary' }} status-badge-{{ $type->id }}">
                                        {{ $type->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.radiology.edit', 'ra.radiology.delete', 'radiology.service_types'))
                            <td class="text-end">
                                <div class="btn-group">
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.radiology.edit') || auth()->user()->canShowAction('radiology.service_types'))
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-success edit-service-type-btn"
                                            data-id="{{ $type->id }}"
                                            data-name="{{ $type->name }}"
                                            data-price="{{ number_format((float) ($type->price ?? 0), 2, '.', '') }}"
                                            data-status="{{ $type->status ? '1' : '0' }}"
                                            data-update-url="{{ route('radiology_service_types.update', $type) }}"
                                            title="Edit Service Type">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.radiology.delete') || auth()->user()->canShowAction('radiology.service_types'))
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-danger delete-service-type-btn"
                                            data-id="{{ $type->id }}"
                                            data-name="{{ $type->name }}"
                                            data-delete-url="{{ route('radiology_service_types.destroy', $type) }}"
                                            title="Delete Service Type">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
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

<!-- Create Service Type Modal -->
<div class="modal fade" id="createServiceTypeModal" tabindex="-1" aria-labelledby="createServiceTypeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="createServiceTypeModalLabel">
                    <i class="fa-solid fa-plus me-2"></i> Add Radiology Service Type
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('radiology_service_types.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="create_name" class="form-label fw-semibold">Service Type Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="create_name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Mammography" required>
                        <small class="text-muted">A unique slug/code will be automatically generated from the name.</small>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="create_price" class="form-label fw-semibold">Price ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" id="create_price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', '0.00') }}" placeholder="0.00" required>
                        <small class="text-muted">Configured default price for unbilled requests with no custom cost.</small>
                        @error('price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Service Type Modal -->
<div class="modal fade" id="editServiceTypeModal" tabindex="-1" aria-labelledby="editServiceTypeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="editServiceTypeModalLabel">
                    <i class="fa-solid fa-pen me-2"></i> Edit Radiology Service Type
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label for="edit_name" class="form-label fw-semibold">Service Type Name <span class="text-danger">*</span></label>
                    <input type="text" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="edit_price" class="form-label fw-semibold">Price ($) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" id="edit_price" class="form-control" required>
                    <small class="text-muted">Updating price does not alter existing requests, bills, payments, or accounting history.</small>
                </div>
                <div class="mb-3">
                    <label for="edit_status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                    <select id="edit_status" class="form-select" required>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-custom" id="saveEditBtn">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="editSpinner"></span>
                    <i class="fa-solid fa-floppy-disk me-1" id="editIcon"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Set up AJAX CSRF header globally — the most reliable approach
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

$(document).ready(function() {
    @if($errors->any())
        bootstrap.Modal.getOrCreateInstance(document.getElementById('createServiceTypeModal')).show();
    @endif

    if (!$.fn.DataTable.isDataTable('.datatable')) {
        $('.datatable').DataTable({
            responsive: true,
            language: {
                searchPlaceholder: "Search service types...",
                search: ""
            }
        });
        $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
    }

    // ── Edit Button Click ──────────────────────────────────────────────────────
    let editUpdateUrl = '';
    let editTypeId = null;

    $(document).on('click', '.edit-service-type-btn', function() {
        const btn = $(this);
        editTypeId = btn.attr('data-id');
        editUpdateUrl = btn.attr('data-update-url');

        $('#edit_name').val(btn.attr('data-name'));
        $('#edit_price').val(parseFloat(btn.attr('data-price') || 0).toFixed(2));
        $('#edit_status').val(btn.attr('data-status'));

        bootstrap.Modal.getOrCreateInstance(document.getElementById('editServiceTypeModal')).show();
    });

    // ── Save Edit (AJAX PUT) ───────────────────────────────────────────────────
    $('#saveEditBtn').on('click', function() {
        const name = $('#edit_name').val().trim();
        const priceRaw = $('#edit_price').val();
        const priceNum = parseFloat(priceRaw);
        const status = $('#edit_status').val();

        if (!name) {
            Swal.fire({ icon: 'warning', title: 'Name required', text: 'Please enter a service type name.', confirmButtonColor: '#d32f2f' });
            return;
        }
        if (priceRaw === '' || isNaN(priceNum) || priceNum < 0) {
            Swal.fire({ icon: 'warning', title: 'Invalid price', text: 'Please enter a valid non-negative price.', confirmButtonColor: '#d32f2f' });
            return;
        }

        const btn = $(this);
        const spinner = $('#editSpinner');
        const icon = $('#editIcon');

        btn.prop('disabled', true);
        spinner.removeClass('d-none');
        icon.addClass('d-none');

        $.ajax({
            url: editUpdateUrl,
            type: 'POST',   // Laravel spoofed PUT via _method
            data: {
                _method: 'PUT',
                name: name,
                price: priceNum.toFixed(2),
                status: status
            },
            success: function(response) {
                btn.prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('editServiceTypeModal')).hide();

                    const formattedPrice = (response.price !== undefined ? parseFloat(response.price) : priceNum).toFixed(2);

                    // Update name & price in table row without reload
                    $(`.service-name-${editTypeId}`).text(name);
                    $(`.service-price-${editTypeId}`).text('$' + formattedPrice);

                    // Update badge
                    const badge = $(`.status-badge-${editTypeId}`);
                    const toggle = $(`#toggle-${editTypeId}`);
                    if (parseInt(status) === 1) {
                        badge.removeClass('bg-secondary').addClass('bg-success').text('Active');
                        toggle.prop('checked', true);
                    } else {
                        badge.removeClass('bg-success').addClass('bg-secondary').text('Inactive');
                        toggle.prop('checked', false);
                    }

                    // Also update data attributes on edit button
                    $(`.edit-service-type-btn[data-id="${editTypeId}"]`)
                        .attr('data-name', name)
                        .attr('data-price', formattedPrice)
                        .attr('data-status', status)
                        .data('name', name)
                        .data('price', formattedPrice)
                        .data('status', status);

                    Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true })
                        .fire({ icon: 'success', title: response.message || 'Service type updated successfully.' });
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                let errorMsg = 'Failed to update. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Error', text: errorMsg, confirmButtonColor: '#d32f2f' });
            }
        });
    });

    // ── Status Toggle Switch (AJAX POST) ──────────────────────────────────────
    $(document).on('change', '.status-toggle-switch', function() {
        const checkbox = $(this);
        const id = checkbox.data('id');
        const badge = $(`.status-badge-${id}`);
        const toggleUrl = `{{ url('root-admin/radiology-service-types') }}/${id}/toggle`;

        $.ajax({
            url: toggleUrl,
            type: 'POST',
            success: function(response) {
                if (response.success) {
                    if (response.status) {
                        badge.removeClass('bg-secondary').addClass('bg-success').text('Active');
                        // Update edit button data-status
                        $(`.edit-service-type-btn[data-id="${id}"]`).data('status', '1');
                    } else {
                        badge.removeClass('bg-success').addClass('bg-secondary').text('Inactive');
                        $(`.edit-service-type-btn[data-id="${id}"]`).data('status', '0');
                    }

                    Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2000, timerProgressBar: true })
                        .fire({ icon: 'success', title: response.message });
                }
            },
            error: function(xhr) {
                // Revert checkbox state on error
                checkbox.prop('checked', !checkbox.prop('checked'));
                let msg = 'Failed to update status. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire({ icon: 'error', title: 'Error', text: msg, confirmButtonColor: '#d32f2f' });
            }
        });
    });

    // ── Delete Button ─────────────────────────────────────────────────────────
    $(document).on('click', '.delete-service-type-btn', function() {
        const btn = $(this);
        const id = btn.data('id');
        const name = btn.data('name');
        const deleteUrl = btn.data('delete-url');

        Swal.fire({
            title: 'Delete Service Type?',
            html: `Are you sure you want to delete <strong>${name}</strong>?<br><small class="text-muted">This cannot be undone.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: { _method: 'DELETE' },
                    success: function(response) {
                        if (response.success) {
                            $(`#row-${id}`).fadeOut(400, function() { $(this).remove(); });
                            Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true })
                                .fire({ icon: 'success', title: response.message });
                        }
                    },
                    error: function(xhr) {
                        let msg = 'Failed to delete. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        Swal.fire({ icon: 'error', title: 'Cannot Delete', html: msg, confirmButtonColor: '#d32f2f' });
                    }
                });
            }
        });
    });
});
</script>
@endpush
