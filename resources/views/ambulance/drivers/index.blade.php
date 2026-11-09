@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-id-card text-danger me-2"></i> Ambulance Drivers Registry
            </h2>
            <small class="text-muted">Register and manage ambulance operators and licensing details</small>
        </div>
        <a href="{{ route('ambulance_drivers.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register Driver
        </a>
    </div>

    <!-- Navigation Tabs -->
    @include('ambulance.tabs')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Drivers Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Employee ID</th>
                            <th>Driver Name</th>
                            <th>License Number</th>
                            <th>License Expiry</th>
                            <th>Phone Number</th>
                            <th>Staff Link</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($drivers as $driver)
                        <tr>
                            <td class="fw-bold">{{ $driver->employee_id ?? 'N/A' }}</td>
                            <td>
                                <a href="{{ route('ambulance_drivers.show', $driver) }}" class="text-dark fw-bold text-decoration-none hover-danger">
                                    {{ $driver->name }}
                                </a>
                            </td>
                            <td><code>{{ $driver->license_number }}</code></td>
                            <td class="{{ $driver->license_expired ? 'text-danger fw-bold' : '' }}">
                                {{ $driver->license_expiry->format('M d, Y') }}
                                @if($driver->license_expired)
                                    <span class="badge bg-danger p-1 text-uppercase small">Expired</span>
                                @endif
                            </td>
                            <td>{{ $driver->phone }}</td>
                            <td>
                                @if($driver->staff)
                                    <span class="badge bg-light text-dark border">{{ $driver->staff->designation }}</span>
                                @else
                                    <span class="text-muted">Direct Hire</span>
                                @endif
                            </td>
                            <td>{!! $driver->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('ambulance.view'))
                                    <a href="{{ route('ambulance_drivers.show', $driver) }}" class="btn btn-sm btn-light border" title="Driver Details">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('ambulance.create'))
                                    <a href="{{ route('ambulance_drivers.edit', $driver) }}" class="btn btn-sm btn-light border" title="Edit Profile">
                                        <i class="fa-solid fa-pen text-warning"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('ambulance.delete'))
                                    <form action="{{ route('ambulance_drivers.destroy', $driver) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this driver?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border" title="Delete">
                                            <i class="fa-solid fa-trash text-danger"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete') ? 8 : 7 }}" class="text-center text-muted py-5">No drivers registered. Click 'Register Driver' to get started.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
