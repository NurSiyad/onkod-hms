@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-users-line text-danger me-2"></i> Active Sessions & Security
            </h2>
            <small class="text-muted">Manage active user sessions and account security controls</small>
        </div>
        <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- User Account Controls --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom fw-semibold">
            <i class="fa-solid fa-users-gear text-danger me-2"></i> User Account Security Controls
        </div>
        <div class="card-body p-0">
            @php
                $allUsers = \App\Models\User::where('role', '!=', 'root_admin')->orderBy('name')->get();
            @endphp
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage'))
                            <th class="text-end pe-3">Security Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allUsers as $usr)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $usr->name }}</div>
                                <small class="text-muted">{{ $usr->email }}</small>
                            </td>
                            <td>
                                <span class="badge bg-dark bg-opacity-10 text-dark border border-dark-subtle small">
                                    {{ str_replace('_', ' ', strtoupper($usr->role)) }}
                                </span>
                            </td>
                            <td>
                                @if($usr->status)
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-circle-minus me-1"></i>Disabled</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                {{ $usr->last_login_at ? \Carbon\Carbon::parse($usr->last_login_at)->diffForHumans() : 'Never' }}
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage'))
                            <td class="text-end pe-3">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    {{-- Force Logout --}}
                                    <form action="{{ route('root_admin.sessions.force_logout', $usr) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Force Logout All Sessions" type="submit">
                                            <i class="fa-solid fa-right-from-bracket"></i>
                                        </button>
                                    </form>

                                    {{-- Enable/Disable --}}
                                    @if($usr->status)
                                        <form action="{{ route('root_admin.sessions.disable_user', $usr) }}" method="POST" class="d-inline delete-form">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" title="Disable Account" type="submit">
                                                <i class="fa-solid fa-user-slash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('root_admin.sessions.enable_user', $usr) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success" title="Enable Account" type="submit">
                                                <i class="fa-solid fa-user-check"></i>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Reset Password --}}
                                    <button class="btn btn-sm btn-outline-danger" title="Reset Password"
                                            data-bs-toggle="modal" data-bs-target="#resetPwModal{{ $usr->id }}">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>

                        {{-- Reset Password Modal --}}
                        <div class="modal fade" id="resetPwModal{{ $usr->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title fw-semibold">
                                            <i class="fa-solid fa-key me-2"></i> Reset Password — {{ $usr->name }}
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="{{ route('root_admin.sessions.reset_password', $usr) }}" method="POST">
                                        @csrf
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">New Password</label>
                                                <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimum 8 characters">
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Confirm New Password</label>
                                                <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger-custom">
                                                <i class="fa-solid fa-key me-1"></i> Reset Password
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        @empty
                        <tr>
                            <td colspan="{{ (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage')) ? 5 : 4 }}" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i> No users found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Active Database Sessions --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-network-wired text-primary me-2"></i> Active Database Sessions</span>
            <span class="badge bg-primary">{{ count($sessions) }} sessions</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Session ID</th>
                            <th>User</th>
                            <th>IP Address</th>
                            <th>Last Activity</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage'))
                            <th class="text-end pe-3">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $session)
                        @php
                            $isRootSession = $session->user_role === 'root_admin';
                        @endphp
                        <tr class="{{ $isRootSession ? 'table-warning' : '' }}">
                            <td class="ps-3">
                                <code class="small">{{ Str::limit($session->id, 20) }}</code>
                                @if($isRootSession)
                                    <span class="badge bg-warning text-dark ms-1"><i class="fa-solid fa-crown"></i></span>
                                @endif
                            </td>
                            <td>
                                @if($session->user_name)
                                    <div class="fw-semibold small">{{ $session->user_name }}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">{{ $session->user_email }}</div>
                                @else
                                    <span class="text-muted small">Guest / Unauthenticated</span>
                                @endif
                            </td>
                            <td><code class="small">{{ $session->ip_address }}</code></td>
                            <td class="small text-muted">
                                {{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage'))
                            <td class="text-end pe-3">
                                @if(!$isRootSession)
                                    <form action="{{ route('root_admin.sessions.destroy', $session->id) }}" method="POST" class="d-inline delete-form">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Terminate Session">
                                            <i class="fa-solid fa-xmark"></i> Terminate
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">Protected</span>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.sessions.manage')) ? 5 : 4 }}" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i> No active sessions found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
