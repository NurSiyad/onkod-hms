@extends('layouts.app')

@section('title', 'Designation Management')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-id-badge text-danger me-2"></i> Designation Management
            </h2>
            <small class="text-muted">Create, manage, and activate or deactivate staff designations</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('staff.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Staff
            </a>
            <a href="{{ route('designations.create') }}" class="btn btn-sm btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> New Designation
            </a>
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

    {{-- Search / Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('designations.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="fa-solid fa-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search designation name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-danger-custom"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('designations.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Designation Name</th>
                            <th>Assigned Staff</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAction('designations.manage'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($designations as $i => $designation)
                        <tr>
                            <td class="ps-4 text-muted">{{ $i + 1 }}</td>
                            <td>
                                <span class="fw-semibold">{{ $designation->name }}</span>
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">
                                    {{ $designation->staff_count }} staff
                                </span>
                            </td>
                            <td>
                                @if($designation->status === 'active')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                                @else
                                    <span class="badge bg-secondary"><i class="fa-solid fa-circle-minus me-1"></i>Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAction('designations.manage'))
                            <td class="text-end pe-4">
                                {{-- Toggle Status --}}
                                <form action="{{ route('designations.toggleStatus', $designation) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    @if($designation->status === 'active')
                                        <button class="btn btn-sm btn-outline-warning me-1" title="Deactivate" onclick="return confirm('Deactivate \'{{ $designation->name }}\'?')">
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                    @else
                                        <button class="btn btn-sm btn-outline-success me-1" title="Activate">
                                            <i class="fa-solid fa-circle-check"></i>
                                        </button>
                                    @endif
                                </form>

                                {{-- Edit --}}
                                <a href="{{ route('designations.edit', $designation) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                {{-- Safe Delete --}}
                                @if($designation->staff_count === 0)
                                <form action="{{ route('designations.destroy', $designation) }}" method="POST" class="d-inline delete-form">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @else
                                <button class="btn btn-sm btn-outline-danger opacity-50" disabled title="Cannot delete — in use by {{ $designation->staff_count }} staff">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAction('designations.manage') ? 5 : 4 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                                No designations found.
                                <a href="{{ route('designations.create') }}" class="d-block mt-2">Create the first one</a>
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
