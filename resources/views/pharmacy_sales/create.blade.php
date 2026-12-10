@extends('layouts.app')

@section('title', 'New Pharmacy Sale')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-cart-plus text-danger me-2"></i> New Pharmacy Sale</h2>
        <a href="{{ route('pharmacy_sales.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <form action="{{ route('pharmacy_sales.store') }}" method="POST" id="saleForm" data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}">
        @csrf
        <input type="hidden" name="confirm_discount_approval" id="sale_confirm_discount_approval" value="0">
        <div class="row g-4">
            <!-- Full-Width: Patient + Sale Date -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold"><i class="fa-solid fa-hashtag me-2 text-danger"></i>Serial No. <span class="text-muted small fw-normal">(Optional)</span></label>
                                <input type="text" name="serial_number" id="serial_number"
                                       class="form-control @error('serial_number') is-invalid @enderror"
                                       value="{{ old('serial_number', $nextSerial ?? '') }}" placeholder="e.g. 1001 or PS#2026/001">
                                @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold"><i class="fa-solid fa-user me-2 text-danger"></i>Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" class="form-select select2" required>
                                    <option value="">Select Patient...</option>
                                    @foreach($patients as $patient)
                                    <option value="{{ $patient->id }}" {{ (string) old('patient_id') === (string) $patient->id ? 'selected' : '' }}>{{ $patient->first_name }} {{ $patient->last_name }} &mdash; PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fa-solid fa-calendar-day me-2 text-danger"></i>Sale Date <span class="text-danger">*</span></label>
                                <input type="date" name="sale_date" id="sale_date"
                                       class="form-control @error('sale_date') is-invalid @enderror"
                                       value="{{ old('sale_date', date('Y-m-d')) }}" required>
                                @error('sale_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Full-Width: Medicine Rows -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="fa-solid fa-pills text-danger me-2"></i> Add Medicines</h5>
                            <span class="badge bg-light text-muted border"><i class="fa-solid fa-barcode text-danger me-1"></i> Barcode Ready</span>
                        </div>

                        <!-- Generic Barcode Scanner Input (USB & Bluetooth HID Keyboard) -->
                        <div class="p-3 mb-3 bg-light border rounded-3 shadow-xs">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-7 col-12">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-danger border-end-0">
                                            <i class="fa-solid fa-barcode fs-5"></i>
                                        </span>
                                        <input type="text" id="barcodeScannerInput" class="form-control border-start-0 ps-1"
                                               placeholder="Scan barcode or type & press Enter..."
                                               autocomplete="off" autofocus>
                                        <button class="btn btn-outline-secondary" type="button" id="clearScannerBtn" title="Clear scanner input">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                    <div id="barcodeScannerFeedback" class="small mt-1 fw-semibold" style="display: none;"></div>
                                </div>
                                <div class="col-md-5 col-12 text-md-end text-muted small">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                    Works with any USB / Bluetooth barcode scanner in HID keyboard mode.
                                </div>
                            </div>
                        </div>

                        @php
                            $oldMedicines = old('medicines');
                            if (!is_array($oldMedicines) || count($oldMedicines) === 0) {
                                $oldMedicines = [0 => ['id' => '', 'quantity' => '', 'price' => '']];
                            }
                            $numericKeys = array_filter(array_keys($oldMedicines), 'is_numeric');
                            $nextMedicineRowIndex = !empty($numericKeys) ? (max(array_map('intval', $numericKeys)) + 1) : 1;
                        @endphp
                        <div id="medicine-rows">
                            @foreach($oldMedicines as $rowIdx => $oldMed)
                            @php
                                $oldMedId = (string) ($oldMed['id'] ?? '');
                                $oldMedQty = $oldMed['quantity'] ?? '';
                                $oldMedPrice = $oldMed['price'] ?? '';
                                $rowSubVal = (is_numeric($oldMedQty) && is_numeric($oldMedPrice))
                                    ? ((float) $oldMedQty * (float) $oldMedPrice)
                                    : 0.0;
                            @endphp
                            <div class="row g-2 mb-2 medicine-row align-items-end p-2 border rounded-2 bg-light">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-muted mb-1">Medicine</label>
                                    <select name="medicines[{{ $rowIdx }}][id]" class="form-select form-select-sm medicine-select select2" required>
                                        <option value="">Select Medicine...</option>
                                        @foreach($medicines as $med)
                                        <option value="{{ $med->id }}" data-price="{{ $med->price }}" data-stock="{{ $med->stock }}" data-barcode="{{ $med->invItem?->barcode }}" {{ $oldMedId === (string) $med->id ? 'selected' : '' }}>
                                            {{ $med->name }} (Stock: {{ $med->stock }})
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold text-muted mb-1">Quantity</label>
                                    <input type="number" name="medicines[{{ $rowIdx }}][quantity]" class="form-control form-control-sm qty-input" placeholder="Qty" min="1" value="{{ $oldMedQty }}" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold text-muted mb-1">Unit Price ($)</label>
                                    <input type="number" step="0.01" name="medicines[{{ $rowIdx }}][price]" class="form-control form-control-sm price-input" placeholder="0.00" min="0" value="{{ $oldMedPrice }}" required>
                                </div>
                                <div class="col-md-3 d-flex align-items-center justify-content-between">
                                    <div class="text-center flex-fill">
                                        <label class="form-label small fw-semibold text-muted mb-1 d-block">Subtotal</label>
                                        <div class="row-subtotal fw-bold text-success fs-6">${{ number_format($rowSubVal, 2) }}</div>
                                    </div>
                                    <div class="{{ $loop->first ? 'invisible first-remove' : 'first-remove' }} ms-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-medicine-btn"><i class="fa-solid fa-times"></i></button>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <button type="button" id="addMedicine" class="btn btn-sm btn-outline-secondary mt-2 shadow-sm">
                            <i class="fa-solid fa-plus me-1"></i> Add Another Medicine
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom Row: Bill Summary on the right -->
            <div class="col-md-7 col-12">
                {{-- Reserved / Notes area (empty spacer) --}}
            </div>
            <div class="col-md-5 col-12">
                <div class="card border-0 shadow-sm rounded-3 bg-white">
                    <div class="card-header bg-danger bg-opacity-10 py-3 border-0">
                        <h5 class="card-title mb-0 fw-bold text-danger"><i class="fa-solid fa-calculator me-2"></i>Bill Summary</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <td class="text-muted py-2">Sub Total</td>
                                    <td class="fw-bold text-end py-2" id="subTotalDisplay">$0.00</td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-2">Discount ($)</td>
                                    <td class="text-end py-2">
                                        <input type="number" step="0.01" name="discount" id="discountInput"
                                            class="form-control form-control-sm text-end" style="width:110px;margin-left:auto;"
                                            value="{{ old('discount', 0) }}" min="0" oninput="recalculate()">
                                    </td>
                                </tr>
                                <tr id="discountAccountRow" style="display: none;">
                                    <td colspan="2" class="py-2 bg-light rounded-2 px-2">
                                        <label class="form-label small fw-bold text-danger mb-1 d-block">
                                            <i class="fa-solid fa-tags me-1"></i> Discount Account <span class="text-danger">*</span>
                                        </label>
                                        <select name="discount_account_id" id="discountAccountId" class="form-select form-select-sm select2">
                                            <option value="">Select Discount Account...</option>
                                            @foreach($discountAccounts as $dAcc)
                                            <option value="{{ $dAcc->id }}" {{ (string) old('discount_account_id') === (string) $dAcc->id ? 'selected' : '' }}>
                                                {{ $dAcc->code }} &mdash; {{ $dAcc->name }} ({{ ucfirst($dAcc->type) }})
                                            </option>
                                            @endforeach
                                        </select>
                                        @error('discount_account_id')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-2">
                                        <div class="form-check form-switch d-inline-flex align-items-center gap-2 mb-0">
                                            <input class="form-check-input mt-0" type="checkbox" id="applyTax" name="apply_tax" value="1" {{ old('apply_tax') ? 'checked' : '' }} onchange="toggleTaxInput(); recalculate()">
                                            <label class="form-check-label fw-semibold" for="applyTax">Apply Tax</label>
                                        </div>
                                    </td>
                                    <td class="text-end py-2">
                                        <div class="input-group input-group-sm" id="taxPercentGroup" style="width:110px;margin-left:auto;">
                                            <input type="number" step="0.01" name="tax_percent" id="taxPercentInput"
                                                class="form-control text-end" value="{{ old('tax_percent', 5) }}" min="0" oninput="recalculate()">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted py-2">Tax Amount</td>
                                    <td class="fw-semibold text-warning text-end py-2" id="taxDisplay">$0.00</td>
                                </tr>
                                <tr class="border-top">
                                    <td class="fw-bold fs-5 py-3">Grand Total</td>
                                    <td class="fw-bold fs-5 text-danger text-end py-3" id="grandTotal">$0.00</td>
                                </tr>
                                <tr class="border-top">
                                    <td class="text-muted py-3">Amount Paid ($) <span class="text-danger">*</span></td>
                                    <td class="text-end py-3">
                                        <input type="number" step="0.01" name="amount_paid" id="amountPaidInput"
                                            class="form-control form-control-sm text-end" style="width:110px;margin-left:auto;"
                                            value="{{ old('amount_paid', 0) }}" min="0" oninput="recalculate()" required>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted py-2">Outstanding Balance</td>
                                    <td class="fw-bold text-danger text-end py-2" id="outstandingBalanceDisplay">$0.00</td>
                                </tr>
                            </table>
                        </div>

                        <div class="mb-3 mt-4" id="accountGroup" style="display: none;">
                            <label class="form-label fw-bold small text-muted mb-1">
                                Destination Account <span class="text-danger">*</span>
                            </label>
                            <select name="account_id" id="accountId" class="form-select form-select-sm select2">
                                <option value="">Select Account...</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ (string) old('account_id') === (string) $acc->id ? 'selected' : '' }}>{{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <hr class="my-4">

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-danger-custom py-2 shadow-sm">
                                <i class="fa-solid fa-check me-1"></i> Complete Sale
                            </button>
                            <button type="button" onclick="window.print()" class="btn btn-outline-secondary py-2">
                                <i class="fa-solid fa-print me-1"></i> Print Preview
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
let rowIndex = {{ $nextMedicineRowIndex }};

function toggleTaxInput() {
    const applyTax = document.getElementById('applyTax').checked;
    const taxPercentInput = document.getElementById('taxPercentInput');
    const taxPercentGroup = document.getElementById('taxPercentGroup');
    if (applyTax) {
        taxPercentInput.removeAttribute('disabled');
        taxPercentGroup.style.opacity = '1';
    } else {
        taxPercentInput.setAttribute('disabled', 'true');
        taxPercentGroup.style.opacity = '0.5';
    }
}

function toggleAccountDropdown() {
    const paid = parseFloat(document.getElementById('amountPaidInput').value) || 0;
    const accountGroup = document.getElementById('accountGroup');
    const accountId = document.getElementById('accountId');
    if (paid > 0) {
        accountGroup.style.display = 'block';
        accountId.setAttribute('required', 'true');
    } else {
        accountGroup.style.display = 'none';
        accountId.removeAttribute('required');
        accountId.value = '';
    }
}

function toggleDiscountAccount() {
    const discount = parseFloat(document.getElementById('discountInput').value) || 0;
    const discountAccountRow = document.getElementById('discountAccountRow');
    const discountAccountId = document.getElementById('discountAccountId');
    if (discountAccountRow && discountAccountId) {
        if (discount > 0) {
            discountAccountRow.style.display = '';
            discountAccountId.setAttribute('required', 'true');
        } else {
            discountAccountRow.style.display = 'none';
            discountAccountId.removeAttribute('required');
            discountAccountId.value = '';
        }
    }
}

function recalculate(clampPaid = true) {
    let subtotal = 0;
    document.querySelectorAll('.medicine-row').forEach(row => {
        const qty   = parseFloat(row.querySelector('.qty-input').value) || 0;
        const price = parseFloat(row.querySelector('.price-input').value) || 0;
        const sub   = qty * price;
        row.querySelector('.row-subtotal').textContent = '$' + sub.toFixed(2);
        subtotal += sub;
    });

    const discount   = parseFloat(document.getElementById('discountInput').value) || 0;
    const applyTax   = document.getElementById('applyTax').checked;
    const taxPercent = applyTax ? (parseFloat(document.getElementById('taxPercentInput').value) || 0) : 0;
    
    const afterDisc  = Math.max(subtotal - discount, 0);
    const taxAmount  = afterDisc * (taxPercent / 100);
    const grandTotal = afterDisc + taxAmount;

    let paid = parseFloat(document.getElementById('amountPaidInput').value) || 0;
    if (clampPaid && paid > grandTotal) {
        paid = grandTotal;
        document.getElementById('amountPaidInput').value = paid.toFixed(2);
    }
    const outstanding = Math.max(grandTotal - paid, 0);

    document.getElementById('subTotalDisplay').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('taxDisplay').textContent      = '$' + taxAmount.toFixed(2);
    document.getElementById('grandTotal').textContent      = '$' + grandTotal.toFixed(2);
    document.getElementById('outstandingBalanceDisplay').textContent = '$' + outstanding.toFixed(2);

    toggleAccountDropdown();
    toggleDiscountAccount();
}

// Auto-fill price when medicine is selected
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('medicine-select')) {
        const row   = e.target.closest('.medicine-row');
        const price = parseFloat(e.target.selectedOptions[0]?.dataset.price || 0);
        const inp   = row.querySelector('.price-input');
        if (inp) inp.value = price.toFixed(2);
        recalculate();
    }
    if (e.target.classList.contains('qty-input') || e.target.classList.contains('price-input')) recalculate();
});
document.addEventListener('keyup', function(e) {
    if (e.target.classList.contains('qty-input') || e.target.classList.contains('price-input')) recalculate();
});

document.getElementById('addMedicine').addEventListener('click', function () {
    const original = document.querySelector('.medicine-row');
    const clone    = original.cloneNode(true);

    // Destroy existing select2 container if present in the clone
    clone.querySelectorAll('.select2-container').forEach(el => el.remove());
    clone.querySelectorAll('select').forEach(el => {
        el.style.display = 'block'; // Make select visible before select2 re-initialization
        el.classList.remove('select2-hidden-accessible');
        el.removeAttribute('data-select2-id');
    });

    clone.querySelectorAll('[name]').forEach(el => {
        el.name  = el.name.replace(/\[\d+\]/, '[' + rowIndex + ']');
        el.value = '';
    });
    clone.querySelector('.row-subtotal').textContent = '$0.00';

    const removeWrap = clone.querySelector('.first-remove');
    if (removeWrap) {
        removeWrap.classList.remove('invisible');
        const remBtn = removeWrap.querySelector('button');
        if (remBtn) remBtn.classList.add('remove-medicine-btn');
    }

    document.getElementById('medicine-rows').appendChild(clone);

    // Initialize select2 on the new row dropdown
    $(clone).find('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    rowIndex++;
});

document.getElementById('medicine-rows').addEventListener('click', function (e) {
    const removeBtn = e.target.closest('.remove-medicine-btn');
    if (!removeBtn) return;
    const row = removeBtn.closest('.medicine-row');
    if (row && document.querySelectorAll('.medicine-row').length > 1) {
        row.remove();
        recalculate();
    }
});

// Initialize on load
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
    toggleTaxInput();
    recalculate(false);
});

// ─── Universal Barcode Scanner Integration (USB & Bluetooth HID Keyboard) ───
const scannerInput = document.getElementById('barcodeScannerInput');
const scannerFeedback = document.getElementById('barcodeScannerFeedback');
const clearScannerBtn = document.getElementById('clearScannerBtn');

function showScannerFeedback(message, isSuccess = true) {
    if (!scannerFeedback) return;
    scannerFeedback.textContent = message;
    scannerFeedback.className = 'small mt-1 fw-semibold ' + (isSuccess ? 'text-success' : 'text-danger');
    scannerFeedback.style.display = 'block';
    setTimeout(() => {
        if (scannerFeedback) scannerFeedback.style.display = 'none';
    }, isSuccess ? 2500 : 4000);
}

if (clearScannerBtn && scannerInput) {
    clearScannerBtn.addEventListener('click', function() {
        scannerInput.value = '';
        scannerInput.focus();
    });
}

function handleBarcodeScan(barcode) {
    barcode = (barcode || '').trim();
    if (!barcode) return;

    // Search all options in the first select for data-barcode match
    const sampleSelect = document.querySelector('.medicine-select');
    if (!sampleSelect) return;

    let matchedOption = null;
    for (let opt of sampleSelect.options) {
        if (opt.value && opt.dataset.barcode && opt.dataset.barcode.trim().toLowerCase() === barcode.toLowerCase()) {
            matchedOption = opt;
            break;
        }
    }

    if (!matchedOption) {
        showScannerFeedback('Medicine not found for barcode: "' + barcode + '"', false);
        if (scannerInput) {
            scannerInput.select();
        }
        return;
    }

    const medicineId = matchedOption.value;
    const medicinePrice = parseFloat(matchedOption.dataset.price || 0);
    const medicineStock = parseInt(matchedOption.dataset.stock) || 0;
    const medicineName = matchedOption.textContent.trim().replace(/\s*\(Stock:.*?\)$/, '');

    if (medicineStock <= 0) {
        showScannerFeedback('Cannot add: ' + medicineName + ' is out of stock!', false);
        if (scannerInput) {
            scannerInput.value = '';
            scannerInput.focus();
        }
        return;
    }

    // Check if this medicine is already in the cart table
    let existingRow = null;
    document.querySelectorAll('.medicine-row').forEach(row => {
        const select = row.querySelector('.medicine-select');
        if (select && select.value === medicineId) {
            existingRow = row;
        }
    });

    if (existingRow) {
        // Auto-increment quantity
        const qtyInp = existingRow.querySelector('.qty-input');
        let currentQty = parseInt(qtyInp.value) || 0;
        if (currentQty + 1 > medicineStock) {
            showScannerFeedback('Stock limit reached for ' + medicineName + ' (Max: ' + medicineStock + ')', false);
            return;
        }
        qtyInp.value = currentQty + 1;
        flashRow(existingRow);
        showScannerFeedback('Incremented quantity for ' + medicineName + ' (Qty: ' + (currentQty + 1) + ')', true);
    } else {
        // Find an empty row or clone a new one
        let targetRow = null;
        document.querySelectorAll('.medicine-row').forEach(row => {
            const select = row.querySelector('.medicine-select');
            if (select && !select.value && !targetRow) {
                targetRow = row;
            }
        });

        if (!targetRow) {
            // Click "Add Another Medicine" to clone a fresh row
            document.getElementById('addMedicine').click();
            const allRows = document.querySelectorAll('.medicine-row');
            targetRow = allRows[allRows.length - 1];
        }

        const sel = targetRow.querySelector('.medicine-select');
        const priceInp = targetRow.querySelector('.price-input');
        const qtyInp = targetRow.querySelector('.qty-input');

        $(sel).val(medicineId).trigger('change');
        priceInp.value = medicinePrice.toFixed(2);
        qtyInp.value = 1;

        flashRow(targetRow);
        showScannerFeedback('Added: ' + medicineName + ' ($' + medicinePrice.toFixed(2) + ')', true);
    }

    recalculate();

    if (scannerInput) {
        scannerInput.value = '';
        scannerInput.focus();
    }
}

function flashRow(row) {
    row.classList.add('border-success');
    row.style.transition = 'background-color 0.3s ease, border-color 0.3s ease';
    row.style.backgroundColor = '#d1e7dd';
    setTimeout(() => {
        row.style.backgroundColor = '';
        row.classList.remove('border-success');
    }, 600);
}

// Scanner Input Listener (catches Enter/Return from any USB or Bluetooth HID keyboard scanner)
if (scannerInput) {
    scannerInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13 || e.key === 'Tab' || e.keyCode === 9) {
            e.preventDefault(); // Prevent premature form submission!
            handleBarcodeScan(this.value);
        }
    });

    // Auto-focus barcode input on page load
    window.addEventListener('load', function() {
        scannerInput.focus();
    });
}

// ── Over-Limit Discount Confirmation Interceptor (Pharmacy Sale) ───
(function() {
    const form = document.getElementById('saleForm');
    if (!form) return;
    const limitAttr = form.getAttribute('data-discount-limit');
    const limitPct  = (limitAttr !== null && limitAttr !== '' && limitAttr !== 'null') ? parseFloat(limitAttr) : null;
    if (limitPct === null) return;

    let confirmed = false;

    form.addEventListener('submit', function(e) {
        if (confirmed) return;

        recalculate();

        const discountInput = form.querySelector('[name="discount"]');
        const discount = discountInput ? (parseFloat(discountInput.value) || 0) : 0;
        if (discount <= 0) {
            document.getElementById('sale_confirm_discount_approval').value = '0';
            return;
        }

        // Compute live subtotal directly from current medicine rows and verify against #subTotalDisplay
        let subtotal = 0;
        document.querySelectorAll('#medicine-rows .medicine-row').forEach(function(row) {
            const qty   = parseFloat(row.querySelector('.qty-input')?.value) || 0;
            const price = parseFloat(row.querySelector('.price-input')?.value) || 0;
            subtotal += (qty * price);
        });
        if (subtotal <= 0) {
            let rowSubSum = 0;
            document.querySelectorAll('#medicine-rows .row-subtotal').forEach(function(el) {
                rowSubSum += parseFloat(el.textContent.replace(/[^0-9.]/g, '')) || 0;
            });
            subtotal = rowSubSum;
        }
        if (subtotal <= 0) {
            const subtotalEl = document.getElementById('subTotalDisplay');
            if (subtotalEl) subtotal = parseFloat(subtotalEl.textContent.replace(/[^0-9.]/g, '')) || 0;
        }
        if (subtotal <= 0) return;

        const pct = Math.round(((discount / subtotal) * 100) * 100) / 100;
        if (pct <= limitPct) {
            document.getElementById('sale_confirm_discount_approval').value = '0';
            return;
        }

        e.preventDefault();
        e.stopImmediatePropagation();

        Swal.fire({
            icon: 'warning',
            title: 'Discount Exceeds Your Authorization',
            html: `The entered discount of <strong>$${discount.toFixed(2)} (${pct.toFixed(1)}%)</strong> exceeds your authorized limit of <strong>${limitPct}%</strong>.<br><br>Submitting will place this sale in <em>Pending Manager Approval</em> status. No stock will be deducted until a manager approves.`,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
            cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
            confirmButtonColor: '#1976d2',
            cancelButtonColor: '#6c757d',
            reverseButtons: false,
            allowOutsideClick: false,
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('sale_confirm_discount_approval').value = '1';
                confirmed = true;
                form.submit();
            } else {
                document.getElementById('sale_confirm_discount_approval').value = '0';
                confirmed = false;
            }
        });
    }, true);
})();

@if(session('requires_approval_confirmation'))
document.addEventListener('DOMContentLoaded', function() {
    const data = @json(session('requires_approval_confirmation'));
    Swal.fire({
        icon: 'warning',
        title: 'Discount Exceeds Your Authorization',
        html: `The entered discount of <strong>$${parseFloat(data.discount_amount).toFixed(2)} (${parseFloat(data.discount_percent).toFixed(1)}%)</strong> requires manager approval.<br><br>Submitting will place this sale in <em>Pending Manager Approval</em> status. No stock will be deducted until a manager approves.`,
        showCancelButton: true,
        confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
        cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
        confirmButtonColor: '#1976d2',
        cancelButtonColor: '#6c757d',
        reverseButtons: false,
        allowOutsideClick: false,
    }).then(function(result) {
        if (result.isConfirmed) {
            document.getElementById('sale_confirm_discount_approval').value = '1';
            document.getElementById('saleForm').submit();
        }
    });
});
@endif
</script>
@endpush
@endsection
