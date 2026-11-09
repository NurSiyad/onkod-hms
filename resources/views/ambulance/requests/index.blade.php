@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-route text-danger me-2"></i> Ambulance Dispatch Log
            </h2>
            <small class="text-muted">Manage emergency transport requests and trip completions</small>
        </div>
        <a href="{{ route('ambulance_requests.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Dispatch Request
        </a>
    </div>

    @include('ambulance.tabs')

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

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Request #</th>
                            <th>Patient</th>
                            <th>Pickup Location</th>
                            <th>Destination</th>
                            <th>Emergency Level</th>
                            <th>Vehicle</th>
                            <th>Driver</th>
                            <th>Date</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                        <tr>
                            <td class="fw-bold text-danger">{{ $req->request_number }}</td>
                            <td>
                                @if($req->patient)
                                    {{ $req->patient->first_name }} {{ $req->patient->last_name ?? '' }}
                                @else
                                    <span class="text-muted">{{ $req->patient_name ?? 'Emergency Call' }}</span>
                                @endif
                            </td>
                            <td>{{ Str::limit($req->pickup_location, 25) }}</td>
                            <td>{{ Str::limit($req->destination, 25) }}</td>
                            <td>{!! $req->emergency_badge !!}</td>
                            <td>{{ $req->ambulance ? $req->ambulance->vehicle_number : '<span class="text-muted">Pending</span>' }}</td>
                            <td>{{ $req->driver ? $req->driver->name : '<span class="text-muted">Pending</span>' }}</td>
                            <td>{{ $req->request_date->format('M d, Y') }}</td>
                            <td>{!! $req->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('ambulance.view'))
                                    <a href="{{ route('ambulance_requests.show', $req) }}" class="btn btn-sm btn-light border" title="View & Process">
                                        <i class="fa-solid fa-gears text-primary"></i>
                                    </a>
                                    @endif
                                    @if(!in_array($req->status, ['completed', 'cancelled']) && auth()->user()->canShowAction('ambulance.create'))
                                    <a href="{{ route('ambulance_requests.edit', $req) }}" class="btn btn-sm btn-light border" title="Edit">
                                        <i class="fa-solid fa-pen text-warning"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('ambulance.delete'))
                                    <form action="{{ route('ambulance_requests.destroy', $req) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this dispatch request?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border" title="Delete"><i class="fa-solid fa-trash text-danger"></i></button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('ambulance.view', 'ambulance.create', 'ambulance.delete') ? 10 : 9 }}" class="text-center text-muted py-5">No dispatch requests logged. Click 'New Dispatch Request' to add one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
