@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-truck-ramp-box text-danger me-2"></i> Blood Fridge Transfers
            </h2>
            <small class="text-muted">Log and audit movements of blood bags between storage units</small>
        </div>
        <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#newTransferModal">
            <i class="fa-solid fa-plus me-1"></i> New Transfer
        </button>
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

    <!-- Transfers Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Transfer #</th>
                            <th>Blood Group</th>
                            <th>Units</th>
                            <th>From Location</th>
                            <th>To Location</th>
                            <th>Staff Authorized</th>
                            <th>Transfer Date</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $tf)
                        <tr>
                            <td class="fw-bold">{{ $tf->transfer_number }}</td>
                            <td><span class="badge bg-danger px-2.5 py-1.5 fs-6">{{ $tf->blood_group }}</span></td>
                            <td class="fw-bold">{{ $tf->units }} Bag(s)</td>
                            <td><i class="fa-solid fa-box-archive text-muted me-1"></i> {{ $tf->from_location }}</td>
                            <td><i class="fa-solid fa-box-open text-danger me-1"></i> {{ $tf->to_location }}</td>
                            <td>{{ $tf->staff->first_name }} {{ $tf->staff->last_name ?? '' }}</td>
                            <td>{{ $tf->transfer_date->format('M d, Y') }}</td>
                            <td class="text-end pe-4">
                                <form action="{{ route('blood_transfers.destroy', $tf) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this log? This is for auditing purposes.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border" title="Delete Log">
                                        <i class="fa-solid fa-trash text-danger"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">No storage transfers logged. Click 'New Transfer' to log one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- New Transfer Modal -->
<div class="modal fade" id="newTransferModal" tabindex="-1" aria-labelledby="newTransferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="newTransferModalLabel">
                    <i class="fa-solid fa-truck-ramp-box me-2"></i> Log Blood Bag Transfer
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('blood_transfers.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Blood Group <span class="text-danger">*</span></label>
                            <select name="blood_group" class="form-select" required>
                                @foreach($bloodGroups as $bg)
                                <option value="{{ $bg }}">{{ $bg }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">From Location <span class="text-danger">*</span></label>
                            <input type="text" name="from_location" class="form-control" placeholder="e.g. Main Blood Bank" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">To Location <span class="text-danger">*</span></label>
                            <input type="text" name="to_location" class="form-control" placeholder="e.g. ER Blood Fridge" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Units (Bags) to Move <span class="text-danger">*</span></label>
                            <input type="number" name="units" class="form-control" value="1" min="1" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Transfer Date <span class="text-danger">*</span></label>
                            <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Authorized Staff Member <span class="text-danger">*</span></label>
                            <select name="staff_id" class="form-select select2" style="width: 100%;" required>
                                <option value="">-- Select Staff --</option>
                                @foreach($staff as $st)
                                <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name ?? '' }} ({{ $st->designation }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Log Transfer
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
