@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-rotate-left text-danger me-2"></i>New Return to Supplier
            </h2>
            <small class="text-muted">Create a separate, traceable return transaction for purchased medicines or fixed assets</small>
        </div>
        <a href="{{ route('supplier-returns.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <h6 class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following errors:</h6>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('supplier-returns.store') }}" id="returnForm">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Header Information -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-circle-info text-primary me-2"></i>Return Details</h5>
                    </div>
                    <div class="card-body">
                        <!-- Return Type Selection -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Type <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="return_type" id="typeMedicine" value="medicine" {{ old('return_type', $selectedType) === 'medicine' ? 'checked' : '' }} onchange="switchReturnType('medicine')">
                                    <label class="form-check-label fw-semibold" for="typeMedicine">
                                        <i class="fa-solid fa-pills text-info me-1"></i> Medicine / Stock
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="return_type" id="typeAsset" value="asset" {{ old('return_type', $selectedType) === 'asset' ? 'checked' : '' }} onchange="switchReturnType('asset')">
                                    <label class="form-check-label fw-semibold" for="typeAsset">
                                        <i class="fa-solid fa-cubes text-warning me-1"></i> Fixed Asset
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Serial Number -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" value="{{ old('serial_number', $nextSerial) }}" placeholder="e.g. {{ $nextSerial }} or SR-2026-001">
                            <small class="text-muted">Auto-suggested sequential tracking number (supports alphanumeric)</small>
                        </div>

                        <!-- Supplier / Vendor Dropdown -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Supplier / Vendor <span class="text-danger">*</span></label>
                            <select name="vendor_id" id="vendorSelect" class="form-select select2" required onchange="onVendorChanged(this.value)">
                                <option value="">-- Select Vendor --</option>
                                @foreach($vendors as $v)
                                    <option value="{{ $v->id }}" {{ old('vendor_id', $selectedVendorId) == $v->id ? 'selected' : '' }}>
                                        {{ $v->name }} {{ $v->company_name ? "({$v->company_name})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Optional Purchase Invoice Link -->
                        <div class="mb-3" id="invoiceSelectGroup">
                            <label class="form-label fw-semibold">Original Purchase Invoice <small class="text-muted">(Optional)</small></label>
                            <select name="purchase_invoice_id" id="invoiceSelect" class="form-select select2" onchange="onInvoiceChanged(this.value)">
                                <option value="">-- Direct Return (No Invoice Linked) --</option>
                                @foreach($invoices as $inv)
                                    <option value="{{ $inv->id }}" {{ old('purchase_invoice_id', $selectedInvoiceId) == $inv->id ? 'selected' : '' }}>
                                        {{ $inv->invoice_number }} ({{ $inv->invoice_date->format('M d, Y') }} - ${{ number_format($inv->total, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Selecting an invoice enables automated returnable quantity limits</small>
                        </div>

                        <!-- Return Date -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" class="form-control" value="{{ old('return_date', date('Y-m-d')) }}" required>
                        </div>

                        <!-- Reason -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Reason <span class="text-danger">*</span></label>
                            <textarea name="return_reason" class="form-control" rows="3" placeholder="e.g. Expired batch, damaged in transit, defective parts, wrong specification..." required>{{ old('return_reason') }}</textarea>
                        </div>

                        <!-- Notes -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Additional Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Line Items / Asset Selector -->
            <div class="col-lg-8">
                <!-- MEDICINE RETURN SECTION -->
                <div class="card border-0 shadow-sm rounded-3 mb-4" id="medicineSection">
                    <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-boxes-stacked text-danger me-2"></i>Returned Medicines & Inventory Items</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addMedicineRow()">
                            <i class="fa-solid fa-plus me-1"></i> Add Custom Item
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fa-solid fa-info-circle me-1"></i> Selecting a Purchase Invoice will auto-populate items and enforce verified returnable quantities. Completed returns will deduct stock from the warehouse and post a debit to Accounts Payable.
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="itemsTable">
                                <thead class="table-light small">
                                    <tr>
                                        <th style="width: 28%;">Item <span class="text-danger">*</span></th>
                                        <th style="width: 18%;">Warehouse</th>
                                        <th style="width: 18%;">Batch No.</th>
                                        <th style="width: 14%;">Return Qty <span class="text-danger">*</span></th>
                                        <th style="width: 14%;">Unit Cost <span class="text-danger">*</span></th>
                                        <th style="width: 8%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                            <span class="fs-6 text-muted me-3">Estimated Total Return Value:</span>
                            <span class="fs-4 fw-bold text-danger" id="totalValueDisplay">$0.00</span>
                        </div>
                    </div>
                </div>

                <!-- FIXED ASSET RETURN SECTION -->
                <div class="card border-0 shadow-sm rounded-3 mb-4 d-none" id="assetSection">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-cubes text-warning me-2"></i>Returned Fixed Asset</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Returning a fixed asset will retire/dispose the asset record in the Asset Register, clear its accumulated depreciation from books, and credit the fixed asset cost account.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Select Purchased Fixed Asset <span class="text-danger">*</span></label>
                            <select name="fixed_asset_id" id="assetSelect" class="form-select select2" onchange="onAssetSelected(this)">
                                <option value="">-- Select Fixed Asset --</option>
                                @foreach($vendorAssets as $ast)
                                    <option value="{{ $ast->id }}" 
                                            data-cost="{{ $ast->purchase_cost }}"
                                            data-accum="{{ $ast->accumulated_depreciation }}"
                                            data-nbv="{{ $ast->book_value }}"
                                            data-status="{{ $ast->status }}"
                                            data-number="{{ $ast->asset_number }}"
                                            {{ old('fixed_asset_id') == $ast->id ? 'selected' : '' }}>
                                        [{{ $ast->asset_number }}] {{ $ast->name }} (Cost: ${{ number_format($ast->purchase_cost, 2) }}, NBV: ${{ number_format($ast->book_value, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Asset Details Card -->
                        <div class="card bg-light border-0 p-3 rounded-3 d-none" id="assetDetailsCard">
                            <h6 class="fw-bold mb-2">Asset Details & Accounting Snapshot</h6>
                            <div class="row g-2 small">
                                <div class="col-6"><strong>Asset Number:</strong> <span id="astNumber">—</span></div>
                                <div class="col-6"><strong>Current Status:</strong> <span id="astStatus">—</span></div>
                                <div class="col-6"><strong>Original Cost:</strong> $<span id="astCost">0.00</span></div>
                                <div class="col-6"><strong>Accumulated Depreciation:</strong> $<span id="astAccum">0.00</span></div>
                                <div class="col-12 mt-2 pt-2 border-top">
                                    <strong class="text-danger fs-6">Net Book Value (Return Credit): $<span id="astNbv">0.00</span></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Action Buttons -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Choose whether to save as draft or immediately complete and post to GL</span>
                        <div class="d-flex gap-2">
                            <button type="submit" name="action" value="draft" class="btn btn-secondary shadow-sm">
                                <i class="fa-solid fa-save me-1"></i> Save as Draft
                            </button>
                            <button type="submit" name="action" value="complete" class="btn btn-danger shadow-sm" onclick="return confirm('Complete this return now? This will immediately deduct inventory and post to the General Ledger.')">
                                <i class="fa-solid fa-circle-check me-1"></i> Complete & Post to GL
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Master Items for Javascript -->
<script>
const allInvItems = @json($invItems);
const allWarehouses = @json($warehouses);
let rowIndex = 0;

function switchReturnType(type) {
    if (type === 'medicine') {
        document.getElementById('medicineSection').classList.remove('d-none');
        document.getElementById('assetSection').classList.add('d-none');
        document.getElementById('invoiceSelectGroup').classList.remove('d-none');
        document.getElementById('assetSelect').removeAttribute('required');
    } else {
        document.getElementById('medicineSection').classList.add('d-none');
        document.getElementById('assetSection').classList.remove('d-none');
        document.getElementById('invoiceSelectGroup').classList.add('d-none');
        document.getElementById('assetSelect').setAttribute('required', 'required');
    }
}

function onVendorChanged(vendorId) {
    if (!vendorId) return;
    window.location.href = "{{ route('supplier-returns.create') }}?vendor_id=" + vendorId + "&return_type=" + (document.getElementById('typeAsset').checked ? 'asset' : 'medicine');
}

function onInvoiceChanged(invoiceId) {
    if (!invoiceId) {
        document.getElementById('itemsTableBody').innerHTML = '';
        addMedicineRow();
        calculateTotal();
        return;
    }

    // Fetch items for this invoice
    fetch("{{ route('supplier-returns.items-for-invoice') }}?purchase_invoice_id=" + invoiceId)
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('itemsTableBody');
            tbody.innerHTML = '';
            rowIndex = 0;

            if (data.items && data.items.length > 0) {
                data.items.forEach(item => {
                    addPopulatedRow(item);
                });
            } else {
                addMedicineRow();
            }
            calculateTotal();
        })
        .catch(err => {
            console.error(err);
            addMedicineRow();
        });
}

function addPopulatedRow(item) {
    const tbody = document.getElementById('itemsTableBody');
    const tr = document.createElement('tr');
    const idx = rowIndex++;

    let batchOptions = '<option value="">-- Auto/Select Batch --</option>';
    if (item.batches && item.batches.length > 0) {
        item.batches.forEach(b => {
            const selected = (item.default_batch_number && b.batch_number === item.default_batch_number) ? ' selected' : '';
            batchOptions += `<option value="${b.batch_number || ''}" data-cost="${b.unit_cost}" data-ware="${b.warehouse_id}"${selected}>${b.batch_number || 'Default Batch'} (Avail: ${b.quantity})</option>`;
        });
    }

    let wareOptions = '<option value="">-- Select Warehouse --</option>';
    allWarehouses.forEach(w => {
        const selected = (item.default_warehouse_id && w.id == item.default_warehouse_id) ? ' selected' : '';
        wareOptions += `<option value="${w.id}"${selected}>${w.name}</option>`;
    });

    tr.innerHTML = `
        <td>
            <input type="hidden" name="items[${idx}][inv_item_id]" value="${item.inv_item_id}">
            <div class="fw-bold">${item.item_name}</div>
            <small class="text-muted">Purchased: ${item.purchased_qty} | Max Returnable: <span class="badge bg-info text-dark">${item.returnable_qty}</span></small>
        </td>
        <td>
            <select name="items[${idx}][warehouse_id]" class="form-select form-select-sm">
                ${wareOptions}
            </select>
        </td>
        <td>
            <select name="items[${idx}][batch_number]" class="form-select form-select-sm" onchange="onBatchSelectChanged(this, ${idx})">
                ${batchOptions}
            </select>
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" max="${item.returnable_qty}" name="items[${idx}][quantity_returned]" class="form-control form-control-sm qty-input" value="${item.returnable_qty > 0 ? 1 : 0}" oninput="calculateTotal()" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" class="form-control form-control-sm cost-input" value="${item.unit_price}" oninput="calculateTotal()" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove(); calculateTotal();"><i class="fa-solid fa-trash"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
}

function addMedicineRow() {
    const tbody = document.getElementById('itemsTableBody');
    const tr = document.createElement('tr');
    const idx = rowIndex++;

    let itemOptions = '<option value="">-- Select Item --</option>';
    if (allInvItems.length === 0) {
        itemOptions += '<option value="" disabled>No medicines or inventory items available</option>';
    } else {
        allInvItems.forEach(it => {
            const whId = it.original_warehouse_id || '';
            itemOptions += `<option value="${it.id}" data-price="${it.purchase_price}" data-warehouse-id="${whId}">${it.name}</option>`;
        });
    }

    let wareOptions = '<option value="">-- Select Warehouse --</option>';
    allWarehouses.forEach(w => {
        wareOptions += `<option value="${w.id}">${w.name}</option>`;
    });

    tr.innerHTML = `
        <td>
            <select name="items[${idx}][inv_item_id]" class="form-select form-select-sm" required onchange="onItemSelectChanged(this, ${idx})">
                ${itemOptions}
            </select>
        </td>
        <td>
            <select name="items[${idx}][warehouse_id]" class="form-select form-select-sm">
                ${wareOptions}
            </select>
        </td>
        <td>
            <input type="text" name="items[${idx}][batch_number]" class="form-control form-control-sm" placeholder="Batch No.">
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" name="items[${idx}][quantity_returned]" class="form-control form-control-sm qty-input" value="1" oninput="calculateTotal()" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" class="form-control form-control-sm cost-input" value="0.00" oninput="calculateTotal()" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove(); calculateTotal();"><i class="fa-solid fa-trash"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
}

function onItemSelectChanged(select, idx) {
    const opt = select.options[select.selectedIndex];
    const price = opt ? (opt.getAttribute('data-price') || 0) : 0;
    const warehouseId = opt ? (opt.getAttribute('data-warehouse-id') || '') : '';
    const row = select.closest('tr');
    if (!row) return;

    const costInput = row.querySelector('.cost-input');
    if (costInput) {
        costInput.value = parseFloat(price).toFixed(2);
    }

    const wareSelect = row.querySelector('select[name*="[warehouse_id]"]');
    if (wareSelect) {
        wareSelect.value = warehouseId;
    }

    calculateTotal();
}

function onBatchSelectChanged(select, idx) {
    const opt = select.options[select.selectedIndex];
    const cost = opt.getAttribute('data-cost');
    const ware = opt.getAttribute('data-ware');
    const row = select.closest('tr');
    if (cost && parseFloat(cost) > 0) {
        row.querySelector('.cost-input').value = parseFloat(cost).toFixed(2);
    }
    if (ware) {
        row.querySelector('select[name*="[warehouse_id]"]').value = ware;
    }
    calculateTotal();
}

function calculateTotal() {
    let total = 0;
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach(r => {
        const qty = parseFloat(r.querySelector('.qty-input')?.value) || 0;
        const cost = parseFloat(r.querySelector('.cost-input')?.value) || 0;
        total += (qty * cost);
    });
    document.getElementById('totalValueDisplay').innerText = '$' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function onAssetSelected(select) {
    const opt = select.options[select.selectedIndex];
    const card = document.getElementById('assetDetailsCard');
    if (!opt.value) {
        card.classList.add('d-none');
        return;
    }

    card.classList.remove('d-none');
    document.getElementById('astNumber').innerText = opt.getAttribute('data-number');
    document.getElementById('astStatus').innerText = opt.getAttribute('data-status');
    document.getElementById('astCost').innerText = parseFloat(opt.getAttribute('data-cost') || 0).toFixed(2);
    document.getElementById('astAccum').innerText = parseFloat(opt.getAttribute('data-accum') || 0).toFixed(2);
    document.getElementById('astNbv').innerText = parseFloat(opt.getAttribute('data-nbv') || 0).toFixed(2);
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('itemsTableBody').children.length === 0) {
        addMedicineRow();
    }
    calculateTotal();
});
</script>
@endsection
