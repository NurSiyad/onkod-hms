@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-wrench text-danger me-2"></i> Vehicle Maintenance Log
            </h2>
            <small class="text-muted">Record and track servicing, repairs, and inspection schedules</small>
        </div>
        <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
            <i class="fa-solid fa-plus me-1"></i> Record Maintenance
        </button>
    </div>

    @include('ambulance.tabs')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Vehicle #</th>
                            <th>Service Date</th>
                            <th>Maintenance Type</th>
                            <th>Vendor / Garage</th>
                            <th>Cost ($)</th>
                            <th>Next Service Due</th>
                            <th>Notes</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maintenances as $mt)
                        <tr>
                            <td class="fw-bold">
                                <a href="{{ route('ambulances.show', $mt->ambulance) }}" class="text-danger text-decoration-none">
                                    {{ $mt->ambulance->vehicle_number }}
                                </a>
                            </td>
                            <td>{{ $mt->service_date->format('M d, Y') }}</td>
                            <td><span class="badge bg-light text-dark border px-2 py-1">{{ $mt->maintenance_type }}</span></td>
                            <td>{{ $mt->vendor ?? 'N/A' }}</td>
                            <td class="fw-bold">${{ number_format($mt->cost, 2) }}</td>
                            <td class="{{ $mt->next_service_date && $mt->next_service_date->isPast() ? 'text-danger fw-bold' : '' }}">
                                {{ $mt->next_service_date ? $mt->next_service_date->format('M d, Y') : 'N/A' }}
                            </td>
                            <td>{{ Str::limit($mt->notes, 30) ?? '–' }}</td>
                            <td class="text-end pe-4">
                                <form action="{{ route('ambulance_maintenances.destroy', $mt) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this maintenance record?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light border" title="Delete"><i class="fa-solid fa-trash text-danger"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">No maintenance records found. Click 'Record Maintenance' to log a service.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Maintenance Modal -->
<div class="modal fade" id="addMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-wrench me-2"></i> Log Vehicle Maintenance</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('ambulance_maintenances.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Select Vehicle <span class="text-danger">*</span></label>
                            <select name="ambulance_id" class="form-select select2" style="width:100%;" required>
                                <option value="">-- Select Ambulance --</option>
                                @foreach($ambulances as $amb)
                                <option value="{{ $amb->id }}">{{ $amb->vehicle_number }} – {{ $amb->brand }} {{ $amb->model }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Service Date <span class="text-danger">*</span></label>
                            <input type="date" name="service_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Maintenance Type <span class="text-danger">*</span></label>
                            <select name="maintenance_type" class="form-select" required>
                                <option value="Routine Service">Routine Service</option>
                                <option value="Oil Change">Oil Change</option>
                                <option value="Tyre Replacement">Tyre Replacement</option>
                                <option value="Brake Service">Brake Service</option>
                                <option value="Battery Replacement">Battery Replacement</option>
                                <option value="Engine Repair">Engine Repair</option>
                                <option value="Transmission Repair">Transmission Repair</option>
                                <option value="Body Repair">Body Repair</option>
                                <option value="Electrical Repair">Electrical Repair</option>
                                <option value="Annual Inspection">Annual Inspection</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Service Cost ($) <span class="text-danger">*</span></label>
                            <input type="number" name="cost" class="form-control" value="0" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Garage / Service Vendor</label>
                            <input type="text" name="vendor" class="form-control" placeholder="e.g. City Auto Garage">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Next Service Due Date</label>
                            <input type="date" name="next_service_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Notes / Repair Description</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Describe parts replaced, issues found, recommendations..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Maintenance Log
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
