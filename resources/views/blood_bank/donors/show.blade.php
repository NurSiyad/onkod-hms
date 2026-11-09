@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-check text-danger me-2"></i> Donor Profile: {{ $donor->name }}
            </h2>
            <small class="text-muted">Registered since {{ $donor->created_at->format('M d, Y') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('blood_donors.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            <a href="{{ route('blood_donors.edit', $donor) }}" class="btn btn-light border text-warning">
                <i class="fa-solid fa-pen me-1"></i> Edit Profile
            </a>
            <a href="{{ route('blood_donations.create', ['donor_id' => $donor->id]) }}" class="btn btn-danger-custom shadow-sm" {{ $donor->eligibility_status !== 'eligible' ? 'disabled style=pointer-events:none;opacity:0.5;' : '' }}>
                <i class="fa-solid fa-plus-circle me-1"></i> Record Donation
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <!-- Profile Card -->
            <div class="card shadow-sm border-0 rounded-3 text-center p-4 mb-4">
                <div class="my-3">
                    <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-danger bg-opacity-10 text-danger fw-bold" style="width: 90px; height: 90px; font-size: 2.2rem;">
                        {{ $donor->blood_group }}
                    </div>
                </div>
                <h4 class="fw-bold mb-1">{{ $donor->name }}</h4>
                <p class="text-muted small mb-3">ID: {{ $donor->donor_id }}</p>
                <div class="mb-3">
                    {!! $donor->eligibility_badge !!}
                    @if($donor->status)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-secondary">Inactive</span>
                    @endif
                </div>
                <div class="border-top pt-3 text-start small">
                    <div class="row g-2">
                        <div class="col-6 text-muted">Gender:</div>
                        <div class="col-6 fw-bold text-end">{{ ucfirst($donor->gender) }}</div>
                        <div class="col-6 text-muted">Age / DOB:</div>
                        <div class="col-6 fw-bold text-end">{{ $donor->age }} yrs / {{ $donor->dob ? $donor->dob->format('M d, Y') : 'N/A' }}</div>
                        <div class="col-6 text-muted">Weight:</div>
                        <div class="col-6 fw-bold text-end">{{ $donor->weight }} kg</div>
                        <div class="col-6 text-muted">Last Donation:</div>
                        <div class="col-6 fw-bold text-end text-danger">{{ $donor->last_donation_date ? $donor->last_donation_date->format('M d, Y') : 'Never' }}</div>
                    </div>
                </div>
            </div>

            <!-- Contacts Card -->
            <div class="card shadow-sm border-0 rounded-3 p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-address-book me-2 text-danger"></i> Contact Information</h5>
                <div class="small">
                    <p class="mb-2"><strong>Phone:</strong> <span class="text-muted">{{ $donor->phone }}</span></p>
                    <p class="mb-2"><strong>Email:</strong> <span class="text-muted">{{ $donor->email ?? 'N/A' }}</span></p>
                    <p class="mb-2"><strong>National ID:</strong> <span class="text-muted">{{ $donor->national_id ?? 'N/A' }}</span></p>
                    <p class="mb-3"><strong>Address:</strong> <span class="text-muted d-block mt-1">{{ $donor->address ?? 'N/A' }}</span></p>
                    <div class="border-top pt-3">
                        <h6 class="fw-bold small text-uppercase text-muted mb-2">Emergency Contact</h6>
                        <p class="mb-1"><strong>Name:</strong> <span class="text-muted">{{ $donor->emergency_contact_name ?? 'N/A' }}</span></p>
                        <p class="mb-0"><strong>Phone:</strong> <span class="text-muted">{{ $donor->emergency_contact_phone ?? 'N/A' }}</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Body -->
        <div class="col-lg-8">
            <!-- Medical Records Card -->
            <div class="card shadow-sm border-0 rounded-3 p-4 mb-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-danger"><i class="fa-solid fa-file-medical me-2"></i> Medical Details</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-bold text-uppercase">Medical History / Risk Factors</label>
                        <div class="p-3 bg-light rounded border small" style="min-height: 80px;">
                            {!! nl2br(e($donor->medical_history ?? 'No risk factors or histories reported.')) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-bold text-uppercase">Special Notes / Alerts</label>
                        <div class="p-3 bg-light rounded border small text-danger fw-semibold" style="min-height: 80px;">
                            {!! nl2br(e($donor->notes ?? 'No special alerts.')) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Donation History Card -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Donation History Log</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Donation #</th>
                                    <th>Quantity</th>
                                    <th>Bag Number</th>
                                    <th>Expiry Date</th>
                                    <th>Collection Location</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($donor->donations as $donation)
                                <tr>
                                    <td class="fw-bold">{{ $donation->donation_number }}</td>
                                    <td>{{ $donation->quantity }} Unit(s)</td>
                                    <td><code>{{ $donation->bag_number }}</code></td>
                                    <td>{{ $donation->expiry_date->format('M d, Y') }}</td>
                                    <td>{{ $donation->collection_location }}</td>
                                    <td>{{ $donation->collection_date->format('M d, Y') }}</td>
                                    <td>{!! $donation->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No donation history recorded yet.</td>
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
