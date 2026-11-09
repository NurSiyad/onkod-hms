@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-credit-card text-danger me-2"></i>Vendor Payments</h2>
        <a href="{{ route('vendor_payments.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record Payment
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Summary Card -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-money-bill-wave fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Paid</p>
                        <h5 class="fw-bold mb-0">${{ number_format($total, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-list-check fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Payments</p>
                        <h5 class="fw-bold mb-0">{{ $payments->count() }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="fw-semibold mb-0">All Payments</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Vendor</th>
                            <th>Invoice #</th>
                            <th class="text-end">Amount</th>
                            <th>Payment Date</th>
                            <th>Method</th>
                            <th>Reference #</th>
                            <th>Recorded By</th>
                            @if(auth()->user()->canShowAnyAction('vendor_payments.create', 'vendor_payments.edit', 'vendor_payments.delete'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $i => $payment)
                        <tr>
                            <td class="text-muted small">{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $payment->vendor->name ?? '—' }}</div>
                                @if($payment->vendor && $payment->vendor->company_name)
                                    <small class="text-muted">{{ $payment->vendor->company_name }}</small>
                                @endif
                            </td>
                            <td>
                                @if($payment->purchase_invoice_id && $payment->invoice)
                                    {{-- Manual single-invoice payment --}}
                                    <a href="{{ route('purchase_invoices.show', $payment->invoice->id) }}" class="text-primary fw-semibold">
                                        {{ $payment->invoice->invoice_number }}
                                    </a>
                                @elseif($payment->allocated_invoices)
                                    {{-- FIFO payment spread across one or more invoices --}}
                                    @php $invNums = array_map('trim', explode(',', $payment->allocated_invoices)); @endphp
                                    @foreach($invNums as $num)
                                        @php $linkedInv = \App\Models\PurchaseInvoice::where('invoice_number', $num)->first(); @endphp
                                        @if($linkedInv)
                                            <a href="{{ route('purchase_invoices.show', $linkedInv->id) }}" class="text-primary fw-semibold me-1">{{ $num }}</a>
                                        @else
                                            <span class="text-muted me-1">{{ $num }}</span>
                                        @endif
                                    @endforeach
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-success">${{ number_format($payment->amount, 2) }}</td>
                            <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                            <td>
                                @php
                                    $methodColors = ['cash'=>'success','bank'=>'primary','mobile_money'=>'info','cheque'=>'warning'];
                                    $mc = $methodColors[$payment->payment_method] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $mc }} bg-opacity-10 text-{{ $mc }} border border-{{ $mc }} border-opacity-25 text-capitalize">
                                    {{ str_replace('_', ' ', $payment->payment_method) }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $payment->reference_number ?: '—' }}</td>
                            <td class="text-muted small">{{ $payment->creator->name ?? '—' }}</td>
                            @if(auth()->user()->canShowAnyAction('vendor_payments.create', 'vendor_payments.edit', 'vendor_payments.delete'))
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    @if(auth()->user()->canShowAction('vendor_payments.edit'))
                                    {{-- Edit Payment --}}
                                    <a href="{{ route('vendor_payments.edit', $payment->id) }}"
                                       class="btn btn-sm btn-outline-warning" title="Edit Payment">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('vendor_payments.delete'))
                                    {{-- Delete & Reverse Payment --}}
                                    <form action="{{ route('vendor_payments.destroy', $payment->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Reverse and delete this payment? This will restore vendor balance and invoice amounts.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete & Reverse">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                            @endif

                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('vendor_payments.create', 'vendor_payments.edit', 'vendor_payments.delete') ? 9 : 8 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-file-invoice-dollar fs-3 d-block mb-2"></i>
                                No vendor payments recorded yet.
                                <a href="{{ route('vendor_payments.create') }}">Record the first payment</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($payments->count() > 0)
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Total</td>
                            <td class="text-end fw-bold text-success">${{ number_format($total, 2) }}</td>
                            <td colspan="5"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
