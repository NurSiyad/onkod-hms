@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-wallet text-danger me-2"></i> Income Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('finance.income') }}" method="GET" class="row g-3 align-items-end">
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
                    <a href="{{ route('finance.income', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.income') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-primary border-3">
                <h5 class="text-primary fw-bold mb-1">${{ number_format($totalBillIncome, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Hospital Billing Income</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-warning border-3">
                <h5 class="text-warning fw-bold mb-1">${{ number_format($pharmacySales, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Pharmacy POS Income</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">${{ number_format($totalIncome, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Revenue Collected</p>
            </div>
        </div>
    </div>

    <!-- Income Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3 pb-2">
            <h5 class="fw-bold mb-0 text-dark">Invoice Income Details</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Bill Number</th>
                            <th>Patient</th>
                            <th>Total Amount</th>
                            <th>Paid Amount</th>
                            <th>Payment Status</th>
                            <th class="pe-4 text-end">Received Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bills as $bill)
                        @php
                            $billShowUrl = route('bills.show', $bill->id);
                        @endphp
                        <tr class="clickable-row"
                            ondblclick="window.location.href='{{ $billShowUrl }}';"
                            title="Double-click to view bill details for {{ $bill->bill_number }}"
                            style="cursor: pointer;">
                            <td class="ps-4 fw-semibold text-primary">
                                <a href="{{ $billShowUrl }}" class="text-decoration-none text-primary">{{ $bill->bill_number }}</a>
                            </td>
                            <td>
                                @if($bill->patient)
                                    <a href="{{ route('patients.show', $bill->patient->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $bill->patient->full_name }}</a><br>
                                    <small class="text-muted">PT-{{ str_pad($bill->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td>${{ number_format($bill->total, 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($bill->paid_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $bill->payment_status === 'paid' ? 'success' : 'info text-dark' }}">
                                    {{ ucfirst($bill->payment_status) }}
                                </span>
                            </td>
                            <td class="pe-4 text-end text-muted small">{{ $bill->updated_at->format('d M Y h:i A') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No billing receipts found for the selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
