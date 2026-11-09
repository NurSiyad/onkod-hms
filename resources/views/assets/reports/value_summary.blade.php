@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Value Summary Report
                </h2>
                <p class="text-muted mb-0">Consolidated financial asset valuation grouped by category.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Asset Value Summary',
            'subtitle'   => 'Financial valuation grouped by category as of ' . now()->format('d M Y'),
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Cost of Asset Portfolio</p>
                    <h4 class="fw-bold mb-0">${{ number_format($totalCost, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-danger text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Depreciation Posted</p>
                    <h4 class="fw-bold mb-0">-${{ number_format($totalAccumulated, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-success text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Book Value of Asset Portfolio</p>
                    <h4 class="fw-bold mb-0">${{ number_format($totalBookValue, 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Aggregate Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Aggregate Financial Valuation by Category</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Asset Category</th>
                            <th class="text-center">Count</th>
                            <th>Total Cost</th>
                            <th>Total Salvage Value</th>
                            <th>Accumulated Depreciation</th>
                            <th>Net Book Value</th>
                            <th>Asset Cost Account</th>
                            <th>Accum. Depreciation Account</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryData as $row)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">{{ $row['category_name'] }}</td>
                            <td class="text-center fw-semibold text-muted">{{ $row['count'] }}</td>
                            <td class="fw-semibold">${{ number_format($row['cost'], 2) }}</td>
                            <td>${{ number_format($row['salvage'], 2) }}</td>
                            <td class="text-danger fw-semibold">-${{ number_format($row['accumulated'], 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($row['book_value'], 2) }}</td>
                            <td>
                                <span class="badge bg-light text-dark border small">
                                    {{ $row['asset_account_code'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border small">
                                    {{ $row['accum_deprec_account_code'] }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No assets found to generate valuation summary.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($summaryData))
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="ps-4 text-dark">TOTAL Portfolio Valuation</td>
                            <td class="text-center text-muted">{{ collect($summaryData)->sum('count') }}</td>
                            <td>${{ number_format($totalCost, 2) }}</td>
                            <td>${{ number_format(collect($summaryData)->sum('salvage'), 2) }}</td>
                            <td class="text-danger">-${{ number_format($totalAccumulated, 2) }}</td>
                            <td class="text-success">${{ number_format($totalBookValue, 2) }}</td>
                            <td>—</td>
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
