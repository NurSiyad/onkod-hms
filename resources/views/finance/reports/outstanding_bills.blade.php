@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Outstanding Bills Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('finance.outstandingBills') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="status" class="form-label fw-semibold text-muted small">Filter Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Outstanding (Unpaid/Partial)</option>
                        <option value="unpaid" {{ in_array($status, ['unpaid', 'pending']) ? 'selected' : '' }}>Unpaid Only</option>
                        <option value="partial" {{ $status === 'partial' ? 'selected' : '' }}>Partial Only</option>
                    </select>
                </div>
                <div class="col-md-4 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">${{ number_format($totalOutstanding, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Outstanding Balance (Uncollected)</p>
            </div>
        </div>
    </div>

    <!-- Bills Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Bill No.</th>
                            <th>Patient</th>
                            <th>Bill Total</th>
                            <th>Paid Amount</th>
                            <th>Outstanding Balance</th>
                            <th>Status</th>
                            <th class="pe-4 text-end">Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bills as $bill)
                        @php
                            $bal = $bill->total - $bill->paid_amount;
                            $obBillUrl = route('bills.show', $bill->id);
                        @endphp
                        <tr class="clickable-row"
                            ondblclick="window.location.href='{{ $obBillUrl }}';"
                            title="Double-click to view bill details for {{ $bill->bill_number }}"
                            style="cursor: pointer;">
                            <td class="ps-4 fw-semibold text-primary">
                                <a href="{{ $obBillUrl }}" class="text-decoration-none text-primary">{{ $bill->bill_number }}</a>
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
                            <td class="text-success">${{ number_format($bill->paid_amount, 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($bal, 2) }}</td>
                            <td>
                                @if($bill->payment_status === 'partial')
                                    <span class="badge bg-info text-dark">Partial</span>
                                @else
                                    <span class="badge bg-danger">Unpaid</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end text-muted small">
                                {{ $bill->due_date ? \Carbon\Carbon::parse($bill->due_date)->format('d M Y') : 'N/A' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No outstanding bills found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
