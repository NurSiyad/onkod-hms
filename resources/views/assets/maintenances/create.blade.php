@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.maintenances.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Schedule Asset Maintenance
            </h2>
            <p class="text-muted mb-0">Record preventive maintenance or log a corrective emergency repair event.</p>
        </div>
    </div>

    <!-- Create Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            <form action="{{ route('assets.maintenances.store') }}" method="POST">
                @csrf

                <div class="row g-3 mb-4">
                    <!-- Asset selection -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Select Asset <span class="text-danger">*</span></label>
                        <select name="fixed_asset_id" class="form-select" required>
                            <option value="">-- Choose Asset --</option>
                            @foreach($assets as $asset)
                            <option value="{{ $asset->id }}" {{ (old('fixed_asset_id') == $asset->id || (isset($selectedAsset) && $selectedAsset->id == $asset->id)) ? 'selected' : '' }}>
                                {{ $asset->asset_number }} – {{ $asset->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Type of Maintenance -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Maintenance Type <span class="text-danger">*</span></label>
                        <select name="maintenance_type" class="form-select" required>
                            <option value="preventive" selected>Preventive (Routine Service)</option>
                            <option value="corrective">Corrective (Breakdown Repair)</option>
                            <option value="emergency">Emergency (Immediate Intervention)</option>
                        </select>
                    </div>

                    <!-- Scheduled Date -->
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Scheduled Date <span class="text-danger">*</span></label>
                        <input type="date" name="scheduled_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>

                    <!-- Technician Staff selection -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Internal Technician (Staff)</label>
                        <select name="technician_staff_id" class="form-select">
                            <option value="">-- Choose Staff --</option>
                            @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->full_name }}{{ $staff->designation ? ' ('.$staff->designation.')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- External Technician Name -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">External Technician Name</label>
                        <input type="text" name="technician_name" class="form-control" placeholder="If outsourced to vendor technician">
                    </div>

                    <!-- Estimated Cost -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estimated / Logged Cost ($)</label>
                        <input type="number" step="0.01" name="cost" class="form-control" placeholder="0.00" value="0.00">
                    </div>

                    <!-- Notes -->
                    <div class="col-12">
                        <label class="form-label fw-semibold">Maintenance Instructions / Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Describe symptoms, checklist, or parts replaced..."></textarea>
                    </div>
                </div>

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.maintenances.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Schedule Activity</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
