@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-calendar-day text-danger me-2"></i> Daily Collection Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('finance.dailyCollection') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="date" class="form-label fw-semibold text-muted small">Select Collection Date</label>
                    <input type="date" name="date" id="date" class="form-control" value="{{ !empty($is_all) ? '' : $date }}">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                    <a href="{{ route('finance.dailyCollection', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.dailyCollection') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Today</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-primary border-3">
                <h5 class="text-primary fw-bold mb-1">${{ number_format($totalBills, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Patient Invoices Collection</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">${{ number_format($totalPharmacy, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Pharmacy Cash Collections</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">${{ number_format($totalCollection, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Grand Total Collection</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Billing Details -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white border-bottom pt-3">
                    <h6 class="fw-bold mb-0 text-dark">Patient Invoices Paid Today</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Bill No.</th>
                                    <th>Patient</th>
                                    <th class="pe-3">Collected Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($bills as $bill)
                                @php
                                    $dailyBillUrl = route('bills.show', $bill->id);
                                @endphp
                                <tr class="clickable-row"
                                    ondblclick="window.location.href='{{ $dailyBillUrl }}';"
                                    title="Double-click to view bill details for {{ $bill->bill_number }}"
                                    style="cursor: pointer;">
                                    <td class="ps-3 fw-semibold text-primary">
                                        <a href="{{ $dailyBillUrl }}" class="text-decoration-none text-primary">{{ $bill->bill_number }}</a>
                                    </td>
                                    <td>
                                        @if($bill->patient)
                                            <a href="{{ route('patients.show', $bill->patient->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $bill->patient->full_name }}</a><br>
                                            <small class="text-muted">PT-{{ str_pad($bill->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-success pe-3">${{ number_format($bill->paid_amount, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No patient invoices paid on this day.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pharmacy Details -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white border-bottom pt-3">
                    <h6 class="fw-bold mb-0 text-dark">Pharmacy Counter Sales Paid Today</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Receipt No.</th>
                                    <th>Patient</th>
                                    <th class="pe-3">Collected Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pharmacy as $sale)
                                <tr class="clickable-row"
                                    title="Pharmacy Counter Sale #RX-SALE-{{ $sale->id }}">
                                    <td class="ps-3 fw-semibold text-primary">#RX-SALE-{{ $sale->id }}</td>
                                    <td>
                                        @if($sale->patient)
                                            <a href="{{ route('patients.show', $sale->patient->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $sale->patient->full_name }}</a><br>
                                            <small class="text-muted">PT-{{ str_pad($sale->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                        @else
                                            <span class="text-muted">Walk-in Customer</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-success pe-3">${{ number_format($sale->total_amount, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No pharmacy counter sales recorded on this day.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
