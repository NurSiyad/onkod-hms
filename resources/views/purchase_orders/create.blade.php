@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('purchase_orders.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        <h2 class="fw-bold text-dark mt-2"><i class="fa-solid fa-cart-plus text-danger me-2"></i>New Purchase Order</h2>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-0 fw-semibold"><i class="fa-solid fa-file-alt text-danger me-2"></i>Order Details</h5>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('purchase_orders.store') }}" method="POST" id="poForm">
                @csrf
                @if($errors->any())
                    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
                @endif

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Serial Number <span class="text-muted small fw-normal">(Optional)</span></label>
                        <input type="text" name="serial_number" class="form-control @error('serial_number') is-invalid @enderror" value="{{ old('serial_number', $nextSerial ?? '') }}" placeholder="e.g. 1001 or PO-2026-001">
                        @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Vendor <span class="text-danger">*</span></label>
                        <select name="vendor_id" id="vendor_id" class="form-select @error('vendor_id') is-invalid @enderror" required>
                            <option value="">-- Select Vendor --</option>
                            @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ old('vendor_id') == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }} ({{ $vendor->category }})</option>
                            @endforeach
                        </select>
                        @error('vendor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Order Date <span class="text-danger">*</span></label>
                        <input type="date" name="order_date" class="form-control" value="{{ old('order_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Expected Delivery Date</label>
                        <input type="date" name="expected_delivery_date" class="form-control" value="{{ old('expected_delivery_date') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- Items Section -->
                <div class="card border rounded-3 mb-4">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-semibold">Order Items</h6>
                        <button type="button" class="btn btn-sm btn-danger-custom" onclick="addItem()"><i class="fa-solid fa-plus me-1"></i>Add Item</button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Item Name</th>
                                        <th>Medicine (Optional)</th>
                                        <th style="width:100px">Qty</th>
                                        <th style="width:80px">Unit</th>
                                        <th style="width:130px">Unit Price</th>
                                        <th style="width:130px">Total</th>
                                        <th style="width:50px"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    <tr id="item-row-0">
                                        <td class="ps-3"><input type="text" name="items[0][item_name]" class="form-control form-control-sm" required placeholder="Item name"></td>
                                        <td>
                                            <select name="items[0][medicine_id]" class="form-select form-select-sm" onchange="onMedicineChanged(this, 0)">
                                                <option value="">-- None --</option>
                                                @foreach($medicines as $med)
                                                <option value="{{ $med->id }}">{{ $med->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="number" name="items[0][quantity]" class="form-control form-control-sm qty" step="0.01" min="0.01" value="1" required onchange="calcRow(0)"></td>
                                        <td><input type="text" name="items[0][unit]" class="form-control form-control-sm" placeholder="pcs"></td>
                                        <td><input type="number" name="items[0][unit_price]" class="form-control form-control-sm price" step="0.01" min="0" value="0" required onchange="calcRow(0)"></td>
                                        <td><input type="text" class="form-control form-control-sm bg-light row-total" readonly value="0.00"></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="5" class="text-end pe-3 fw-semibold">Subtotal:</td>
                                        <td><input type="text" id="subtotalDisplay" class="form-control form-control-sm bg-light" readonly value="0.00"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="text-end pe-3 fw-semibold">Discount:</td>
                                        <td><input type="number" name="discount" id="discount" class="form-control form-control-sm" step="0.01" min="0" value="0" onchange="calcTotals()"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="text-end pe-3 fw-semibold">Tax:</td>
                                        <td><input type="number" name="tax" id="tax" class="form-control form-control-sm" step="0.01" min="0" value="0" onchange="calcTotals()"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="text-end pe-3 fw-bold text-danger">Grand Total:</td>
                                        <td><input type="text" id="grandTotal" class="form-control form-control-sm bg-danger text-white fw-bold" readonly value="0.00"></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-save me-1"></i>Create Purchase Order</button>
                    <a href="{{ route('purchase_orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
$(document).ready(function() {
    $('#vendor_id').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: '-- Select Vendor --',
        allowClear: true
    });
});
</script>
<script>
let rowCount = 1;
const medicineOptions = `@foreach($medicines as $med)<option value="{{ $med->id }}">{{ $med->name }}</option>@endforeach`;

function addItem() {
    const i = rowCount++;
    const row = `
    <tr id="item-row-${i}">
        <td class="ps-3"><input type="text" name="items[${i}][item_name]" class="form-control form-control-sm" required placeholder="Item name"></td>
        <td><select name="items[${i}][medicine_id]" class="form-select form-select-sm" onchange="onMedicineChanged(this, ${i})"><option value="">-- None --</option>${medicineOptions}</select></td>
        <td><input type="number" name="items[${i}][quantity]" class="form-control form-control-sm qty" step="0.01" min="0.01" value="1" required onchange="calcRow(${i})"></td>
        <td><input type="text" name="items[${i}][unit]" class="form-control form-control-sm" placeholder="pcs"></td>
        <td><input type="number" name="items[${i}][unit_price]" class="form-control form-control-sm price" step="0.01" min="0" value="0" required onchange="calcRow(${i})"></td>
        <td><input type="text" class="form-control form-control-sm bg-light row-total" readonly value="0.00"></td>
        <td><button type="button" class="btn btn-sm btn-light border text-danger" onclick="removeRow(${i})"><i class="fa-solid fa-trash"></i></button></td>
    </tr>`;
    document.getElementById('itemsBody').insertAdjacentHTML('beforeend', row);
    calcTotals();
}

function onMedicineChanged(select, i) {
    const row = document.getElementById('item-row-' + i);
    if (!row) return;
    const nameInput = row.querySelector('input[name="items[' + i + '][item_name]"]');
    if (select.value && select.selectedIndex >= 0) {
        const text = select.options[select.selectedIndex].text.trim();
        if (text && text !== '-- None --') {
            nameInput.value = text;
        }
    }
}

function removeRow(i) {
    const row = document.getElementById('item-row-' + i);
    if (row) { row.remove(); calcTotals(); }
}

function calcRow(i) {
    const row = document.getElementById('item-row-' + i);
    if (!row) return;
    const qty = parseFloat(row.querySelector('.qty').value) || 0;
    const price = parseFloat(row.querySelector('.price').value) || 0;
    row.querySelector('.row-total').value = (qty * price).toFixed(2);
    calcTotals();
}

function calcTotals() {
    let subtotal = 0;
    document.querySelectorAll('.row-total').forEach(el => { subtotal += parseFloat(el.value) || 0; });
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const tax = parseFloat(document.getElementById('tax').value) || 0;
    document.getElementById('subtotalDisplay').value = subtotal.toFixed(2);
    document.getElementById('grandTotal').value = (subtotal - discount + tax).toFixed(2);
}
</script>
@endpush
