@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-medical-flag text-danger me-2"></i> Blood Requests Log
            </h2>
            <small class="text-muted">Doctor requisitions and clinical blood bag issues</small>
        </div>
        <a href="{{ route('blood_requests.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Request Blood
        </a>
    </div>

    <!-- Navigation Tabs -->
    @include('blood_bank.tabs')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Requests Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Request #</th>
                            <th>Patient Name</th>
                            <th>Doctor Requesting</th>
                            <th>Blood Group</th>
                            <th>Units Needed</th>
                            <th>Priority</th>
                            <th>Request Date</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                        <tr>
                            <td class="fw-bold text-danger">{{ $req->request_number }}</td>
                            <td>{{ $req->patient->first_name }} {{ $req->patient->last_name ?? '' }}</td>
                            <td>{{ $req->doctor ? $req->doctor->first_name . ' ' . $req->doctor->last_name : 'N/A' }}</td>
                            <td><span class="badge bg-danger px-2.5 py-1.5 fs-6">{{ $req->blood_group }}</span></td>
                            <td class="fw-bold">{{ $req->required_units }} Unit(s)</td>
                            <td>{!! $req->priority_badge !!}</td>
                            <td>{{ $req->request_date->format('M d, Y') }}</td>
                            <td>{!! $req->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('blood_bank.view'))
                                    <a href="{{ route('blood_requests.show', $req) }}" class="btn btn-sm btn-light border" title="Process Request">
                                        <i class="fa-solid fa-gears text-primary"></i> Process
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('blood_bank.delete'))
                                    <form action="{{ route('blood_requests.destroy', $req) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this blood request? If approved, reserved stock will be released.');">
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
                            <td colspan="{{ auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete') ? 9 : 8 }}" class="text-center text-muted py-5">No blood requests logged. Click 'Request Blood' to add one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
