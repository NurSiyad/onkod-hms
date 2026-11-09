@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-fast text-danger me-2"></i> Dispatch Details: {{ $request->request_number }}
            </h2>
            <small class="text-muted">Logged {{ $request->created_at->format('M d, Y \a\t h:i A') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('ambulance_requests.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            @if(!in_array($request->status, ['completed', 'cancelled']))
            <a href="{{ route('ambulance_requests.edit', $request) }}" class="btn btn-light border text-warning">
                <i class="fa-solid fa-pen me-1"></i> Edit
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main Details -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info text-danger me-2"></i> Dispatch Information</h5>
                    {!! $request->status_badge !!}
                </div>
                <div class="card-body border-top">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Patient</span>
                            <span class="fs-6 fw-bold text-dark">
                                @if($request->patient)
                                    {{ $request->patient->first_name }} {{ $request->patient->last_name ?? '' }}
                                    <small class="text-muted">(ID: {{ $request->patient->id }})</small>
                                @else
                                    {{ $request->patient_name ?? 'External / Emergency Call' }}
                                    <small class="badge bg-secondary">Unregistered</small>
                                @endif
                            </span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Emergency Level</span>
                            <span class="d-block mt-1">{!! $request->emergency_badge !!}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Pickup Location</span>
                            <span class="fs-6 fw-semibold text-dark">{{ $request->pickup_location }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Destination</span>
                            <span class="fs-6 fw-semibold text-dark">{{ $request->destination }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Requested On</span>
                            <span class="fw-semibold">{{ $request->request_date->format('M d, Y') }} at {{ \Carbon\Carbon::parse($request->request_time)->format('h:i A') }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Requested By</span>
                            <span class="fw-semibold">{{ $request->requestedBy ? $request->requestedBy->name : 'System' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assignment -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck-medical text-danger me-2"></i> Vehicle & Driver Assignment</h5>
                </div>
                <div class="card-body border-top">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Assigned Vehicle</span>
                            @if($request->ambulance)
                                <a href="{{ route('ambulances.show', $request->ambulance) }}" class="fw-bold text-danger text-decoration-none fs-6">{{ $request->ambulance->vehicle_number }}</a>
                                <span class="text-muted d-block">{{ $request->ambulance->brand }} {{ $request->ambulance->model }}</span>
                            @else
                                <span class="text-muted">Not assigned yet.</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Assigned Driver</span>
                            @if($request->driver)
                                <a href="{{ route('ambulance_drivers.show', $request->driver) }}" class="fw-bold text-danger text-decoration-none fs-6">{{ $request->driver->name }}</a>
                                <span class="text-muted d-block">{{ $request->driver->license_number }}</span>
                            @else
                                <span class="text-muted">Not assigned yet.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trip Summary if completed -->
            @if($request->status === 'completed' && $request->trip)
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-success text-white py-3 border-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-road me-2"></i> Trip Summary</h5>
                </div>
                <div class="card-body border-top">
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Trip Number</span>
                            <span class="fs-6 fw-bold text-dark">{{ $request->trip->trip_number }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Distance</span>
                            <span class="fs-6 fw-bold text-dark">{{ $request->trip->distance }} km</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Charges</span>
                            <span class="fs-6 fw-bold text-dark">${{ number_format($request->trip->charges, 2) }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Pickup Time</span>
                            <span>{{ $request->trip->pickup_time ? $request->trip->pickup_time->format('h:i A') : 'N/A' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Arrival Time</span>
                            <span>{{ $request->trip->arrival_time ? $request->trip->arrival_time->format('h:i A') : 'N/A' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Duration</span>
                            <span>{{ $request->trip->duration ?? 'N/A' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted fw-bold d-block">Payment Status</span>
                            @if($request->trip->payment_status === 'paid')
                                <span class="badge bg-success">Paid</span>
                            @else
                                <span class="badge bg-warning text-dark">Unpaid</span>
                            @endif
                        </div>
                        <div class="col-md-8">
                            <span class="text-muted fw-bold d-block">Invoice</span>
                            @if($request->trip->bill)
                                <a href="{{ route('bills.show', $request->trip->bill_id) }}" class="btn btn-sm btn-outline-danger">
                                    <i class="fa-solid fa-file-invoice"></i> View Bill #{{ $request->trip->bill->bill_number }}
                                </a>
                            @else
                                <span class="text-muted">No bill generated.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Actions -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2">Workflow Actions</h5>
                <div class="d-grid gap-2">
                    @if(!in_array($request->status, ['completed', 'cancelled']))
                        <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#completeTripModal">
                            <i class="fa-solid fa-flag-checkered me-1"></i> Complete Trip & Log Details
                        </button>
                        <a href="{{ route('ambulance_requests.edit', $request) }}" class="btn btn-outline-warning">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Update Status / Reassign
                        </a>
                    @else
                        <div class="alert alert-{{ $request->status === 'completed' ? 'success' : 'secondary' }} text-center small mb-0 p-3">
                            <i class="fa-solid fa-{{ $request->status === 'completed' ? 'circle-check' : 'ban' }}"></i>
                            This dispatch was <strong>{{ ucfirst($request->status) }}</strong>.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Complete Trip Modal -->
@if(!in_array($request->status, ['completed', 'cancelled']))
<div class="modal fade" id="completeTripModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-flag-checkered me-2"></i> Complete Trip & Log Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('ambulance_requests.complete', $request) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Pickup Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="pickup_time" class="form-control" value="{{ $request->request_date->format('Y-m-d') }}T{{ \Carbon\Carbon::parse($request->request_time)->format('H:i') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Arrival at Scene <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="arrival_time" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Completion Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="completion_time" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Distance Covered (km) <span class="text-danger">*</span></label>
                            <input type="number" name="distance" class="form-control" id="distance_input" value="0" min="0.1" step="0.1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Trip Charges ($) <span class="text-danger">*</span></label>
                            <input type="number" name="charges" id="charges_input" class="form-control" value="0" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Payment Status <span class="text-danger">*</span></label>
                            <select name="payment_status" class="form-select" required>
                                <option value="unpaid">Pending / Unpaid</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info small p-2 mb-0">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                If this patient is registered and charges > $0, an invoice will be automatically generated and linked to their billing account.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Notes / Remarks</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any relevant observations during the trip..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Submit Trip Log
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
