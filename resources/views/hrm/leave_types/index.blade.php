@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-tags text-danger me-2"></i> Leave Types</h2>
        <button class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#createLeaveTypeModal">
            <i class="fa-solid fa-plus me-1"></i> Add Leave Type
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-circle-check fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Active Types</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $leaveTypes->where('is_active', true)->count() }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-circle-pause fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Inactive Types</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $leaveTypes->where('is_active', false)->count() }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-layer-group fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Types</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $leaveTypes->count() }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Name</th>
                            <th>Days / Year</th>
                            <th>Paid Leave</th>
                            <th>Carry Forward</th>
                            <th>Usage</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAction('leave_types.manage'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaveTypes as $lt)
                        <tr class="{{ $lt->is_active ? '' : 'opacity-75' }}">
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $lt->name }}</div>
                                @if($lt->description)
                                    <div class="text-muted small">{{ Str::limit($lt->description, 60) }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $lt->days_per_year }} days</span></td>
                            <td>
                                @if($lt->paid)
                                    <span class="badge bg-success-subtle text-success"><i class="fa-solid fa-circle-check me-1"></i>Paid</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary"><i class="fa-solid fa-circle-minus me-1"></i>Unpaid</span>
                                @endif
                            </td>
                            <td>
                                @if($lt->carry_forward)
                                    <span class="badge bg-info-subtle text-info"><i class="fa-solid fa-rotate-right me-1"></i>Yes</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">No</span>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $lt->leave_requests_count }} requests</span></td>
                            <td>
                                @if($lt->is_active)
                                    <span class="badge bg-success"><i class="fa-solid fa-circle me-1" style="font-size:8px;vertical-align:middle"></i>Active</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-circle me-1" style="font-size:8px;vertical-align:middle"></i>Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAction('leave_types.manage'))
                            <td class="text-end pe-4">
                                {{-- Edit --}}
                                <button class="btn btn-sm btn-light border text-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editLeaveTypeModal-{{ $lt->id }}"
                                    title="Edit">
                                    <i class="fa-solid fa-pencil"></i>
                                </button>

                                {{-- Toggle Active/Inactive --}}
                                <form action="{{ route('leave_types.toggle', $lt) }}" method="POST" class="d-inline toggle-form">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="btn btn-sm btn-light border {{ $lt->is_active ? 'text-warning' : 'text-success' }}"
                                        title="{{ $lt->is_active ? 'Deactivate' : 'Activate' }}"
                                        data-action="{{ $lt->is_active ? 'deactivate' : 'activate' }}"
                                        data-name="{{ $lt->name }}">
                                        <i class="fa-solid {{ $lt->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>

                                {{-- Delete --}}
                                @if($lt->leave_requests_count === 0)
                                <form action="{{ route('leave_types.destroy', $lt) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="btn btn-sm btn-light border text-danger"
                                        title="Delete"
                                        data-name="{{ $lt->name }}">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @else
                                <button class="btn btn-sm btn-light border text-muted" disabled title="Cannot delete — in use">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAction('leave_types.manage') ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-tags fs-1 text-light mb-3 d-block"></i>
                                No leave types found. Click "Add Leave Type" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Create Modal --}}
<div class="modal fade" id="createLeaveTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('leave_types.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus text-danger me-2"></i>Add Leave Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="100" placeholder="e.g. Annual Leave">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Days Per Year <span class="text-danger">*</span></label>
                        <input type="number" name="days_per_year" class="form-control" required min="0" max="365" value="14">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" maxlength="500" placeholder="Optional description..."></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="paid" id="create_paid" value="1" checked>
                                <label class="form-check-label fw-semibold" for="create_paid">Paid Leave</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="carry_forward" id="create_carry_forward" value="1">
                                <label class="form-check-label fw-semibold" for="create_carry_forward">Carry Forward</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom">Create Leave Type</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modals --}}
@foreach($leaveTypes as $lt)
<div class="modal fade" id="editLeaveTypeModal-{{ $lt->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('leave_types.update', $lt) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pencil text-primary me-2"></i>Edit Leave Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="100" value="{{ $lt->name }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Days Per Year <span class="text-danger">*</span></label>
                        <input type="number" name="days_per_year" class="form-control" required min="0" max="365" value="{{ $lt->days_per_year }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" maxlength="500">{{ $lt->description }}</textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="paid" id="edit_paid_{{ $lt->id }}" value="1" {{ $lt->paid ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="edit_paid_{{ $lt->id }}">Paid Leave</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="carry_forward" id="edit_cf_{{ $lt->id }}" value="1" {{ $lt->carry_forward ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="edit_cf_{{ $lt->id }}">Carry Forward</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // SweetAlert for toggle
    document.querySelectorAll('.toggle-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const action = btn.dataset.action;
            const name = btn.dataset.name;
            Swal.fire({
                title: (action === 'deactivate' ? 'Deactivate' : 'Activate') + ' Leave Type?',
                text: 'Are you sure you want to ' + action + ' "' + name + '"?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: action === 'deactivate' ? '#f59e0b' : '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, ' + action
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // SweetAlert for delete
    document.querySelectorAll('.delete-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const name = btn.dataset.name;
            Swal.fire({
                title: 'Delete Leave Type?',
                text: 'This will permanently delete "' + name + '". This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
});
</script>
@endpush
@endsection
