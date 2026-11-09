@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4 d-print-none">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('assets.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Asset Disposal Summary Report
                </h2>
                <p class="text-muted mb-0">Financial summary and list of retired assets showing sale proceeds, book value, and gain/loss.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>

    {{-- Hospital Heading (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'Disposal Summary',
            'subtitle'   => 'Disposed assets financial summary',
            'reportDate' => now()->format('d M Y, h:i A')
        ])
    </div>

    <!-- Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-dark text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Disposed</p>
                    <h4 class="fw-bold mb-0">{{ $disposals->count() }} Assets</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-secondary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Book Value retired</p>
                    <h4 class="fw-bold mb-0">${{ number_format($disposals->sum('net_book_value'), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Sale Proceeds</p>
                    <h4 class="fw-bold mb-0">${{ number_format($disposals->sum('proceeds'), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            @php
                $netGainLoss = $disposals->sum('gain_loss');
            @endphp
            <div class="card border-0 shadow-sm rounded-3 bg-{{ $netGainLoss >= 0 ? 'success' : 'danger' }} text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Net Accounting Gain/Loss</p>
                    <h4 class="fw-bold mb-0">
                        ${{ number_format(abs($netGainLoss), 2) }}
                        <span class="small" style="font-size:0.75rem;">({{ $netGainLoss >= 0 ? 'Gain' : 'Loss' }})</span>
                    </h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Disposal Date</th>
                            <th>Asset No.</th>
                            <th>Asset Name</th>
                            <th>Category</th>
                            <th>Method</th>
                            <th>Purchase Cost</th>
                            <th>Net Book Value</th>
                            <th>Sale Proceeds</th>
                            <th>Gain / Loss</th>
                            <th>GL journal Entry</th>
                            <th>Reason / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($disposals as $i => $disp)
                        <tr>
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td>{{ $disp->disposal_date->format('Y-m-d') }}</td>
                            <td class="fw-bold text-danger">
                                <a href="{{ route('assets.items.show', $disp->asset) }}" class="text-danger text-decoration-none">{{ $disp->asset->asset_number }}</a>
                            </td>
                            <td class="fw-bold">{{ $disp->asset->name }}</td>
                            <td>{{ optional($disp->asset->category)->name }}</td>
                            <td class="text-capitalize">{{ $disp->disposal_method }}</td>
                            <td>${{ number_format($disp->asset->purchase_cost, 2) }}</td>
                            <td>${{ number_format($disp->net_book_value, 2) }}</td>
                            <td>${{ number_format($disp->proceeds, 2) }}</td>
                            <td>
                                <span class="fw-bold text-{{ $disp->gain_loss >= 0 ? 'success' : 'danger' }}">
                                    ${{ number_format($disp->gain_loss, 2) }} ({{ $disp->gain_loss >= 0 ? 'Gain' : 'Loss' }})
                                </span>
                            </td>
                            <td>
                                @if($disp->journal_entry_id)
                                    <span class="badge bg-light text-dark border">#{{ $disp->journal_entry_id }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $disp->notes }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">No disposed assets.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
