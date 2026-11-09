@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-cubes text-danger me-2"></i> Asset Register</h2>
                <p class="text-muted mb-0">Browse and manage all registered fixed assets, their current assignments, and lifecycle values.</p>
            </div>
            @if(auth()->user()->canShowAction('assets.create'))
            <div class="mt-2 mt-md-0">
                <a href="{{ route('assets.items.create') }}" class="btn btn-danger">
                    <i class="fa-solid fa-plus me-1"></i> Register Asset
                </a>
            </div>
            @endif
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
        <div class="card-body">
            <form action="{{ route('assets.items.index') }}" method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Search Name, Serial, or Brand</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" value="{{ request('search') }}" placeholder="Search assets...">
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">Category</label>
                    <select name="category_id" class="form-select bg-light">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted">Status</label>
                    <select name="status" class="form-select bg-light">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="in_use" {{ request('status') === 'in_use' ? 'selected' : '' }}>In Use</option>
                        <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                        <option value="under_maintenance" {{ request('status') === 'under_maintenance' ? 'selected' : '' }}>Under Maintenance</option>
                        <option value="damaged" {{ request('status') === 'damaged' ? 'selected' : '' }}>Damaged</option>
                        <option value="disposed" {{ request('status') === 'disposed' ? 'selected' : '' }}>Disposed</option>
                        <option value="lost" {{ request('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                        <option value="retired" {{ request('status') === 'retired' ? 'selected' : '' }}>Retired</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply Filters</button>
                    <a href="{{ route('assets.items.index') }}" class="btn btn-light border w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif

    <!-- Assets Table Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Asset Number</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Brand / Model</th>
                            <th>Purchase Cost</th>
                            <th>Current Value</th>
                            <th>Assignment</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('assets.view', 'assets.edit', 'assets.delete'))
                            <th class="text-end pe-3">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $asset)
                        <tr>
                            <td class="ps-3 fw-bold">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">
                                    {{ $asset->asset_number }}
                                </a>
                            </td>
                            <td class="fw-bold">{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name ?? 'N/A' }}</td>
                            <td>
                                @if($asset->brand || $asset->model)
                                    {{ $asset->brand }} {{ $asset->model }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>${{ number_format($asset->purchase_cost, 2) }}</td>
                            <td>${{ number_format($asset->current_value, 2) }}</td>
                            <td>
                                @if($asset->assigned_to)
                                    <span class="text-dark small">
                                        <i class="fa-solid fa-arrow-right-to-bracket text-muted me-1"></i>
                                        {{ $asset->assigned_target_label }}: 
                                        <strong>
                                            @if($asset->assigned_to === 'department')
                                                {{ optional(\App\Models\Department::find($asset->assigned_id))->name }}
                                            @elseif($asset->assigned_to === 'staff')
                                                {{ optional(\App\Models\Staff::find($asset->assigned_id))->name }}
                                            @elseif($asset->assigned_to === 'ward')
                                                {{ optional(\App\Models\Ward::find($asset->assigned_id))->name }}
                                            @elseif($asset->assigned_to === 'bed')
                                                {{ ($bed = \App\Models\Bed::find($asset->assigned_id)) ? "Bed {$bed->bed_number}" : 'Bed' }}
                                            @elseif($asset->assigned_to === 'ambulance')
                                                {{ optional(\App\Models\Ambulance::find($asset->assigned_id))->vehicle_number }}
                                            @else
                                                {{ $asset->assigned_location }}
                                            @endif
                                        </strong>
                                    </span>
                                @else
                                    <span class="text-muted small"><i class="fa-solid fa-circle-minus text-muted me-1"></i> Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $asset->status_badge }} px-2 py-1 text-capitalize">
                                    {{ str_replace('_', ' ', $asset->status) }}
                                </span>
                            </td>
                            @if(auth()->user()->canShowAnyAction('assets.view', 'assets.edit', 'assets.delete'))
                            <td class="text-end pe-3">
                                @if(auth()->user()->canShowAction('assets.view'))
                                <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-sm btn-outline-secondary me-1">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                                @endif
                                @if(auth()->user()->canShowAction('assets.edit'))
                                <a href="{{ route('assets.items.edit', $asset) }}" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No assets match the search criteria.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($assets->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $assets->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
