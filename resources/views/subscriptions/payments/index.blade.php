@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-receipt text-primary me-2"></i>Subscription Payments</h2>
            <small class="text-muted">Master manual log of all customer subscription payment entries.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('subscriptions.customers.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-building-user me-1"></i>Customers
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Filter Bar --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('subscriptions.payments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small text-muted mb-1">Filter by Customer</label>
                    <select name="customer_id" class="form-select select2">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected($request->get('customer_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Payment Method</label>
                    <select name="method" class="form-select">
                        <option value="">All Methods</option>
                        <option value="cash" @selected($request->get('method') === 'cash')>Cash</option>
                        <option value="bank_transfer" @selected($request->get('method') === 'bank_transfer')>Bank Transfer</option>
                        <option value="cheque" @selected($request->get('method') === 'cheque')>Cheque</option>
                        <option value="mobile_money" @selected($request->get('method') === 'mobile_money')>Mobile Money</option>
                        <option value="other" @selected($request->get('method') === 'other')>Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                    <a href="{{ route('subscriptions.payments.index') }}" class="btn btn-outline-secondary ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Payments Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="paymentsMasterTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Customer Organisation</th>
                            <th>Plan / Period</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Receipt / Ref #</th>
                            <th>Recorded By</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $payment->payment_date->format('d M Y') }}</div>
                                <small class="text-muted">{{ $payment->created_at->format('H:i') }}</small>
                            </td>
                            <td>
                                <a href="{{ route('subscriptions.customers.show', $payment->customer) }}" class="fw-bold text-decoration-none">
                                    {{ $payment->customer->name ?? '—' }}
                                </a>
                            </td>
                            <td>
                                @if($payment->isMultiAllocated())
                                    <div><span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><i class="fa-solid fa-layer-group me-1"></i>Multi-period ({{ $payment->allocations->count() }} periods)</span></div>
                                    <small class="text-muted">{{ $payment->allocations->min('subscription.start_date')?->format('M Y') }} - {{ $payment->allocations->max('subscription.expiry_date')?->format('M Y') }}</small>
                                @elseif($payment->subscription && $payment->subscription->plan)
                                    <div><span class="badge bg-info text-dark">{{ $payment->subscription->plan->name }}</span></div>
                                    <small class="text-muted">{{ $payment->subscription->start_date->format('M Y') }} - {{ $payment->subscription->expiry_date->format('M Y') }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-success fw-bold">
                                ${{ number_format($payment->amount, 2) }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $payment->method_label }}</span>
                            </td>
                            <td>
                                <code>{{ $payment->reference_number ?? '—' }}</code>
                            </td>
                            <td>
                                <div><i class="fa-solid fa-user-shield fa-xs text-muted me-1"></i>{{ $payment->recorder->name ?? 'Admin' }}</div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('subscriptions.payments.show', [$payment->customer, $payment]) }}" class="btn btn-sm btn-light border text-primary" title="View Printable Receipt">
                                        <i class="fa-solid fa-receipt"></i>
                                    </a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.payments.edit') || auth()->user()->hasPermission('subscriptions.payments.create'))
                                        <a href="{{ route('subscriptions.payments.edit', [$payment->customer, $payment]) }}" class="btn btn-sm btn-light border text-warning" title="Edit Payment">
                                            <i class="fa-solid fa-edit"></i>
                                        </a>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.payments.delete'))
                                        <form action="{{ route('subscriptions.payments.destroy', [$payment->customer, $payment]) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete payment #{{ $payment->reference_number ?? $payment->id }} of ${{ number_format($payment->amount, 2) }} for {{ addslashes($payment->customer->name ?? 'Customer') }}? This will permanently remove the transaction and update outstanding balances.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Payment">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-receipt fa-2x mb-2 d-block text-light"></i>
                                No subscription payments found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="3" class="ps-4">Total Received</td>
                            <td class="text-success" colspan="5">${{ number_format($total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
$(document).ready(function() {
    $('#paymentsMasterTable').DataTable({ responsive: true, pageLength: 25, order: [[0, 'desc']], searching: false });
});
</script>
@endpush
