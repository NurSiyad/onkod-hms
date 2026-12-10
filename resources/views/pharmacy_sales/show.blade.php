@extends('layouts.app')

@section('title', 'Sale Receipt')

@php
    // --- 1. System Branding & Settings ---
    $hosLogo         = \App\Models\Setting::get('hospital_logo');
    $hosName         = \App\Models\Setting::get('hospital_name', 'Hospital Management System');
    $hosAddr         = \App\Models\Setting::get('hospital_address');
    $hosPhone        = \App\Models\Setting::get('hospital_phone');
    $hosEmail        = \App\Models\Setting::get('hospital_email');
    $hosWeb          = \App\Models\Setting::get('hospital_website');
    $customHeader    = \App\Models\Setting::get('print_header_text');
    $disclaimer      = \App\Models\Setting::get('print_disclaimer');
    $customFooter    = \App\Models\Setting::get('print_footer_text');
    $sysTitle        = \App\Models\Setting::get('system_title', 'HMS');

    // Visibility Toggles
    $printLogo       = \App\Models\Setting::get('print_show_logo', '1') == '1';
    $printName       = \App\Models\Setting::get('print_show_name', '1') == '1';
    $printAddress    = \App\Models\Setting::get('print_show_address', '1') == '1';
    $printContact    = \App\Models\Setting::get('print_show_contact', '1') == '1';

    // --- 2. Dynamic Theme Colors ---
    $themeAccent     = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $themeDark       = \App\Models\Setting::get('theme_primary_dark', '#0f2027');
    $themeLight      = \App\Models\Setting::get('theme_primary_light', '#18725a');

    // --- 3. Base64 Hospital Logo (Reliable Print / PDF Output) ---
    $logoBase64 = '';
    if ($hosLogo && file_exists(storage_path('app/public/' . $hosLogo))) {
        $ld = @file_get_contents(storage_path('app/public/' . $hosLogo));
        if ($ld) {
            $ext  = strtolower(pathinfo($hosLogo, PATHINFO_EXTENSION));
            $mime = match($ext) { 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/jpeg' };
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode($ld);
        }
    }

    $saleDateFormatted = \Carbon\Carbon::parse($pharmacySale->sale_date)->format('M d, Y — h:i A');
    $servedByName       = $pharmacySale->seller?->name ?? null;
    $paymentAccountName = $pharmacySale->account?->name ?? null;
@endphp

@section('content')
<div class="container py-4 rx-receipt-container">
    <!-- Screen-Only Action & Navigation Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <a href="{{ route('pharmacy_sales.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-receipt me-2" style="color: {{ $themeAccent }};"></i> Sale Receipt: {{ $pharmacySale->invoice_number }}
            </h2>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            @if(auth()->user()->canShowAction('pharmacy_sales.return'))
            <a href="{{ route('pharmacy_returns.create', ['sale_id' => $pharmacySale->id]) }}" class="btn btn-sm btn-warning shadow-sm">
                <i class="fa-solid fa-rotate-left me-1"></i> Return Items
            </a>
            @endif
            @php
                $outstanding = max(0, (float)$pharmacySale->total_amount - (float)$pharmacySale->paid_amount);
            @endphp
            @if($outstanding > 0 && !in_array($pharmacySale->status, ['cancelled', 'pending_approval']) && auth()->user()->canShowAction('pharmacy_sales.collect_payment'))
            <button type="button" class="btn btn-sm btn-success shadow-sm collect-payment-btn"
                    data-id="{{ $pharmacySale->id }}"
                    data-number="{{ $pharmacySale->invoice_number }}"
                    data-total="{{ number_format($pharmacySale->total_amount, 2) }}"
                    data-outstanding="{{ $outstanding }}"
                    data-url="{{ route('pharmacy_sales.collect_payment', $pharmacySale) }}">
                <i class="fa-solid fa-circle-dollar-to-slot me-1"></i> Collect Payment
            </button>
            @endif
            <button onclick="downloadPDF('printable-sale-receipt', 'Pharmacy_Receipt_{{ $pharmacySale->invoice_number }}.pdf')" class="btn btn-sm btn-danger-custom shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </button>
            <button onclick="window.print()" class="btn btn-sm btn-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Receipt
            </button>
        </div>
    </div>

    @if($pharmacySale->status === 'pending_approval')
        @php
            $pendingRxReq = \App\Models\DiscountRequest::where('pharmacy_sale_id', $pharmacySale->id)->latest()->first();
        @endphp
        <div class="alert alert-warning shadow-sm border-0 d-flex align-items-center mb-4 d-print-none">
            <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-warning"></i>
            <div>
                <h5 class="alert-heading fw-bold mb-1">Pending Discount Approval</h5>
                <p class="mb-0">
                    This pharmacy sale is currently <strong>Pending Discount Approval</strong>. 
                    @if($pendingRxReq)
                        A discount of <strong>${{ number_format($pendingRxReq->discount_amount, 2) }}</strong> ({{ $pendingRxReq->discount_percent }}%) was requested by <strong>{{ $pendingRxReq->requester?->name ?? 'Staff' }}</strong>.
                    @else
                        A discount of <strong>${{ number_format($pharmacySale->discount_amount, 2) }}</strong> was requested.
                    @endif
                    Stock has not been deducted and GL journal entries have not been posted. An authorized administrator must approve this request before dispensing or payment can proceed.
                </p>
            </div>
        </div>
    @endif

    <!-- ============================================================
         PRINTABLE PHARMACY RECEIPT (Benchmark Architecture & Design)
    ============================================================ -->
    <div class="card shadow-sm border-0 rounded-3 rx-receipt-card" id="printable-sale-receipt">
        <div class="card-body rx-receipt-body">

            <!-- 1. Hospital Header Block -->
            <div class="rx-header-block">
                <div class="rx-accent-bar"></div>
                <div class="rx-header-content">
                    <div class="rx-hospital-info">
                        @if($printLogo)
                            <div class="rx-logo-wrap">
                                @if($logoBase64)
                                    <img src="{{ $logoBase64 }}" alt="Hospital Logo" class="rx-logo-img">
                                @elseif($hosLogo)
                                    <img src="{{ asset('storage/' . $hosLogo) }}" alt="Hospital Logo" class="rx-logo-img">
                                @else
                                    <div class="rx-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                                @endif
                            </div>
                        @endif

                        <div class="rx-hospital-text">
                            @if($printName && $hosName)
                                <h1 class="rx-hospital-name">{{ $hosName }}</h1>
                            @endif
                            @if($printAddress && $hosAddr)
                                <div class="rx-detail-line"><i class="fa-solid fa-location-dot me-1"></i>{{ $hosAddr }}</div>
                            @endif
                            @if($printContact)
                                <div class="rx-detail-line">
                                    @if($hosPhone)<span><i class="fa-solid fa-phone me-1"></i>{{ $hosPhone }}</span>@endif
                                    @if($hosEmail)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $hosEmail }}</span>@endif
                                    @if($hosWeb)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $hosWeb }}</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($customHeader)
                    <div class="rx-custom-header-text">{!! nl2br(e($customHeader)) !!}</div>
                @endif
                <div class="rx-header-divider"></div>

                {{-- Pharmacy Receipt Heading (below divider) --}}
                <div class="rx-sale-heading">PHARMACY RECEIPT</div>
                <div class="rx-doc-meta-row">
                    <span class="rx-meta-date"><i class="fa-regular fa-calendar me-1"></i>Date: {{ $saleDateFormatted }}</span>
                    <span class="rx-meta-ref">
                        <strong>{{ $pharmacySale->invoice_number }}</strong>
                        @php
                            $pharmPaidAmt   = floatval($pharmacySale->paid_amount ?? 0);
                            $pharmTotalAmt  = floatval($pharmacySale->total_amount ?? 0);
                            $pharmIsCancelled = ($pharmacySale->status === 'cancelled');
                            $pharmIsPaid    = ($pharmPaidAmt >= $pharmTotalAmt && $pharmTotalAmt > 0);
                            $pharmIsPartial = ($pharmPaidAmt > 0 && $pharmPaidAmt < $pharmTotalAmt);
                        @endphp
                        @if($pharmacySale->status === 'pending_approval')
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1">
                                Pending Approval
                            </span>
                        @elseif($pharmIsCancelled)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 ms-1">
                                Cancelled
                            </span>
                        @elseif($pharmIsPaid)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1">
                                Paid
                            </span>
                        @elseif($pharmIsPartial)
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1">
                                Partial
                            </span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 ms-1">
                                Not Paid
                            </span>
                        @endif
                    </span>
                </div>
            </div>

            <!-- 2. Customer & Dispensing Metadata Grid (Benchmark 2-Column Cards) -->
            <div class="rx-info-grid">
                <!-- Customer Card -->
                <div class="rx-info-card rx-customer-card">
                    <div class="rx-card-header-label">
                        <span><i class="fa-solid fa-user me-1 text-theme"></i> CUSTOMER / PATIENT</span>
                        @if($pharmacySale->patient)
                            <span class="rx-meta-badge">{{ $pharmacySale->patient->patient_number ?: 'PT-' . str_pad($pharmacySale->patient->id, 5, '0', STR_PAD_LEFT) }}</span>
                        @endif
                    </div>
                    <div class="rx-card-name">
                        {{ $pharmacySale->patient ? ($pharmacySale->patient->first_name . ' ' . ($pharmacySale->patient->last_name ?? '')) : 'Walk-in Customer' }}
                    </div>
                    <div class="rx-card-meta-line">
                        @if($pharmacySale->patient?->phone)
                            <span><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $pharmacySale->patient->phone }}</span>
                        @endif
                        @if($pharmacySale->patient?->gender)
                            <span class="ms-2 badge bg-light text-dark border">{{ ucfirst($pharmacySale->patient->gender) }}</span>
                        @endif
                    </div>
                </div>

                <!-- Dispensing / Provider Card -->
                <div class="rx-info-card pos-dispensed-card">
                    <div class="rx-card-header-label">
                        <span><i class="fa-solid fa-pills me-1 text-theme"></i> DISPENSED BY &amp; PAYMENT</span>
                        @if($paymentAccountName)
                            <span class="rx-meta-badge">{{ $paymentAccountName }}</span>
                        @endif
                    </div>
                    <div class="rx-card-name">
                        @if($servedByName)
                            {{ $servedByName }}
                        @else
                            Pharmacy Staff
                        @endif
                    </div>
                    <div class="rx-card-meta-line">
                        @if($servedByName)
                            <span><i class="fa-solid fa-user-doctor me-1 text-muted"></i>Dispensing Pharmacist</span>
                        @endif
                        @if($paymentAccountName)
                            <span class="ms-2"><i class="fa-solid fa-wallet me-1 text-muted"></i>Account: {{ $paymentAccountName }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 3. Dispensed Medicines Table -->
            <div class="rx-section">
                <div class="rx-section-title-wrap">
                    <h4 class="rx-section-title"><i class="fa-solid fa-prescription-bottle-medical me-2 text-theme"></i> Dispensed Medications</h4>
                </div>

                <div class="rx-table-wrapper mb-3">
                    <table class="rx-print-table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 32px;" class="text-center rx-col-num">#</th>
                                <th class="rx-col-med">Medicine &amp; Description</th>
                                <th style="width: 60px;" class="text-center rx-col-qty">Qty</th>
                                <th style="width: 95px;" class="text-end rx-col-price">Unit Price</th>
                                <th style="width: 105px;" class="text-end rx-col-subtotal">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pharmacySale->items as $idx => $item)
                            <tr>
                                <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $item->medicine->name ?? 'N/A' }}</div>
                                    @if($item->medicine?->strength || $item->medicine?->form)
                                        <div class="small text-muted">{{ $item->medicine->strength }} {{ $item->medicine->form }}</div>
                                    @endif
                                </td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="text-end text-dark">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-end fw-bold text-dark">${{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- 4. Financial Summary & Totals Box -->
                <div class="row justify-content-end mb-4">
                    <div class="col-md-6 col-lg-5">
                        <div class="rx-totals-box">
                            <div class="rx-totals-row">
                                <span class="text-muted fw-semibold">Subtotal:</span>
                                <span class="text-dark fw-bold">${{ number_format($pharmacySale->total_amount - $pharmacySale->tax_amount + $pharmacySale->discount_amount, 2) }}</span>
                            </div>
                            @if($pharmacySale->discount_amount > 0)
                            <div class="rx-totals-row">
                                <span class="text-muted fw-semibold">Discount:</span>
                                <span class="text-success fw-bold">- ${{ number_format($pharmacySale->discount_amount, 2) }}</span>
                            </div>
                            @endif
                            @if($pharmacySale->tax_amount > 0)
                            <div class="rx-totals-row">
                                <span class="text-muted fw-semibold">Tax ({{ number_format($pharmacySale->tax_percent, 1) }}%):</span>
                                <span class="text-dark fw-bold">+ ${{ number_format($pharmacySale->tax_amount, 2) }}</span>
                            </div>
                            @endif
                            <div class="rx-totals-row rx-grand-total">
                                <span class="fw-bold">Total Amount:</span>
                                <span class="fw-bold">${{ number_format($pharmacySale->total_amount, 2) }}</span>
                            </div>
                            <div class="rx-totals-row">
                                <span class="text-muted fw-semibold">Amount Paid:</span>
                                <span class="text-success fw-bold">${{ number_format($pharmacySale->paid_amount, 2) }}</span>
                            </div>
                            @if($pharmacySale->total_amount - $pharmacySale->paid_amount > 0)
                            <div class="rx-totals-row rx-balance-due">
                                <span class="fw-bold text-danger">Outstanding Balance:</span>
                                <span class="fw-bold text-danger">${{ number_format($pharmacySale->total_amount - $pharmacySale->paid_amount, 2) }}</span>
                            </div>
                            @else
                            <div class="rx-totals-row rx-fully-paid">
                                <span class="fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i> Balance Due:</span>
                                <span class="fw-bold text-success">$0.00</span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Shared Print Footer -->
            @include('partials.print_footer')
        </div>
    </div>

    @if($pharmacySale->returns && $pharmacySale->returns->count() > 0)
    <div class="card shadow-sm border-0 rounded-3 mt-4 d-print-none">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-rotate-left text-warning me-2"></i> Linked Customer Returns ({{ $pharmacySale->returns->count() }})
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Return #</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Returned Value</th>
                            <th>Refund Amount</th>
                            <th>Refund Method</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pharmacySale->returns as $ret)
                        <tr>
                            <td class="ps-3 fw-bold text-primary">{{ $ret->return_number }}</td>
                            <td>{{ \Carbon\Carbon::parse($ret->return_date)->format('M d, Y') }}</td>
                            <td>
                                <span class="badge bg-success">Completed</span>
                            </td>
                            <td class="fw-bold">${{ number_format($ret->total_amount, 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($ret->refund_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-secondary text-uppercase">{{ $ret->refund_type }}</span>
                                @if($ret->refundAccount)
                                    <small class="text-muted d-block">{{ $ret->refundAccount->name }}</small>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('pharmacy_returns.show', $ret) }}" class="btn btn-sm btn-light border text-primary" title="View Return">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="{{ route('pharmacy_returns.print', $ret) }}" class="btn btn-sm btn-light border text-dark" title="Print Return Voucher">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- ── Payment Receipt History ────────────────────────────────── --}}
    <div class="card shadow-sm border-0 rounded-3 mt-4 d-print-none">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-money-bill-transfer text-success me-2"></i> Payment Receipts ({{ $payments->count() }})
            </h5>
            @php $showOutstanding = max(0, (float)$pharmacySale->total_amount - (float)$pharmacySale->paid_amount); @endphp
            @if($showOutstanding > 0 && $pharmacySale->status !== 'cancelled' && auth()->user()->canShowAction('pharmacy_sales.collect_payment'))
            <button type="button" class="btn btn-sm btn-success collect-payment-btn"
                    data-id="{{ $pharmacySale->id }}"
                    data-number="{{ $pharmacySale->invoice_number }}"
                    data-total="{{ number_format($pharmacySale->total_amount, 2) }}"
                    data-outstanding="{{ $showOutstanding }}"
                    data-url="{{ route('pharmacy_sales.collect_payment', $pharmacySale) }}">
                <i class="fa-solid fa-circle-dollar-to-slot me-1"></i> Collect Payment (${{ number_format($showOutstanding, 2) }} outstanding)
            </button>
            @endif
        </div>
        <div class="card-body p-0">
            @if($payments->isEmpty())
                <div class="text-center py-4 text-muted small">
                    <i class="fa-solid fa-receipt me-1"></i> No payment receipts recorded for this sale.
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date &amp; Time</th>
                            <th>RV #</th>
                            <th>Account</th>
                            <th>Description / Method</th>
                            <th class="text-end pe-3">Amount</th>
                            <th>Recorded By</th>
                            <th class="text-end d-print-none pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pmt)
                        <tr id="payment-{{ $pmt->id }}">
                            <td class="ps-3 small">{{ $pmt->created_at->format('M d, Y h:i A') }}</td>
                            <td><span class="badge bg-light text-dark border fw-bold">{{ $pmt->rv_number ?? '—' }}</span></td>
                            <td class="fw-semibold">{{ $pmt->account->name ?? 'N/A' }}</td>
                            <td class="small text-muted">{{ $pmt->description ?: '—' }}</td>
                            <td class="text-end fw-bold text-success pe-3">${{ number_format($pmt->amount, 2) }}</td>
                            <td class="small">{{ $pmt->creator->name ?? 'System' }}</td>
                            <td class="text-end d-print-none pe-3">
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('pharmacy_sales.collect_payment', 'pharmacy_sales.edit'))
                                <a href="{{ route('pharmacy_sales.payment.edit', [$pharmacySale, $pmt]) }}" class="btn btn-sm btn-light border text-warning py-0 px-2" title="Edit Payment Transaction">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                @endif
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('pharmacy_sales.collect_payment', 'pharmacy_sales.delete'))
                                <form action="{{ route('pharmacy_sales.payment.destroy', [$pharmacySale, $pmt]) }}" method="POST" class="d-inline delete-payment-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-sm btn-light border text-danger py-0 px-2 confirm-delete-payment-btn" title="Delete Payment Transaction">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>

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

    // Delete payment confirmation (#3)
    $(document).on('click', '.confirm-delete-payment-btn', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        Swal.fire({
            title: 'Delete Payment Transaction?',
            text: 'This will reverse the payment from the account balance and update the pharmacy sale ledger accordingly.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Delete Payment',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});
</script>
@endpush

<style>
/* ─── Variables & Benchmark Theme Settings ─────────────────────── */
:root {
    --rx-theme: {{ $themeAccent }};
    --rx-dark: {{ $themeDark }};
    --rx-light: {{ $themeLight }};
    --rx-border: #dde1e7;
    --rx-text: #000000;
    --rx-muted: #374151;
    --rx-bg-light: #f8fafc;
}

.text-theme { color: var(--rx-theme) !important; }

/* ─── Main Document Card Presentation ─────────────────────────── */
.rx-receipt-body {
    padding: 2.25rem 2.5rem;
    color: var(--rx-text);
    background: #ffffff;
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

#printable-sale-receipt {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* ─── Header Block ────────────────────────────────────────────── */
.rx-header-block {
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-accent-bar {
    height: 4px;
    background: linear-gradient(90deg, var(--rx-theme) 0%, var(--rx-light) 50%, var(--rx-theme) 100%);
    border-radius: 2px;
    margin-bottom: 0.85rem;
}

.rx-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.rx-hospital-info {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1;
    min-width: 0;
}

.rx-logo-wrap {
    flex-shrink: 0;
    max-height: 74px;
    max-width: 170px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.rx-logo-img {
    max-height: 74px !important;
    max-width: 170px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block !important;
}

.rx-logo-fallback {
    font-size: 2.8rem;
    color: var(--rx-theme);
    line-height: 1;
}

.rx-hospital-text {
    flex: 1;
    min-width: 0;
}

.rx-hospital-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--rx-dark);
    margin: 0 0 .2rem 0;
    line-height: 1.2;
}

.rx-detail-line {
    font-size: 14px;
    color: var(--rx-muted);
    margin: .15rem 0 0 0;
    line-height: 1.35;
}

/* ─── Pharmacy Receipt Heading & Meta Row (below divider) ─────── */
.rx-sale-heading {
    font-size: 22px;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--rx-dark);
    margin-top: 0.55rem;
    margin-bottom: 0.2rem;
}

.rx-doc-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: var(--rx-muted);
    margin-bottom: 0.25rem;
}

.rx-meta-date {
    /* left-aligned by flex default */
}

.rx-meta-ref {
    font-weight: 600;
    color: var(--rx-dark);
    text-align: right;
}

.rx-custom-header-text {
    margin-top: 0.5rem;
    padding: 0.35rem 0.65rem;
    background: var(--rx-bg-light);
    border: 1px solid var(--rx-border);
    border-radius: 4px;
    font-size: 0.8rem;
    text-align: center;
    color: var(--rx-muted);
}

.rx-header-divider {
    height: 2px;
    background: linear-gradient(90deg, var(--rx-theme) 0%, var(--rx-border) 100%);
    margin-top: 0.75rem;
    border-radius: 1px;
}

/* ─── Customer & Reference Grid ───────────────────────────────── */
.rx-info-grid {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-info-card {
    border: 1.5px solid var(--rx-border);
    border-radius: 8px;
    padding: 0.65rem 0.85rem;
    background: #ffffff;
}

.rx-card-header-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--rx-muted);
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}

.rx-meta-badge {
    background: var(--rx-bg-light);
    border: 1px solid var(--rx-border);
    border-radius: 4px;
    padding: 1px 6px;
    font-size: 11px;
    font-weight: 700;
    color: var(--rx-dark);
}

.rx-card-name {
    font-size: 16px;
    font-weight: 700;
    color: var(--rx-text);
    line-height: 1.25;
    margin-bottom: 0.2rem;
}

.rx-card-meta-line {
    font-size: 14px;
    color: var(--rx-muted);
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.2rem 0.5rem;
}

/* ─── Section Header ──────────────────────────────────────────── */
.rx-section {
    margin-bottom: 1.15rem;
}

.rx-section-title-wrap {
    margin-bottom: 0.5rem;
}

.rx-section-title {
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--rx-dark);
    margin: 0;
}

/* ─── Print Tables ────────────────────────────────────────────── */
.rx-table-wrapper {
    border: 1.5px solid var(--rx-border);
    border-radius: 6px;
    overflow: hidden;
}

.rx-print-table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: collapse;
}

.rx-print-table thead {
    background: var(--rx-bg-light);
    border-bottom: 2px solid var(--rx-border);
}

.rx-print-table thead th {
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rx-muted);
    padding: 0.55rem 0.75rem;
    border: none;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rx-print-table tbody td {
    padding: 0.55rem 0.75rem;
    border-top: 1px solid var(--rx-border);
    font-size: 14px;
    color: var(--rx-text);
}

/* ─── Totals Box ──────────────────────────────────────────────── */
.rx-totals-box {
    border: 1.5px solid var(--rx-border);
    border-radius: 8px;
    padding: 0.75rem 1rem;
    background: var(--rx-bg-light);
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.rx-totals-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.25rem 0;
    font-size: 14px;
}

.rx-grand-total {
    border-top: 2px solid var(--rx-border);
    border-bottom: 1.5px solid var(--rx-border);
    padding: 0.5rem 0;
    margin: 0.25rem 0;
    font-size: 14px;
    font-weight: 700;
    color: var(--rx-dark);
}

.rx-balance-due {
    background: rgba(220, 53, 69, 0.08);
    border-radius: 4px;
    padding: 0.4rem 0.6rem;
    margin-top: 0.35rem;
}

.rx-fully-paid {
    background: rgba(25, 135, 84, 0.08);
    border-radius: 4px;
    padding: 0.4rem 0.6rem;
    margin-top: 0.35rem;
}

/* ─── Print Styles (Exclusively for window.print()) ────────────── */
@media print {
    *, *::before, *::after {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Scrollbar suppression across all engines */
    ::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    * {
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    #sidebarMenu, #sidebarOverlay, .sidebar,
    #app > nav, .navbar, .topbar, header, footer,
    .d-print-none, .btn, .modal, .modal-backdrop,
    .dropdown-menu, .alert {
        display: none !important;
    }

    body, html {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        overflow-x: visible !important;
        overflow-y: visible !important;
    }
    #app, #app > main,
    #app > main > .container,
    #app > main > .container > .row,
    main.col-md-9,
    main.col-lg-10,
    main.ms-sm-auto,
    .container.rx-receipt-container,
    .container.py-4 {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        overflow-x: visible !important;
        overflow-y: visible !important;
        display: block !important;
        flex: none !important;
    }

    @page {
        margin: 5mm 6mm !important;
    }

    #printable-sale-receipt {
        display: block !important;
        position: relative !important;
        container-type: size !important;
        height: 100vh !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow: visible !important;
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        margin: 0 !important;
        padding: 2mm 3mm !important;
        background: #ffffff !important;
        color: #000000 !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 12.5px !important;
        line-height: 1.45 !important;
    }
    #printable-sale-receipt .card-body {
        padding: 0 !important;
        overflow: visible !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

    .rx-receipt-body {
        padding: 0 !important;
    }

    #printable-sale-receipt,
    #printable-sale-receipt * {
        color: #000000 !important;
    }

    #printable-sale-receipt .rx-logo-wrap,
    #printable-sale-receipt .rx-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }

    #printable-sale-receipt .rx-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-sale-receipt .rx-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-sale-receipt .rx-sale-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-sale-receipt .rx-doc-meta-row,
    #printable-sale-receipt .rx-meta-date,
    #printable-sale-receipt .rx-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-sale-receipt .rx-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    #printable-sale-receipt .rx-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-sale-receipt .rx-section-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-print-table thead th {
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 3.5px 7px !important;
    }
    #printable-sale-receipt .rx-print-table tbody td {
        font-size: 12px !important;
        font-weight: 400 !important;
        padding: 3.5px 7px !important;
    }
    #printable-sale-receipt .rx-totals-row {
        font-size: 12px !important;
    }
    #printable-sale-receipt .rx-grand-total {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .print-footer,
    #printable-sale-receipt .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }
    #printable-sale-receipt .rx-sig-name,
    #printable-sale-receipt .sig-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-sig-role,
    #printable-sale-receipt .rx-sig-date,
    #printable-sale-receipt .sig-role,
    #printable-sale-receipt .sig-date {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    /* Print-Only: Dispensed By Card Hidden & Customer Card Expanded */
    #printable-sale-receipt .rx-info-grid {
        grid-template-columns: 1fr !important;
    }
    #printable-sale-receipt .pos-dispensed-card {
        display: none !important;
    }

    .rx-header-block,
    .rx-info-grid,
    .rx-totals-box,
    .print-footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .rx-table-wrapper {
        overflow: visible !important;
        overflow-x: visible !important;
        overflow-y: visible !important;
    }
    table {
        width: 100% !important;
        border-collapse: collapse !important;
    }
    table thead {
        display: table-header-group !important;
    }
    table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    /* ── A5 Landscape spacing recovery: collapse Bootstrap mb-4 on totals wrapper ── */
    #printable-sale-receipt .row.justify-content-end.mb-4 {
        margin-bottom: 0.5rem !important;
    }

    /* ── Reduce section bottom margin in print to avoid orphan lines ── */
    #printable-sale-receipt .rx-section {
        margin-bottom: 0.65rem !important;
    }
    #printable-sale-receipt .rx-header-block {
        margin-bottom: 0.65rem !important;
    }
    #printable-sale-receipt .rx-info-grid {
        margin-bottom: 0.65rem !important;
    }

    /* ── Reduce print-footer top spacing so last footer line stays on page 1 ── */
    .rx-receipt-body .print-footer {
        margin-top: 0.75rem !important;
        padding-top: 0.5rem !important;
    }
    .print-footer.mt-4 {
        margin-top: 0.75rem !important;
    }
    .print-footer.pt-3 {
        padding-top: 0.5rem !important;
    }

    /* ─── Adaptive Typography: 4 Distinct Paper Modes ───────────── */
    /* Mode 1: A5 Landscape */
    @container (min-width: 170mm) and (max-width: 239mm) and (max-height: 220mm) {
        #printable-sale-receipt {
            font-size: 12px !important;
            padding: 2mm 3mm !important;
        }
        #printable-sale-receipt .rx-logo-wrap,
        #printable-sale-receipt .rx-logo-img {
            max-height: 60px !important;
            max-width: 145px !important;
        }
        #printable-sale-receipt .rx-hospital-name {
            font-size: 22px !important;
            font-weight: 700 !important;
            margin-bottom: 0.10rem !important;
        }
        #printable-sale-receipt .rx-detail-line {
            font-size: 12px !important;
            font-weight: 400 !important;
            line-height: 1.25 !important;
        }
        #printable-sale-receipt .rx-sale-heading {
            font-size: 18px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-sale-receipt .rx-doc-meta-row,
        #printable-sale-receipt .rx-meta-date,
        #printable-sale-receipt .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-card-header-label {
            font-size: 11px !important;
            font-weight: 600 !important;
        }
        #printable-sale-receipt .rx-card-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-card-meta-line {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-section-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-print-table thead th {
            font-size: 12px !important;
            font-weight: 700 !important;
            padding: 3.5px 7px !important;
        }
        #printable-sale-receipt .rx-print-table tbody td {
            font-size: 12px !important;
            font-weight: 400 !important;
            padding: 3.5px 7px !important;
        }
        #printable-sale-receipt .rx-totals-row {
            font-size: 12px !important;
        }
        #printable-sale-receipt .rx-grand-total {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .print-footer,
        #printable-sale-receipt .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-sig-name,
        #printable-sale-receipt .sig-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-sig-role,
        #printable-sale-receipt .rx-sig-date,
        #printable-sale-receipt .sig-role,
        #printable-sale-receipt .sig-date {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 2: A4 Portrait */
    @container (min-width: 170mm) and (min-height: 240mm) {
        #printable-sale-receipt {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-sale-receipt .rx-logo-wrap,
        #printable-sale-receipt .rx-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-sale-receipt .rx-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-sale-receipt .rx-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-sale-receipt .rx-sale-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-sale-receipt .rx-doc-meta-row,
        #printable-sale-receipt .rx-meta-date,
        #printable-sale-receipt .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-sale-receipt .rx-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-print-table thead th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-sale-receipt .rx-print-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-sale-receipt .rx-totals-row {
            font-size: 14px !important;
        }
        #printable-sale-receipt .rx-grand-total {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .print-footer,
        #printable-sale-receipt .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 3: A4 Landscape */
    @container (min-width: 240mm) {
        #printable-sale-receipt {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-sale-receipt .rx-logo-wrap,
        #printable-sale-receipt .rx-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-sale-receipt .rx-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-sale-receipt .rx-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-sale-receipt .rx-sale-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-sale-receipt .rx-doc-meta-row,
        #printable-sale-receipt .rx-meta-date,
        #printable-sale-receipt .rx-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-sale-receipt .rx-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-sale-receipt .rx-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .rx-print-table thead th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-sale-receipt .rx-print-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-sale-receipt .rx-totals-row {
            font-size: 14px !important;
        }
        #printable-sale-receipt .rx-grand-total {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-sale-receipt .print-footer,
        #printable-sale-receipt .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }
}

/* ─── Reliable A4 Print Overrides ─── */
@media print and (min-width: 185mm) and (max-width: 215mm) and (orientation: portrait) {
    #printable-sale-receipt .rx-logo-wrap,
    #printable-sale-receipt .rx-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-sale-receipt .rx-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-sale-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-detail-line,
    #printable-sale-receipt .rx-card-meta-line,
    #printable-sale-receipt .rx-print-table tbody td,
    #printable-sale-receipt .rx-totals-row {
        font-size: 14px !important;
    }
    #printable-sale-receipt .rx-card-name,
    #printable-sale-receipt .rx-section-title,
    #printable-sale-receipt .rx-grand-total {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-print-table thead th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
}

@media print and (min-width: 265mm) {
    #printable-sale-receipt .rx-logo-wrap,
    #printable-sale-receipt .rx-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-sale-receipt .rx-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-sale-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-detail-line,
    #printable-sale-receipt .rx-card-meta-line,
    #printable-sale-receipt .rx-print-table tbody td,
    #printable-sale-receipt .rx-totals-row {
        font-size: 14px !important;
    }
    #printable-sale-receipt .rx-card-name,
    #printable-sale-receipt .rx-section-title,
    #printable-sale-receipt .rx-grand-total {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-sale-receipt .rx-print-table thead th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
}

/* ─── html2pdf Mode (.pdf-mode) ────────────────────────────────── */
.pdf-mode #printable-sale-receipt {
    box-shadow: none !important;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
}
.pdf-mode #printable-sale-receipt .card-body {
    padding: 2mm 3mm !important;
}
.pdf-mode .rx-table-wrapper {
    overflow: visible !important;
}
</style>
@endsection
