@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-doctor text-danger me-2"></i> Doctor Profile</h2>
        <div>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('doctors.index') }}" class="btn btn-light border me-2"><i class="fa-solid fa-arrow-left me-1"></i> Back to Roster</a>
                <a href="{{ route('doctors.edit', $doctor->id) }}" class="btn btn-danger-custom"><i class="fa-solid fa-user-pen me-1"></i> Edit Profile</a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <!-- Profile info -->
        <div class="col-xl-4 col-md-5 mb-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body text-center p-4">
                    <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center mx-auto mb-3 text-uppercase" style="width: 90px; height: 90px; font-size: 2.2rem;">
                        {{ substr(str_replace('Dr. ', '', $doctor->user->name), 0, 2) }}
                    </div>
                    <h4 class="fw-bold mb-1">{{ $doctor->user->name }}</h4>
                    <span class="badge bg-secondary mb-3">{{ $doctor->specialization }}</span>

                    <hr class="text-muted opacity-25">

                    <ul class="list-unstyled text-start mb-0">
                        <li class="mb-3 d-flex justify-content-between">
                            <span class="text-muted"><i class="fa-solid fa-hospital me-2 text-danger"></i> Department:</span>
                            <span class="fw-semibold text-end">{{ $doctor->department->name ?? 'N/A' }}</span>
                        </li>
                        <li class="mb-3 d-flex justify-content-between">
                            <span class="text-muted"><i class="fa-solid fa-envelope me-2 text-danger"></i> Email:</span>
                            <span class="fw-semibold text-end">{{ $doctor->user->email }}</span>
                        </li>
                        <li class="mb-3 d-flex justify-content-between">
                            <span class="text-muted"><i class="fa-solid fa-phone me-2 text-danger"></i> Phone:</span>
                            <span class="fw-semibold text-end">{{ $doctor->user->phone ?? 'N/A' }}</span>
                        </li>
                        <li class="mb-3 d-flex justify-content-between">
                            <span class="text-muted"><i class="fa-solid fa-briefcase me-2 text-danger"></i> Experience:</span>
                            <span class="fw-semibold text-end">{{ $doctor->experience_years ? $doctor->experience_years . ' Years' : 'N/A' }}</span>
                        </li>
                        <li class="mb-3 d-flex justify-content-between">
                            <span class="text-muted"><i class="fa-solid fa-circle-check me-2 text-danger"></i> Status:</span>
                            <span>
                                @if($doctor->status)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Inactive</span>
                                @endif
                            </span>
                        </li>
                        <li class="d-flex flex-column">
                            <span class="text-muted mb-2"><i class="fa-solid fa-location-dot me-2 text-danger"></i> Chamber Address:</span>
                            <span class="fw-semibold text-wrap bg-light p-2 rounded" style="font-size: 0.9rem;">{{ $doctor->user->address ?? 'Main Clinic Block, Room 102' }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Appointment Log / Schedule -->
        <div class="col-xl-8 col-md-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-calendar-check text-danger me-2"></i> Upcoming Appointments</h5>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Limit: 10 Records</span>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($appointments as $appt)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-2 text-uppercase" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                                {{ substr($appt->patient->full_name, 0, 2) }}
                                            </div>
                                            <div>
                                                <span class="fw-semibold d-block">{{ $appt->patient->full_name }}</span>
                                                <small class="text-muted">ID: #PT-{{ 10000 + $appt->patient->id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="d-block fw-semibold">{{ \Carbon\Carbon::parse($appt->appointment_date)->format('M d, Y') }}</span>
                                        <small class="text-muted"><i class="fa-regular fa-clock me-1 text-danger"></i> {{ $appt->time_slot }}</small>
                                    </td>
                                    <td>
                                        @if($appt->status == 'pending')
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning">Pending</span>
                                        @elseif($appt->status == 'confirmed')
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">Confirmed</span>
                                        @elseif($appt->status == 'completed')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Completed</span>
                                        @else
                                            <span class="badge bg-secondary">Cancelled</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No upcoming appointments scheduled.</td>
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
