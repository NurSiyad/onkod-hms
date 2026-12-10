@extends('layouts.app')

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

    // --- 4. Doctor Name Resolution ---
    $doctorName = null;
    if ($bill->appointment && $bill->appointment->staff) {
        $s = $bill->appointment->staff;
        $doctorName = trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? ''));
    }
@endphp

@section('content')
<div class="container-fluid py-4 bill-page-container">
    <!-- Screen-Only Action & Navigation Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <a href="{{ route('bills.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Billing
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-invoice me-2" style="color: {{ $themeAccent }};"></i> Invoice #{{ $bill->bill_number }}
            </h2>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            @if(!in_array($bill->payment_status, ['paid', 'pending_approval', 'cancelled', 'rejected']) && auth()->user()->canShowAction('billing.record_payment'))
                @if($bill->patient_balance > 0)
                <button type="button" class="btn btn-sm btn-success shadow-sm collect-payment-btn" 
                        data-id="{{ $bill->id }}" 
                        data-number="{{ $bill->bill_number }}"
                        data-total="{{ number_format($bill->total, 2) }}"
                        data-outstanding="{{ $bill->patient_balance }}"
                        data-is-insured="{{ $bill->is_insured ? '1' : '0' }}"
                        data-insurer-balance="{{ number_format($bill->insurer_balance, 2, '.', '') }}"
                        data-url="{{ route('bills.pay', $bill) }}">
                    <i class="fa-solid fa-circle-check me-1"></i> {{ $bill->is_insured ? 'Collect Patient Share' : 'Collect Payment' }}
                </button>
                @elseif($bill->is_insured && $bill->insurer_balance > 0)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                    <i class="fa-solid fa-shield-halved me-1"></i> Patient Share Settled — Insurer AR: ${{ number_format($bill->insurer_balance, 2) }}
                </span>
                @endif
            @endif
            @if(auth()->user()->canShowAction('billing.download_pdf'))
            <button onclick="downloadPDF('printable-invoice', 'Invoice_{{ $bill->bill_number }}.pdf')" class="btn btn-sm btn-danger-custom shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </button>
            @endif
            @if(auth()->user()->canShowAction('billing.print'))
            <button onclick="window.print()" class="btn btn-sm btn-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Invoice
            </button>
            @endif
        </div>
    </div>

    @if($bill->payment_status === 'pending_approval')
        @php
            $pendingReq = \App\Models\DiscountRequest::where('bill_id', $bill->id)->latest()->first();
        @endphp
        <div class="alert alert-warning shadow-sm border-0 d-flex align-items-center mb-4 d-print-none">
            <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-warning"></i>
            <div>
                <h5 class="alert-heading fw-bold mb-1">Pending Discount Approval</h5>
                <p class="mb-0">
                    This invoice is currently <strong>Pending Discount Approval</strong>. 
                    @if($pendingReq)
                        A discount of <strong>${{ number_format($pendingReq->discount_amount, 2) }}</strong> ({{ $pendingReq->discount_percent }}%) was requested by <strong>{{ $pendingReq->requester?->name ?? 'Staff' }}</strong>.
                    @endif
                    Financial GL journal entries have not been posted and payments cannot be collected until an authorized administrator approves this discount request.
                </p>
            </div>
        </div>
    @endif

    <!-- ============================================================
         PRINTABLE INVOICE DOCUMENT (Benchmark Architecture & Design)
    ============================================================ -->
    <div class="card shadow-sm border-0 rounded-3 bill-main-card" id="printable-invoice">
        <div class="card-body bill-card-body">

            <!-- 1. Hospital Header Block -->
            <div class="bill-header-block">
                <div class="bill-accent-bar"></div>
                <div class="bill-header-content">
                    <div class="bill-hospital-info">
                        @if($printLogo)
                            <div class="bill-logo-wrap">
                                @if($logoBase64)
                                    <img src="{{ $logoBase64 }}" alt="Hospital Logo" class="bill-logo-img">
                                @elseif($hosLogo)
                                    <img src="{{ asset('storage/' . $hosLogo) }}" alt="Hospital Logo" class="bill-logo-img">
                                @else
                                    <div class="bill-logo-fallback"><i class="fa-solid fa-hospital"></i></div>
                                @endif
                            </div>
                        @endif

                        <div class="bill-hospital-text">
                            @if($printName && $hosName)
                                <h1 class="bill-hospital-name">{{ $hosName }}</h1>
                            @endif
                            @if($printAddress && $hosAddr)
                                <div class="bill-detail-line"><i class="fa-solid fa-location-dot me-1"></i>{{ $hosAddr }}</div>
                            @endif
                            @if($printContact)
                                <div class="bill-detail-line">
                                    @if($hosPhone)<span><i class="fa-solid fa-phone me-1"></i>{{ $hosPhone }}</span>@endif
                                    @if($hosEmail)<span class="ms-2"><i class="fa-solid fa-envelope me-1"></i>{{ $hosEmail }}</span>@endif
                                    @if($hosWeb)<span class="ms-2"><i class="fa-solid fa-globe me-1"></i>{{ $hosWeb }}</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($customHeader)
                    <div class="bill-custom-header-text">{!! nl2br(e($customHeader)) !!}</div>
                @endif
                <div class="bill-header-divider"></div>

                {{-- Invoice Heading (below divider) --}}
                <div class="bill-report-heading">INVOICE</div>
                <div class="bill-doc-meta-row">
                    <span class="bill-meta-date">
                        <i class="fa-regular fa-calendar me-1"></i>Date: {{ $bill->created_at->format('F d, Y') }}
                        @if($bill->due_date)
                            <span class="d-print-none">&nbsp;&bull;&nbsp;Due: {{ $bill->due_date->format('F d, Y') }}</span>
                        @endif
                    </span>
                    <span class="bill-meta-ref">
                        <strong>{{ $bill->bill_number }}</strong>
                        @if($bill->payment_status === 'paid')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1"><i class="fa-solid fa-check me-1"></i>Paid</span>
                        @elseif($bill->payment_status === 'partial')
                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 ms-1"><i class="fa-solid fa-circle-half-stroke me-1"></i>Partial</span>
                        @elseif($bill->payment_status === 'pending_approval')
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 ms-1"><i class="fa-solid fa-clock me-1"></i>Pending Approval</span>
                        @elseif($bill->payment_status === 'rejected')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 ms-1"><i class="fa-solid fa-ban me-1"></i>Rejected</span>
                        @elseif($bill->payment_status === 'cancelled')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 ms-1"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 ms-1"><i class="fa-solid fa-clock me-1"></i>Unpaid</span>
                        @endif
                    </span>
                </div>
            </div>

            <!-- 2. Patient & Billing Information Grid (Benchmark 2-Column Cards) -->
            <div class="bill-info-grid">
                <!-- Patient Card -->
                <div class="bill-info-card">
                    <div class="bill-card-header-label">
                        <span><i class="fa-solid fa-user me-1 text-theme"></i> PATIENT INFORMATION<span class="d-print-none"> (BILL TO)</span></span>
                        @if($bill->patient)
                            <span class="bill-meta-badge">{{ $bill->patient->patient_number ?: 'PT-' . str_pad($bill->patient->id, 5, '0', STR_PAD_LEFT) }}</span>
                        @endif
                    </div>
                    <div class="bill-card-name">{{ $bill->patient->first_name }} {{ $bill->patient->last_name ?? '' }}</div>
                    <div class="bill-card-meta-line">
                        @if($bill->patient?->phone)
                            <span><i class="fa-solid fa-phone me-1 text-muted"></i>{{ $bill->patient->phone }}</span>
                        @endif
                        @if($bill->patient?->email)
                            <span class="ms-2"><i class="fa-solid fa-envelope me-1 text-muted"></i>{{ $bill->patient->email }}</span>
                        @endif
                        @if($bill->patient?->gender)
                            <span class="ms-2 badge bg-light text-dark border">{{ ucfirst($bill->patient->gender) }}</span>
                        @endif
                    </div>
                </div>

                <!-- Reference & Provider Card -->
                <div class="bill-info-card">
                    <div class="bill-card-header-label">
                        <span><i class="fa-solid fa-file-lines me-1 text-theme"></i> REFERENCE &amp; PROVIDER</span>
                        @if($bill->serial_number)
                            <span class="bill-meta-badge">SN: #{{ $bill->serial_number }}</span>
                        @endif
                    </div>
                    <div class="bill-card-name">
                        @if($doctorName)
                            Dr. {{ $doctorName }}
                        @else
                            Hospital Direct Services
                        @endif
                    </div>
                    <div class="bill-card-meta-line">
                        @if($doctorName)
                            <span><i class="fa-solid fa-user-doctor me-1 text-muted"></i>Attending Physician</span>
                        @endif
                        @if($bill->appointment_id)
                            <span class="ms-2"><i class="fa-regular fa-calendar-check me-1 text-muted"></i>APT-{{ $bill->appointment_id }}</span>
                        @endif
                        @if($bill->payment_method)
                            <span class="ms-2 badge bg-light text-dark border d-print-none">via {{ str_replace('_',' ', ucfirst($bill->payment_method)) }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 3. Billed Services & Items Table -->
            <div class="bill-section">
                <div class="bill-section-title-wrap">
                    <h4 class="bill-section-title"><i class="fa-solid fa-list-check me-2 text-theme"></i> Billed Services &amp; Fees</h4>
                </div>

                @php
                    $invoiceItems = [];
                    $rawNotes = $bill->notes;
                    if ($bill->notes && str_starts_with($bill->notes, '{') && str_ends_with($bill->notes, '}')) {
                        $decoded = json_decode($bill->notes, true);
                        if ($decoded && isset($decoded['items'])) {
                            $invoiceItems = $decoded['items'];
                            $rawNotes = $decoded['raw_notes'] ?? '';
                        }
                    }
                @endphp

                <div class="bill-table-wrapper mb-3">
                    <table class="bill-print-table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 42px;" class="text-center">#</th>
                                <th>Item / Service Description</th>
                                <th style="width: 180px;" class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($invoiceItems))
                                @foreach($invoiceItems as $idx => $item)
                                <tr>
                                    <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item['name'] }}</div>
                                        @if(!empty($item['type']))
                                            <span class="badge bg-light text-secondary border small">{{ ucfirst(str_replace('_', ' ', $item['type'])) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-dark">${{ number_format($item['amount'], 2) }}</td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-center text-muted fw-semibold">1</td>
                                    <td>
                                        <div class="fw-bold text-dark">Hospital Services / Consultation</div>
                                        @if($bill->appointment)
                                            <div class="small text-muted mt-1"><i class="fa-regular fa-calendar me-1"></i>Appointment on {{ \Carbon\Carbon::parse($bill->appointment->appointment_date)->format('M d, Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-dark">${{ number_format($bill->amount, 2) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- 4. Financial Summary & Totals Box (Right Aligned, High Readability) -->
                <div class="row justify-content-end mb-4">
                    <div class="col-md-6 col-lg-5">
                        <div class="bill-totals-box">
                            @if($bill->discount > 0)
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Discount:</span>
                                <span class="text-success fw-bold">- ${{ number_format($bill->discount, 2) }}</span>
                            </div>
                            @endif
                            @if($bill->tax > 0)
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Tax:</span>
                                <span class="text-dark fw-bold">+ ${{ number_format($bill->tax, 2) }}</span>
                            </div>
                            @endif
                            <div class="bill-totals-row bill-grand-total">
                                <span class="fw-bold">Total Payable:</span>
                                <span class="fw-bold">${{ number_format($bill->total, 2) }}</span>
                            </div>
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">{{ $bill->is_insured ? 'Patient Paid:' : 'Total Paid:' }}</span>
                                <span class="text-success fw-bold">${{ number_format($bill->paid_amount, 2) }}</span>
                            </div>
                            @if($bill->is_insured)
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Patient Share (Copay):</span>
                                <span class="text-dark fw-semibold">${{ number_format($bill->patient_copay, 2) }}</span>
                            </div>
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Patient Balance Due:</span>
                                <span class="fw-bold {{ $bill->patient_balance > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($bill->patient_balance, 2) }}</span>
                            </div>
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Insurer Share / Settled:</span>
                                <span class="text-primary fw-semibold">${{ number_format($bill->insurer_share, 2) }} / ${{ number_format($bill->insurer_settled_amount, 2) }}</span>
                            </div>
                            <div class="bill-totals-row">
                                <span class="text-muted fw-semibold">Insurer Balance Due:</span>
                                <span class="fw-bold {{ $bill->insurer_balance > 0 ? 'text-primary' : 'text-success' }}">${{ number_format($bill->insurer_balance, 2) }}</span>
                            </div>
                            @endif
                            @if($bill->outstanding_balance > 0)
                            <div class="bill-totals-row bill-balance-due">
                                <span class="fw-bold text-danger">{{ $bill->is_insured ? 'Combined Outstanding:' : 'Outstanding Balance:' }}</span>
                                <span class="fw-bold text-danger">${{ number_format($bill->outstanding_balance, 2) }}</span>
                            </div>
                            @else
                            <div class="bill-totals-row bill-fully-paid">
                                <span class="fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i> Balance Due:</span>
                                <span class="fw-bold text-success">$0.00</span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Payment History Ledger (Screen Only - Hidden in Print) -->
            @if(!$payments->isEmpty())
            <div class="bill-section bill-payment-history-section d-print-none">
                <div class="bill-section-title-wrap">
                    <h4 class="bill-section-title"><i class="fa-solid fa-clock-rotate-left me-2 text-theme"></i> Payment Transaction History</h4>
                </div>
                <div class="table-responsive bill-table-wrapper">
                    <table class="bill-print-table bill-payment-table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 20%;">Date &amp; Time</th>
                                <th style="width: 14%;">RV #</th>
                                <th style="width: 16%;">Account</th>
                                <th>Notes / Description</th>
                                <th style="width: 15%;" class="text-end">Amount</th>
                                <th style="width: 15%;">Recorded By</th>
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('billing.record_payment', 'billing.edit', 'billing.delete'))
                                <th class="text-end d-print-none pe-3" style="width: 10%;">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $pmt)
                            <tr id="payment-{{ $pmt->id }}">
                                <td class="small">{{ $pmt->created_at->format('M d, Y h:i A') }}</td>
                                <td><span class="badge bg-light text-dark border fw-bold">{{ $pmt->rv_number ?? '—' }}</span></td>
                                <td class="fw-semibold">{{ $pmt->account->name ?? 'N/A' }}</td>
                                <td class="small text-muted">{{ $pmt->description ?: '—' }}</td>
                                <td class="text-end fw-bold text-success">${{ number_format($pmt->amount, 2) }}</td>
                                <td class="small">{{ $pmt->creator->name ?? 'System' }}</td>
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('billing.record_payment', 'billing.edit', 'billing.delete'))
                                <td class="text-end d-print-none pe-3">
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('billing.record_payment', 'billing.edit'))
                                    <a href="{{ route('bills.payments.edit', [$bill, $pmt]) }}" class="btn btn-sm btn-light border text-warning py-0 px-2" title="Edit Payment Transaction">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('billing.record_payment', 'billing.delete'))
                                    <form action="{{ route('bills.payments.destroy', [$bill, $pmt]) }}" method="POST" class="d-inline delete-payment-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-light border text-danger py-0 px-2 confirm-delete-payment-btn" title="Delete Payment Transaction">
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
            </div>
            @endif

            <!-- 6. General Notes if any -->
            @if($rawNotes)
            <div class="bill-notes-box">
                <span class="fw-bold text-dark me-2"><i class="fa-solid fa-note-sticky text-theme me-1"></i>Notes:</span>
                <span class="text-muted">{{ $rawNotes }}</span>
            </div>
            @endif

            <!-- 7. Shared Print Footer -->
            @include('partials.print_footer')
        </div>
    </div>
</div>

<style>
/* ─── Variables & Benchmark Theme Settings ─────────────────────── */
:root {
    --bill-theme: {{ $themeAccent }};
    --bill-dark: {{ $themeDark }};
    --bill-light: {{ $themeLight }};
    --bill-border: #dde1e7;
    --bill-text: #000000;
    --bill-muted: #374151;
    --bill-bg-light: #f8fafc;
}

.text-theme { color: var(--bill-theme) !important; }

/* ─── Main Document Card Presentation ─────────────────────────── */
.bill-card-body {
    padding: 2.25rem 2.5rem;
    color: var(--bill-text);
    background: #ffffff;
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

#printable-invoice {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* ─── Header Block ────────────────────────────────────────────── */
.bill-header-block {
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.bill-accent-bar {
    height: 4px;
    background: linear-gradient(90deg, var(--bill-theme) 0%, var(--bill-light) 50%, var(--bill-theme) 100%);
    border-radius: 2px;
    margin-bottom: 0.85rem;
}

.bill-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.bill-hospital-info {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1;
    min-width: 0;
}

.bill-logo-wrap {
    flex-shrink: 0;
    max-height: 74px;
    max-width: 170px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.bill-logo-img {
    max-height: 74px !important;
    max-width: 170px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block !important;
}

.bill-logo-fallback {
    font-size: 2.8rem;
    color: var(--bill-theme);
    line-height: 1;
}

.bill-hospital-text {
    flex: 1;
    min-width: 0;
}

.bill-hospital-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--bill-dark);
    margin: 0 0 .2rem 0;
    line-height: 1.2;
}

.bill-detail-line {
    font-size: 14px;
    color: var(--bill-muted);
    margin: .15rem 0 0 0;
    line-height: 1.35;
}

/* ─── Invoice Heading & Meta Row (below divider) ─────────────── */
.bill-report-heading {
    font-size: 22px;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--bill-dark);
    margin-top: 0.55rem;
    margin-bottom: 0.2rem;
}

.bill-doc-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
    color: var(--bill-muted);
    margin-bottom: 0.25rem;
}

.bill-meta-date {
    /* left-aligned by flex default */
}

.bill-meta-ref {
    font-weight: 600;
    color: var(--bill-dark);
    text-align: right;
}

.bill-custom-header-text {
    margin-top: 0.5rem;
    padding: 0.35rem 0.65rem;
    background: var(--bill-bg-light);
    border: 1px solid var(--bill-border);
    border-radius: 4px;
    font-size: 0.8rem;
    text-align: center;
    color: var(--bill-muted);
}

.bill-header-divider {
    height: 2px;
    background: linear-gradient(90deg, var(--bill-theme) 0%, var(--bill-border) 100%);
    margin-top: 0.75rem;
    border-radius: 1px;
}

/* ─── Patient & Reference Grid ────────────────────────────────── */
.bill-info-grid {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1.15rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.bill-info-card {
    border: 1.5px solid var(--bill-border);
    border-radius: 8px;
    padding: 0.65rem 0.85rem;
    background: #ffffff;
}

.bill-card-header-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--bill-muted);
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}

.bill-meta-badge {
    background: var(--bill-bg-light);
    border: 1px solid var(--bill-border);
    border-radius: 4px;
    padding: 1px 6px;
    font-size: 11px;
    font-weight: 700;
    color: var(--bill-dark);
}

.bill-card-name {
    font-size: 16px;
    font-weight: 700;
    color: var(--bill-text);
    line-height: 1.25;
    margin-bottom: 0.2rem;
}

.bill-card-meta-line {
    font-size: 14px;
    color: var(--bill-muted);
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.2rem 0.5rem;
}

/* ─── Section Header ──────────────────────────────────────────── */
.bill-section {
    margin-bottom: 1.15rem;
}

.bill-section-title-wrap {
    margin-bottom: 0.5rem;
}

.bill-section-title {
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--bill-dark);
    margin: 0;
}

/* ─── Print Tables ────────────────────────────────────────────── */
.bill-table-wrapper {
    border: 1.5px solid var(--bill-border);
    border-radius: 6px;
    overflow: hidden;
}

.bill-print-table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: collapse;
}

.bill-print-table thead {
    background: var(--bill-bg-light);
    border-bottom: 2px solid var(--bill-border);
}

.bill-print-table thead th {
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--bill-muted);
    padding: 0.55rem 0.75rem;
    border: none;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.bill-print-table tbody td {
    padding: 0.55rem 0.75rem;
    border-top: 1px solid var(--bill-border);
    font-size: 14px;
    color: var(--bill-text);
}

.bill-payment-table tbody td {
    padding: 0.45rem 0.75rem;
    font-size: 14px;
}

/* ─── Totals Box ──────────────────────────────────────────────── */
.bill-totals-box {
    border: 1.5px solid var(--bill-border);
    border-radius: 8px;
    padding: 0.75rem 1rem;
    background: var(--bill-bg-light);
    page-break-inside: avoid !important;
    break-inside: avoid !important;
}

.bill-totals-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.25rem 0;
    font-size: 14px;
}

.bill-grand-total {
    border-top: 2px solid var(--bill-border);
    border-bottom: 1.5px solid var(--bill-border);
    padding: 0.5rem 0;
    margin: 0.25rem 0;
    font-size: 14px;
    font-weight: 700;
    color: var(--bill-dark);
}

.bill-balance-due {
    background: rgba(220, 53, 69, 0.08);
    border-radius: 4px;
    padding: 0.4rem 0.6rem;
    margin-top: 0.35rem;
}

.bill-fully-paid {
    background: rgba(25, 135, 84, 0.08);
    border-radius: 4px;
    padding: 0.4rem 0.6rem;
    margin-top: 0.35rem;
}

/* ─── Notes Box ───────────────────────────────────────────────── */
.bill-notes-box {
    border: 1px solid var(--bill-border);
    border-radius: 6px;
    padding: 0.5rem 0.85rem;
    background: var(--bill-bg-light);
    font-size: 14px;
    margin-bottom: 1rem;
    page-break-inside: avoid !important;
    break-inside: avoid !important;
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
    .dropdown-menu, .alert, .card-footer,
    .bill-payment-history-section {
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
    #app > main > .container-fluid,
    #app > main > .container-fluid > .row,
    main.col-md-9,
    main.col-lg-10,
    main.ms-sm-auto,
    .container-fluid.bill-page-container,
    .container-fluid.py-4 {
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

    #printable-invoice {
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
    #printable-invoice .card-body {
        padding: 0 !important;
        overflow: visible !important;
        font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif !important;
    }

    #printable-invoice,
    #printable-invoice * {
        color: #000000 !important;
    }

    #printable-invoice .bill-logo-wrap,
    #printable-invoice .bill-logo-img {
        max-height: 60px !important;
        max-width: 145px !important;
    }
    #printable-invoice .bill-hospital-name {
        font-size: 22px !important;
        font-weight: 700 !important;
        margin-bottom: 0.12rem !important;
    }
    #printable-invoice .bill-detail-line {
        font-size: 12px !important;
        font-weight: 400 !important;
        line-height: 1.3 !important;
    }
    #printable-invoice .bill-report-heading {
        font-size: 18px !important;
        font-weight: 700 !important;
        text-align: center !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.15rem !important;
    }
    #printable-invoice .bill-doc-meta-row,
    #printable-invoice .bill-meta-date,
    #printable-invoice .bill-meta-ref {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
    #printable-invoice .bill-card-header-label {
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    #printable-invoice .bill-card-name {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-card-meta-line {
        font-size: 12px !important;
        font-weight: 400 !important;
    }
    #printable-invoice .bill-section-title {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-print-table thead th {
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 3.5px 7px !important;
    }
    #printable-invoice .bill-print-table tbody td {
        font-size: 12px !important;
        font-weight: 400 !important;
        padding: 3.5px 7px !important;
    }
    #printable-invoice .bill-payment-table tbody td {
        font-size: 12px !important;
        font-weight: 400 !important;
        padding: 3.5px 7px !important;
    }
    #printable-invoice .bill-totals-row {
        font-size: 12px !important;
    }
    #printable-invoice .bill-grand-total {
        font-size: 12px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-notes-box {
        font-size: 12px !important;
    }
    #printable-invoice .print-footer,
    #printable-invoice .print-footer * {
        font-size: 10px !important;
        font-weight: 400 !important;
    }

    .bill-header-block,
    .bill-info-grid,
    .bill-totals-box,
    .bill-notes-box,
    .print-footer {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .table-responsive {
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

    /* ── Ensure Bootstrap card flex layout does not inflate height in print ── */
    #printable-invoice.card {
        display: block !important;
        flex: none !important;
    }
    #printable-invoice .card-body,
    #printable-invoice .bill-card-body {
        display: block !important;
        flex: none !important;
        padding: 2mm 3mm !important;
    }

    /* ── Print footer: high-specificity override beats Bootstrap mt-4/pt-3 !important ── */
    #printable-invoice .print-footer {
        margin-top: 1.0rem !important;
        padding-top: 0.5rem !important;
        line-height: 1.45 !important;
    }

    /* ── Targeted Print Spacing Recovery (Recovers ~14mm vertical space so all content fits on Page 1) ── */
    #printable-invoice .bill-accent-bar {
        margin-bottom: 0.35rem !important;
    }
    #printable-invoice .bill-header-divider {
        margin-top: 0.35rem !important;
    }
    #printable-invoice .bill-header-block {
        margin-bottom: 0.45rem !important;
    }
    #printable-invoice .bill-info-grid {
        margin-bottom: 0.45rem !important;
    }
    #printable-invoice .bill-info-card {
        padding: 0.4rem 0.75rem !important;
    }
    #printable-invoice .bill-section {
        margin-bottom: 0.45rem !important;
    }
    #printable-invoice .bill-section-title-wrap {
        margin-bottom: 0.25rem !important;
    }
    #printable-invoice .bill-table-wrapper {
        margin-bottom: 0.35rem !important;
    }
    #printable-invoice .row.justify-content-end.mb-4 {
        margin-bottom: 0.35rem !important;
    }
    #printable-invoice .bill-totals-box {
        padding: 0.4rem 0.75rem !important;
    }
    #printable-invoice .bill-totals-row {
        padding: 0.15rem 0 !important;
    }
    #printable-invoice .bill-grand-total {
        padding: 0.25rem 0 !important;
        margin: 0.15rem 0 !important;
    }
    #printable-invoice .bill-notes-box {
        margin-bottom: 0.35rem !important;
        padding: 0.3rem 0.65rem !important;
    }
    #printable-invoice .print-footer {
        margin-top: 1.0rem !important;
        padding-top: 0.5rem !important;
        line-height: 1.45 !important;
    }
    #printable-invoice .print-footer .footer-meta {
        gap: 0.35rem 0.65rem !important;
        line-height: 1.45 !important;
    }

    /* ─── Adaptive Typography: 4 Distinct Paper Modes ───────────── */
    /* Mode 1: A5 Landscape */
    @container (min-width: 170mm) and (max-width: 239mm) and (max-height: 220mm) {
        #printable-invoice {
            font-size: 12px !important;
            padding: 2mm 3mm !important;
        }
        #printable-invoice .bill-logo-wrap,
        #printable-invoice .bill-logo-img {
            max-height: 60px !important;
            max-width: 145px !important;
        }
        #printable-invoice .bill-hospital-name {
            font-size: 22px !important;
            font-weight: 700 !important;
            margin-bottom: 0.10rem !important;
        }
        #printable-invoice .bill-detail-line {
            font-size: 12px !important;
            font-weight: 400 !important;
            line-height: 1.25 !important;
        }
        #printable-invoice .bill-report-heading {
            font-size: 18px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-invoice .bill-doc-meta-row,
        #printable-invoice .bill-meta-date,
        #printable-invoice .bill-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-card-header-label {
            font-size: 11px !important;
            font-weight: 600 !important;
        }
        #printable-invoice .bill-card-name {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-card-meta-line {
            font-size: 12px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-section-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-print-table thead th {
            font-size: 12px !important;
            font-weight: 700 !important;
            padding: 3.5px 7px !important;
        }
        #printable-invoice .bill-print-table tbody td {
            font-size: 12px !important;
            font-weight: 400 !important;
            padding: 3.5px 7px !important;
        }
        #printable-invoice .bill-payment-table tbody td {
            font-size: 12px !important;
            font-weight: 400 !important;
            padding: 3.5px 7px !important;
        }
        #printable-invoice .bill-totals-row {
            font-size: 12px !important;
        }
        #printable-invoice .bill-grand-total {
            font-size: 12px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-notes-box {
            font-size: 12px !important;
        }
        #printable-invoice .print-footer,
        #printable-invoice .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 2: A4 Portrait */
    @container (min-width: 170mm) and (min-height: 240mm) {
        #printable-invoice {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-invoice .bill-logo-wrap,
        #printable-invoice .bill-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-invoice .bill-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-invoice .bill-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-invoice .bill-report-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-invoice .bill-doc-meta-row,
        #printable-invoice .bill-meta-date,
        #printable-invoice .bill-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-invoice .bill-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-print-table thead th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-print-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-payment-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-totals-row {
            font-size: 14px !important;
        }
        #printable-invoice .bill-grand-total {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-notes-box {
            font-size: 14px !important;
        }
        #printable-invoice .print-footer,
        #printable-invoice .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }

    /* Mode 3: A4 Landscape */
    @container (min-width: 240mm) {
        #printable-invoice {
            font-size: 14px !important;
            padding: 3mm 4mm !important;
        }
        #printable-invoice .bill-logo-wrap,
        #printable-invoice .bill-logo-img {
            max-height: 74px !important;
            max-width: 170px !important;
        }
        #printable-invoice .bill-hospital-name {
            font-size: 28px !important;
            font-weight: 700 !important;
            margin-bottom: 0.15rem !important;
        }
        #printable-invoice .bill-detail-line {
            font-size: 14px !important;
            font-weight: 400 !important;
            line-height: 1.35 !important;
        }
        #printable-invoice .bill-report-heading {
            font-size: 22px !important;
            font-weight: 700 !important;
            text-align: center !important;
        }
        #printable-invoice .bill-doc-meta-row,
        #printable-invoice .bill-meta-date,
        #printable-invoice .bill-meta-ref {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-card-header-label {
            font-size: 12px !important;
            font-weight: 600 !important;
        }
        #printable-invoice .bill-card-name {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-card-meta-line {
            font-size: 14px !important;
            font-weight: 400 !important;
        }
        #printable-invoice .bill-section-title {
            font-size: 16px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-print-table thead th {
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-print-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-payment-table tbody td {
            font-size: 14px !important;
            font-weight: 400 !important;
            padding: 6px 9px !important;
        }
        #printable-invoice .bill-totals-row {
            font-size: 14px !important;
        }
        #printable-invoice .bill-grand-total {
            font-size: 14px !important;
            font-weight: 700 !important;
        }
        #printable-invoice .bill-notes-box {
            font-size: 14px !important;
        }
        #printable-invoice .print-footer,
        #printable-invoice .print-footer * {
            font-size: 10px !important;
            font-weight: 400 !important;
        }
    }
}

/* ─── Reliable A4 Print Overrides ─── */
@media print and (min-width: 185mm) and (max-width: 215mm) and (orientation: portrait) {
    #printable-invoice .bill-logo-wrap,
    #printable-invoice .bill-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-invoice .bill-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-detail-line,
    #printable-invoice .bill-card-meta-line,
    #printable-invoice .bill-print-table tbody td,
    #printable-invoice .bill-payment-table tbody td,
    #printable-invoice .bill-totals-row,
    #printable-invoice .bill-notes-box {
        font-size: 14px !important;
    }
    #printable-invoice .bill-card-name,
    #printable-invoice .bill-section-title,
    #printable-invoice .bill-grand-total {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-print-table thead th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
}

@media print and (min-width: 265mm) {
    #printable-invoice .bill-logo-wrap,
    #printable-invoice .bill-logo-img {
        max-height: 74px !important;
        max-width: 170px !important;
    }
    #printable-invoice .bill-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-report-heading {
        font-size: 22px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-detail-line,
    #printable-invoice .bill-card-meta-line,
    #printable-invoice .bill-print-table tbody td,
    #printable-invoice .bill-payment-table tbody td,
    #printable-invoice .bill-totals-row,
    #printable-invoice .bill-notes-box {
        font-size: 14px !important;
    }
    #printable-invoice .bill-card-name,
    #printable-invoice .bill-section-title,
    #printable-invoice .bill-grand-total {
        font-size: 16px !important;
        font-weight: 700 !important;
    }
    #printable-invoice .bill-print-table thead th {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
}

/* ─── html2pdf Mode (.pdf-mode) ────────────────────────────────── */
.pdf-mode #printable-invoice {
    box-shadow: none !important;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
}
.pdf-mode #printable-invoice .card-body {
    padding: 2mm 3mm !important;
}
.pdf-mode .table-responsive {
    overflow: visible !important;
}
</style>

@push('scripts')
<script>
$(document).ready(function() {
    @if(request('print') == 'true')
        setTimeout(function() {
            window.print();
        }, 500);
    @endif

    $('.collect-payment-btn').on('click', function(e) {
        e.preventDefault();
        const url = $(this).data('url');
        const number = $(this).data('number');
        const total = $(this).data('total');
        const outstanding = parseFloat($(this).data('outstanding')) || 0;
        const isInsured = String($(this).data('is-insured')) === '1';
        const insurerBalance = parseFloat($(this).data('insurer-balance')) || 0;
        const balanceLabel = isInsured ? 'Remaining Patient Responsibility' : 'Outstanding Balance';
        const insurerHint = isInsured
            ? `<div class="small text-primary mt-1"><i class="fa-solid fa-shield-halved me-1"></i>Insurer Responsibility Remaining: <strong>$${insurerBalance.toFixed(2)}</strong> (settled separately via Insurance Claims)</div>`
            : '';
        
        Swal.fire({
            title: isInsured ? 'Collect Patient Copay Payment' : 'Collect Bill Payment',
            html: `
                <p class="text-muted mb-3">Bill: <strong class="text-dark">${number}</strong> | Total: <strong class="text-dark">$${total}</strong></p>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">${balanceLabel}: <strong class="text-danger">$${outstanding.toFixed(2)}</strong></label>
                    ${insurerHint}
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">RV Number <span class="text-danger">*</span></label>
                    <input type="text" id="swal_rv_number" class="form-control" placeholder="e.g. RV-001 or 10025">
                    <small class="text-muted">Manually enter a unique Receipt Voucher (RV) number.</small>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Amount to Pay ($) <span class="text-danger">*</span></label>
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
            confirmButtonText: 'Submit Payment',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const rvNumber = document.getElementById('swal_rv_number').value.trim();
                const payAmount = parseFloat(document.getElementById('swal_pay_amount').value);
                const accountId = document.getElementById('swal_account_id').value;
                const paymentMethod = document.getElementById('swal_payment_method').value;
                const notes = document.getElementById('swal_payment_notes').value;
                
                if (!rvNumber) {
                    Swal.showValidationMessage('Please enter a unique RV Number');
                    return false;
                }
                if (isNaN(payAmount) || payAmount <= 0) {
                    Swal.showValidationMessage('Please enter a valid amount greater than 0');
                    return false;
                }
                if (payAmount > outstanding) {
                    Swal.showValidationMessage(isInsured
                        ? `Amount cannot exceed the patient's allocated responsibility ($${outstanding.toFixed(2)}). The remaining amount belongs to the insurer.`
                        : `Amount cannot exceed the outstanding balance ($${outstanding.toFixed(2)})`);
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
                return { rvNumber: rvNumber, payAmount: payAmount, accountId: accountId, paymentMethod: paymentMethod, notes: notes };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = url;
                
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = '{{ csrf_token() }}';
                form.appendChild(csrfInput);
                
                const rvInput = document.createElement('input');
                rvInput.type = 'hidden';
                rvInput.name = 'rv_number';
                rvInput.value = result.value.rvNumber;
                form.appendChild(rvInput);
                
                const amountInput = document.createElement('input');
                amountInput.type = 'hidden';
                amountInput.name = 'amount';
                amountInput.value = result.value.payAmount;
                form.appendChild(amountInput);
                
                const accountInput = document.createElement('input');
                accountInput.type = 'hidden';
                accountInput.name = 'account_id';
                accountInput.value = result.value.accountId;
                form.appendChild(accountInput);
                
                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = 'payment_method';
                methodInput.value = result.value.paymentMethod;
                form.appendChild(methodInput);
                
                const notesInput = document.createElement('input');
                notesInput.type = 'hidden';
                notesInput.name = 'notes';
                notesInput.value = result.value.notes;
                form.appendChild(notesInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
    });

    // Delete Payment Transaction confirmation
    document.querySelectorAll('.confirm-delete-payment-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: 'Delete Payment Transaction?',
                text: 'This will reverse the payment from the account balance and update the bill ledger accordingly.',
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
});
</script>
@endpush
@endsection
