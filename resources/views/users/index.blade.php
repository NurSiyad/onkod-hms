@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-users-gear text-danger me-2"></i> User Management</h2>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.user_management.create') || auth()->user()->canShowAction('users.create'))
        <a href="{{ route('users.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register New User
        </a>
        @endif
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

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Online Status</th>
                            <th>Last Login</th>
                            <th>Last Logout</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.user_management.edit', 'ra.user_management.delete', 'users.edit', 'users.delete', 'users.permissions'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $usr)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <img src="{{ $usr->avatar_url }}" alt="Avatar" class="rounded-circle me-3 border border-2 border-light shadow-sm flex-shrink-0" style="width: 40px; height: 40px; min-width: 40px; min-height: 40px; aspect-ratio: 1 / 1; object-fit: cover;">
                                    <div>
                                        <h6 class="mb-0 fw-semibold">{{ $usr->name }}</h6>
                                        <small class="text-muted">Account Registered: {{ $usr->created_at->format('M d, Y') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $usr->email }}</td>
                            <td>{{ $usr->phone ?? 'N/A' }}</td>
                            <td>
                                @if($usr->role == 'root_admin')
                                    <span class="badge bg-dark border border-warning text-warning"><i class="fa-solid fa-crown me-1"></i> ROOT ADMIN</span>
                                @elseif($usr->role == 'system_admin')
                                    <span class="badge bg-dark border border-info text-info"><i class="fa-solid fa-user-shield me-1"></i> SYSTEM ADMIN</span>
                                @elseif($usr->role == 'super_admin' || $usr->role == 'admin')
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">{{ strtoupper(str_replace('_', ' ', $usr->role)) }}</span>
                                @elseif($usr->role == 'doctor')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">{{ strtoupper($usr->role) }}</span>
                                @else
                                    <span class="badge bg-dark bg-opacity-10 text-dark border border-dark-subtle">{{ strtoupper(str_replace('_', ' ', $usr->role)) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($usr->status)
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Active</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-circle-minus me-1"></i> Deactivated</span>
                                @endif
                            </td>
                            <td id="presence-{{ $usr->id }}">
                                @php $status = $usr->presenceStatus(); @endphp
                                @if($status === 'online')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Online</span>
                                @elseif($status === 'idle')
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Idle</span>
                                @elseif($status === 'session_expired')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem;"></i> Session Expired</span>
                                @else
                                    <span class="badge bg-secondary">Offline</span>
                                @endif
                            </td>
                             <td id="login-{{ $usr->id }}">
                                @if($usr->last_login_at)
                                    <span class="small">{{ $usr->last_login_at->diffForHumans() }}</span>
                                @else
                                    <span class="text-muted small">Never</span>
                                @endif
                            </td>
                            <td id="logout-{{ $usr->id }}">
                                @if($usr->last_logout_at)
                                    <span class="small">{{ $usr->last_logout_at->diffForHumans() }}</span>
                                @else
                                    <span class="text-muted small">No logout record</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.user_management.edit', 'ra.user_management.delete', 'users.edit', 'users.delete', 'users.permissions'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->isRootAdmin() && !$usr->isRootAdmin())
                                    <a href="{{ route('root_admin.users.permissions', $usr->id) }}" class="btn btn-sm btn-light border text-primary me-1" title="User Override Permissions"><i class="fa-solid fa-shield-halved"></i></a>
                                @endif
                                @if(auth()->user()->canEditUser($usr) && (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.user_management.edit') || auth()->user()->canShowAction('users.edit')))
                                <a href="{{ route('users.edit', $usr->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                @endif
                                @if(auth()->user()->canDeleteUser($usr) && (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.user_management.delete') || auth()->user()->canShowAction('users.delete')))
                                    <form action="{{ route('users.destroy', $usr->id) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-1 text-light mb-3 d-block"></i>
                                No users found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    function updatePresence() {
        $.ajax({
            url: "{{ route('users.presence') }}",
            type: "GET",
            dataType: "json",
            success: function(users) {
                users.forEach(function(user) {
                    // Update Online Status badge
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

                    // Update Last Logout (relative time)
                    if (user.last_logout && user.last_logout !== 'No logout record') {
                        $('#logout-' + user.id).html('<span class="small">' + user.last_logout + '</span>');
                    }
                });
            },
            error: function(err) {
                console.error("Presence status update failed:", err);
            }
        });
    }

    // Expose globally so activity pings can trigger an immediate UI presence refresh
    window.updatePresence = updatePresence;

    // Run immediately on page load, then every 15 seconds
    updatePresence();
    setInterval(updatePresence, 15000);
});
</script>
@endpush
@endsection


