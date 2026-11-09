@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-droplet text-danger me-2"></i> Blood Bank Management
            </h2>
            <small class="text-muted">Manage blood donors, donations, requests, inventory, and transfers</small>
        </div>
    </div>

    <!-- Navigation Tabs -->
    @include('blood_bank.tabs')

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <!-- Card 1 -->
        <div class="col-6 col-lg-3 col-xl-2.4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Blood Units</h6>
                            <h3 class="fw-bold mb-0 text-dark">{{ $stats['total_blood_units'] }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-layer-group fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 2 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Available Units</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $stats['available_blood_units'] }}</h3>
                        </div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-circle-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 3 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Low Stock Alerts</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $stats['low_stock_alerts'] }}</h3>
                        </div>
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 4 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Expired Units</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $stats['expired_blood_units'] }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-circle-xmark fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 5 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Today's Donations</h6>
                            <h3 class="fw-bold mb-0 text-info">{{ $stats['today_donations'] }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-hand-holding-heart fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 6 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Today Issued</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ $stats['today_blood_issued'] }}</h3>
                        </div>
                        <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="fa-solid fa-truck-droplet fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 7 -->
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Donors</h6>
                            <h3 class="fw-bold mb-0 text-dark">{{ $stats['total_donors'] }}</h3>
                        </div>
                        <div class="p-3 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Tables -->
    <div class="row g-4">
        <!-- Recent Requests -->
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-medical-flag text-danger me-2"></i> Recent Blood Requests</h5>
                    <a href="{{ route('blood_requests.index') }}" class="btn btn-xs btn-outline-danger px-2 py-1">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Req #</th>
                                    <th>Patient</th>
                                    <th>Blood Group</th>
                                    <th>Units</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_requests as $req)
                                <tr>
                                    <td><a href="{{ route('blood_requests.show', $req) }}" class="fw-bold text-decoration-none text-danger">{{ $req->request_number }}</a></td>
                                    <td>{{ $req->patient->first_name }} {{ $req->patient->last_name ?? '' }}</td>
                                    <td><span class="badge bg-danger px-2 py-1">{{ $req->blood_group }}</span></td>
                                    <td>{{ $req->required_units }}</td>
                                    <td>{!! $req->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No recent blood requests found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Donations -->
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hand-holding-droplet text-danger me-2"></i> Recent Donations</h5>
                    <a href="{{ route('blood_donations.index') }}" class="btn btn-xs btn-outline-danger px-2 py-1">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Donation #</th>
                                    <th>Donor</th>
                                    <th>Blood Group</th>
                                    <th>Units</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_donations as $don)
                                <tr>
                                    <td class="fw-bold">{{ $don->donation_number }}</td>
                                    <td>{{ $don->donor->name }}</td>
                                    <td><span class="badge bg-danger px-2 py-1">{{ $don->blood_group }}</span></td>
                                    <td>{{ $don->quantity }}</td>
                                    <td>{{ $don->collection_date->format('M d, Y') }}</td>
                                    <td>{!! $don->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No recent donations found.</td>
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
