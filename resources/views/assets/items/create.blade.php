@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.items.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Register Fixed Asset
            </h2>
            <p class="text-muted mb-0">Add a new fixed asset to the system inventory and configure its depreciation scheme.</p>
        </div>
    </div>

    <!-- Create Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            @if($prefill)
                <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-center">
                    <i class="fa-solid fa-circle-info fs-5 me-2"></i>
                    <div>
                        Pre-filled from <strong>Goods Receipt Note: {{ $prefill['grn_number'] }}</strong>. You can adjust the details before saving.
                    </div>
                </div>
            @endif

            <form action="{{ route('assets.items.store') }}" method="POST">
                @csrf

                <!-- Basic Information Section -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-info-circle me-1 text-danger"></i> Basic Information</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Asset Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $prefill['name'] ?? '') }}" required placeholder="e.g. Philips Ultrasound Machine">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id" class="form-select select2" required>
                            <option value="">-- Choose Category --</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Asset Type <span class="text-danger">*</span></label>
                        <select name="asset_type" id="asset_type" class="form-select select2" required>
                            <option value="">-- Choose Asset Type --</option>
                            @foreach($assetTypes as $type)
                            <option value="{{ $type->code ?? $type->name }}" {{ old('asset_type') == ($type->code ?? $type->name) ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Brand</label>
                        <input type="text" name="brand" class="form-control" value="{{ old('brand') }}" placeholder="e.g. Philips">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Model</label>
                        <input type="text" name="model" class="form-control" value="{{ old('model') }}" placeholder="e.g. ClearVue 350">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control" value="{{ old('serial_number') }}" placeholder="e.g. SN-84729">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Barcode / QR Code</label>
                        <input type="text" name="barcode_or_qr" class="form-control" value="{{ old('barcode_or_qr') }}" placeholder="e.g. BARCODE-4820">
                    </div>
                </div>

                <!-- Purchase & Vendor Section -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-cart-shopping me-1 text-danger"></i> Purchase & Acquisition</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', $prefill['purchase_date'] ?? date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Purchase Cost ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="purchase_cost" class="form-control" value="{{ old('purchase_cost', $prefill['purchase_cost'] ?? '') }}" required placeholder="0.00">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Supplier / Vendor</label>
                        <select name="vendor_id" class="form-select select2">
                            <option value="">-- Choose Vendor --</option>
                            @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" {{ old('vendor_id', $prefill['vendor_id'] ?? '') == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Asset (Credit Account) <span class="text-danger">*</span></label>
                        <select required name="payment_account_id" id="payment_account_id" class="form-select select2">
                            <option value="">-- Select Account --</option>
                            @foreach($paymentAccounts as $acc)
                            <option value="{{ $acc->id }}" {{ old('payment_account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->code }} – {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Manual Supplier Name</label>
                        <input type="text" name="supplier_name" class="form-control" value="{{ old('supplier_name', $prefill['supplier_name'] ?? '') }}" placeholder="If vendor is not in list">
                    </div>
                </div>

                <!-- Life & Depreciation Scheme -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-calculator me-1 text-danger"></i> Life & Depreciation Scheme</h5>

                <!-- Depreciation Toggle -->
                <div class="mb-3">
                    <label class="form-label fw-semibold d-block">Enable Depreciation</label>
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_depreciable" id="depr_off" value="0" {{ old('is_depreciable', '1') == '0' ? 'checked' : '' }}>
                            <label class="form-check-label" for="depr_off">
                                <span class="badge bg-secondary fs-6 px-3 py-2">⛔ OFF – No Depreciation</span>
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_depreciable" id="depr_on" value="1" {{ old('is_depreciable', '1') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label" for="depr_on">
                                <span class="badge bg-success fs-6 px-3 py-2">✅ ON – Apply Depreciation</span>
                            </label>
                        </div>
                    </div>
                    <small class="text-muted mt-1 d-block">Land, Artwork, and similar non-wasting assets do not depreciate. Turn OFF to skip depreciation fields.</small>
                </div>

                <!-- Depreciation fields (shown/hidden based on toggle) -->
                <div id="depreciationFields">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Useful Life (Years) <span class="text-danger depr-required">*</span></label>
                            <input type="number" name="useful_life" id="useful_life" class="form-control" value="{{ old('useful_life', 5) }}" min="1" placeholder="Years">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Salvage / Residual Value ($)</label>
                            <input type="number" step="0.01" name="salvage_value" class="form-control" value="{{ old('salvage_value', 0.00) }}" placeholder="0.00">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Depreciation Method <span class="text-danger depr-required">*</span></label>
                            <select name="depreciation_method" id="depreciation_method" class="form-select">
                                <option value="straight_line" selected>Straight Line Depreciation</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold">Initial Asset Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" selected>Active</option>
                                <option value="available">Available</option>
                                <option value="in_use">In Use</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Status field when depreciation is OFF -->
                <div id="statusFieldOnly" class="row g-3 mb-4" style="display:none;">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Initial Asset Status <span class="text-danger">*</span></label>
                        <select name="status_no_depr" id="status_no_depr" class="form-select">
                            <option value="active" selected>Active</option>
                            <option value="available">Available</option>
                            <option value="in_use">In Use</option>
                        </select>
                    </div>
                </div>

                <!-- Warranty Information -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-shield-halved me-1 text-danger"></i> Warranty Details</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Warranty Start Date</label>
                        <input type="date" name="warranty_start" class="form-control" value="{{ old('warranty_start') }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Warranty Expiry Date</label>
                        <input type="date" name="warranty_expiry" class="form-control" value="{{ old('warranty_expiry') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Warranty Details / Contacts</label>
                        <input type="text" name="warranty_details" class="form-control" value="{{ old('warranty_details') }}" placeholder="e.g. Phone number, contract number">
                    </div>
                </div>

                <!-- Assignment Snapshot & Notes -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-arrow-right-to-bracket me-1 text-danger"></i> Initial Assignment & Notes</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Initial Department</label>
                        <select name="department_id" class="form-select select2">
                            <option value="">-- No Department --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Asset Notes</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes', $prefill['notes'] ?? '') }}" placeholder="Condition or specific notes...">
                    </div>
                </div>

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.items.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Register Asset</button>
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
        width: '100%',
        placeholder: function() {
            return $(this).data('placeholder') || '-- Search or select --';
        }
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

    // Run on page load in case of old() values
    toggleDepreciation();

    // When status_no_depr changes, sync it to the status field inside depreciationFields
    $('#status_no_depr').on('change', function() {
        // When depreciation is OFF the main status select is inside depreciationFields (hidden)
        // We will sync via form submit handler
    });
});
</script>
@endpush
@endsection
