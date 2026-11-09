@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-shield text-danger me-2"></i> User Permission Overrides
            </h2>
            <small class="text-muted">
                Configure individual permission overrides for: <strong>{{ $user->name }}</strong>
                ({{ str_replace('_', ' ', strtoupper($user->role)) }})
            </small>
        </div>
        <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Users
        </a>
    </div>

    <div class="alert alert-info d-flex align-items-start small mb-4 shadow-sm">
        <i class="fa-solid fa-circle-info fa-lg me-3 mt-1 text-info"></i>
        <div>
            <strong>How Permission Overrides Work:</strong><br>
            <strong>Inherit</strong> = use the role's default permission &nbsp;|&nbsp;
            <strong>Grant</strong> = explicitly allow, even if role denies &nbsp;|&nbsp;
            <strong>Deny</strong> = explicitly block, even if role allows
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('root_admin.users.updatePermissions', $user) }}" method="POST">
        @csrf

        @foreach($permissions as $module => $modulePerms)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-light border-bottom">
                <strong><i class="fa-solid fa-cube text-danger me-2"></i> {{ $module }}</strong>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($modulePerms as $perm)
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-2 bg-white d-flex justify-content-between align-items-center">
                            <div>
                                <span class="small fw-semibold">{{ $perm->name }}</span><br>
                                <code class="small text-muted">{{ $perm->slug }}</code>
                            </div>
                            <select name="permissions[{{ $perm->id }}]" class="form-select form-select-sm" style="width: 110px;">
                                <option value="inherit" {{ ($overrides[$perm->id] ?? 'inherit') === 'inherit' ? 'selected' : '' }}>Inherit</option>
                                <option value="grant" {{ ($overrides[$perm->id] ?? '') === 'grant' ? 'selected' : '' }}
                                    class="text-success">✅ Grant</option>
                                <option value="deny" {{ ($overrides[$perm->id] ?? '') === 'deny' ? 'selected' : '' }}
                                    class="text-danger">🚫 Deny</option>
                            </select>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach

        <div class="d-flex gap-2 mt-2">
            <button type="submit" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-floppy-disk me-2"></i> Save Permission Overrides
            </button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>

    </form>
</div>
@endsection
