@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-hand-holding-droplet text-danger me-2"></i> Blood Donations Log
            </h2>
            <small class="text-muted">Record new donation bags and trace donor collections</small>
        </div>
        <a href="{{ route('blood_donations.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record Donation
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

    <!-- Donations Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Donation #</th>
                            <th>Donor Name</th>
                            <th>Blood Group</th>
                            <th>Collection Date</th>
                            <th>Quantity</th>
                            <th>Bag Number</th>
                            <th>Expiry Date</th>
                            <th>Collection Location</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($donations as $donation)
                        <tr>
                            <td class="fw-bold text-danger">{{ $donation->donation_number }}</td>
                            <td>
                                <a href="{{ route('blood_donors.show', $donation->donor) }}" class="text-dark fw-bold text-decoration-none hover-danger">
                                    {{ $donation->donor->name }}
                                </a>
                            </td>
                            <td><span class="badge bg-danger px-2.5 py-1.5 fs-6">{{ $donation->blood_group }}</span></td>
                            <td>{{ $donation->collection_date->format('M d, Y') }} at {{ Carbon\Carbon::parse($donation->collection_time)->format('h:i A') }}</td>
                            <td class="fw-bold">{{ $donation->quantity }} Bag(s)</td>
                            <td><code>{{ $donation->bag_number }}</code></td>
                            <td class="{{ $donation->expiry_date->isPast() ? 'text-danger fw-bold' : '' }}">
                                {{ $donation->expiry_date->format('M d, Y') }}
                                @if($donation->expiry_date->isPast())
                                <span class="badge bg-danger p-1 text-uppercase small">Expired</span>
                                @endif
                            </td>
                            <td>{{ $donation->collection_location }}</td>
                            <td>{!! $donation->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete'))
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    @if(auth()->user()->canShowAction('blood_bank.create'))
                                    <a href="{{ route('blood_donations.edit', $donation) }}" class="btn btn-sm btn-light border" title="Edit Record">
                                        <i class="fa-solid fa-pen text-warning"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('blood_bank.delete'))
                                    <form action="{{ route('blood_donations.destroy', $donation) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this donation log? If approved, this will deduct quantity from inventory.');">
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
                            <td colspan="{{ auth()->user()->canShowAnyAction('blood_bank.view', 'blood_bank.create', 'blood_bank.delete') ? 10 : 9 }}" class="text-center text-muted py-5">No blood donations logged. Click 'Record Donation' to add one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
