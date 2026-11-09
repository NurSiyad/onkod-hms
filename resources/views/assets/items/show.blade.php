@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.items.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Asset: {{ $asset->name }} ({{ $asset->asset_number }})
            </h2>
            <p class="text-muted mb-0">Registered under category <strong>{{ optional($asset->category)->name }}</strong>.</p>
        </div>
        <div class="col-md-4 d-flex justify-content-md-end align-items-center mt-2 mt-md-0 flex-wrap gap-2">
            @if($asset->status !== 'disposed')
                @if(auth()->user()->canShowAction('assets.assign'))
                    @if($asset->assigned_to)
                    <form action="{{ route('assets.items.return', $asset) }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="returned_date" value="{{ now()->toDateString() }}">
                        <button type="submit" class="btn btn-outline-warning">
                            <i class="fa-solid fa-arrow-left-to-bracket me-1"></i> Return Asset
                        </button>
                    </form>
                    @else
                    <a href="{{ route('assets.items.assign.form', $asset) }}" class="btn btn-outline-success">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Assign Asset
                    </a>
                    @endif
                @endif
                @if(auth()->user()->canShowAction('assets.assign'))
                <a href="{{ route('assets.transfers.create', ['asset_id' => $asset->id]) }}" class="btn btn-outline-primary">
                    <i class="fa-solid fa-truck-arrow-right me-1"></i> Transfer
                </a>
                @endif
                @if(auth()->user()->canShowAction('assets.delete'))
                <a href="{{ route('assets.items.dispose.form', $asset) }}" class="btn btn-outline-danger">
                    <i class="fa-solid fa-trash-can-arrow-up me-1"></i> Dispose
                </a>
                @endif
                @if(auth()->user()->canShowAction('assets.edit'))
                <a href="{{ route('assets.items.edit', $asset) }}" class="btn btn-danger">
                    <i class="fa-solid fa-pen me-1"></i> Edit
                </a>
                @endif
            @else
                <span class="badge bg-secondary p-2 fs-6">Disposed on {{ optional($asset->disposal)->disposal_date->format('Y-m-d') }}</span>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
    @endif

    <div class="row">
        <!-- Sidebar General Stats Summary -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Asset Snapshot</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Status</span>
                        <span class="badge bg-{{ $asset->status_badge }} px-2 py-1 text-capitalize">
                            {{ str_replace('_', ' ', $asset->status) }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Serial No.</span>
                        <span class="fw-semibold text-dark">{{ $asset->serial_number ?? 'N/A' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Current Location</span>
                        <span class="fw-semibold text-dark">
                            @if($asset->assigned_to)
                                {{ $asset->assigned_target_label }}
                                @if($asset->assigned_location)
                                    ({{ $asset->assigned_location }})
                                @endif
                            @else
                                {{ optional($asset->department)->name ?? 'Main Storage / Warehouse' }}
                            @endif
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Acquisition Date</span>
                        <span class="fw-semibold text-dark">{{ $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <!-- Depreciation Snapshot Card -->
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h5 class="fw-bold mb-0">Financial Book Value</h5>
                        @if($asset->status !== 'disposed' && auth()->user()->canShowAction('assets.edit'))
                            <button type="button" class="btn btn-sm btn-outline-danger py-1" data-bs-toggle="modal" data-bs-target="#postDepreciationModal">
                                Post Deprec.
                            </button>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Acquisition Cost</span>
                        <span class="fw-bold text-dark">${{ number_format($asset->purchase_cost, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Accum. Depreciation</span>
                        <span class="fw-bold text-danger">-${{ number_format($deprecInfo['accumulated'], 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 border-top pt-2">
                        <span class="fw-semibold text-dark">Current Book Value</span>
                        <span class="fw-bold text-success">${{ number_format($deprecInfo['book_value'], 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mt-3 small text-muted">
                        <span>Useful Life</span>
                        <span>{{ $asset->useful_life }} Years</span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Monthly Deprec.</span>
                        <span>${{ number_format($deprecInfo['monthly_depreciation'], 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Warranty Card -->
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Warranty Details</h5>
                    @if($asset->warranty_expiry)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Warranty Start</span>
                            <span class="fw-semibold text-dark">{{ $asset->warranty_start ? $asset->warranty_start->format('Y-m-d') : 'N/A' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Warranty Expiry</span>
                            <span class="fw-semibold text-dark">{{ $asset->warranty_expiry->format('Y-m-d') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Coverage Status</span>
                            @if($asset->is_warranty_expired)
                                <span class="badge bg-danger">Expired</span>
                            @elseif($asset->is_warranty_expiring)
                                <span class="badge bg-warning text-dark">Expiring Soon</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </div>
                        @if($asset->warranty_details)
                            <div class="mt-2 p-2 bg-light rounded small text-muted">
                                {{ $asset->warranty_details }}
                            </div>
                        @endif
                    @else
                        <p class="text-muted small mb-0">No warranty information recorded for this asset.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tabbed Content Section (History Logs) -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white border-0 pt-3">
                    <ul class="nav nav-tabs card-header-tabs" id="assetTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold text-dark" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">General Details</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold text-dark" id="assignments-tab" data-bs-toggle="tab" data-bs-target="#assignments" type="button" role="tab">Assignment History</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold text-dark" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab">Maintenance Logs</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold text-dark" id="transfers-tab" data-bs-toggle="tab" data-bs-target="#transfers" type="button" role="tab">Transfers</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold text-dark" id="deprec-tab" data-bs-toggle="tab" data-bs-target="#deprec" type="button" role="tab">Depreciations</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body tab-content" id="assetTabsContent">
                    <!-- General Details Tab -->
                    <div class="tab-pane fade show active" id="general" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Asset Category</label>
                                <span class="fw-semibold">{{ optional($asset->category)->name ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Asset Type</label>
                                <span class="fw-semibold text-capitalize">{{ $asset->asset_type }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Manufacturer Brand</label>
                                <span class="fw-semibold">{{ $asset->brand ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Model Reference</label>
                                <span class="fw-semibold">{{ $asset->model ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Barcode / QR</label>
                                <span class="fw-semibold">{{ $asset->barcode_or_qr ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small d-block">Vendor / Supplier</label>
                                <span class="fw-semibold">{{ optional($asset->vendor)->name ?? $asset->supplier_name ?? 'N/A' }}</span>
                            </div>
                            <div class="col-12 mt-3 pt-3 border-top">
                                <label class="text-muted small d-block">Internal Description & Notes</label>
                                <p class="mb-0 text-dark">{{ $asset->notes ?? 'No additional notes provided.' }}</p>
                            </div>
                        </div>

                        <!-- If disposed, show disposal block details -->
                        @if($asset->status === 'disposed' && $asset->disposal)
                        <div class="mt-4 p-3 bg-danger bg-opacity-10 border border-danger border-opacity-20 rounded-3">
                            <h6 class="fw-bold text-danger mb-2"><i class="fa-solid fa-trash-can-arrow-up me-1"></i> Disposal Transaction Details</h6>
                            <div class="row g-2 text-dark small">
                                <div class="col-sm-6">Method: <strong class="text-capitalize">{{ $asset->disposal->disposal_method }}</strong></div>
                                <div class="col-sm-6">Disposal Date: <strong>{{ $asset->disposal->disposal_date->format('Y-m-d') }}</strong></div>
                                <div class="col-sm-6">Proceeds: <strong>${{ number_format($asset->disposal->proceeds, 2) }}</strong></div>
                                <div class="col-sm-6">Gain/Loss: <strong class="text-{{ $asset->disposal->gain_loss >= 0 ? 'success' : 'danger' }}">${{ number_format($asset->disposal->gain_loss, 2) }} ({{ $asset->disposal->gain_loss_label }})</strong></div>
                                <div class="col-12">Disposal Notes: <em>{{ $asset->disposal->notes }}</em></div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Assignment History Tab -->
                    <div class="tab-pane fade" id="assignments" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Assigned Target</th>
                                        <th>Location details</th>
                                        <th>Assignment Date</th>
                                        <th>Returned Date</th>
                                        <th>Assigned By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($asset->assignments as $assign)
                                    <tr>
                                        <td class="fw-bold">{{ $assign->target_label }}</td>
                                        <td>{{ $assign->assigned_location ?? '-' }}</td>
                                        <td>{{ $assign->assigned_date->format('Y-m-d') }}</td>
                                        <td>
                                            @if($assign->returned_date)
                                                <span class="text-muted">{{ $assign->returned_date->format('Y-m-d') }}</span>
                                            @else
                                                <span class="badge bg-success">Active</span>
                                            @endif
                                        </td>
                                        <td>{{ optional($assign->assigner)->name }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">No assignment records found.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Maintenance Logs Tab -->
                    <div class="tab-pane fade" id="maintenance" role="tabpanel">
                        <div class="d-flex justify-content-end mb-3">
                            @if($asset->status !== 'disposed' && auth()->user()->canShowAction('assets.maintenances'))
                            <a href="{{ route('assets.maintenances.create', ['asset_id' => $asset->id]) }}" class="btn btn-sm btn-danger">
                                Schedule Maintenance
                            </a>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Mx No.</th>
                                        <th>Type</th>
                                        <th>Technician</th>
                                        <th>Scheduled Date</th>
                                        <th>Completion</th>
                                        <th>Cost</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($asset->maintenances as $mx)
                                    <tr>
                                        <td class="fw-bold">
                                            <a href="{{ route('assets.maintenances.show', $mx) }}" class="text-danger text-decoration-none">{{ $mx->maintenance_number }}</a>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $mx->type_badge }}">{{ ucfirst($mx->maintenance_type) }}</span>
                                        </td>
                                        <td>{{ $mx->technician_name ?? optional($mx->technicianStaff)->name ?? '-' }}</td>
                                        <td>{{ $mx->scheduled_date->format('Y-m-d') }}</td>
                                        <td>{{ $mx->completion_date ? $mx->completion_date->format('Y-m-d') : '-' }}</td>
                                        <td>${{ number_format($mx->cost, 2) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $mx->status_badge }}">{{ ucfirst($mx->status) }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">No maintenance logs registered.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Transfers Tab -->
                    <div class="tab-pane fade" id="transfers" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Transfer Date</th>
                                        <th>From</th>
                                        <th>To Target</th>
                                        <th>Requested By</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($asset->transfers as $tr)
                                    <tr>
                                        <td>{{ $tr->transfer_date->format('Y-m-d') }}</td>
                                        <td>{{ $tr->from_label }}</td>
                                        <td class="fw-bold">{{ $tr->to_label }}</td>
                                        <td>{{ optional($tr->requester)->name }}</td>
                                        <td>
                                            <span class="badge bg-{{ $tr->status_badge }}">{{ ucfirst($tr->status) }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">No transfer history found.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Depreciations Tab -->
                    <div class="tab-pane fade" id="deprec" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Date Posted</th>
                                        <th>Accounting Period</th>
                                        <th>Depreciation Amount</th>
                                        <th>Journal Entry ID</th>
                                        <th>Posted By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($asset->depreciations as $dp)
                                    <tr>
                                        <td>{{ $dp->depreciation_date->format('Y-m-d') }}</td>
                                        <td>{{ optional($dp->period)->name }}</td>
                                        <td class="fw-semibold text-danger">-${{ number_format($dp->amount, 2) }}</td>
                                        <td>
                                            @if($dp->journal_entry_id)
                                                <a href="{{ route('erp.journal-entries.index') }}?entry_id={{ $dp->journal_entry_id }}" class="text-danger fw-bold">#{{ $dp->journal_entry_id }}</a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ optional($dp->creator)->name }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">No depreciation postings run.</td>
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
</div>

<!-- Post Depreciation Modal -->
@if($asset->status !== 'disposed' && auth()->user()->canShowAction('assets.edit'))
<div class="modal fade" id="postDepreciationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('assets.items.depreciate', $asset) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Post Monthly Depreciation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        This action will post a monthly straight-line depreciation journal entry to the General Ledger for asset <strong>{{ $asset->asset_number }}</strong>.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Posting Date <span class="text-danger">*</span></label>
                        <input type="date" name="depreciation_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="p-2 bg-light rounded text-dark small mb-2">
                        Monthly Amount to Post: <strong>${{ number_format($deprecInfo['monthly_depreciation'], 2) }}</strong>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Post Depreciation</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
