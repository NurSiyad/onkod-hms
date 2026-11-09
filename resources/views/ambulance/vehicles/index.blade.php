@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-medical text-danger me-2"></i> Ambulance Fleet Registry
            </h2>
            <small class="text-muted">Register and manage hospital transport vehicles</small>
        </div>
        <a href="{{ route('ambulances.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register Ambulance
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

    <!-- Fleet Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Vehicle No</th>
                            <th>Reg #</th>
                            <th>Brand / Model</th>
                            <th>Vehicle Type</th>
                            <th>Primary Driver</th>
                            <th>Fuel Type</th>
                            <th>Next Service</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ambulances as $amb)
                        <tr>
                            <td class="fw-bold">{{ $amb->vehicle_number }}</td>
                            <td><code>{{ $amb->registration_number ?? 'N/A' }}</code></td>
                            <td>{{ $amb->brand }} {{ $amb->model }} ({{ $amb->year ?? 'N/A' }})</td>
                            <td><span class="badge bg-light text-dark border px-2.5 py-1.5">{{ $amb->vehicle_type }}</span></td>
                            <td>{{ $amb->driver ? $amb->driver->name : 'Unassigned' }}</td>
                            <td>{{ $amb->fuel_type }}</td>
                            <td class="{{ $amb->service_due ? 'text-danger fw-bold' : '' }}">
                                {{ $amb->service_due_date ? $amb->service_due_date->format('M d, Y') : 'N/A' }}
                                @if($amb->service_due)
                                <span class="badge bg-danger p-1 text-uppercase small">Overdue</span>
                                @endif
                            </td>
                            <td>{!! $amb->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('ambulance.view'))
                                    <a href="{{ route('ambulances.show', $amb) }}" class="btn btn-sm btn-light border" title="Vehicle Profile">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('ambulance.create'))
                                    <a href="{{ route('ambulances.edit', $amb) }}" class="btn btn-sm btn-light border" title="Edit details">
                                        <i class="fa-solid fa-pen text-warning"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('ambulance.delete'))
                                    <form action="{{ route('ambulances.destroy', $amb) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this vehicle record? This will delete all fuel, maintenance logs, and trip history.');">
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
                            <td colspan="{{ auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete') ? 9 : 8 }}" class="text-center text-muted py-5">No ambulances registered. Click 'Register Ambulance' to add one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
