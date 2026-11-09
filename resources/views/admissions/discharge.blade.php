@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="mb-3">
                <a href="{{ route('admissions.show', $admission) }}" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Admission
                </a>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-door-open text-warning me-2"></i> Discharge Patient
                </h3>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Admission Summary Card -->
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-list text-danger me-2"></i>Admission Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Patient Name</p>
                            <p class="fw-bold mb-0">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</p>
                        </div>
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Admission Number</p>
                            <p class="fw-bold mb-0 text-primary">{{ $admission->admission_number }}</p>
                        </div>
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Ward / Bed</p>
                            <p class="fw-bold mb-0">{{ $admission->ward->name }} — <span class="text-primary">{{ $admission->bed->bed_number ?? 'N/A' }}</span></p>
                        </div>
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Admitted On</p>
                            <p class="fw-bold mb-0">{{ \Carbon\Carbon::parse($admission->admission_date)->format('M d, Y H:i') }}</p>
                        </div>
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Duration of Stay</p>
                            <p class="fw-bold mb-0 text-info">{{ $admission->duration_days }} Day(s)</p>
                        </div>
                        <div class="col-sm-6">
                            <p class="text-muted mb-1 small">Current Status</p>
                            {!! $admission->status_badge !!}
                        </div>
                        <div class="col-12">
                            <p class="text-muted mb-1 small">Diagnosis</p>
                            <p class="mb-0 bg-light rounded p-2" style="font-size:0.9rem;">{{ $admission->diagnosis }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Outstanding Bills Warning -->
            @if($pendingBills > 0)
            <div class="alert alert-warning shadow-sm mb-4">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Warning:</strong> This patient has <strong>{{ $pendingBills }} unpaid bill(s)</strong>. Please settle bills before or after discharge.
                <a href="{{ route('bills.index') }}" class="alert-link ms-2">View Bills</a>
            </div>
            @endif

            <!-- Discharge Form -->
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-warning bg-opacity-10 border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-warning mb-0"><i class="fa-solid fa-door-open me-2"></i>Discharge Information</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('admissions.processDischarge', $admission) }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Discharge Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="actual_discharge_date" class="form-control"
                                   value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Discharge Notes / Summary <span class="text-danger">*</span></label>
                            <textarea name="discharge_notes" class="form-control" rows="4"
                                      placeholder="Enter discharge summary, follow-up instructions, medications to continue, etc." required></textarea>
                        </div>

                        <div class="alert alert-danger bg-danger bg-opacity-10 border-danger">
                            <i class="fa-solid fa-circle-exclamation me-2"></i>
                            <strong>This action will:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Mark this patient as <strong>Discharged</strong></li>
                                <li>Set bed <strong>{{ $admission->bed->bed_number ?? 'N/A' }}</strong> back to <strong>Available</strong></li>
                                <li>Update ward available bed count</li>
                            </ul>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <a href="{{ route('admissions.show', $admission) }}" class="btn btn-secondary flex-fill">Cancel</a>
                            <button type="submit" class="btn btn-warning flex-fill text-white shadow-sm">
                                <i class="fa-solid fa-door-open me-1"></i> Confirm Discharge
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
