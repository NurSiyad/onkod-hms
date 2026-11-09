@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('vendor_payments.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Payments
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Edit Vendor Payment</h2>
            <span class="text-muted small">Payment #{{ $vendorPayment->id }}</span>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Info banner --}}
    <div class="alert alert-info d-flex align-items-center gap-2 shadow-sm mb-4">
        <i class="fa-solid fa-circle-info fs-5"></i>
        <div class="small">
            <strong>How editing works:</strong>
            The existing payment is <strong>fully reversed</strong> (invoice amounts, vendor balance, journal entries) and then re-applied with the new values you enter below. No duplicate transactions are created.
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-semibold mb-0">Update Payment Details</h6>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('vendor_payments.update', $vendorPayment) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="vendor_id" class="form-label fw-semibold">Vendor / Supplier <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendor_id" class="form-select select2" required>
                            <option value="" disabled>Select Vendor</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}"
                                        data-balance="{{ $vendor->balance_due }}"
                                        {{ (old('vendor_id', $vendorPayment->vendor_id) == $vendor->id) ? 'selected' : '' }}>
                                    {{ $vendor->name }} (Balance Due: ${{ number_format($vendor->balance_due, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="purchase_invoice_id" class="form-label fw-semibold">Link Invoice (Optional)</label>
                        <select name="purchase_invoice_id" id="purchase_invoice_id" class="form-select select2">
                            <option value="" data-outstanding="0">-- Direct Payment / Account Credit --</option>
                            @foreach($invoices as $invoice)
                                @php $outstanding = $invoice->total - $invoice->paid_amount @endphp
                                <option value="{{ $invoice->id }}"
                                        data-vendor-id="{{ $invoice->vendor_id }}"
                                        data-outstanding="{{ $outstanding }}"
                                        {{ (old('purchase_invoice_id', $vendorPayment->purchase_invoice_id) == $invoice->id) ? 'selected' : '' }}>
                                    {{ $invoice->invoice_number }} (Total: ${{ number_format($invoice->total, 2) }}, Outstanding: ${{ number_format($outstanding, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" id="payment_date" class="form-control"
                               value="{{ old('payment_date', \Carbon\Carbon::parse($vendorPayment->payment_date)->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-select select2" required>
                            <option value="cash"         {{ old('payment_method', $vendorPayment->payment_method) === 'cash'         ? 'selected' : '' }}>Cash</option>
                            <option value="bank"         {{ old('payment_method', $vendorPayment->payment_method) === 'bank'         ? 'selected' : '' }}>Bank Transfer / Wire</option>
                            <option value="mobile_money" {{ old('payment_method', $vendorPayment->payment_method) === 'mobile_money' ? 'selected' : '' }}>Mobile Money</option>
                            <option value="cheque"       {{ old('payment_method', $vendorPayment->payment_method) === 'cheque'       ? 'selected' : '' }}>Cheque</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="account_id" class="form-label fw-semibold">Source Account (Deduct Balance) <span class="text-danger">*</span></label>
                        <select name="account_id" id="account_id" class="form-select select2" required>
                            <option value="" disabled>-- Select Source Account --</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" {{ old('account_id', $vendorPayment->account_id) == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }} - {{ ucfirst($account->account_type ?? $account->type ?? 'Asset') }} (Bal: ${{ number_format($account->balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('account_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="reference_number" class="form-label fw-semibold">Reference / Cheque Number</label>
                        <input type="text" name="reference_number" id="reference_number" class="form-control"
                               value="{{ old('reference_number', $vendorPayment->reference_number) }}"
                               placeholder="e.g. TXN-10928, CHQ-092">
                    </div>

                    <div class="col-md-6">
                        <label for="amount" class="form-label fw-semibold">Payment Amount ($) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0.01"
                                   value="{{ old('amount', $vendorPayment->amount) }}" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div id="outstanding-alert" class="alert alert-info w-100 mb-0 py-2 d-none">
                            <strong>Vendor Balance:</strong> $<span id="vendor-bal-span">0.00</span>
                        </div>
                    </div>

                    <div class="col-12 mt-3">
                        <label for="notes" class="form-label fw-semibold">Notes / Remarks</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3"
                                  placeholder="e.g. Paid balance invoice.">{{ old('notes', $vendorPayment->notes) }}</textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-warning fw-semibold px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Update Payment
                    </button>
                    <a href="{{ route('vendor_payments.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });

    let invoiceOptions = $('#purchase_invoice_id option').clone();

    function filterInvoices() {
        let vendorId = $('#vendor_id').val();
        let currentInvoiceId = $('#purchase_invoice_id').val();

        $('#purchase_invoice_id').empty();
        let defaultOpt = invoiceOptions.first().clone();
        $('#purchase_invoice_id').append(defaultOpt);

        if (vendorId) {
            invoiceOptions.each(function() {
                let optionVendorId = $(this).data('vendor-id');
                if (optionVendorId == vendorId) {
                    $('#purchase_invoice_id').append($(this).clone());
                }
            });

            let balance = parseFloat($('#vendor_id').find('option:selected').data('balance')) || 0;
            $('#vendor-bal-span').text(balance.toFixed(2));
            $('#outstanding-alert').removeClass('d-none');
        } else {
            $('#outstanding-alert').addClass('d-none');
        }

        if ($('#purchase_invoice_id option[value="' + currentInvoiceId + '"]').length > 0) {
            $('#purchase_invoice_id').val(currentInvoiceId).trigger('change.select2');
        } else {
            $('#purchase_invoice_id').val('').trigger('change.select2');
        }
    }

    $('#vendor_id').on('change', function() { filterInvoices(); });

    $('#purchase_invoice_id').on('change', function() {
        let outstanding = parseFloat($(this).find('option:selected').data('outstanding')) || 0;
        if (outstanding > 0) {
            $('#amount').val(outstanding.toFixed(2));
        }
    });

    // Run once on load to set up filters for the pre-selected vendor
    filterInvoices();
});
</script>
@endpush
