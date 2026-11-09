@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-scroll text-danger me-2"></i> System Audit Logs
            </h2>
            <small class="text-muted">Complete record of all system activity and security events</small>
        </div>
        <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom fw-semibold">
            <i class="fa-solid fa-filter text-muted me-2"></i> Filter Logs
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('root_admin.audit_logs') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Event Type</label>
                    <select name="event_type" class="form-select form-select-sm">
                        <option value="">All Events</option>
                        @foreach($eventTypes as $et)
                            <option value="{{ $et }}" {{ request('event_type') === $et ? 'selected' : '' }}>
                                {{ str_replace('_', ' ', ucfirst($et)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Module</label>
                    <select name="module" class="form-select form-select-sm">
                        <option value="">All Modules</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search description, IP address, user name..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom w-100">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Filter
                    </button>
                    <a href="{{ route('root_admin.audit_logs') }}" class="btn btn-sm btn-outline-secondary w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Log Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="fa-solid fa-list text-muted me-2"></i> Audit Events</span>
            <span class="badge bg-secondary">{{ $logs->total() }} total records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Timestamp</th>
                            <th>User</th>
                            <th>Event Type</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold small">{{ $log->created_at->format('d M Y') }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at->format('H:i:s') }}</div>
                            </td>
                            <td>
                                @if($log->user)
                                    <div class="fw-semibold small">{{ $log->user->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-muted small">System / Anonymous</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $eventColors = [
                                        'login'                   => 'success',
                                        'logout'                  => 'secondary',
                                        'login_failed'            => 'danger',
                                        'unauthorized_attempt'    => 'danger',
                                        'system_lockdown'         => 'warning',
                                        'role_create'             => 'primary',
                                        'role_update'             => 'info',
                                        'role_delete'             => 'danger',
                                        'settings_update'         => 'warning',
                                        'backup_create'           => 'success',
                                        'backup_delete'           => 'danger',
                                        'backup_restore'          => 'warning',
                                        'permission_override'     => 'primary',
                                        'security_force_logout'   => 'danger',
                                        'security_disable_user'   => 'danger',
                                        'security_enable_user'    => 'success',
                                        'security_password_reset' => 'warning',
                                        'security_session_destroy'=> 'danger',
                                    ];
                                    $color = $eventColors[$log->event_type] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $color }} bg-opacity-10 text-{{ $color }} border border-{{ $color }}-subtle">
                                    {{ str_replace('_', ' ', $log->event_type) }}
                                </span>
                            </td>
                            <td><small class="text-muted">{{ $log->module }}</small></td>
                            <td class="small text-muted" style="max-width: 320px;">{{ $log->description }}</td>
                            <td><code class="small">{{ $log->ip_address }}</code></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                                No audit events found matching your filters.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($logs->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <small class="text-muted">Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }} records</small>
            {{ $logs->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>

</div>
@endsection
