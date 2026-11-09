@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
            <div>
                <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-receipt text-success me-2"></i>Payment Receipt</h2>
                <small class="text-muted">Ref: {{ $payment->reference_number ?? ('SUB-PAY-' . $payment->id) }}</small>
            </div>
        </div>
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fa-solid fa-print me-1"></i>Print Receipt</button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 rounded-3 p-4 bg-white" id="printableReceipt">
                {{-- Header --}}
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                    <div>
                        <h4 class="fw-bold text-primary mb-1">{{ \App\Models\Setting::get('hospital_name', config('app.name', 'Hospital Management System')) }}</h4>
                        <div class="text-muted small">Customer Subscription Management</div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-success fs-6 px-3 py-2">PAYMENT RECEIVED</span>
                        <div class="text-muted small mt-1">Receipt #: <strong>{{ $payment->reference_number ?? ('SUB-REC-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT)) }}</strong></div>
                        <div class="text-muted small">Date: {{ $payment->payment_date->format('d M Y') }}</div>
                    </div>
                </div>

                {{-- Parties --}}
                <div class="row mb-4">
                    <div class="col-6">
                        <h6 class="text-muted text-uppercase small fw-bold">Customer Organization</h6>
                        <h5 class="fw-bold mb-1">{{ $customer->name }}</h5>
                        @if($customer->contact_person)<div class="small text-muted">Attn: {{ $customer->contact_person }}</div>@endif
                        @if($customer->email)<div class="small text-muted">{{ $customer->email }}</div>@endif
                        @if($customer->phone)<div class="small text-muted">{{ $customer->phone }}</div>@endif
                        @if($customer->registration_number)<div class="small text-muted">Reg No: {{ $customer->registration_number }}</div>@endif
                    </div>
                    <div class="col-6 text-end">
                        <h6 class="text-muted text-uppercase small fw-bold">Subscription Info</h6>
                        @if($payment->isMultiAllocated())
                            <div class="fw-bold text-primary"><i class="fa-solid fa-layer-group me-1"></i>Multi-Period Allocation ({{ $payment->allocations->count() }} Periods)</div>
                            <div class="small text-muted">Applied across oldest outstanding periods</div>
                        @elseif($payment->subscription && $payment->subscription->plan)
                            <div class="fw-bold">{{ $payment->subscription->plan->name }}</div>
                            <div class="small text-muted">Period: {{ $payment->subscription->start_date->format('d M Y') }} – {{ $payment->subscription->expiry_date->format('d M Y') }}</div>
                            <div class="small text-muted">Agreed Price: ${{ number_format($payment->subscription->agreed_price, 2) }}</div>
                        @else
                            <div class="fw-bold">Subscription Payment</div>
                        @endif
                    </div>
                </div>

                {{-- Table breakdown --}}
                <table class="table table-bordered mb-4">
                    <thead class="table-light">
                        <tr>
                            <th>Description</th>
                            <th>Payment Method</th>
                            <th class="text-end">Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($payment->isMultiAllocated())
                            @foreach($payment->allocations as $alloc)
                            <tr>
                                <td>
                                    <strong>Subscription Fee Allocation — {{ $alloc->subscription->plan->name ?? 'Plan' }}</strong>
                                    <div class="small text-muted">
                                        Period: {{ $alloc->subscription->start_date->format('d M Y') }} to {{ $alloc->subscription->expiry_date->format('d M Y') }}
                                        &nbsp;|&nbsp; Agreed: ${{ number_format($alloc->subscription->agreed_price, 2) }}
                                        &nbsp;|&nbsp; Period Balance: ${{ number_format($alloc->subscription->outstanding_balance, 2) }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $payment->method_label }}</span>
                                </td>
                                <td class="text-end fw-semibold text-dark">
                                    ${{ number_format($alloc->amount, 2) }}
                                </td>
                            </tr>
                            @endforeach
                            @if($payment->notes)
                            <tr>
                                <td colspan="3" class="small text-muted fst-italic">Note: {{ $payment->notes }}</td>
                            </tr>
                            @endif
                            <tr class="table-light">
                                <td colspan="2" class="fw-bold text-end">Total Amount Received:</td>
                                <td class="text-end fw-bold text-success fs-5">${{ number_format($payment->amount, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td>
                                    <strong>Subscription Fee Payment</strong>
                                    @if($payment->subscription)
                                        <div class="small text-muted">For period: {{ $payment->subscription->start_date->format('d M Y') }} to {{ $payment->subscription->expiry_date->format('d M Y') }}</div>
                                    @endif
                                    @if($payment->notes)<div class="small text-muted fst-italic mt-1">Note: {{ $payment->notes }}</div>@endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $payment->method_label }}</span>
                                </td>
                                <td class="text-end fw-bold text-success fs-5">
                                    ${{ number_format($payment->amount, 2) }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                {{-- Financial Summary --}}
                <div class="row justify-content-end mb-4">
                    <div class="col-md-5">
                        <ul class="list-group list-group-flush small">
                            @if($payment->isMultiAllocated())
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Total Customer Paid to Date:</span>
                                    <span class="text-success fw-bold">${{ number_format($customer->total_paid, 2) }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Customer Total Balance:</span>
                                    <strong class="{{ $customer->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">
                                        ${{ number_format($customer->outstanding_balance, 2) }}
                                    </strong>
                                </li>
                            @elseif($payment->subscription)
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Total Agreed Fee:</span>
                                    <strong>${{ number_format($payment->subscription->agreed_price, 2) }}</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Total Paid to Date:</span>
                                    <span class="text-success fw-bold">${{ number_format($payment->subscription->total_paid, 2) }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Remaining Balance:</span>
                                    <strong class="{{ $payment->subscription->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">
                                        ${{ number_format($payment->subscription->outstanding_balance, 2) }}
                                    </strong>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>

                {{-- Footer / Audit --}}
                <div class="border-top pt-3 text-muted small d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fa-solid fa-user-shield me-1"></i> Recorded by Administrator: <strong>{{ $payment->recorder->name ?? 'System Admin' }}</strong>
                    </div>
                    <div>
                        Audit Timestamp: {{ $payment->created_at->format('d M Y H:i:s') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
