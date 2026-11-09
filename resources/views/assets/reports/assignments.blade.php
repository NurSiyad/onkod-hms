@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Assignments Report
                </h2>
                <p class="text-muted mb-0">Overview of all active asset assignments to staff, departments, wards, and vehicles.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Assignments Report',
            'subtitle'   => 'All currently assigned assets',
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Table Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">{{ $assets->count() }} Assets Currently Assigned</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Asset Number</th>
                            <th>Asset Name</th>
                            <th>Category</th>
                            <th>Assigned Target</th>
                            <th>Assignment Location</th>
                            <th>Assigned Date</th>
                            <th>Assigned By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $i => $asset)
                        @php
                            $activeAssignment = $asset->assignments->where('returned_date', null)->first();
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">{{ $asset->asset_number }}</a>
                            </td>
                            <td class="fw-bold">{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name }}</td>
                            <td class="text-primary fw-semibold">
                                {{ $asset->assigned_target_label }}
                            </td>
                            <td>{{ $activeAssignment->assigned_location ?? $asset->assigned_location ?? '—' }}</td>
                            <td>{{ $activeAssignment ? $activeAssignment->assigned_date->format('Y-m-d') : '—' }}</td>
                            <td>{{ $activeAssignment && $activeAssignment->assigner ? $activeAssignment->assigner->name : '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $asset->status_badge }} text-capitalize">{{ str_replace('_', ' ', $asset->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No assets are currently assigned.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
