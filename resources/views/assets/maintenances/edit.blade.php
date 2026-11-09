@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.maintenances.show', $maintenance) }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Update Maintenance: {{ $maintenance->maintenance_number }}
            </h2>
            <p class="text-muted mb-0">Record actual results, set completion status, or change technician assignments.</p>
        </div>
    </div>

    <!-- Edit Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            <form action="{{ route('assets.maintenances.update', $maintenance) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Asset Reference</label>
                        <input type="text" class="form-control bg-light" readonly value="{{ $maintenance->asset->asset_number }} – {{ $maintenance->asset->name }}">
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Maintenance Type <span class="text-danger">*</span></label>
                        <select name="maintenance_type" class="form-select" required>
                            <option value="preventive" {{ old('maintenance_type', $maintenance->maintenance_type) === 'preventive' ? 'selected' : '' }}>Preventive</option>
                            <option value="corrective" {{ old('maintenance_type', $maintenance->maintenance_type) === 'corrective' ? 'selected' : '' }}>Corrective</option>
                            <option value="emergency" {{ old('maintenance_type', $maintenance->maintenance_type) === 'emergency' ? 'selected' : '' }}>Emergency</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Workflow Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="scheduled" {{ old('status', $maintenance->status) === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="in_progress" {{ old('status', $maintenance->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="completed" {{ old('status', $maintenance->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="closed" {{ old('status', $maintenance->status) === 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Scheduled Date <span class="text-danger">*</span></label>
                        <input type="date" name="scheduled_date" class="form-control" value="{{ old('scheduled_date', $maintenance->scheduled_date ? $maintenance->scheduled_date->toDateString() : '') }}" required>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Completion Date</label>
                        <input type="date" name="completion_date" class="form-control" value="{{ old('completion_date', $maintenance->completion_date ? $maintenance->completion_date->toDateString() : '') }}">
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">Internal Technician (Staff)</label>
                        <select name="technician_staff_id" class="form-select">
                            <option value="">-- Choose Staff --</option>
                            @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}" {{ old('technician_staff_id', $maintenance->technician_staff_id) == $staff->id ? 'selected' : '' }}>{{ $staff->full_name }}{{ $staff->designation ? ' ('.$staff->designation.')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-semibold">External Technician</label>
                        <input type="text" name="technician_name" class="form-control" value="{{ old('technician_name', $maintenance->technician_name) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Actual Maintenance Cost ($)</label>
                        <input type="number" step="0.01" name="cost" class="form-control" value="{{ old('cost', $maintenance->cost) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Action Taken / Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $maintenance->notes) }}</textarea>
                    </div>
                </div>

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.maintenances.show', $maintenance) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Update Activity</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
