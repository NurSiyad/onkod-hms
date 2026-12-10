@extends('layouts.app')

@section('title', 'Pharmacy POS')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-cash-register text-danger me-2"></i> Pharmacy POS — Sales</h2>
        <a href="{{ route('pharmacy_sales.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Sale
        </a>
    </div>
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($sales->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-receipt fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Sales Recorded Yet</h5>
                    <p class="small mb-0">Click "New Sale" to record a transaction.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Sale #</th>
                                <th>Patient</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Discount</th>
                                <th>Paid</th>
                                <th>Rest</th>
                                <th>Account</th>
                                <th>Status</th>
                                @if(auth()->user()->canShowAnyAction('pharmacy_sales.view', 'pharmacy_sales.print', 'pharmacy_sales.collect_payment'))
                                <th class="text-end pe-4">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                             @foreach($sales as $sale)
                             @php
                                 $paidAmt  = floatval($sale->paid_amount ?? 0);
                                 $totalAmt = floatval($sale->total_amount ?? 0);
                                 $discAmt  = floatval($sale->discount_amount ?? 0);
                                 $restAmt  = max(0, $totalAmt - $paidAmt);
                                 $isCancelled = ($sale->status === 'cancelled');
                                 $isPendingApproval = ($sale->status === 'pending_approval');
                                 $isPaid   = ($paidAmt >= $totalAmt && $totalAmt > 0);
                                 $isPartial = ($paidAmt > 0 && $paidAmt < $totalAmt);
                             @endphp
                             <tr>
                                 <td class="ps-4 fw-semibold text-primary">{{ $sale->invoice_number }}</td>
                                 <td>{{ $sale->patient ? $sale->patient->first_name . ' ' . $sale->patient->last_name : 'Walk-in' }}</td>
                                 <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('M d, Y') }}</td>
                                 <td class="fw-bold">${{ number_format($sale->total_amount, 2) }}</td>
                                 <td>
                                     @if($isCancelled || $discAmt <= 0)
                                         <span class="text-muted">&mdash;</span>
                                     @elseif($isPendingApproval)
                                         <span class="text-warning fw-semibold">${{ number_format($discAmt, 2) }}</span>
                                         <span class="badge bg-warning bg-opacity-10 text-dark border border-warning ms-1">Pending Approval</span>
                                     @else
                                         <span class="text-success fw-semibold">${{ number_format($discAmt, 2) }}</span>
                                     @endif
                                 </td>
                                 <td class="text-success fw-semibold">${{ number_format($paidAmt, 2) }}</td>
                                 <td class="text-danger fw-semibold">${{ number_format($restAmt, 2) }}</td>
                                 <td>
                                     @if($sale->account)
                                         <span class="badge bg-outline-secondary text-dark border"><i class="fa-solid fa-building-columns text-muted me-1"></i>{{ $sale->account->name }}</span>
                                     @else
                                         <span class="text-muted small">None</span>
                                     @endif
                                 </td>
                                 <td>
                                     @if($isCancelled)
                                         <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                                     @elseif($isPaid)
                                         <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i>Paid</span>
                                     @elseif($isPartial)
                                         <span class="badge bg-warning bg-opacity-10 text-dark border border-warning"><i class="fa-solid fa-circle-half-stroke me-1"></i>Partial — Paid: ${{ number_format($paidAmt, 2) }}</span>
                                     @else
                                         <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-hourglass-half me-1"></i>Not Paid</span>
                                     @endif
                                 </td>
                                 @if(auth()->user()->canShowAnyAction('pharmacy_sales.view', 'pharmacy_sales.print', 'pharmacy_sales.collect_payment'))
                                 <td class="text-end pe-4">
                                     @if(auth()->user()->canShowAction('pharmacy_sales.view'))
                                     <a href="{{ route('pharmacy_sales.show', $sale) }}" class="btn btn-sm btn-light border text-primary" title="View">
                                         <i class="fa-solid fa-eye"></i>
                                     </a>
                                     @endif
                                     @if(!$isCancelled && !$isPaid && $restAmt > 0 && auth()->user()->canShowAction('pharmacy_sales.collect_payment'))
                                     <button type="button"
                                         class="btn btn-sm btn-light border text-success collect-payment-btn"
                                         title="Collect Payment"
                                         data-id="{{ $sale->id }}"
                                         data-number="{{ $sale->invoice_number }}"
                                         data-total="{{ number_format($sale->total_amount, 2) }}"
                                         data-outstanding="{{ $restAmt }}"
                                         data-url="{{ route('pharmacy_sales.collect_payment', $sale) }}">
                                         <i class="fa-solid fa-circle-dollar-to-slot"></i>
                                     </button>
                                     @endif
                                     @if(auth()->user()->canShowAction('pharmacy_sales.return'))
                                     <a href="{{ route('pharmacy_returns.create', ['sale_id' => $sale->id]) }}" class="btn btn-sm btn-light border text-warning" title="Process Return">
                                         <i class="fa-solid fa-rotate-left"></i>
                                     </a>
                                     @endif
                                     @if(auth()->user()->canShowAction('pharmacy_sales.edit'))
                                     <a href="{{ route('pharmacy_sales.edit', $sale) }}" class="btn btn-sm btn-light border text-success" title="Edit">
                                         <i class="fa-solid fa-pen"></i>
                                     </a>
                                     @endif
                                     @if(auth()->user()->canShowAction('pharmacy_sales.delete'))
                                     <form action="{{ route('pharmacy_sales.destroy', $sale) }}" method="POST" class="d-inline delete-form">
                                         @csrf
                                         @method('DELETE')
                                         <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete">
                                             <i class="fa-solid fa-trash"></i>
                                         </button>
                                     </form>
                                     @endif
                                 </td>
                                 @endif
                             </tr>
                             @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.collect-payment-btn').on('click', function(e) {
        e.preventDefault();
        const url         = $(this).data('url');
        const number      = $(this).data('number');
        const total       = $(this).data('total');
        const outstanding = parseFloat($(this).data('outstanding')) || 0;

        Swal.fire({
            title: 'Collect Pharmacy Payment',
            html: `
                <p class="text-muted mb-3">Sale: <strong class="text-dark">${number}</strong> | Total: <strong class="text-dark">$${total}</strong></p>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Outstanding Balance: <strong class="text-danger">$${outstanding.toFixed(2)}</strong></label>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">RV Number <span class="text-danger">*</span></label>
                    <input type="text" id="swal_rv_number" class="form-control" placeholder="e.g. RV-001 or 10025">
                    <small class="text-muted">Enter a unique Receipt Voucher (RV) number.</small>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Amount to Collect ($) <span class="text-danger">*</span></label>
                    <input type="number" id="swal_pay_amount" class="form-control" step="0.01" min="0.01" max="${outstanding}" value="${outstanding.toFixed(2)}">
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Select Account <span class="text-danger">*</span></label>
                    <select id="swal_account_id" class="form-select">
                        <option value="">Choose Account...</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Payment Method <span class="text-danger">*</span></label>
                    <select id="swal_payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="insurance">Insurance</option>
                        <option value="bank_transfer">Bank Transfer</option>
                    </select>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Notes</label>
                    <input type="text" id="swal_payment_notes" class="form-control" placeholder="Optional notes...">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Collect Payment',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const rvNumber      = document.getElementById('swal_rv_number').value.trim();
                const payAmount     = parseFloat(document.getElementById('swal_pay_amount').value);
                const accountId     = document.getElementById('swal_account_id').value;
                const paymentMethod = document.getElementById('swal_payment_method').value;
                const notes         = document.getElementById('swal_payment_notes').value;

                if (!rvNumber) {
                    Swal.showValidationMessage('Please enter a unique RV Number');
                    return false;
                }
                if (isNaN(payAmount) || payAmount <= 0) {
                    Swal.showValidationMessage('Please enter a valid amount greater than 0');
                    return false;
                }
                if (payAmount > outstanding + 0.005) {
                    Swal.showValidationMessage(`Amount ($${payAmount.toFixed(2)}) cannot exceed the outstanding balance ($${outstanding.toFixed(2)})`);
                    return false;
                }
                if (!accountId) {
                    Swal.showValidationMessage('Please select a destination account');
                    return false;
                }
                if (!paymentMethod) {
                    Swal.showValidationMessage('Please select a payment method');
                    return false;
                }
                return { rvNumber, payAmount, accountId, paymentMethod, notes };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = url;

                const fields = {
                    '_token':         '{{ csrf_token() }}',
                    'rv_number':      result.value.rvNumber,
                    'amount':         result.value.payAmount,
                    'account_id':     result.value.accountId,
                    'payment_method': result.value.paymentMethod,
                    'notes':          result.value.notes,
                };
                Object.entries(fields).forEach(([name, value]) => {
                    const input = document.createElement('input');
                    input.type  = 'hidden';
                    input.name  = name;
                    input.value = value;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            }
        });
    });
});
</script>
@endpush
