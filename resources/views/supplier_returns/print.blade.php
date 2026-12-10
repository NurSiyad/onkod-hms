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
    <title>Supplier Return Voucher - {{ $supplierReturn->return_number }}</title>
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
            max-height: 48px !important;
            max-width: 120px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            display: block;
        }
        .table-custom th {
            background-color: transparent !important;
            background: transparent !important;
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
    <div class="container" style="max-width: 900px;">
        <!-- Print Button Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="{{ route('supplier-returns.show', $supplierReturn) }}" class="btn btn-sm btn-outline-secondary">
                &larr; Back to Details
            </a>
            <button onclick="window.print()" class="btn btn-sm text-white" style="background-color: {{ $themeAccent }};">
                Print Return Voucher
            </button>
        </div>

        <!-- Voucher Header -->
        <div class="voucher-header d-flex justify-content-between align-items-start">
            <div class="d-flex align-items-center gap-3">
                @if($logo && file_exists(storage_path('app/public/' . $logo)))
                    <img src="{{ asset('storage/' . $logo) }}" alt="Hospital Logo" class="header-logo-img" style="max-height: 48px !important; max-width: 120px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block;">
                @endif
                <div>
                    <h2 class="fw-bold mb-0" style="color: #111827; font-size: 20px;">{{ strtoupper($hospitalName) }}</h2>
                    @if($address)<p class="text-muted small mb-0">{{ $address }}</p>@endif
                    @if($phone || $email)<p class="text-muted small mb-0">@if($phone)Phone: {{ $phone }}@endif @if($email)| Email: {{ $email }}@endif</p>@endif
                </div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold text-dark mb-0">{{ $supplierReturn->return_number }}</h4>
                @if($supplierReturn->serial_number)
                    <div class="text-muted small">Serial No: #{{ $supplierReturn->serial_number }}</div>
                @endif
                <div class="text-muted small">Date: {{ $supplierReturn->return_date->format('F d, Y') }}</div>
            </div>
        </div>

        <!-- Voucher Title -->
        <div class="text-center mb-4">
            <div class="text-uppercase tracking-wider fw-bold" style="color: {{ $themeAccent }}; font-size: 14px; letter-spacing: 0.05em;">GOODS RETURN TO SUPPLIER VOUCHER</div>
        </div>

        <!-- Vendor & Purchase References -->
        <div class="row mb-4">
            <div class="col-6">
                <div class="p-3 bg-light rounded">
                    <h6 class="fw-bold text-dark mb-2">SUPPLIER / VENDOR DETAILS:</h6>
                    <div class="fw-bold fs-6">{{ $supplierReturn->vendor->name }}</div>
                    @if($supplierReturn->vendor->company_name)
                        <div>{{ $supplierReturn->vendor->company_name }}</div>
                    @endif
                    <div class="small text-muted">{{ $supplierReturn->vendor->address ?? 'Address not specified' }}</div>
                    <div class="small text-muted">Phone: {{ $supplierReturn->vendor->phone ?? '—' }} | Email: {{ $supplierReturn->vendor->email ?? '—' }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded">
                    <h6 class="fw-bold text-dark mb-2">PURCHASE & AUDIT REFERENCES:</h6>
                    <div class="small"><strong>Return Type:</strong> <span class="text-uppercase fw-bold">{{ $supplierReturn->return_type }}</span></div>
                    <div class="small"><strong>Original Invoice:</strong> {{ $supplierReturn->purchaseInvoice->invoice_number ?? 'Direct Return' }}</div>
                    @if($supplierReturn->grn)
                        <div class="small"><strong>Original GRN:</strong> {{ $supplierReturn->grn->grn_number }}</div>
                    @endif
                    <div class="small"><strong>Status:</strong> <span class="fw-bold text-uppercase">{{ $supplierReturn->status }}</span></div>
                    <div class="small"><strong>Processed By:</strong> {{ $supplierReturn->completer->name ?? $supplierReturn->creator->name ?? 'System' }}</div>
                </div>
            </div>
        </div>

        <!-- Return Reason -->
        <div class="mb-4">
            <div class="p-2 border rounded">
                <strong>Reason for Return:</strong> {{ $supplierReturn->return_reason }}
            </div>
        </div>

        <!-- Items Table -->
        @if($supplierReturn->return_type === 'medicine')
        <table class="table table-bordered table-custom mb-4 align-middle">
            <thead>
                <tr class="small">
                    <th style="width: 5%;">#</th>
                    <th style="width: 35%;">Item Description</th>
                    <th style="width: 20%;">Batch Number</th>
                    <th style="width: 15%;" class="text-end">Quantity</th>
                    <th style="width: 12%;" class="text-end">Unit Cost</th>
                    <th style="width: 13%;" class="text-end">Total ($)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($supplierReturn->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <div class="fw-bold">{{ $item->invItem->name ?? '—' }}</div>
                        @if($item->invItem?->item_code)
                            <small class="text-muted">Code: {{ $item->invItem->item_code }}</small>
                        @endif
                    </td>
                    <td>{{ $item->batch_number ?? '—' }}</td>
                    <td class="text-end fw-bold">{{ number_format($item->quantity_returned, 2) }}</td>
                    <td class="text-end">${{ number_format($item->unit_cost, 2) }}</td>
                    <td class="text-end fw-bold">${{ number_format($item->total_value, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="5" class="text-end">TOTAL RETURN VALUE:</td>
                    <td class="text-end text-danger">${{ number_format($supplierReturn->total_value, 2) }}</td>
                </tr>
            </tfoot>
        </table>
        @else
        @php $ast = $supplierReturn->assetReturn?->fixedAsset; @endphp
        <table class="table table-bordered table-custom mb-4 align-middle">
            <thead>
                <tr class="small">
                    <th>Asset Tag #</th>
                    <th>Asset Name / Description</th>
                    <th class="text-end">Original Cost</th>
                    <th class="text-end">Accum. Depreciation</th>
                    <th class="text-end">Credit Value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold">{{ $ast->asset_number ?? '—' }}</td>
                    <td>{{ $ast->name ?? '—' }} ({{ $ast->category->name ?? 'General' }})</td>
                    <td class="text-end">${{ number_format($supplierReturn->assetReturn->purchase_cost ?? 0, 2) }}</td>
                    <td class="text-end text-muted">${{ number_format($supplierReturn->assetReturn->accumulated_depreciation ?? 0, 2) }}</td>
                    <td class="text-end fw-bold text-danger">${{ number_format($supplierReturn->assetReturn->return_value ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
        @endif

        <!-- Signature Authorization Block -->
        <div class="row mt-5 pt-4">
            <div class="col-4 text-center">
                <div class="border-top border-dark pt-2 small fw-bold">Prepared By (Store Officer)</div>
                <div class="small text-muted">{{ $supplierReturn->creator->name ?? 'Staff' }}</div>
            </div>
            <div class="col-4 text-center">
                <div class="border-top border-dark pt-2 small fw-bold">Approved By (Pharmacy/Finance)</div>
                <div class="small text-muted">{{ $supplierReturn->completer->name ?? 'Authorized Signatory' }}</div>
            </div>
            <div class="col-4 text-center">
                <div class="border-top border-dark pt-2 small fw-bold">Received By (Supplier Rep.)</div>
                <div class="small text-muted">Signature & Stamp</div>
            </div>
        </div>
    </div>
@include('layouts.partials.browser_protection')
</body>
</html>
