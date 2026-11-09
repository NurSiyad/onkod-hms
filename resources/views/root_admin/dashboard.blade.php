@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-crown text-warning me-2"></i> Root Administrator Dashboard
            </h2>
            <small class="text-muted">System-wide overview and controls</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('root_admin.sessions') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-users-line me-1"></i> Active Sessions
            </a>
            <a href="{{ route('root_admin.audit_logs') }}" class="btn btn-sm btn-outline-dark">
                <i class="fa-solid fa-scroll me-1"></i> Audit Logs
            </a>
            <a href="{{ route('root_admin.settings') }}" class="btn btn-sm btn-danger-custom">
                <i class="fa-solid fa-gears me-1"></i> System Settings
            </a>
        </div>
    </div>

    {{-- System Alerts --}}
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

    {{-- Lockdown Banner --}}
    @php
        $isLocked = \App\Models\Setting::get('system_lockdown', '0') == '1';
    @endphp
    @if($isLocked)
    <div class="alert alert-warning border-warning d-flex align-items-center mb-4 shadow-sm" role="alert">
        <i class="fa-solid fa-lock fa-lg me-3 text-warning"></i>
        <div>
            <strong>System Lockdown is ACTIVE.</strong> All non-root users are currently blocked from accessing the HMS.
            <a href="{{ route('root_admin.settings') }}" class="ms-2 alert-link fw-bold">Manage Lockdown →</a>
        </div>
    </div>
    @endif

    {{-- Stat Cards Row --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-users fa-2x text-primary mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['total_users'] }}</h4>
                    <small class="text-muted">Total Users</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-circle fa-2x text-success mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['online_users'] }}</h4>
                    <small class="text-muted">Online (15m)</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #6c757d !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-circle-minus fa-2x text-secondary mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['offline_users'] }}</h4>
                    <small class="text-muted">Offline Users</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #dc3545 !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-hospital-user fa-2x text-danger mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['admissions'] }}</h4>
                    <small class="text-muted">IPD Admitted</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0dcaf0 !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-flask fa-2x text-info mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['lab_reports'] }}</h4>
                    <small class="text-muted">Lab Reports</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ffc107 !important;">
                <div class="card-body text-center py-3">
                    <i class="fa-solid fa-shield-halved fa-2x text-warning mb-2"></i>
                    <h4 class="fw-bold mb-0">{{ $stats['security_alerts'] }}</h4>
                    <small class="text-muted">Security Events</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Revenue & Finance Row --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold">
                    <i class="fa-solid fa-wallet text-success me-2"></i> Financial Overview
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Total Revenue (Bills + Pharmacy)</span>
                        <strong class="text-success">{{ number_format($stats['revenue'], 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Total Expenses</span>
                        <strong class="text-danger">{{ number_format($stats['expenses'], 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Net Profit / Loss</span>
                        @php $net = $stats['revenue'] - $stats['expenses']; @endphp
                        <strong class="{{ $net >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $net >= 0 ? '+' : '' }}{{ number_format($net, 2) }}
                        </strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="text-muted">Pharmacy Transactions</span>
                        <strong>{{ $stats['pharmacy_sales'] }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-server text-primary me-2"></i> System Status</span>
                    <span class="badge bg-success">Operational</span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Active DB Sessions</span>
                        <strong>{{ $activeSessions }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Total Audit Events</span>
                        <strong>{{ $stats['audit_events'] }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Total Patients</span>
                        <strong>{{ $stats['total_patients'] }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <span class="text-muted">System Lockdown</span>
                        <span class="badge {{ $isLocked ? 'bg-danger' : 'bg-success' }}">
                            {{ $isLocked ? 'LOCKED' : 'Open' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions Row --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold">
                    <i class="fa-solid fa-bolt text-warning me-2"></i> Quick Actions
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-sm-6 col-md-3">
                            <a href="{{ route('root_admin.roles.index') }}" class="btn btn-outline-primary w-100">
                                <i class="fa-solid fa-shield-halved me-2"></i> Manage Roles
                            </a>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <a href="{{ route('root_admin.sessions') }}" class="btn btn-outline-info w-100">
                                <i class="fa-solid fa-users-line me-2"></i> View Sessions
                            </a>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <a href="{{ route('root_admin.audit_logs') }}" class="btn btn-outline-dark w-100">
                                <i class="fa-solid fa-scroll me-2"></i> Audit Logs
                            </a>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <a href="{{ route('root_admin.backups') }}" class="btn btn-outline-success w-100">
                                <i class="fa-solid fa-database me-2"></i> Backups
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Audit Log --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Recent System Activity</span>
            <a href="{{ route('root_admin.audit_logs') }}" class="btn btn-sm btn-outline-secondary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Time</th>
                            <th>User</th>
                            <th>Event</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentLogs as $log)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $log->created_at->diffForHumans() }}</td>
                            <td>
                                @if($log->user)
                                    <span class="fw-semibold">{{ $log->user->name }}</span>
                                    <br><small class="text-muted">{{ $log->user->role }}</small>
                                @else
                                    <span class="text-muted">System</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $eventColors = [
                                        'login' => 'success',
                                        'logout' => 'secondary',
                                        'login_failed' => 'danger',
                                        'system_lockdown' => 'warning',
                                        'role_create' => 'primary',
                                        'role_update' => 'info',
                                        'role_delete' => 'danger',
                                        'settings_update' => 'warning',
                                        'backup_create' => 'success',
                                        'permission_override' => 'primary',
                                        'security_force_logout' => 'danger',
                                        'security_disable_user' => 'danger',
                                    ];
                                    $color = $eventColors[$log->event_type] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $color }} bg-opacity-10 text-{{ $color }} border border-{{ $color }}-subtle">
                                    {{ str_replace('_', ' ', $log->event_type) }}
                                </span>
                            </td>
                            <td><small>{{ $log->module }}</small></td>
                            <td><small class="text-muted">{{ Str::limit($log->description, 60) }}</small></td>
                            <td><code class="small">{{ $log->ip_address }}</code></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i> No audit events recorded yet.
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
