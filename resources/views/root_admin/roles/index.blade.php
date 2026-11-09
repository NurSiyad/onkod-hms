@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-shield-halved text-danger me-2"></i> Role Management
            </h2>
            <small class="text-muted">Create, edit, and manage system roles and their permissions</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.role_management.create') || auth()->user()->canShowAction('system_roles.manage'))
            <a href="{{ route('root_admin.roles.create') }}" class="btn btn-sm btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Create New Role
            </a>
            @endif
        </div>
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

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Role Name</th>
                            <th>Slug</th>
                            <th>Description</th>
                            <th>Users</th>
                            <th>Status</th>
                            <th>Type</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.role_management.edit', 'ra.role_management.delete', 'system_roles.manage'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles as $i => $role)
                        <tr>
                            <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                            <td>
                                <span class="fw-semibold">{{ $role->name }}</span>
                                @if($role->slug === 'root_admin')
                                    <i class="fa-solid fa-crown text-warning ms-1" title="Root Admin (protected)"></i>
                                @elseif($role->slug === 'system_admin')
                                    <i class="fa-solid fa-crown ms-1" style="color: #c0c0c0;" title="System Administrator"></i>
                                @endif
                            </td>
                            <td><code class="small">{{ $role->slug }}</code></td>
                            <td><small class="text-muted">{{ Str::limit($role->description, 50) ?? '—' }}</small></td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">{{ $role->users_count }} users</span>
                            </td>
                            <td>
                                @if($role->is_active)
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-circle-minus me-1"></i>Disabled</span>
                                @endif
                            </td>
                            <td>
                                @if($role->is_system)
                                    <span class="badge bg-dark bg-opacity-10 text-dark border border-dark-subtle">
                                        <i class="fa-solid fa-lock me-1"></i>System
                                    </span>
                                @else
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle">Custom</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.role_management.edit', 'ra.role_management.delete', 'system_roles.manage'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canManageRole($role))
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.role_management.edit') || auth()->user()->canShowAction('system_roles.manage'))
                                    <a href="{{ route('root_admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit Role">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @endif
                                    @if(!$role->is_system && (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.role_management.delete') || auth()->user()->canShowAction('system_roles.manage')))
                                        @if(($role->users_count ?? 0) > 0)
                                            <button class="btn btn-sm btn-outline-secondary" disabled title="Cannot delete: {{ $role->users_count }} user(s) currently assigned. Reassign users first.">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('root_admin.roles.destroy', $role) }}" method="POST" class="d-inline delete-form">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Delete Role">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                @else
                                    <span class="text-muted small">Protected</span>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ (auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('ra.role_management.edit', 'ra.role_management.delete', 'system_roles.manage')) ? 8 : 7 }}" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i> No roles found.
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
