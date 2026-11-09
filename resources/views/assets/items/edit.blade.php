@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Edit Asset: {{ $asset->asset_number }}
            </h2>
            <p class="text-muted mb-0">Modify asset characteristics, useful life, supplier, or warranty parameters.</p>
        </div>
    </div>

    <!-- Edit Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            <form action="{{ route('assets.items.update', $asset) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- Basic Information Section -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-info-circle me-1 text-danger"></i> Basic Information</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Asset Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $asset->name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id" class="form-select select2" required>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $asset->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Asset Type <span class="text-danger">*</span></label>
                        <select name="asset_type" id="asset_type" class="form-select select2" required>
                            <option value="">-- Choose Asset Type --</option>
                            @foreach($assetTypes as $type)
                            @php $typeCode = $type->code ?? $type->name; @endphp
                            <option value="{{ $typeCode }}" {{ old('asset_type', $asset->asset_type) == $typeCode ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                            {{-- Fallback: if existing asset_type not matched in list, show it --}}
                            @if($asset->asset_type && !$assetTypes->first(fn($t) => ($t->code ?? $t->name) === $asset->asset_type))
                            <option value="{{ $asset->asset_type }}" selected>{{ ucfirst(str_replace('_',' ', $asset->asset_type)) }} (legacy)</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Brand</label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand', $asset->brand) }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Model</label>
                        <input type="text" name="model" class="form-control" value="{{ old('model', $asset->model) }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control" value="{{ old('serial_number', $asset->serial_number) }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Barcode / QR Code</label>
                        <input type="text" name="barcode_or_qr" class="form-control" value="{{ old('barcode_or_qr', $asset->barcode_or_qr) }}">
                    </div>
                </div>

                <!-- Purchase & Vendor Section -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-cart-shopping me-1 text-danger"></i> Purchase & Acquisition</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', $asset->purchase_date ? $asset->purchase_date->toDateString() : '') }}" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Purchase Cost ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="purchase_cost" class="form-control" value="{{ old('purchase_cost', $asset->purchase_cost) }}" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Supplier / Vendor</label>
                        <select name="vendor_id" class="form-select select2">
                            <option value="">-- Choose Vendor --</option>
                            @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ old('vendor_id', $asset->vendor_id) == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Asset  (Credit Account) <span class="text-danger">*</span></label>
                        <select required name="payment_account_id" id="payment_account_id" class="form-select select2">
                            <option value="">-- Select Account --</option>
                            @foreach($paymentAccounts as $acc)
                            <option value="{{ $acc->id }}" {{ old('payment_account_id', $asset->payment_account_id) == $acc->id ? 'selected' : '' }}>{{ $acc->code }} – {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Manual Supplier Name</label>
                        <input type="text" name="supplier_name" class="form-control" value="{{ old('supplier_name', $asset->supplier_name) }}">
                    </div>
                </div>

                <!-- Life & Depreciation Scheme -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-calculator me-1 text-danger"></i> Life & Depreciation Scheme</h5>

                <!-- Depreciation Toggle -->
                @php $currentDepr = old('is_depreciable', $asset->is_depreciable ?? true) ? '1' : '0'; @endphp
                <div class="mb-3">
                    <label class="form-label fw-semibold d-block">Enable Depreciation</label>
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_depreciable" id="depr_off" value="0" {{ $currentDepr === '0' ? 'checked' : '' }}>
                            <label class="form-check-label" for="depr_off">
                                <span class="badge bg-secondary fs-6 px-3 py-2">⛔ OFF – No Depreciation</span>
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_depreciable" id="depr_on" value="1" {{ $currentDepr === '1' ? 'checked' : '' }}>
                            <label class="form-check-label" for="depr_on">
                                <span class="badge bg-success fs-6 px-3 py-2">✅ ON – Apply Depreciation</span>
                            </label>
                        </div>
                    </div>
                    <small class="text-muted mt-1 d-block">Land, Artwork, and similar non-wasting assets do not depreciate.</small>
                </div>

                <!-- Depreciation fields (shown/hidden based on toggle) -->
                <div id="depreciationFields">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Useful Life (Years) <span class="text-danger depr-required">*</span></label>
                            <input type="number" name="useful_life" id="useful_life" class="form-control" value="{{ old('useful_life', $asset->useful_life) }}" min="1">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Salvage / Residual Value ($)</label>
                            <input type="number" step="0.01" name="salvage_value" class="form-control" value="{{ old('salvage_value', $asset->salvage_value) }}">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Depreciation Method <span class="text-danger depr-required">*</span></label>
                            <select name="depreciation_method" id="depreciation_method" class="form-select">
                                <option value="straight_line" {{ old('depreciation_method', $asset->depreciation_method) === 'straight_line' ? 'selected' : '' }}>Straight Line Depreciation</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Asset Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="active"            {{ old('status', $asset->status) === 'active'            ? 'selected' : '' }}>Active</option>
                                <option value="available"         {{ old('status', $asset->status) === 'available'         ? 'selected' : '' }}>Available</option>
                                <option value="in_use"            {{ old('status', $asset->status) === 'in_use'            ? 'selected' : '' }}>In Use</option>
                                <option value="under_maintenance" {{ old('status', $asset->status) === 'under_maintenance' ? 'selected' : '' }}>Under Maintenance</option>
                                <option value="damaged"           {{ old('status', $asset->status) === 'damaged'           ? 'selected' : '' }}>Damaged</option>
                                <option value="lost"              {{ old('status', $asset->status) === 'lost'              ? 'selected' : '' }}>Lost</option>
                                <option value="retired"           {{ old('status', $asset->status) === 'retired'           ? 'selected' : '' }}>Retired</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Status field when depreciation is OFF -->
                <div id="statusFieldOnly" class="row g-3 mb-4" style="display:none;">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Asset Status <span class="text-danger">*</span></label>
                        <select name="status_no_depr" id="status_no_depr" class="form-select">
                            <option value="active"            {{ old('status', $asset->status) === 'active'            ? 'selected' : '' }}>Active</option>
                            <option value="available"         {{ old('status', $asset->status) === 'available'         ? 'selected' : '' }}>Available</option>
                            <option value="in_use"            {{ old('status', $asset->status) === 'in_use'            ? 'selected' : '' }}>In Use</option>
                            <option value="under_maintenance" {{ old('status', $asset->status) === 'under_maintenance' ? 'selected' : '' }}>Under Maintenance</option>
                            <option value="damaged"           {{ old('status', $asset->status) === 'damaged'           ? 'selected' : '' }}>Damaged</option>
                            <option value="lost"              {{ old('status', $asset->status) === 'lost'              ? 'selected' : '' }}>Lost</option>
                            <option value="retired"           {{ old('status', $asset->status) === 'retired'           ? 'selected' : '' }}>Retired</option>
                        </select>
                    </div>
                </div>

                <!-- Warranty Information -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-shield-halved me-1 text-danger"></i> Warranty Details</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Warranty Start Date</label>
                        <input type="date" name="warranty_start" class="form-control" value="{{ old('warranty_start', $asset->warranty_start ? $asset->warranty_start->toDateString() : '') }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Warranty Expiry Date</label>
                        <input type="date" name="warranty_expiry" class="form-control" value="{{ old('warranty_expiry', $asset->warranty_expiry ? $asset->warranty_expiry->toDateString() : '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Warranty Details / Contacts</label>
                        <input type="text" name="warranty_details" class="form-control" value="{{ old('warranty_details', $asset->warranty_details) }}">
                    </div>
                </div>

                <!-- Department Assignment & Notes -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-arrow-right-to-bracket me-1 text-danger"></i> Department Assignment & Notes</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Primary Department</label>
                        <select name="department_id" class="form-select select2">
                            <option value="">-- No Department --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $asset->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Asset Notes</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes', $asset->notes) }}">
                    </div>
                </div>

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    // Initialize Select2 for all select2 dropdowns
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // Depreciation toggle
    function toggleDepreciation() {
        var isOn = $('input[name="is_depreciable"]:checked').val() === '1';
        if (isOn) {
            $('#depreciationFields').show();
            $('#statusFieldOnly').hide();
            $('#useful_life').prop('required', true);
            $('#depreciation_method').prop('required', true);
        } else {
            $('#depreciationFields').hide();
            $('#statusFieldOnly').show();
            $('#useful_life').prop('required', false).val('');
            $('#depreciation_method').prop('required', false);
        }
    }

    $('input[name="is_depreciable"]').on('change', toggleDepreciation);
    toggleDepreciation();
});
</script>
@endpush
@endsection
