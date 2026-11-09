@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-contract text-danger me-2"></i>Vendor Balances Report</h2>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-6 mx-auto">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">${{ number_format($totalBalance, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Outstanding Balance Due to Suppliers</p>
            </div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3 pb-2">
            <h5 class="fw-bold mb-0 text-dark">Supplier Outstanding Balances</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="balancesTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Vendor Code</th>
                            <th>Vendor Name</th>
                            <th>Company Name</th>
                            <th class="text-center">Purchase Orders</th>
                            <th class="text-center">Invoices</th>
                            <th>Total Paid</th>
                            <th>Balance Due</th>
                            <th class="pe-4 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vendors as $vendor)
                        <tr>
                            <td class="ps-4"><span class="badge bg-secondary">{{ $vendor->vendor_code }}</span></td>
                            <td class="fw-semibold">{{ $vendor->name }}</td>
                            <td>{{ $vendor->company_name ?? 'N/A' }}</td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $vendor->purchase_orders_count }}</span></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $vendor->purchase_invoices_count }}</span></td>
                            <td class="text-success">${{ number_format($vendor->payments_sum_amount ?? 0, 2) }}</td>
                            <td class="fw-bold {{ $vendor->balance_due > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format($vendor->balance_due, 2) }}
                            </td>
                            <td class="pe-4 text-end">
                                @if($vendor->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No suppliers found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#balancesTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[6, 'desc']] // Order by balance due descending
    });
});
</script>
@endpush
