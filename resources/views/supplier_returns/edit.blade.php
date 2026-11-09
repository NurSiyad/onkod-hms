@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i>
                @if($supplierReturn->status === 'completed')
                    Edit Completed Return: {{ $supplierReturn->return_number }}
                @else
                    Edit Draft Supplier Return: {{ $supplierReturn->return_number }}
                @endif
            </h2>
            <small class="text-muted">
                @if($supplierReturn->status === 'completed')
                    Correcting a completed return will reverse the previous inventory and accounting effects and re-apply the corrected values.
                @else
                    Modify draft return items before final completion and general ledger posting
                @endif
            </small>
        </div>
        <a href="{{ route('supplier-returns.show', $supplierReturn) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Details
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

    <form method="POST" action="{{ route('supplier-returns.update', $supplierReturn) }}" id="returnForm">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Left Column: Header Information -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-circle-info text-primary me-2"></i>Return Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Number</label>
                            <input type="text" class="form-control" value="{{ $supplierReturn->return_number }}" readonly disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Supplier / Vendor</label>
                            <input type="text" class="form-control" value="{{ $supplierReturn->vendor->name }} ({{ $supplierReturn->vendor->company_name }})" readonly disabled>
                        </div>

                        @if($supplierReturn->purchaseInvoice)
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Purchase Invoice</label>
                            <input type="text" class="form-control" value="{{ $supplierReturn->purchaseInvoice->invoice_number }}" readonly disabled>
                        </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" class="form-control" value="{{ old('return_date', $supplierReturn->return_date->format('Y-m-d')) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Return Reason <span class="text-danger">*</span></label>
                            <textarea name="return_reason" class="form-control" rows="3" required>{{ old('return_reason', $supplierReturn->return_reason) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Additional Notes</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $supplierReturn->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Line Items / Asset -->
            <div class="col-lg-8">
                @if($supplierReturn->return_type === 'medicine')
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-boxes-stacked text-danger me-2"></i>Returned Medicines & Inventory Items</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addMedicineRow()">
                            <i class="fa-solid fa-plus me-1"></i> Add Item
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="itemsTable">
                                <thead class="table-light small">
                                    <tr>
                                        <th style="width: 30%;">Item <span class="text-danger">*</span></th>
                                        <th style="width: 18%;">Warehouse</th>
                                        <th style="width: 18%;">Batch No.</th>
                                        <th style="width: 14%;">Return Qty <span class="text-danger">*</span></th>
                                        <th style="width: 14%;">Unit Cost <span class="text-danger">*</span></th>
                                        <th style="width: 6%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    @foreach($supplierReturn->items as $idx => $item)
                                    <tr>
                                        <td>
                                            <select name="items[{{ $idx }}][inv_item_id]" class="form-select form-select-sm" required onchange="onItemSelectChanged(this, {{ $idx }})">
                                                @foreach($invItems as $it)
                                                    <option value="{{ $it->id }}" data-price="{{ $it->purchase_price }}" data-warehouse-id="{{ $it->original_warehouse_id }}" {{ $item->inv_item_id == $it->id ? 'selected' : '' }}>
                                                        {{ $it->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="items[{{ $idx }}][warehouse_id]" class="form-select form-select-sm">
                                                <option value="">-- Select Warehouse --</option>
                                                @foreach($warehouses as $w)
                                                    <option value="{{ $w->id }}" {{ $item->warehouse_id == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $idx }}][batch_number]" class="form-control form-control-sm" value="{{ $item->batch_number }}">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][quantity_returned]" class="form-control form-control-sm qty-input" value="{{ $item->quantity_returned }}" oninput="calculateTotal()" required>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_cost]" class="form-control form-control-sm cost-input" value="{{ $item->unit_cost }}" oninput="calculateTotal()" required>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove(); calculateTotal();"><i class="fa-solid fa-trash"></i></button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                            <span class="fs-6 text-muted me-3">Estimated Total Return Value:</span>
                            <span class="fs-4 fw-bold text-danger" id="totalValueDisplay">${{ number_format($supplierReturn->total_value, 2) }}</span>
                        </div>
                    </div>
                </div>
                @else
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-cubes text-warning me-2"></i>Returned Fixed Asset</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Select Fixed Asset <span class="text-danger">*</span></label>
                            <select name="fixed_asset_id" id="assetSelect" class="form-select select2" required onchange="onAssetSelected(this)">
                                @foreach($vendorAssets as $ast)
                                    <option value="{{ $ast->id }}" 
                                            data-cost="{{ $ast->purchase_cost }}"
                                            data-accum="{{ $ast->accumulated_depreciation }}"
                                            data-nbv="{{ $ast->book_value }}"
                                            data-status="{{ $ast->status }}"
                                            data-number="{{ $ast->asset_number }}"
                                            {{ $supplierReturn->assetReturn?->fixed_asset_id == $ast->id ? 'selected' : '' }}>
                                        [{{ $ast->asset_number }}] {{ $ast->name }} (Cost: ${{ number_format($ast->purchase_cost, 2) }}, NBV: ${{ number_format($ast->book_value, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Submit Action Buttons -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Update draft or complete and post to GL</span>
                        <div class="d-flex gap-2">
                            <button type="submit" name="action" value="draft" class="btn btn-secondary shadow-sm">
                                <i class="fa-solid fa-save me-1"></i> Update Draft
                            </button>
                            <button type="submit" name="action" value="complete" class="btn btn-danger shadow-sm" onclick="return confirm('Complete this return now? This will immediately deduct inventory and post to the General Ledger.')">
                                <i class="fa-solid fa-circle-check me-1"></i> Update & Complete Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const allInvItems = @json($invItems);
const allWarehouses = @json($warehouses);
let rowIndex = {{ count($supplierReturn->items ?? []) }};

function addMedicineRow() {
    const tbody = document.getElementById('itemsTableBody');
    const tr = document.createElement('tr');
    const idx = rowIndex++;

    let itemOptions = '<option value="">-- Select Item --</option>';
    allInvItems.forEach(it => {
        const whId = it.original_warehouse_id || '';
        itemOptions += `<option value="${it.id}" data-price="${it.purchase_price}" data-warehouse-id="${whId}">${it.name}</option>`;
    });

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

function calculateTotal() {
    let total = 0;
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach(r => {
        const qty = parseFloat(r.querySelector('.qty-input')?.value) || 0;
        const cost = parseFloat(r.querySelector('.cost-input')?.value) || 0;
        total += (qty * cost);
    });
    const el = document.getElementById('totalValueDisplay');
    if (el) {
        el.innerText = '$' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}
</script>
@endsection
