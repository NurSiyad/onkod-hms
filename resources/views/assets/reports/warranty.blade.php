@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Warranty Tracker Report
                </h2>
                <p class="text-muted mb-0">Monitor warranty coverage status across all hospital fixed assets.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary mt-2 mt-md-0"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Warranty Tracker',
            'subtitle'   => 'Warranty coverage status · ' . ucfirst(str_replace('_', ' ', $filter ?? 'all')),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Filter Tabs -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 d-print-none">
        <div class="card-body py-2">
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('assets.reports.show', 'warranty') }}?filter=all"
                   class="btn btn-sm {{ $filter === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}">
                    All Warranties
                </a>
                <a href="{{ route('assets.reports.show', 'warranty') }}?filter=expiring_soon"
                   class="btn btn-sm {{ $filter === 'expiring_soon' ? 'btn-warning text-dark' : 'btn-outline-warning' }}">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Expiring in 30 Days
                </a>
                <a href="{{ route('assets.reports.show', 'warranty') }}?filter=expired"
                   class="btn btn-sm {{ $filter === 'expired' ? 'btn-danger' : 'btn-outline-danger' }}">
                    <i class="fa-solid fa-xmark me-1"></i> Expired
                </a>
                <a href="{{ route('assets.reports.show', 'warranty') }}?filter=active"
                   class="btn btn-sm {{ $filter === 'active' ? 'btn-success' : 'btn-outline-success' }}">
                    <i class="fa-solid fa-circle-check me-1"></i> Active Coverage
                </a>
            </div>
        </div>
    </div>

    <!-- Warranty Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">{{ $assets->count() }} Assets Found</h5>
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
                            <th>Vendor / Supplier</th>
                            <th>Warranty Start</th>
                            <th>Warranty Expiry</th>
                            <th>Days Remaining</th>
                            <th>Coverage Status</th>
                            <th>Warranty Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $i => $asset)
                        @php
                            $daysLeft = now()->diffInDays($asset->warranty_expiry, false);
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">{{ $asset->asset_number }}</a>
                            </td>
                            <td>{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name }}</td>
                            <td>{{ optional($asset->vendor)->name ?? $asset->supplier_name ?? '—' }}</td>
                            <td>{{ $asset->warranty_start ? $asset->warranty_start->format('Y-m-d') : '—' }}</td>
                            <td>{{ $asset->warranty_expiry->format('Y-m-d') }}</td>
                            <td>
                                @if($daysLeft < 0)
                                    <span class="fw-bold text-danger">{{ abs($daysLeft) }} days ago</span>
                                @elseif($daysLeft <= 30)
                                    <span class="fw-bold text-warning">{{ $daysLeft }} days</span>
                                @else
                                    <span class="text-success">{{ $daysLeft }} days</span>
                                @endif
                            </td>
                            <td>
                                @if($daysLeft < 0)
                                    <span class="badge bg-danger">Expired</span>
                                @elseif($daysLeft <= 30)
                                    <span class="badge bg-warning text-dark">Expiring Soon</span>
                                @else
                                    <span class="badge bg-success">Active</span>
                                @endif
                            </td>
                            <td>{{ $asset->warranty_details ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No assets match the selected filter.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
