@extends('layouts.app')

@section('title', 'Staff Profile')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-id-card text-danger me-2"></i> Staff Profile</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('staff.edit'))
            <a href="{{ route('staff.edit', $staff) }}" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-pen me-1"></i> Edit
            </a>
            @endif
            <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to List
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Staff Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-danger text-white rounded-circle d-flex justify-content-center align-items-center mx-auto mb-3 fw-bold text-uppercase shadow" style="width:80px;height:80px;font-size:1.8rem;">
                        {{ substr($staff->first_name, 0, 1) }}{{ substr($staff->last_name, 0, 1) }}
                    </div>
                    <h4 class="fw-bold text-dark mb-0">{{ $staff->first_name }} {{ $staff->last_name }}</h4>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle fs-6 mt-2">
                        {{ $staff->designation }}
                    </span>
                    <hr class="my-3">
                    <ul class="list-unstyled text-start small">
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-envelope text-danger" style="width:16px;"></i>
                            <span class="text-muted">{{ $staff->email ?? 'No email on file' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-phone text-danger" style="width:16px;"></i>
                            <span class="text-muted">{{ $staff->phone ?? 'No phone on file' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-building text-danger" style="width:16px;"></i>
                            <span class="text-muted">{{ $staff->department->name ?? 'No Department' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-stethoscope text-danger" style="width:16px;"></i>
                            <span class="text-muted">{{ $staff->specialization ?? 'N/A' }}</span>
                        </li>
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-business-time text-danger" style="width:16px;"></i>
                            <span class="text-muted">Sched: <strong>{{ $staff->formatted_working_schedule }}</strong></span>
                        </li>
                        <li class="d-flex align-items-center mb-2 gap-2">
                            <i class="fa-solid fa-clock text-danger" style="width:16px;"></i>
                            <span class="text-muted">{{ $staff->experience_years ?? 0 }} years experience</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-user-shield text-danger" style="width:16px;"></i>
                            @if($staff->has_system_access)
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Has System Access</span>
                            @else
                                <span class="badge bg-secondary">No System Access</span>
                            @endif
                        </li>
                    </ul>
                    @if($staff->user)
                    <div class="mt-3 p-3 bg-light rounded-3 text-start small">
                        <div class="fw-semibold mb-1 text-dark"><i class="fa-solid fa-circle-user me-1 text-danger"></i> System Account</div>
                        <div class="text-muted">Login: <strong>{{ $staff->user->email }}</strong></div>
                        <div class="text-muted">Role: <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">{{ str_replace('_', ' ', strtoupper($staff->user->role)) }}</span></div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column: Appointments & Prescriptions -->
        <div class="col-lg-8">
            <!-- Recent Appointments -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-regular fa-calendar-check text-danger me-2"></i> Appointments</h5>
                    <span class="badge bg-primary">{{ $appointments->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Patient</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($appointments as $apt)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $apt->patient->first_name ?? '' }} {{ $apt->patient->last_name ?? 'N/A' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('M d, Y') }}</td>
                                    <td><small class="text-danger">{{ \Carbon\Carbon::parse($apt->time_slot)->format('h:i A') }}</small></td>
                                    <td>
                                        @php $sc = ['pending'=>'warning text-dark','confirmed'=>'primary','completed'=>'success','cancelled'=>'danger']; @endphp
                                        <span class="badge bg-{{ $sc[$apt->status] ?? 'secondary' }}">{{ ucfirst($apt->status) }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No appointments assigned.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Prescriptions -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-prescription text-danger me-2"></i> Prescriptions Issued</h5>
                    <span class="badge bg-primary">{{ $prescriptions->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Patient</th>
                                    <th>Issued</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">View</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prescriptions as $rx)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $rx->patient->first_name ?? '' }} {{ $rx->patient->last_name ?? 'N/A' }}</td>
                                    <td>{{ $rx->created_at->format('M d, Y') }}</td>
                                    <td>
                                        @php $ps = ['pending'=>'warning text-dark','dispensed'=>'success','cancelled'=>'danger']; @endphp
                                        <span class="badge bg-{{ $ps[$rx->status] ?? 'secondary' }}">{{ ucfirst($rx->status) }}</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('prescriptions.show', $rx) }}" class="btn btn-sm btn-light border text-primary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No prescriptions issued.</td>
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
