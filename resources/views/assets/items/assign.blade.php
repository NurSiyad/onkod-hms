@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Assign Asset: {{ $asset->name }} ({{ $asset->asset_number }})
            </h2>
            <p class="text-muted mb-0">Record assignment parameters to track the physical location and responsible personnel for this asset.</p>
        </div>
    </div>

    <!-- Assignment Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
            @endif

            <form action="{{ route('assets.items.assign', $asset) }}" method="POST">
                @csrf

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Assign To Type <span class="text-danger">*</span></label>
                        <select name="assigned_to" id="assigned_to" class="form-select" required onchange="toggleAssignmentFields()">
                            <option value="">-- Select Target --</option>
                            <option value="department">Department</option>
                            <option value="staff">Staff Member</option>
                            <option value="ward">Ward</option>
                            <option value="ambulance">Ambulance</option>
                            <option value="room">Specific Room (Manual Label)</option>
                        </select>
                    </div>

                    <!-- Department Selection -->
                    <div class="col-md-4 d-none" id="field_department">
                        <label class="form-label fw-semibold">Select Department <span class="text-danger">*</span></label>
                        <select name="assigned_id_dept" id="assigned_id_dept" class="form-select select2">
                            <option value="">-- Choose Department --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Staff Selection -->
                    <div class="col-md-4 d-none" id="field_staff">
                        <label class="form-label fw-semibold">Select Staff Member <span class="text-danger">*</span></label>
                        <select name="assigned_id_staff" id="assigned_id_staff" class="form-select select2">
                            <option value="">-- Choose Staff --</option>
                            @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->full_name }}{{ $staff->designation ? ' ('.$staff->designation.')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Ward Selection -->
                    <div class="col-md-4 d-none" id="field_ward">
                        <label class="form-label fw-semibold">Select Ward <span class="text-danger">*</span></label>
                        <select name="assigned_id_ward" id="assigned_id_ward" class="form-select select2">
                            <option value="">-- Choose Ward --</option>
                            @foreach($wards as $ward)
                            <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Ambulance Selection -->
                    <div class="col-md-4 d-none" id="field_ambulance">
                        <label class="form-label fw-semibold">Select Ambulance <span class="text-danger">*</span></label>
                        <select name="assigned_id_amb" id="assigned_id_amb" class="form-select select2">
                            <option value="">-- Choose Ambulance --</option>
                            @foreach($ambulances as $amb)
                            <option value="{{ $amb->id }}">{{ $amb->vehicle_number }} – {{ $amb->brand }} {{ $amb->model }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Room / Location input -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" id="location_label">Room / Extra Location Details</label>
                        <input type="text" name="assigned_location" class="form-control" placeholder="e.g. Room 301, Block B">
                    </div>

                    <!-- Assignment Date -->
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Assignment Date <span class="text-danger">*</span></label>
                        <input type="date" name="assigned_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>

                    <!-- Notes -->
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Assignment Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Special usage terms or hand-off remarks...">
                    </div>
                </div>

                <!-- Hidden Input to receive the consolidated target id -->
                <input type="hidden" name="assigned_id" id="assigned_id" value="">

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4" onclick="consolidateId()">Confirm Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAssignmentFields() {
    var type = document.getElementById('assigned_to').value;
    
    // Hide all
    document.getElementById('field_department').classList.add('d-none');
    document.getElementById('field_staff').classList.add('d-none');
    document.getElementById('field_ward').classList.add('d-none');
    document.getElementById('field_ambulance').classList.add('d-none');
    
    // Change location label dynamically
    var locLabel = document.getElementById('location_label');
    locLabel.innerHTML = "Room / Extra Location Details";

    // Show appropriate
    if (type === 'department') {
        document.getElementById('field_department').classList.remove('d-none');
    } else if (type === 'staff') {
        document.getElementById('field_staff').classList.remove('d-none');
    } else if (type === 'ward') {
        document.getElementById('field_ward').classList.remove('d-none');
    } else if (type === 'ambulance') {
        document.getElementById('field_ambulance').classList.remove('d-none');
        locLabel.innerHTML = "Base Station Location";
    }
}

function consolidateId() {
    var type = document.getElementById('assigned_to').value;
    var targetId = null;

    if (type === 'department') {
        targetId = document.getElementById('assigned_id_dept').value;
    } else if (type === 'staff') {
        targetId = document.getElementById('assigned_id_staff').value;
    } else if (type === 'ward') {
        targetId = document.getElementById('assigned_id_ward').value;
    } else if (type === 'ambulance') {
        targetId = document.getElementById('assigned_id_amb').value;
    }

    document.getElementById('assigned_id').value = targetId;
}
</script>
@endsection
