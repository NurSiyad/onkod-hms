@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('purchase_invoices.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Invoices
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen text-danger me-2"></i>Edit Purchase Invoice: {{ $purchaseInvoice->invoice_number }}</h2>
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

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('purchase_invoices.update', $purchaseInvoice) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="vendor_id" class="form-label fw-semibold">Vendor / Supplier <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendor_id" class="form-select select2" required>
                            <option value="" disabled>Select Vendor</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}" {{ $purchaseInvoice->vendor_id == $vendor->id ? 'selected' : '' }}>
                                    {{ $vendor->name }} ({{ $vendor->company_name ?? 'Individual' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="invoice_date" class="form-label fw-semibold">Invoice Date <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" id="invoice_date" class="form-control" value="{{ old('invoice_date', $purchaseInvoice->invoice_date->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label for="due_date" class="form-label fw-semibold">Due Date</label>
                        <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date', $purchaseInvoice->due_date ? $purchaseInvoice->due_date->format('Y-m-d') : '') }}">
                    </div>

                    <hr class="my-4">
                    <h5 class="fw-bold text-dark mb-2">Invoice Amount</h5>

                    {{-- Direct entry items --}}
                    <div class="col-12" id="direct-items-area">
                        <div class="card border rounded-3 mb-3">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                                <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-list-ul text-danger me-1"></i> Invoice Line Items <span class="text-muted small">(optional — fill for detailed tracking)</span></h6>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="addInvoiceItem()"><i class="fa-solid fa-plus me-1"></i>Add Item</button>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0" id="directItemsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Item Name</th>
                                                <th>Medicine (Optional)</th>
                                                <th style="width:90px;">Qty</th>
                                                <th style="width:70px;">Unit</th>
                                                <th style="width:120px;">Unit Price</th>
                                                <th style="width:120px;">Total</th>
                                                <th style="width:40px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="directItemsBody">
                                            @forelse($purchaseInvoice->items as $index => $item)
                                            <tr id="di-row-{{ $index }}">
                                                <td class="ps-3"><input type="text" name="items[{{ $index }}][item_name]" class="form-control form-control-sm" placeholder="Item name" value="{{ $item->item_name }}"></td>
                                                <td>
                                                    <select name="items[{{ $index }}][medicine_id]" class="form-select form-select-sm medicine-select" id="medicine-select-{{ $index }}">
                                                        <option value="">-- Search medicine... --</option>
                                                        @foreach($medicines as $med)
                                                        <option value="{{ $med->id }}" {{ $item->medicine_id == $med->id ? 'selected' : '' }}>{{ $med->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td><input type="number" name="items[{{ $index }}][quantity]" class="form-control form-control-sm di-qty" step="0.01" min="0" value="{{ $item->quantity }}" onchange="calcDiRow({{ $index }})"></td>
                                                <td><input type="text" name="items[{{ $index }}][unit]" class="form-control form-control-sm" placeholder="pcs" value="{{ $item->unit }}"></td>
                                                <td><input type="number" name="items[{{ $index }}][unit_price]" class="form-control form-control-sm di-price" step="0.01" min="0" value="{{ $item->unit_price }}" onchange="calcDiRow({{ $index }})"></td>
                                                <td><input type="text" class="form-control form-control-sm bg-light di-rowtotal" readonly value="{{ number_format($item->total_price, 2, '.', '') }}"></td>
                                                <td>
                                                    @if($index > 0)
                                                    <button type="button" class="btn btn-sm btn-light border text-danger" onclick="removeDiRow({{ $index }})"><i class="fa-solid fa-trash"></i></button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @empty
                                            <tr id="di-row-0">
                                                <td class="ps-3"><input type="text" name="items[0][item_name]" class="form-control form-control-sm" placeholder="Item name"></td>
                                                <td>
                                                    <select name="items[0][medicine_id]" class="form-select form-select-sm medicine-select" id="medicine-select-0">
                                                        <option value="">-- Search medicine... --</option>
                                                        @foreach($medicines as $med)
                                                        <option value="{{ $med->id }}">{{ $med->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td><input type="number" name="items[0][quantity]" class="form-control form-control-sm di-qty" step="0.01" min="0" value="1" onchange="calcDiRow(0)"></td>
                                                <td><input type="text" name="items[0][unit]" class="form-control form-control-sm" placeholder="pcs"></td>
                                                <td><input type="number" name="items[0][unit_price]" class="form-control form-control-sm di-price" step="0.01" min="0" value="0" onchange="calcDiRow(0)"></td>
                                                <td><input type="text" class="form-control form-control-sm bg-light di-rowtotal" readonly value="0.00"></td>
                                                <td></td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="subtotal" class="form-label fw-semibold">Subtotal ($) <span class="text-danger">*</span></label>
                        <input type="number" name="subtotal" id="subtotal" class="form-control amount-calc" step="0.01" min="0" value="{{ old('subtotal', $purchaseInvoice->subtotal) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label for="discount" class="form-label fw-semibold">Discount ($)</label>
                        <input type="number" name="discount" id="discount" class="form-control amount-calc" step="0.01" min="0" value="{{ old('discount', $purchaseInvoice->discount) }}" oninput="toggleDiscountAccount()">
                    </div>

                    <div class="col-md-3">
                        <label for="tax" class="form-label fw-semibold">Tax ($)</label>
                        <input type="number" name="tax" id="tax" class="form-control amount-calc" step="0.01" min="0" value="{{ old('tax', $purchaseInvoice->tax) }}">
                    </div>

                    <div class="col-md-3">
                        <label for="total" class="form-label fw-semibold">Grand Total ($)</label>
                        <input type="text" id="total" class="form-control bg-light fw-bold text-dark" readonly value="{{ number_format($purchaseInvoice->total, 2, '.', '') }}">
                    </div>

                    {{-- Discount Account (shown only when discount > 0) --}}
                    <div class="col-12" id="discountAccountRow" style="display: {{ old('discount', $purchaseInvoice->discount) > 0 ? 'block' : 'none' }};">
                        <div class="card border-warning bg-warning-subtle rounded-3 p-3">
                            <label class="form-label small fw-bold text-warning-emphasis mb-1">
                                <i class="fa-solid fa-tags me-1"></i> Discount Account <span class="text-danger">*</span>
                                <span class="text-muted fw-normal">— where the vendor discount is credited in the GL</span>
                            </label>
                            <select name="discount_account_id" id="discountAccountId" class="form-select select2">
                                <option value="">Select Discount Account...</option>
                                @foreach($discountAccounts as $dAcc)
                                    <option value="{{ $dAcc->id }}"
                                        {{ old('discount_account_id', $purchaseInvoice->discount_account_id) == $dAcc->id ? 'selected' : '' }}>
                                        {{ $dAcc->code }} &mdash; {{ $dAcc->name }} ({{ ucfirst($dAcc->type) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('discount_account_id')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 mt-3">
                        <label for="notes" class="form-label fw-semibold">Notes / Remarks</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="e.g. Invoice received upon delivery of stock.">{{ old('notes', $purchaseInvoice->notes) }}</textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Update Invoice
                    </button>
                    <a href="{{ route('purchase_invoices.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // Initialize Select2 on existing medicine dropdowns
    $('.medicine-select').each(function() {
        $(this).select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search medicine...',
            allowClear: true
        });
    });

    // Auto-fill item_name when a medicine is selected from the dropdown.
    // Prevents items from being silently skipped when the user picks a medicine
    // but leaves the item_name text field empty.
    $(document).on('change', '.medicine-select', function() {
        const selectedText = $(this).find('option:selected').text().trim();
        const row = $(this).closest('tr');
        const nameInput = row.find('input[name$="[item_name]"]');
        if (nameInput.length && !nameInput.val().trim()) {
            if (selectedText && selectedText !== '-- Search medicine... --') {
                nameInput.val(selectedText);
            }
        }
    });

    function calculateTotal() {

        let subtotal = parseFloat($('#subtotal').val()) || 0;
        let discount = parseFloat($('#discount').val()) || 0;
        let tax      = parseFloat($('#tax').val())      || 0;
        $('#total').val((subtotal - discount + tax).toFixed(2));
        toggleDiscountAccount();
    }

    function toggleDiscountAccount() {
        const discount = parseFloat($('#discount').val()) || 0;
        if (discount > 0) {
            $('#discountAccountRow').slideDown(150, function() {
                // Trigger Select2 to recalculate width after slideDown reveals the element
                if ($('#discountAccountId').hasClass('select2-hidden-accessible')) {
                    $('#discountAccountId').select2('destroy');
                }
                $('#discountAccountId').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Select Discount Account...'
                });
            });
        } else {
            $('#discountAccountRow').slideUp(150);
            $('#discountAccountId').val('').trigger('change');
        }
    }

    $('.amount-calc').on('input change', function() {
        calculateTotal();
    });

    calculateTotal();
});

// ── Direct entry item helpers ────────────────────────────────────────────────
const medicineOptions = `@foreach($medicines as $med)<option value="{{ $med->id }}">{{ $med->name }}</option>@endforeach`;
let diRowCount = {{ max(1, $purchaseInvoice->items->count()) }};

function addInvoiceItem() {
    const i = diRowCount++;
    const row = `
    <tr id="di-row-${i}">
        <td class="ps-3"><input type="text" name="items[${i}][item_name]" class="form-control form-control-sm" placeholder="Item name"></td>
        <td><select name="items[${i}][medicine_id]" class="form-select form-select-sm" id="medicine-select-${i}"><option value="">-- Search medicine... --</option>${medicineOptions}</select></td>
        <td><input type="number" name="items[${i}][quantity]" class="form-control form-control-sm di-qty" step="0.01" min="0" value="1" onchange="calcDiRow(${i})"></td>
        <td><input type="text" name="items[${i}][unit]" class="form-control form-control-sm" placeholder="pcs"></td>
        <td><input type="number" name="items[${i}][unit_price]" class="form-control form-control-sm di-price" step="0.01" min="0" value="0" onchange="calcDiRow(${i})"></td>
        <td><input type="text" class="form-control form-control-sm bg-light di-rowtotal" readonly value="0.00"></td>
        <td><button type="button" class="btn btn-sm btn-light border text-danger" onclick="removeDiRow(${i})"><i class="fa-solid fa-trash"></i></button></td>
    </tr>`;
    document.getElementById('directItemsBody').insertAdjacentHTML('beforeend', row);
    
    // Initialize Select2 on the newly added medicine dropdown
    $('#medicine-select-' + i).select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Search medicine...',
        allowClear: true
    });
}

function removeDiRow(i) {
    const row = document.getElementById('di-row-' + i);
    if (row) { row.remove(); syncDiSubtotal(); }
}

function calcDiRow(i) {
    const row = document.getElementById('di-row-' + i);
    if (!row) return;
    const qty   = parseFloat(row.querySelector('.di-qty').value)   || 0;
    const price = parseFloat(row.querySelector('.di-price').value) || 0;
    row.querySelector('.di-rowtotal').value = (qty * price).toFixed(2);
    syncDiSubtotal();
}

function syncDiSubtotal() {
    let total = 0;
    document.querySelectorAll('.di-rowtotal').forEach(el => { total += parseFloat(el.value) || 0; });
    document.getElementById('subtotal').value = total.toFixed(2);
    $('#subtotal').trigger('change');
}
</script>
@endpush
