@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.transfers.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Request Asset Transfer
            </h2>
            <p class="text-muted mb-0">Initiate a transfer workflow to re-assign an asset to a new physical or functional destination.</p>
        </div>
    </div>

    <!-- Create Transfer Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            <form action="{{ route('assets.transfers.store') }}" method="POST">
                @csrf

                <!-- Asset selection -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Select Asset to Transfer <span class="text-danger">*</span></label>
                        <select name="fixed_asset_id" id="fixed_asset_id" class="form-select" required onchange="updateCurrentLocation()">
                            <option value="">-- Choose Asset --</option>
                            @foreach($assets as $asset)
                            <option value="{{ $asset->id }}" 
                                    data-type="{{ $asset->assigned_to }}" 
                                    data-id="{{ $asset->assigned_id }}" 
                                    data-loc="{{ $asset->assigned_location }}"
                                    data-label="{{ $asset->assigned_target_label }}"
                                    {{ (old('fixed_asset_id') == $asset->id || (isset($selectedAsset) && $selectedAsset->id == $asset->id)) ? 'selected' : '' }}>
                                {{ $asset->asset_number }} – {{ $asset->name }} (Current: {{ $asset->assigned_target_label }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Current Location (Pre-filled via JS) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Current Location / Assignee</label>
                        <input type="text" id="current_location_display" class="form-control bg-light" readonly value="Select an asset first...">
                        
                        <!-- Hidden fields to hold the 'From' state -->
                        <input type="hidden" name="from_type" id="from_type" value="">
                        <input type="hidden" name="from_id" id="from_id" value="">
                        <input type="hidden" name="from_location" id="from_location" value="">
                    </div>
                </div>

                <!-- Destination Selection -->
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-arrow-right-long me-1 text-danger"></i> Destination Target</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Transfer To Type <span class="text-danger">*</span></label>
                        <select name="to_type" id="to_type" class="form-select" required onchange="toggleToFields()">
                            <option value="">-- Select Target --</option>
                            <option value="department">Department</option>
                            <option value="staff">Staff Member</option>
                            <option value="ward">Ward</option>
                            <option value="warehouse">Warehouse</option>
                            <option value="room">Specific Room (Manual Label)</option>
                        </select>
                    </div>

                    <!-- To Department selection -->
                    <div class="col-md-4 d-none" id="field_to_dept">
                        <label class="form-label fw-semibold">Select Destination Department <span class="text-danger">*</span></label>
                        <select name="to_id_dept" id="to_id_dept" class="form-select">
                            <option value="">-- Choose Department --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- To Staff selection -->
                    <div class="col-md-4 d-none" id="field_to_staff">
                        <label class="form-label fw-semibold">Select Destination Staff <span class="text-danger">*</span></label>
                        <select name="to_id_staff" id="to_id_staff" class="form-select">
                            <option value="">-- Choose Staff --</option>
                            @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- To Ward selection -->
                    <div class="col-md-4 d-none" id="field_to_ward">
                        <label class="form-label fw-semibold">Select Destination Ward <span class="text-danger">*</span></label>
                        <select name="to_id_ward" id="to_id_ward" class="form-select">
                            <option value="">-- Choose Ward --</option>
                            @foreach($wards as $ward)
                            <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- To Warehouse selection -->
                    <div class="col-md-4 d-none" id="field_to_wh">
                        <label class="form-label fw-semibold">Select Destination Warehouse <span class="text-danger">*</span></label>
                        <select name="to_id_wh" id="to_id_wh" class="form-select">
                            <option value="">-- Choose Warehouse --</option>
                            @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- To Manual Location input -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" id="to_loc_label">Room / Extra Location Details</label>
                        <input type="text" name="to_location" class="form-control" placeholder="e.g. Ward C, Room 204">
                    </div>

                    <!-- Transfer Date -->
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Requested Transfer Date <span class="text-danger">*</span></label>
                        <input type="date" name="transfer_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>

                    <!-- Reason -->
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Reason for Transfer</label>
                        <input type="text" name="reason" class="form-control" placeholder="Explain why this transfer is required...">
                    </div>
                </div>

                <!-- Hidden Input to consolidate the destination ID -->
                <input type="hidden" name="to_id" id="to_id" value="">

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.transfers.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4" onclick="consolidateToId()">Request Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateCurrentLocation() {
    var select = document.getElementById('fixed_asset_id');
    var selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value === "") {
        document.getElementById('current_location_display').value = "Select an asset first...";
        document.getElementById('from_type').value = "";
        document.getElementById('from_id').value = "";
        document.getElementById('from_location').value = "";
        return;
    }

    var type = selectedOption.getAttribute('data-type') || "";
    var id = selectedOption.getAttribute('data-id') || "";
    var loc = selectedOption.getAttribute('data-loc') || "";
    var label = selectedOption.getAttribute('data-label') || "Unassigned";

    document.getElementById('current_location_display').value = label + (loc ? " (" + loc + ")" : "");
    document.getElementById('from_type').value = type;
    document.getElementById('from_id').value = id;
    document.getElementById('from_location').value = loc;
}

function toggleToFields() {
    var type = document.getElementById('to_type').value;

    // Hide all
    document.getElementById('field_to_dept').classList.add('d-none');
    document.getElementById('field_to_staff').classList.add('d-none');
    document.getElementById('field_to_ward').classList.add('d-none');
    document.getElementById('field_to_wh').classList.add('d-none');

    var locLabel = document.getElementById('to_loc_label');
    locLabel.innerHTML = "Room / Extra Location Details";

    // Show appropriate
    if (type === 'department') {
        document.getElementById('field_to_dept').classList.remove('d-none');
    } else if (type === 'staff') {
        document.getElementById('field_to_staff').classList.remove('d-none');
    } else if (type === 'ward') {
        document.getElementById('field_to_ward').classList.remove('d-none');
    } else if (type === 'warehouse') {
        document.getElementById('field_to_wh').classList.remove('d-none');
        locLabel.innerHTML = "Storage Rack / Bin Details";
    }
}

function consolidateToId() {
    var type = document.getElementById('to_type').value;
    var targetId = null;

    if (type === 'department') {
        targetId = document.getElementById('to_id_dept').value;
    } else if (type === 'staff') {
        targetId = document.getElementById('to_id_staff').value;
    } else if (type === 'ward') {
        targetId = document.getElementById('to_id_ward').value;
    } else if (type === 'warehouse') {
        targetId = document.getElementById('to_id_wh').value;
    }

    document.getElementById('to_id').value = targetId;
}

// Initial triggers
window.onload = function() {
    updateCurrentLocation();
}
</script>
@endsection
