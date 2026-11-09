@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-id-card text-danger me-2"></i> Driver Profile: {{ $driver->name }}
            </h2>
            <small class="text-muted">Registered on {{ $driver->created_at->format('M d, Y') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('ambulance_drivers.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <a href="{{ route('ambulance_drivers.edit', $driver) }}" class="btn btn-light border text-warning">
                <i class="fa-solid fa-pen me-1"></i> Edit Profile
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Profile Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 p-4 text-center mb-4">
                <div class="my-3">
                    <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-danger bg-opacity-10 text-danger" style="width:80px;height:80px;">
                        <i class="fa-solid fa-user-tie fa-2x"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-1">{{ $driver->name }}</h4>
                <p class="text-muted small mb-2">License: <code>{{ $driver->license_number }}</code></p>
                <div class="mb-3">{!! $driver->status_badge !!}</div>

                @if($driver->license_expired)
                    <div class="alert alert-danger small p-2 mb-3">
                        <i class="fa-solid fa-triangle-exclamation"></i> License EXPIRED on {{ $driver->license_expiry->format('M d, Y') }}
                    </div>
                @endif

                <div class="border-top pt-3 text-start small">
                    <div class="row g-2">
                        <div class="col-6 text-muted">Employee ID:</div>
                        <div class="col-6 fw-semibold text-end">{{ $driver->employee_id ?? 'N/A' }}</div>
                        <div class="col-6 text-muted">Phone:</div>
                        <div class="col-6 fw-semibold text-end">{{ $driver->phone }}</div>
                        <div class="col-6 text-muted">License Expiry:</div>
                        <div class="col-6 fw-bold text-end {{ $driver->license_expired ? 'text-danger' : 'text-success' }}">
                            {{ $driver->license_expiry->format('M d, Y') }}
                        </div>
                        <div class="col-6 text-muted">Staff Linked:</div>
                        <div class="col-6 fw-semibold text-end">{{ $driver->staff ? $driver->staff->designation : 'Direct Hire' }}</div>
                        <div class="col-6 text-muted">Total Trips:</div>
                        <div class="col-6 fw-bold text-end text-primary">{{ $driver->trips->count() }}</div>
                    </div>
                </div>
            </div>

            <!-- Emergency Contact -->
            <div class="card shadow-sm border-0 rounded-3 p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-danger"><i class="fa-solid fa-phone-volume me-2"></i> Contact Details</h5>
                <div class="small">
                    <p class="mb-2"><strong>Address:</strong> <span class="text-muted">{{ $driver->address ?? 'N/A' }}</span></p>
                    <p class="mb-2"><strong>Emergency Contact:</strong> <span class="text-muted">{{ $driver->emergency_contact_name ?? 'N/A' }}</span></p>
                    <p class="mb-0"><strong>Emergency Phone:</strong> <span class="text-muted">{{ $driver->emergency_contact_phone ?? 'N/A' }}</span></p>
                </div>
            </div>
        </div>

        <!-- Trip History -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-road text-danger me-2"></i> Assigned Vehicles</h5>
                </div>
                <div class="card-body p-0 border-top">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Vehicle #</th>
                                    <th>Brand / Model</th>
                                    <th>Type</th>
                                    <th>Fuel Type</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($driver->ambulances as $amb)
                                <tr>
                                    <td class="fw-bold"><a href="{{ route('ambulances.show', $amb) }}" class="text-danger text-decoration-none">{{ $amb->vehicle_number }}</a></td>
                                    <td>{{ $amb->brand }} {{ $amb->model }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $amb->vehicle_type }}</span></td>
                                    <td>{{ $amb->fuel_type }}</td>
                                    <td>{!! $amb->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No vehicles assigned.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Recent Trip Log</h5>
                </div>
                <div class="card-body p-0 border-top">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Trip #</th>
                                    <th>Patient</th>
                                    <th>Pickup</th>
                                    <th>Distance</th>
                                    <th>Charges</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($driver->trips->take(10) as $trip)
                                <tr>
                                    <td class="fw-bold">{{ $trip->trip_number }}</td>
                                    <td>{{ $trip->patient_name }}</td>
                                    <td>{{ $trip->pickup_time ? $trip->pickup_time->format('M d, Y') : 'N/A' }}</td>
                                    <td>{{ $trip->distance }} km</td>
                                    <td class="fw-bold">${{ number_format($trip->charges, 2) }}</td>
                                    <td>
                                        @if($trip->payment_status === 'paid')
                                            <span class="badge bg-success">Paid</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Unpaid</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No trips completed by this driver yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
