@extends('layouts.app')

@section('title', 'Process Pharmacy Return')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-rotate-left text-warning me-2"></i>Process Pharmacy Customer Return
            </h2>
            <small class="text-muted">Return sold medicines, verify condition, disburse refunds, and reverse sales accounting</small>
        </div>
        <a href="{{ route('pharmacy_returns.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Returns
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

    <form method="POST" action="{{ route('pharmacy_returns.store') }}" id="returnForm">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Return & Sale Selection -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice text-primary me-2"></i>Sale Information</h5>
                    </div>
                    <div class="card-body">
                        <!-- Select Sale -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Original Pharmacy Sale <span class="text-danger">*</span></label>
                            <select name="pharmacy_sale_id" id="saleSelect" class="form-select select2" required onchange="onSaleChanged(this.value)">
                                <option value="">-- Select Pharmacy Sale / Invoice --</option>
                                @foreach($recentSales as $sale)
                                    <option value="{{ $sale->id }}" {{ (old('pharmacy_sale_id', $selectedSale?->id) == $sale->id) ? 'selected' : '' }}>
                                        {{ $sale->invoice_number }} — {{ $sale->patient ? $sale->patient->first_name . ' ' . $sale->patient->last_name : 'Walk-in' }} (${{ number_format($sale->total_amount, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Return Date -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" class="form-control" value="{{ old('return_date', date('Y-m-d')) }}" required max="{{ date('Y-m-d') }}">
                        </div>

                        <!-- Return Reason -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Return Reason</label>
                            <select name="return_reason" class="form-select mb-2" onchange="document.getElementById('customReason').value = this.value">
                                <option value="">-- Common Reasons --</option>
                                <option value="Wrong medication dispensed">Wrong medication dispensed</option>
                                <option value="Patient changed prescription / discontinued">Patient changed prescription / discontinued</option>
                                <option value="Customer over-purchased">Customer over-purchased</option>
                                <option value="Damaged / broken packaging">Damaged / broken packaging</option>
                                <option value="Adverse drug reaction">Adverse drug reaction</option>
                            </select>
                            <input type="text" name="return_reason" id="customReason" class="form-control" value="{{ old('return_reason') }}" placeholder="Or enter specific return reason">
                        </div>

                        <!-- Internal Notes -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Internal Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Audit remarks, supervisor approval note...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Refund Disbursement Card -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-hand-holding-dollar text-success me-2"></i>Refund Disbursement</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Refund Method <span class="text-danger">*</span></label>
                            <select name="refund_type" id="refundTypeSelect" class="form-select" onchange="onRefundTypeChanged(this.value)" required>
                                <option value="none">No Cash/Bank Refund (AR / Credit Note only)</option>
                                <option value="cash" selected>Cash Refund</option>
                                <option value="bank">Bank / Card Reversal</option>
                            </select>
                        </div>

                        <div id="refundDetailsSection">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Refund Amount ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="0" name="refund_amount" id="refundAmountInput" class="form-control fw-bold text-danger" value="{{ old('refund_amount', '0.00') }}">
                                    <button class="btn btn-outline-secondary" type="button" onclick="setRefundToMax()" title="Set to Max Refundable">Max</button>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    Max refundable for this return: <strong class="text-dark" id="maxRefundableText">$0.00</strong>
                                </small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Payment Source Account <span class="text-danger">*</span></label>
                                <select name="refund_account_id" id="refundAccountSelect" class="form-select">
                                    <option value="">-- Select Source Account --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('refund_account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (${{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Account balance will be credited/debited accordingly.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Financial Summary Card -->
                <div class="card border-0 shadow-sm rounded-3 bg-light mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-calculator me-2"></i>Financial Calculation</h6>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Original Invoice Total:</span>
                            <span class="fw-bold" id="origTotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Original Amount Paid:</span>
                            <span class="fw-bold text-success" id="origPaid">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Previous Completed Returns:</span>
                            <span class="fw-bold text-danger" id="prevReturns">$0.00</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Returning Items Subtotal:</span>
                            <span class="fw-bold" id="calcSubtotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Proportional Discount Reversal:</span>
                            <span class="fw-bold text-success" id="calcDiscount">-$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Proportional Tax Reversal:</span>
                            <span class="fw-bold text-dark" id="calcTax">+$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top">
                            <strong class="fs-6">Net Return Value:</strong>
                            <strong class="fs-6 text-primary" id="calcTotal">$0.00</strong>
                        </div>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body">
                        <button type="submit" class="btn btn-warning w-100 py-2 fw-bold shadow-sm" id="submitBtn" onclick="return confirmSubmit()">
                            <i class="fa-solid fa-rotate-left me-1"></i> Process & Post Pharmacy Return
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Return Items Table -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-pills text-warning me-2"></i>Select Returning Items</h5>
                        <small class="text-muted">Batch & expiry verified from returned package by pharmacist. (Sellable returns restore stock; damaged/expired are quarantined)</small>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="min-width: 180px;">Medicine</th>
                                        <th class="text-center" style="width: 90px;">Sold / Ret'd</th>
                                        <th class="text-center" style="width: 110px;">Return Qty</th>
                                        <th class="text-end" style="width: 90px;">Unit Price</th>
                                        <th class="text-end" style="width: 100px;">Subtotal</th>
                                        <th style="width: 140px;">Condition</th>
                                        <th style="min-width: 130px;">Batch #</th>
                                        <th style="min-width: 120px;">Expiry</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted" id="placeholderRow">
                                            <i class="fa-solid fa-arrow-left fa-2x mb-2 text-secondary d-block"></i>
                                            Please select a Pharmacy Sale from the left dropdown to load line items.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let currentSale = null;
let saleItemsData = [];
let calculatedReturnTotal = 0;
let calculatedMaxRefundable = 0;

function onSaleChanged(saleId) {
    if (!saleId) {
        currentSale = null;
        saleItemsData = [];
        resetFormUI();
        return;
    }

    const tbody = document.getElementById('itemsTableBody');
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2 text-warning"></div>Loading sale items...</td></tr>`;

    fetch("{{ route('pharmacy_returns.items_for_sale') }}?sale_id=" + saleId)
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.json();
        })
        .then(data => {
            currentSale = data.sale;
            saleItemsData = data.items;
            renderItemsTable();
            updateCalculations();

            // Set default refund account if sale had an account
            if (currentSale.account_id) {
                const accSelect = document.getElementById('refundAccountSelect');
                if (accSelect) accSelect.value = currentSale.account_id;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Failed to load sale details.</td></tr>`;
        });
}

function resetFormUI() {
    document.getElementById('itemsTableBody').innerHTML = `
        <tr>
            <td colspan="8" class="text-center py-5 text-muted">
                <i class="fa-solid fa-arrow-left fa-2x mb-2 text-secondary d-block"></i>
                Please select a Pharmacy Sale from the left dropdown to load line items.
            </td>
        </tr>`;
    document.getElementById('origTotal').textContent = '$0.00';
    document.getElementById('origPaid').textContent = '$0.00';
    document.getElementById('prevReturns').textContent = '$0.00';
    document.getElementById('calcSubtotal').textContent = '$0.00';
    document.getElementById('calcDiscount').textContent = '-$0.00';
    document.getElementById('calcTax').textContent = '+$0.00';
    document.getElementById('calcTotal').textContent = '$0.00';
    document.getElementById('maxRefundableText').textContent = '$0.00';
    document.getElementById('refundAmountInput').value = '0.00';
}

function renderItemsTable() {
    const tbody = document.getElementById('itemsTableBody');
    tbody.innerHTML = '';

    if (!saleItemsData || saleItemsData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No items found for this sale.</td></tr>`;
        return;
    }

    saleItemsData.forEach((item, index) => {
        const tr = document.createElement('tr');
        const isReturnable = item.returnable_qty > 0;

        let batchOptionsHtml = '';
        if (item.batches && item.batches.length > 0) {
            item.batches.forEach(b => {
                batchOptionsHtml += `<option value="${b.batch_number}" data-expiry="${b.expiry_date || ''}">${b.batch_number}</option>`;
            });
        } else {
            batchOptionsHtml = `<option value="${item.default_batch || ''}">${item.default_batch || 'STOCK-SYNC'}</option>`;
        }

        tr.innerHTML = `
            <td>
                <input type="hidden" name="items[${index}][sale_item_id]" value="${item.sale_item_id}">
                <strong class="text-dark">${item.medicine_name}</strong>
                ${!isReturnable ? '<span class="badge bg-secondary ms-1">Fully Returned</span>' : ''}
            </td>
            <td class="text-center small">
                <span class="text-dark">${item.sold_quantity}</span> /
                <span class="text-danger">${item.already_returned}</span>
                <div class="badge bg-info-subtle text-info border border-info-subtle mt-1">Avail: ${item.returnable_qty}</div>
            </td>
            <td>
                <input type="number" step="1" min="0" max="${item.returnable_qty}"
                    name="items[${index}][quantity]"
                    class="form-control form-control-sm text-center fw-bold item-qty-input"
                    value="0"
                    ${!isReturnable ? 'disabled' : ''}
                    data-price="${item.unit_price}"
                    data-index="${index}"
                    onchange="onItemQtyChange(${index})"
                    onkeyup="onItemQtyChange(${index})">
            </td>
            <td class="text-end fw-semibold">
                $${parseFloat(item.unit_price).toFixed(2)}
            </td>
            <td class="text-end fw-bold text-primary" id="subtotal_${index}">
                $0.00
            </td>
            <td>
                <select name="items[${index}][condition]" class="form-select form-select-sm" ${!isReturnable ? 'disabled' : ''}>
                    <option value="sellable">Sellable (Restock)</option>
                    <option value="damaged">Damaged (Quarantine)</option>
                    <option value="expired">Expired (Quarantine)</option>
                </select>
            </td>
            <td>
                <select name="items[${index}][batch_number]" class="form-select form-select-sm batch-select" ${!isReturnable ? 'disabled' : ''} onchange="onBatchSelected(this, ${index})">
                    ${batchOptionsHtml}
                </select>
            </td>
            <td>
                <input type="date" name="items[${index}][expiry_date]" id="expiry_${index}"
                    class="form-control form-control-sm"
                    value="${item.default_expiry || ''}"
                    ${!isReturnable ? 'disabled' : ''}>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function onBatchSelected(selectEl, index) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const expiry = selectedOption.getAttribute('data-expiry');
    if (expiry) {
        const expiryInput = document.getElementById(`expiry_${index}`);
        if (expiryInput) expiryInput.value = expiry;
    }
}

function onItemQtyChange(index) {
    const input = document.querySelector(`input[name="items[${index}][quantity]"]`);
    if (!input) return;

    let qty = parseFloat(input.value) || 0;
    const maxQty = parseFloat(input.getAttribute('max')) || 0;

    if (qty > maxQty) {
        qty = maxQty;
        input.value = maxQty;
    }
    if (qty < 0) {
        qty = 0;
        input.value = 0;
    }

    const price = parseFloat(input.getAttribute('data-price')) || 0;
    const subtotal = Math.round(qty * price * 100) / 100;

    const subtotalEl = document.getElementById(`subtotal_${index}`);
    if (subtotalEl) {
        subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
    }

    updateCalculations();
}

function updateCalculations() {
    if (!currentSale) return;

    document.getElementById('origTotal').textContent = `$${parseFloat(currentSale.total_amount).toFixed(2)}`;
    document.getElementById('origPaid').textContent = `$${parseFloat(currentSale.paid_amount).toFixed(2)}`;
    document.getElementById('prevReturns').textContent = `$${parseFloat(currentSale.prev_returns_total).toFixed(2)}`;

    let returnSubtotal = 0;
    const qtyInputs = document.querySelectorAll('.item-qty-input');
    qtyInputs.forEach(inp => {
        const qty = parseFloat(inp.value) || 0;
        const price = parseFloat(inp.getAttribute('data-price')) || 0;
        returnSubtotal += (qty * price);
    });

    returnSubtotal = Math.round(returnSubtotal * 100) / 100;

    // Proportional discount & tax calculation
    const originalSubtotal = parseFloat(currentSale.total_amount) + parseFloat(currentSale.discount_amount) - parseFloat(currentSale.tax_amount);
    const discountRatio = originalSubtotal > 0 ? (parseFloat(currentSale.discount_amount) / originalSubtotal) : 0;
    const returnDiscount = Math.round(returnSubtotal * discountRatio * 100) / 100;
    const returnNet = Math.max(0, returnSubtotal - returnDiscount);
    const returnTax = Math.round(returnNet * (parseFloat(currentSale.tax_percent) / 100) * 100) / 100;
    const returnTotal = Math.round((returnNet + returnTax) * 100) / 100;

    calculatedReturnTotal = returnTotal;

    document.getElementById('calcSubtotal').textContent = `$${returnSubtotal.toFixed(2)}`;
    document.getElementById('calcDiscount').textContent = `-$${returnDiscount.toFixed(2)}`;
    document.getElementById('calcTax').textContent = `+$${returnTax.toFixed(2)}`;
    document.getElementById('calcTotal').textContent = `$${returnTotal.toFixed(2)}`;

    // Maximum refundable calculation
    const prevReturns = parseFloat(currentSale.prev_returns_total) || 0;
    const prevRefunds = parseFloat(currentSale.prev_refunds_total) || 0;
    const netPaid = Math.max(0, (parseFloat(currentSale.paid_amount) || 0) - prevRefunds);
    const newReducedTotal = Math.max(0, (parseFloat(currentSale.total_amount) || 0) - (prevReturns + returnTotal));
    const excessCashPaid = Math.max(0, netPaid - newReducedTotal);
    const maxRefundable = Math.round(Math.min(returnTotal, excessCashPaid) * 100) / 100;

    calculatedMaxRefundable = maxRefundable;
    document.getElementById('maxRefundableText').textContent = `$${maxRefundable.toFixed(2)}`;

    const refundAmountInput = document.getElementById('refundAmountInput');
    const refundType = document.getElementById('refundTypeSelect').value;

    if (refundType !== 'none') {
        refundAmountInput.setAttribute('max', maxRefundable);
        refundAmountInput.value = maxRefundable.toFixed(2);
    } else {
        refundAmountInput.value = '0.00';
    }
}

function onRefundTypeChanged(type) {
    const details = document.getElementById('refundDetailsSection');
    const refundAmountInput = document.getElementById('refundAmountInput');
    const accSelect = document.getElementById('refundAccountSelect');

    if (type === 'none') {
        details.classList.add('d-none');
        refundAmountInput.value = '0.00';
        accSelect.removeAttribute('required');
    } else {
        details.classList.remove('d-none');
        refundAmountInput.value = calculatedMaxRefundable.toFixed(2);
        accSelect.setAttribute('required', 'required');
    }
}

function setRefundToMax() {
    document.getElementById('refundAmountInput').value = calculatedMaxRefundable.toFixed(2);
}

function confirmSubmit() {
    if (!currentSale) {
        alert('Please select a pharmacy sale.');
        return false;
    }

    let totalQty = 0;
    document.querySelectorAll('.item-qty-input').forEach(inp => {
        totalQty += (parseFloat(inp.value) || 0);
    });

    if (totalQty <= 0) {
        alert('Please specify a return quantity greater than 0 for at least one item.');
        return false;
    }

    const refundType = document.getElementById('refundTypeSelect').value;
    const refundAmount = parseFloat(document.getElementById('refundAmountInput').value) || 0;

    if (refundType !== 'none' && refundAmount > calculatedMaxRefundable) {
        alert(`Refund amount ($${refundAmount.toFixed(2)}) cannot exceed maximum refundable amount ($${calculatedMaxRefundable.toFixed(2)}).`);
        return false;
    }

    return confirm(`Process this pharmacy return for a total value of $${calculatedReturnTotal.toFixed(2)} (Refund: $${refundAmount.toFixed(2)})? This will immediately restore sellable inventory and post balanced double-entry GL journal entries.`);
}

// On page load, if a sale was preselected via URL/controller
document.addEventListener('DOMContentLoaded', function () {
    const initialSaleId = document.getElementById('saleSelect').value;
    if (initialSaleId) {
        onSaleChanged(initialSaleId);
    }
});
</script>
@endsection
