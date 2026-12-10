@extends('layouts.app')

@section('title', 'Staff Management')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-nurse text-danger me-2"></i> Staff Management</h2>
        @if(auth()->user()->canShowAction('staff.create'))
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                <i class="fa-solid fa-file-import me-1"></i> Bulk Import
            </button>
            <a href="{{ route('staff.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Staff Member
            </a>
        </div>
        @endif
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($staffMembers->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-user-slash fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Staff Members Found</h5>
                    <p class="small mb-0">Click "Add Staff Member" to get started.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatable" data-order="[]">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Name</th>
                                <th>Designation</th>
                                <th>Department</th>
                                <th>System Role</th>
                                <th>Contact</th>
                                <th>System Access</th>
                                <th>Status</th>
                                <th>Online Status</th>
                                <th>Last Login</th>
                                @if(auth()->user()->canShowAnyAction('staff.view', 'staff.edit', 'staff.delete'))
                                <th class="text-end pe-4">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($staffMembers as $member)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-danger text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold" style="width:40px;height:40px;font-size:.75rem;">
                                            {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-semibold">{{ $member->first_name }} {{ $member->last_name }}</h6>
                                            <small class="text-muted">EMP-{{ str_pad($member->id, 4, '0', STR_PAD_LEFT) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle text-capitalize">
                                        {{ str_replace('_', ' ', $member->designation) }}
                                    </span>
                                </td>
                                <td>{{ $member->department->name ?? 'N/A' }}</td>
                                <td>
                                    @if($member->user && $member->user->role)
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle text-capitalize">
                                            {{ ucwords(str_replace('_', ' ', $member->user->role)) }}
                                        </span>
                                    @else
                                        <span class="text-muted small">No Account</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="d-block fw-semibold text-dark">{{ $member->phone ?? 'N/A' }}</span>
                                    <small class="text-muted text-break">{{ $member->user?->email ?? $member->email ?? '—' }}</small>
                                </td>
                                <td>
                                    @if($member->has_system_access)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Yes</span>
                                    @else
                                        <span class="badge bg-secondary">No</span>
                                    @endif
                                </td>
                                <td>
                                    @if($member->status)
                                        <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Active</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="fa-solid fa-circle-minus me-1"></i> Inactive</span>
                                    @endif
                                </td>
                                <td id="presence-{{ $member->user ? $member->user->id : 0 }}">
                                    @if($member->user)
                                        @php $status = $member->user->presenceStatus(); @endphp
                                        @if($status === 'online')
                                            <span class="badge bg-success"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Online</span>
                                        @elseif($status === 'idle')
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Idle</span>
                                        @elseif($status === 'session_expired')
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Session Expired</span>
                                        @else
                                            <span class="badge bg-secondary">Offline</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">No Account</span>
                                    @endif
                                </td>
                                <td id="login-{{ $member->user ? $member->user->id : 0 }}">
                                    @if($member->user && $member->user->last_login_at)
                                        <span class="small">{{ $member->user->last_login_at->diffForHumans() }}</span>
                                    @else
                                        <span class="text-muted small">Never</span>
                                    @endif
                                </td>
                                @if(auth()->user()->canShowAnyAction('staff.view', 'staff.edit', 'staff.delete'))
                                <td class="text-end pe-4">
                                    @if(auth()->user()->canShowAction('staff.view'))
                                    <a href="{{ route('staff.show', $member) }}" class="btn btn-sm btn-light border text-primary" title="View Profile"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    @if(auth()->user()->canShowAction('staff.edit'))
                                    <a href="{{ route('staff.edit', $member) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                    @if(auth()->user()->canShowAction('staff.delete'))
                                    <form action="{{ route('staff.destroy', $member) }}" method="POST" class="d-inline delete-form">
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
                    <i class="fa-solid fa-file-import me-2"></i> Bulk Import Staff Directory
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('staff.import') }}" method="POST" enctype="multipart/form-data">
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
                            <a href="{{ route('staff.import_template') }}" class="fw-bold text-danger small"><i class="fa-solid fa-file-csv me-1"></i>Download Template File</a>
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
    function updatePresence() {
        $.ajax({
            url: "{{ route('users.presence') }}",
            type: "GET",
            dataType: "json",
            success: function(users) {
                users.forEach(function(user) {
                    let badgeHtml = '';
                    if (user.status === 'online') {
                        badgeHtml = '<span class="badge bg-success"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Online</span>';
                    } else if (user.status === 'idle') {
                        badgeHtml = '<span class="badge bg-warning text-dark"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Idle</span>';
                    } else if (user.status === 'session_expired') {
                        badgeHtml = '<span class="badge bg-danger"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Session Expired</span>';
                    } else {
                        badgeHtml = '<span class="badge bg-secondary">Offline</span>';
                    }
                    $('#presence-' + user.id).html(badgeHtml);

                    // Update Last Login (relative time)
                    if (user.last_login && user.last_login !== 'Never') {
                        $('#login-' + user.id).html('<span class="small">' + user.last_login + '</span>');
                    }
                });
            },
            error: function(err) {
                console.error("Presence status update failed:", err);
            }
        });
    }

    window.updatePresence = updatePresence;
    updatePresence();
    setInterval(updatePresence, 15000);
});
</script>
@endpush
@endsection
