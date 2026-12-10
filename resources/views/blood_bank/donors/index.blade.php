@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-users-line text-danger me-2"></i> Blood Donors
            </h2>
            <small class="text-muted">Register and manage blood bank donors</small>
        </div>
        <a href="{{ route('blood_donors.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register Donor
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

    <!-- Donors Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Donor ID</th>
                            <th>Name</th>
                            <th>Age/Gender</th>
                            <th>Blood Group</th>
                            <th>Eligibility</th>
                            <th>Last Donation</th>
                            <th>Phone</th>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_donors.edit', 'blood_donors.delete', 'blood_donations.create'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($donors as $donor)
                        <tr>
                            <td class="fw-bold">{{ $donor->donor_id }}</td>
                            <td>
                                <a href="{{ route('blood_donors.show', $donor) }}" class="text-dark fw-bold text-decoration-none hover-danger">
                                    {{ $donor->name }}
                                </a>
                            </td>
                            <td>{{ $donor->age }} yrs / {{ ucfirst($donor->gender) }}</td>
                            <td><span class="badge bg-danger px-2.5 py-1.5 fs-6">{{ $donor->blood_group }}</span></td>
                            <td>{!! $donor->eligibility_badge !!}</td>
                            <td>{{ $donor->last_donation_date ? $donor->last_donation_date->format('M d, Y') : 'Never' }}</td>
                            <td>{{ $donor->phone }}</td>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_donors.edit', 'blood_donors.delete', 'blood_donations.create'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('blood_bank.view'))
                                    <a href="{{ route('blood_donors.show', $donor) }}" class="btn btn-sm btn-light border" title="View Details">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('blood_donors.edit'))
                                    <a href="{{ route('blood_donors.edit', $donor) }}" class="btn btn-sm btn-light border" title="Edit Profile">
                                        <i class="fa-solid fa-pen text-warning"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('blood_donors.delete'))
                                    <form action="{{ route('blood_donors.destroy', $donor) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this donor record? This will also remove donation history.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border" title="Delete">
                                            <i class="fa-solid fa-trash text-danger"></i>
                                        </button>
                                    </form>
                                    @endif
                                    @if(auth()->user()->canShowAction('blood_donations.create'))
                                    <a href="{{ route('blood_donations.create', ['donor_id' => $donor->id]) }}" class="btn btn-sm btn-light border text-danger" title="New Donation" {{ $donor->eligibility_status !== 'eligible' ? 'disabled style=pointer-events:none;opacity:0.5;' : '' }}>
                                        <i class="fa-solid fa-plus-circle"></i> Donate
                                    </a>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete') ? 8 : 7 }}" class="text-center text-muted py-5">No donors found. Click 'Register Donor' to get started.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
