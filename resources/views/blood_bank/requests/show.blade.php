@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-invoice text-danger me-2"></i> Requisition Details: {{ $request->request_number }}
            </h2>
            <small class="text-muted">Logged on {{ $request->created_at->format('F d, Y at h:i A') }}</small>
        </div>
        <a href="{{ route('blood_requests.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Requisitions
        </a>
    </div>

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

    <div class="row g-4">
        <!-- Requisition Details -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-circle-info text-danger me-2"></i> Clinical Information</h5>
                    {!! $request->status_badge !!}
                </div>
                <div class="card-body border-top">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Patient Name</span>
                            <span class="fs-6 fw-bold text-dark">{{ $request->patient->first_name }} {{ $request->patient->last_name ?? '' }}</span>
                            <span class="text-muted d-block">ID: {{ $request->patient->id }} | Gender: {{ ucfirst($request->patient->gender) }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted text-uppercase fw-bold d-block small">Requesting Doctor</span>
                            <span class="fs-6 fw-bold text-dark">Dr. {{ $request->doctor ? $request->doctor->first_name . ' ' . $request->doctor->last_name : 'N/A' }}</span>
                            <span class="text-muted d-block">Department: {{ $request->department->name ?? 'OPD' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Blood Group Required</span>
                            <span class="badge bg-danger fs-6 px-3 py-1.5 mt-1">{{ $request->blood_group }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Units Requested</span>
                            <span class="fs-5 fw-bold text-dark">{{ $request->required_units }} bag(s)</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Priority Level</span>
                            <span class="d-block mt-1">{!! $request->priority_badge !!}</span>
                        </div>
                        <div class="col-12">
                            <span class="text-muted text-uppercase fw-bold d-block small">Diagnosis / Transfusion Reason</span>
                            <p class="fs-6 text-dark bg-light p-3 rounded mt-1 border" style="min-height: 60px;">
                                {{ $request->diagnosis ?? 'No clinical diagnosis recorded.' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Issues log if completed -->
            @if($request->status === 'completed')
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-success text-white py-3 border-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-clipboard-check me-2"></i> Dispensation & Billing Details</h5>
                </div>
                <div class="card-body border-top">
                    @foreach($request->issues as $issue)
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Issue Reference</span>
                            <span class="fs-6 fw-bold text-dark">{{ $issue->issue_number }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Dispense Date</span>
                            <span class="fs-6 fw-bold text-dark">{{ $issue->issue_date->format('F d, Y') }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Dispensed By</span>
                            <span class="fs-6 fw-bold text-dark">{{ $issue->issuedBy->name }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Billing Status</span>
                            <span class="fs-6 fw-bold text-dark text-uppercase">{{ $issue->billing_status }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted text-uppercase fw-bold d-block small">Invoice / Bill Link</span>
                            @if($issue->bill)
                            <a href="{{ route('bills.show', $issue->bill_id) }}" class="btn btn-xs btn-outline-danger px-2 mt-1">
                                <i class="fa-solid fa-file-invoice"></i> View Invoice #{{ $issue->bill->bill_number }}
                            </a>
                            @else
                            <span class="text-muted d-block mt-1">Free / Not Billed</span>
                            @endif
                        </div>
                        <div class="col-12 border-top pt-2">
                            <span class="text-muted text-uppercase fw-bold d-block small">Dispense Remarks</span>
                            <p class="mb-0 text-muted">{{ $issue->notes ?? 'No notes recorded.' }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- Stock Availability & Actions -->
        <div class="col-lg-4">
            <!-- Stock Card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-warehouse text-danger me-2"></i> Inventory Status</h5>
                </div>
                <div class="card-body border-top text-center p-4">
                    <span class="text-muted text-uppercase fw-bold small d-block mb-2">Available {{ $request->blood_group }} Units</span>
                    <div class="d-inline-flex justify-content-center align-items-center rounded-circle {{ ($inventory && $inventory->available_units >= $request->required_units) ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }} fw-bold mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                        {{ $inventory ? $inventory->available_units : 0 }}
                    </div>
                    <p class="small text-muted mb-0">Required: <strong>{{ $request->required_units }}</strong> unit(s)</p>
                    @if(!$inventory || $inventory->available_units < $request->required_units)
                    <div class="alert alert-danger small p-2 mt-2 mb-0 border-0">
                        <i class="fa-solid fa-circle-exclamation"></i> Insufficient stock in inventory!
                    </div>
                    @else
                    <div class="alert alert-success small p-2 mt-2 mb-0 border-0">
                        <i class="fa-solid fa-circle-check"></i> Stock is sufficient.
                    </div>
                    @endif
                </div>
            </div>

            <!-- Workflow Actions -->
            <div class="card shadow-sm border-0 rounded-3 p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2 text-dark">Workflow Options</h5>
                <div class="d-grid gap-2">
                    @if($request->status === 'pending')
                        @if(auth()->user()->canShowAction('blood_bank.approve'))
                        <form action="{{ route('blood_requests.approve', $request) }}" method="POST" class="d-grid mb-2">
                            @csrf @method('PUT')
                            <button type="submit" class="btn btn-success shadow-sm" {{ (!$inventory || $inventory->available_units < $request->required_units) ? 'disabled' : '' }}>
                                <i class="fa-solid fa-circle-check me-1"></i> Approve & Reserve
                            </button>
                        </form>
                        @endif
                        @if(auth()->user()->canShowAction('blood_bank.reject'))
                        <form action="{{ route('blood_requests.reject', $request) }}" method="POST" class="d-grid">
                            @csrf @method('PUT')
                            <button type="submit" class="btn btn-outline-danger" onsubmit="return confirm('Reject this requisition request?');">
                                <i class="fa-solid fa-circle-xmark me-1"></i> Reject Request
                            </button>
                        </form>
                        @endif
                    @elseif($request->status === 'approved')
                        @if(auth()->user()->canShowAction('blood_bank.dispense'))
                        <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#issueBloodModal">
                            <i class="fa-solid fa-hand-holding-droplet me-1"></i> Issue Blood Bags
                        </button>
                        @else
                        <div class="alert alert-secondary text-center small mb-0 p-2">
                            Request approved — awaiting authorized dispense.
                        </div>
                        @endif
                    @elseif($request->status === 'rejected')
                        <div class="alert alert-secondary text-center small mb-0 p-2">
                            This blood request has been <strong class="text-danger">Rejected</strong>.
                        </div>
                    @elseif($request->status === 'completed')
                        <div class="alert alert-success text-center small mb-0 p-2">
                            <i class="fa-solid fa-circle-check"></i> Completed & Dispatched
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Issue Blood Modal -->
@if($request->status === 'approved')
<div class="modal fade" id="issueBloodModal" tabindex="-1" aria-labelledby="issueBloodModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="issueBloodModalLabel">
                    <i class="fa-solid fa-hand-holding-droplet me-2"></i> Dispense Blood Bags
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('blood_requests.issue', $request) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Billing Status <span class="text-danger">*</span></label>
                            <select name="billing_status" id="billing_status" class="form-select" required>
                                <option value="billed">Chargeable (Generate Invoice)</option>
                                <option value="free">Free / Complimentary</option>
                            </select>
                        </div>

                        <div class="col-md-12" id="cost_section">
                            <label class="form-label fw-bold">Cost Per Unit ($) <span class="text-danger">*</span></label>
                            <input type="number" name="cost_per_unit" class="form-control" value="150.00" min="0" step="0.01">
                            <small class="text-muted">Total Bill will be: <strong class="text-danger">$<span id="total_cost_label">{{ 150.00 * $request->required_units }}</span></strong></small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Dispensing Remarks / Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Verify cross-matching results or compatibility notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-truck-droplet me-1"></i> Dispense & Complete
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const billingSelect = document.getElementById('billing_status');
    const costSection   = document.getElementById('cost_section');
    const costInput     = costSection.querySelector('input[name="cost_per_unit"]');
    const totalLabel    = document.getElementById('total_cost_label');
    const reqUnits      = {{ $request->required_units }};

    function toggleCost() {
        if (billingSelect.value === 'free') {
            costSection.style.display = 'none';
            costInput.required = false;
        } else {
            costSection.style.display = 'block';
            costInput.required = true;
            updateTotal();
        }
    }

    function updateTotal() {
        const val = parseFloat(costInput.value) || 0;
        totalLabel.textContent = (val * reqUnits).toFixed(2);
    }

    billingSelect.addEventListener('change', toggleCost);
    costInput.addEventListener('input', updateTotal);
    toggleCost();
});
</script>
@endif
@endsection
