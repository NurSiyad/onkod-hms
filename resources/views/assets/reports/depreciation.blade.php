@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Depreciation Schedule Report
                </h2>
                <p class="text-muted mb-0">Straight-line depreciation data for all non-disposed assets as of today ({{ now()->format('Y-m-d') }}).</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Depreciation Schedule',
            'subtitle'   => 'Straight-line depreciation schedule as of ' . now()->format('d M Y'),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Acquisition Cost</p>
                    <h4 class="fw-bold mb-0">${{ number_format($totalCost, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-danger text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Accumulated Depreciation</p>
                    <h4 class="fw-bold mb-0">-${{ number_format($totalAccumulated, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-success text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Net Book Value</p>
                    <h4 class="fw-bold mb-0">${{ number_format($totalBookValue, 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Depreciation Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Asset No.</th>
                            <th>Asset Name</th>
                            <th>Category</th>
                            <th>Acquisition Date</th>
                            <th>Cost</th>
                            <th>Salvage Value</th>
                            <th>Useful Life</th>
                            <th>Monthly Deprec.</th>
                            <th>Accum. Deprec.</th>
                            <th>Net Book Value</th>
                            <th>% Depreciated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $i => $asset)
                        @php $di = $asset->deprec_info; @endphp
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">{{ $asset->asset_number }}</a>
                            </td>
                            <td>{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name }}</td>
                            <td>{{ $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : '—' }}</td>
                            <td>${{ number_format($asset->purchase_cost, 2) }}</td>
                            <td>${{ number_format($asset->salvage_value, 2) }}</td>
                            <td>{{ $asset->useful_life }} yrs</td>
                            <td class="text-danger">-${{ number_format($di['monthly_depreciation'], 2) }}</td>
                            <td class="text-danger fw-semibold">-${{ number_format($di['accumulated'], 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($di['book_value'], 2) }}</td>
                            <td>
                                @php
                                    $pct = $asset->purchase_cost > 0 ? round(($di['accumulated'] / $asset->purchase_cost) * 100, 1) : 0;
                                @endphp
                                <div class="progress" style="height:6px;min-width:60px;">
                                    <div class="progress-bar bg-danger" style="width:{{ min($pct, 100) }}%"></div>
                                </div>
                                <small class="text-muted">{{ $pct }}%</small>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">No assets to show.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($assets->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="5" class="ps-3 text-end text-muted">TOTALS</td>
                            <td>${{ number_format($totalCost, 2) }}</td>
                            <td>—</td>
                            <td>—</td>
                            <td class="text-danger">—</td>
                            <td class="text-danger">-${{ number_format($totalAccumulated, 2) }}</td>
                            <td class="text-success">${{ number_format($totalBookValue, 2) }}</td>
                            <td>—</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
