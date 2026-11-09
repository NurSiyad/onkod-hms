@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-medical text-danger me-2"></i> Ambulance Fleet Management
            </h2>
            <small class="text-muted">Dispatch emergency transport, manage vehicle maintenance, and driver schedules</small>
        </div>
    </div>

    <!-- Navigation Tabs -->
    @include('ambulance.tabs')

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Fleet</h6>
                            <h3 class="fw-bold mb-0 text-dark">{{ $stats['total_ambulances'] }}</h3>
                        </div>
                        <div class="p-3 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-bus fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Available</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $stats['available'] }}</h3>
                        </div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-circle-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">On Duty</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ $stats['on_duty'] }}</h3>
                        </div>
                        <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="fa-solid fa-truck-ramp-box fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">In Workshop</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $stats['under_maintenance'] }}</h3>
                        </div>
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-screwdriver-wrench fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Trips</h6>
                            <h3 class="fw-bold mb-0 text-info">{{ $stats['completed_trips'] }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-route fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Critical Calls</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $stats['emergency_calls'] }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-phone-volume fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables -->
    <div class="row g-4">
        <!-- Recent Requests -->
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-route text-danger me-2"></i> Recent Dispatches</h5>
                    <a href="{{ route('ambulance_requests.index') }}" class="btn btn-xs btn-outline-danger px-2 py-1">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Req #</th>
                                    <th>Patient</th>
                                    <th>Vehicle</th>
                                    <th>Driver</th>
                                    <th>Destination</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_requests as $req)
                                <tr>
                                    <td><a href="{{ route('ambulance_requests.show', $req) }}" class="fw-bold text-danger text-decoration-none">{{ $req->request_number }}</a></td>
                                    <td>
                                        @if($req->patient)
                                            {{ $req->patient->first_name }} {{ $req->patient->last_name ?? '' }}
                                        @else
                                            <span class="text-muted">{{ $req->patient_name ?? 'Emergency Call' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $req->ambulance ? $req->ambulance->vehicle_number : 'Pending' }}</td>
                                    <td>{{ $req->driver ? $req->driver->name : 'Pending' }}</td>
                                    <td>{{ $req->destination }}</td>
                                    <td>{!! $req->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No recent dispatches logged.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Completed Trips -->
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-road text-danger me-2"></i> Recent Completed Trips</h5>
                    <a href="{{ route('ambulance_requests.index') }}" class="btn btn-xs btn-outline-danger px-2 py-1">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Trip #</th>
                                    <th>Vehicle</th>
                                    <th>Driver</th>
                                    <th>Distance</th>
                                    <th>Charges</th>
                                    <th>Billing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_trips as $trip)
                                <tr>
                                    <td class="fw-bold">{{ $trip->trip_number }}</td>
                                    <td>{{ $trip->ambulance->vehicle_number }}</td>
                                    <td>{{ $trip->driver->name }}</td>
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
                                    <td colspan="6" class="text-center text-muted py-4">No completed trips found.</td>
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
@endsection
