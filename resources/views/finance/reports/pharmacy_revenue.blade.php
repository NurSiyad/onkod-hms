@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-prescription-bottle-medical text-danger me-2"></i> Pharmacy Revenue Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('finance.pharmacyRevenue') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="from" class="form-label fw-semibold text-muted small">From Date</label>
                    <input type="date" name="from" id="from" class="form-control" value="{{ (!empty($is_all) || $from === '1970-01-01') ? '' : $from }}">
                </div>
                <div class="col-md-4">
                    <label for="to" class="form-label fw-semibold text-muted small">To Date</label>
                    <input type="date" name="to" id="to" class="form-control" value="{{ (!empty($is_all) || $to === '2099-12-31') ? '' : $to }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                    <a href="{{ route('finance.pharmacyRevenue', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.pharmacyRevenue') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">${{ number_format($total, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Pharmacy POS Sales Collections</p>
            </div>
        </div>
    </div>

    <!-- Pharmacy Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Sale ID</th>
                            <th>Patient / Customer</th>
                            <th>Payment Method</th>
                            <th>Total Amount</th>
                            <th class="pe-4 text-end">Sale Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $sale)
                        <tr class="clickable-row"
                            title="Pharmacy POS Sale #RX-SALE-{{ $sale->id }} — ${{ number_format($sale->total_amount, 2) }}"
                            style="cursor: default;">
                            <td class="ps-4 fw-semibold text-primary">#RX-SALE-{{ $sale->id }}</td>
                            <td>
                                @if($sale->patient)
                                    <a href="{{ route('patients.show', $sale->patient->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $sale->patient->full_name }}</a><br>
                                    <small class="text-muted">PT-{{ str_pad($sale->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                @else
                                    <span class="text-muted">Walk-in Customer</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary text-capitalize">
                                    {{ str_replace('_', ' ', $sale->payment_method ?? 'cash') }}
                                </span>
                            </td>
                            <td class="fw-bold text-success">${{ number_format($sale->total_amount, 2) }}</td>
                            <td class="pe-4 text-end text-muted small">{{ $sale->created_at->format('d M Y h:i A') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No pharmacy POS receipts found for the selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
