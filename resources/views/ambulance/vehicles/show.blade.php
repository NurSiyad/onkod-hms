@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-medical text-danger me-2"></i> Vehicle Details: {{ $ambulance->vehicle_number }}
            </h2>
            <small class="text-muted">Registered Chasis Details and Fleet History</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('ambulances.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <a href="{{ route('ambulances.edit', $ambulance) }}" class="btn btn-light border text-warning">
                <i class="fa-solid fa-pen me-1"></i> Edit Specifications
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Sidebar Profile info -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 p-4 mb-4 text-center">
                <div class="my-3">
                    <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-danger bg-opacity-10 text-danger" style="width: 80px; height: 80px;">
                        <i class="fa-solid fa-truck-medical fa-2x"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-1">{{ $ambulance->vehicle_number }}</h4>
                <p class="text-muted small mb-3">{{ $ambulance->brand }} {{ $ambulance->model }}</p>
                <div class="mb-3">
                    {!! $ambulance->status_badge !!}
                </div>
                <div class="border-top pt-3 text-start small">
                    <div class="row g-2">
                        <div class="col-6 text-muted">Vehicle Type:</div>
                        <div class="col-6 fw-semibold text-end">{{ $ambulance->vehicle_type }}</div>
                        <div class="col-6 text-muted">Fuel Type:</div>
                        <div class="col-6 fw-semibold text-end">{{ $ambulance->fuel_type }}</div>
                        <div class="col-6 text-muted">Capacity:</div>
                        <div class="col-6 fw-semibold text-end">{{ $ambulance->capacity ?? '4' }} persons</div>
                        <div class="col-6 text-muted">Year:</div>
                        <div class="col-6 fw-semibold text-end">{{ $ambulance->year ?? 'N/A' }}</div>
                        <div class="col-6 text-muted">Next Service:</div>
                        <div class="col-6 fw-bold text-end {{ $ambulance->service_due ? 'text-danger' : 'text-success' }}">
                            {{ $ambulance->service_due_date ? $ambulance->service_due_date->format('M d, Y') : 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assignments Card -->
            <div class="card shadow-sm border-0 rounded-3 p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-danger"><i class="fa-solid fa-id-card me-2"></i> Assigned Driver</h5>
                @if($ambulance->driver)
                    <div class="small">
                        <p class="mb-2"><strong>Name:</strong> <a href="{{ route('ambulance_drivers.show', $ambulance->driver_id) }}" class="text-danger fw-bold text-decoration-none">{{ $ambulance->driver->name }}</a></p>
                        <p class="mb-2"><strong>License No:</strong> <span class="text-muted">{{ $ambulance->driver->license_number }}</span></p>
                        <p class="mb-0"><strong>Phone:</strong> <span class="text-muted">{{ $ambulance->driver->phone }}</span></p>
                    </div>
                @else
                    <div class="alert alert-warning small p-2 mb-0 text-center">
                        <i class="fa-solid fa-triangle-exclamation"></i> No driver assigned.
                    </div>
                @endif
            </div>
        </div>

        <!-- History tabs -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-route text-danger me-2"></i> Recent Trip History</h5>
                </div>
                <div class="card-body p-0 border-top">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Trip #</th>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Distance</th>
                                    <th>Charges</th>
                                    <th>Billing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ambulance->trips as $trip)
                                <tr>
                                    <td class="fw-bold">{{ $trip->trip_number }}</td>
                                    <td>{{ $trip->patient_name }}</td>
                                    <td>{{ $trip->pickup_time ? $trip->pickup_time->format('M d, Y') : 'N/A' }}</td>
                                    <td>{{ $trip->distance }} km</td>
                                    <td class="fw-bold">${{ number_format($trip->charges, 2) }}</td>
                                    <td>
                                        @if($trip->bill)
                                            <span class="badge bg-success">Billed (#{{ $trip->bill->bill_number }})</span>
                                        @else
                                            <span class="badge bg-secondary">Not Billed</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No trips completed by this vehicle yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Maintenance & Fuel Logs -->
            <div class="row g-4">
                <!-- Maintenance -->
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-wrench text-danger me-2"></i> Recent Maintenances</h6>
                            <a href="{{ route('ambulance_maintenances.index') }}" class="btn btn-xs btn-outline-danger px-2">Manage</a>
                        </div>
                        <div class="card-body p-0 border-top">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($ambulance->maintenances->take(5) as $mt)
                                        <tr>
                                            <td>{{ $mt->service_date->format('M d, Y') }}</td>
                                            <td>{{ $mt->maintenance_type }}</td>
                                            <td class="fw-bold">${{ number_format($mt->cost, 2) }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">No maintenance entries logged.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fuel Logs -->
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-gas-pump text-danger me-2"></i> Recent Fuel Logs</h6>
                            <a href="{{ route('ambulance_fuel_logs.index') }}" class="btn btn-xs btn-outline-danger px-2">Manage</a>
                        </div>
                        <div class="card-body p-0 border-top">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Odometer</th>
                                            <th>Amount</th>
                                            <th>Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($ambulance->fuelLogs->take(5) as $fl)
                                        <tr>
                                            <td>{{ $fl->date->format('M d, Y') }}</td>
                                            <td>{{ $fl->odometer_reading ? number_format($fl->odometer_reading) . ' km' : 'N/A' }}</td>
                                            <td>{{ $fl->fuel_amount }} L</td>
                                            <td class="fw-bold">${{ number_format($fl->cost, 2) }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">No fuel logs found.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
