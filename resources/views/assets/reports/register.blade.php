@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Register Report
                </h2>
                <p class="text-muted mb-0">Complete inventory of all fixed assets with status and financial values.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print
                </button>
            </div>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Asset Register',
            'subtitle'   => 'Complete fixed asset inventory' . (request('status') ? ' · Status: ' . ucfirst(str_replace('_', ' ', request('status'))) : '') . (request('category_id') ? ' · Category filtered' : ''),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 d-print-none">
        <div class="card-body">
            <form action="{{ route('assets.reports.show', 'register') }}" method="GET" class="row g-3">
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
                    <label class="form-label small fw-semibold text-muted">Department</label>
                    <select name="department_id" class="form-select bg-light">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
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
                        <option value="disposed" {{ request('status') === 'disposed' ? 'selected' : '' }}>Disposed</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply</button>
                    <a href="{{ route('assets.reports.show', 'register') }}" class="btn btn-light border w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Assets</p>
                    <h4 class="fw-bold mb-0">{{ $assets->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-success text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Acquisition Cost</p>
                    <h4 class="fw-bold mb-0">${{ number_format($assets->sum('purchase_cost'), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-warning text-dark">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Current Value</p>
                    <h4 class="fw-bold mb-0">${{ number_format($assets->sum('current_value'), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-danger text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Depreciated</p>
                    <h4 class="fw-bold mb-0">${{ number_format($assets->sum('purchase_cost') - $assets->sum('current_value'), 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Register Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Asset Register — {{ $assets->count() }} Records</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Asset No.</th>
                            <th>Asset Name</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Brand / Model</th>
                            <th>Serial No.</th>
                            <th>Purchase Date</th>
                            <th>Purchase Cost</th>
                            <th>Book Value</th>
                            <th>Status</th>
                            <th>Department</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $i => $asset)
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-bold text-danger">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">{{ $asset->asset_number }}</a>
                            </td>
                            <td class="fw-bold">{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name }}</td>
                            <td class="text-capitalize">{{ $asset->asset_type }}</td>
                            <td>{{ $asset->brand }} {{ $asset->model }}</td>
                            <td>{{ $asset->serial_number ?? '—' }}</td>
                            <td>{{ $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : '—' }}</td>
                            <td>${{ number_format($asset->purchase_cost, 2) }}</td>
                            <td class="fw-semibold text-success">${{ number_format($asset->current_value, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $asset->status_badge }} text-capitalize">{{ str_replace('_', ' ', $asset->status) }}</span>
                            </td>
                            <td>{{ optional($asset->department)->name ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">No assets match the selected filters.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
