@php
    $hospitalName = \App\Models\Setting::get('hospital_name', 'HOSPITAL MANAGEMENT SYSTEM');
    $themeAccent  = \App\Models\Setting::get('theme_accent_red', '#10b981');
    $logo         = \App\Models\Setting::get('hospital_logo');
    $address      = \App\Models\Setting::get('hospital_address');
    $phone        = \App\Models\Setting::get('hospital_phone');
    $email        = \App\Models\Setting::get('hospital_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Return Voucher - {{ $pharmacyReturn->return_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #fff;
            color: #1f2937;
            font-size: 13px;
            line-height: 1.45;
        }
        .voucher-header {
            border-bottom: 2px solid {{ $themeAccent }};
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header-logo-img {
            max-height: 50px !important;
            max-width: 140px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            display: block;
        }
        .table-custom th {
            background-color: #f8fafc !important;
            color: #111827 !important;
            border-top: 1.5px solid #374151 !important;
            border-bottom: 1.5px solid #374151 !important;
            border-left: none !important;
            border-right: none !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.04em;
        }
        .table-custom td {
            border-color: #e5e7eb;
        }
        @media print {
            .no-print, button, a {
                display: none !important;
            }
            body {
                padding: 0;
            }
            .container {
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
            }
            @page { size: auto; margin: 10mm; }
            table thead { display: table-header-group; }
            table tr { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body class="py-4">
    <div class="container" style="max-width: 850px;">
        <!-- Print Button Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="{{ route('pharmacy_returns.show', $pharmacyReturn) }}" class="btn btn-sm btn-outline-secondary">
                &larr; Back to Details
            </a>
            <button onclick="window.print()" class="btn btn-sm text-white" style="background-color: {{ $themeAccent }};">
                Print Return Voucher
            </button>
        </div>

        <!-- Header -->
        <div class="voucher-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                @if($logo && file_exists(storage_path('app/public/' . $logo)))
                    <img src="{{ asset('storage/' . $logo) }}" alt="Hospital Logo" class="header-logo-img">
                @endif
                <div>
                    <h4 class="fw-bold mb-0 text-uppercase" style="letter-spacing: 0.04em;">{{ $hospitalName }}</h4>
                    @if($address)<div class="text-muted small">{{ $address }}</div>@endif
                    <div class="text-muted small">
                        @if($phone)<span>Tel: {{ $phone }}</span>@endif
                        @if($email)<span class="ms-2">Email: {{ $email }}</span>@endif
                    </div>
                </div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold text-danger mb-0">CREDIT NOTE / RETURN VOUCHER</h4>
                <div class="fw-bold text-dark fs-6">{{ $pharmacyReturn->return_number }}</div>
                <div class="text-muted small">Date: {{ $pharmacyReturn->return_date->format('M d, Y') }}</div>
            </div>
        </div>

        <!-- Details Grid -->
        <div class="row g-3 mb-4 p-3 bg-light rounded">
            <div class="col-6">
                <strong>Original Sale Invoice:</strong>
                <div>{{ $pharmacyReturn->sale?->invoice_number ?? 'N/A' }}</div>
            </div>
            <div class="col-6">
                <strong>Customer / Patient:</strong>
                <div>{{ $pharmacyReturn->patient ? ($pharmacyReturn->patient->first_name . ' ' . $pharmacyReturn->patient->last_name) : 'Walk-in Customer' }}</div>
            </div>
            <div class="col-6">
                <strong>Return Reason:</strong>
                <div>{{ $pharmacyReturn->return_reason ?: 'Customer Return' }}</div>
            </div>
            <div class="col-6">
                <strong>Refund Status:</strong>
                <div>
                    @if($pharmacyReturn->refund_amount > 0)
                        ${{ number_format($pharmacyReturn->refund_amount, 2) }} ({{ strtoupper($pharmacyReturn->refund_type) }})
                    @else
                        No Cash Refund (Credit Note)
                    @endif
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="table table-custom mb-4">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 40%;">Medicine</th>
                    <th style="width: 15%;">Batch #</th>
                    <th style="width: 15%;">Condition</th>
                    <th class="text-end" style="width: 10%;">Qty</th>
                    <th class="text-end" style="width: 15%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pharmacyReturn->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="fw-semibold">{{ $item->medicine?->name ?? 'Unknown' }}</td>
                    <td>{{ $item->batch_number ?: '—' }}</td>
                    <td><span class="text-uppercase small">{{ $item->condition }}</span></td>
                    <td class="text-end">{{ number_format($item->quantity, 0) }}</td>
                    <td class="text-end fw-bold">${{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals Summary -->
        <div class="row justify-content-end mb-4">
            <div class="col-md-5">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td class="text-end text-muted">Subtotal:</td>
                        <td class="text-end fw-semibold" style="width: 110px;">${{ number_format($pharmacyReturn->subtotal, 2) }}</td>
                    </tr>
                    @if($pharmacyReturn->discount_amount > 0)
                    <tr>
                        <td class="text-end text-success">Discount Reversal:</td>
                        <td class="text-end text-success fw-semibold">-${{ number_format($pharmacyReturn->discount_amount, 2) }}</td>
                    </tr>
                    @endif
                    @if($pharmacyReturn->tax_amount > 0)
                    <tr>
                        <td class="text-end text-muted">Tax Reversal:</td>
                        <td class="text-end fw-semibold">+${{ number_format($pharmacyReturn->tax_amount, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="border-top">
                        <td class="text-end fw-bold fs-6">Net Return Total:</td>
                        <td class="text-end fw-bold fs-6 text-primary">${{ number_format($pharmacyReturn->total_amount, 2) }}</td>
                    </tr>
                    @if($pharmacyReturn->refund_amount > 0)
                    <tr>
                        <td class="text-end fw-bold text-danger">Refund Paid Out:</td>
                        <td class="text-end fw-bold text-danger">${{ number_format($pharmacyReturn->refund_amount, 2) }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>

        <!-- Signature Lines -->
        <div class="row pt-5 mt-4 text-center">
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-semibold">Customer Signature</div>
            </div>
            <div class="col-4 offset-4">
                <div class="border-top border-dark pt-1 small fw-semibold">Pharmacist / Authorized Signature</div>
            </div>
        </div>
    </div>
@include('layouts.partials.browser_protection')
</body>
</html>
