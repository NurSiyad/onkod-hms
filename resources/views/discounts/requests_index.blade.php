@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-stamp text-danger me-2"></i> Discount Authorization Requests
            </h2>
            <p class="text-muted small mb-0">Four-Eyes Approval Workflow &amp; Discount Control Center</p>
        </div>
        @if(auth()->user()->canShowAction('discount.manage_limits'))
        <div>
            <a href="{{ route('discounts.limits.index') }}" class="btn btn-outline-primary btn-sm shadow-sm">
                <i class="fas fa-sliders-h me-1"></i> Configure Staff &amp; Role Limits
            </a>
        </div>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-info me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Date Range Filter (matching Billing & Invoices style) -->
    <form method="GET" action="{{ route('discounts.requests.index') }}" class="mb-4">
        <div class="card border-0 shadow-sm rounded-3 bg-white">
            <div class="card-body py-3 px-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1">From Date</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1">To Date</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo ?? '' }}">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-filter me-1"></i> Filter
                        </button>
                        @if($dateFrom || $dateTo)
                        <a href="{{ route('discounts.requests.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-xmark me-1"></i> Clear
                        </a>
                        @endif
                    </div>
                </div>
                @if($dateFrom || $dateTo)
                <div class="mt-2 small text-muted">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Showing requests
                    @if($dateFrom) from <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}</strong> @endif
                    @if($dateTo) to <strong>{{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</strong> @endif
                    — summary cards reflect this range.
                </div>
                @endif
            </div>
        </div>
    </form>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px">
                        <i class="fa-solid fa-hourglass-half fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Approval</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['pending_count'] }}</h5>
                        <div class="text-warning fw-semibold" style="font-size:0.75rem;">${{ number_format($stats['pending_discount_sum'], 2) }} pending</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px">
                        <i class="fa-solid fa-circle-check fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Approved Discounts</p>
                        <h5 class="fw-bold mb-0 text-success">{{ $stats['approved_count'] }}</h5>
                        <div class="text-success fw-semibold" style="font-size:0.75rem;">${{ number_format($stats['approved_discount_sum'], 2) }} total</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px">
                        <i class="fa-solid fa-ban fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Rejected Requests</p>
                        <h5 class="fw-bold mb-0 text-danger">{{ $stats['rejected_count'] }}</h5>
                        <div class="text-muted" style="font-size:0.75rem;">Disallowed claims</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px">
                        <i class="fa-solid fa-list-check fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Requests</p>
                        <h5 class="fw-bold mb-0">{{ $stats['total_count'] }}</h5>
                        <div class="text-muted" style="font-size:0.75rem;">Overall volume</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@php
    $pendingRequests = $allRequests->filter(fn($r) => $r->status === 'pending');
    $approvedRequests = $allRequests->filter(fn($r) => $r->status === 'approved');
    $rejectedRequests = $allRequests->filter(fn($r) => $r->status === 'rejected');

    $tabs = [
        [
            'id' => 'drq-pending',
            'tab_id' => 'drq-pending-tab',
            'label' => 'Pending Approval',
            'icon' => 'fa-clock text-warning',
            'badge_class' => 'bg-warning bg-opacity-10 text-warning',
            'requests' => $pendingRequests,
            'active' => true,
            'empty_message' => 'No discount requests currently awaiting approval.'
        ],
        [
            'id' => 'drq-approved',
            'tab_id' => 'drq-approved-tab',
            'label' => 'Approved',
            'icon' => 'fa-circle-check text-success',
            'badge_class' => 'bg-success bg-opacity-10 text-success',
            'requests' => $approvedRequests,
            'active' => false,
            'empty_message' => 'No approved discount requests found.'
        ],
        [
            'id' => 'drq-rejected',
            'tab_id' => 'drq-rejected-tab',
            'label' => 'Rejected',
            'icon' => 'fa-ban text-danger',
            'badge_class' => 'bg-danger bg-opacity-10 text-danger',
            'requests' => $rejectedRequests,
            'active' => false,
            'empty_message' => 'No rejected discount requests found.'
        ],
        [
            'id' => 'drq-all',
            'tab_id' => 'drq-all-tab',
            'label' => 'All Requests',
            'icon' => 'fa-list text-primary',
            'badge_class' => 'bg-primary bg-opacity-10 text-primary',
            'requests' => $allRequests,
            'active' => false,
            'empty_message' => 'No discount requests found for this filter.'
        ],
    ];
@endphp

    <!-- Discount Approvals Data Table Tabs -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header border-bottom pt-3 pb-0 bg-white">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0" id="drqTabs" role="tablist">
                @foreach($tabs as $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $tab['active'] ? 'active' : '' }} fw-semibold" id="{{ $tab['tab_id'] }}" data-bs-toggle="tab" data-bs-target="#{{ $tab['id'] }}" type="button" role="tab" aria-controls="{{ $tab['id'] }}" aria-selected="{{ $tab['active'] ? 'true' : 'false' }}">
                        <i class="fa-solid {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }} <span class="badge {{ $tab['badge_class'] }} ms-1">{{ $tab['requests']->count() }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="drqTabsContent">
                @foreach($tabs as $tab)
                <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel" aria-labelledby="{{ $tab['tab_id'] }}">
                    @if($tab['requests']->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-stamp fs-1 text-secondary mb-3 d-block opacity-50"></i>
                            <h5 class="fw-semibold text-dark">{{ $tab['label'] }} Empty</h5>
                            <p class="small mb-0">{{ $tab['empty_message'] }}</p>
                        </div>
                    @else
                        <div class="table-responsive w-100">
                            <table class="table table-hover align-middle mb-0 w-100 datatable" data-order='[[1,"desc"]]' id="dt-{{ $tab['id'] }}">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Request #</th>
                                        <th>Request Date</th>
                                        <th>Bill / Invoice #</th>
                                        <th>Patient</th>
                                        <th>Requested By</th>
                                        <th>Discount</th>
                                        <th>Expense Account</th>
                                        <th>Approver</th>
                                        <th>Status</th>
                                        <th>Reason</th>
                                        <th class="text-end pe-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tab['requests'] as $drq)
                                    <tr>
                                        <!-- A. Request # -->
                                        <td class="ps-3 fw-bold text-dark" data-order="{{ $drq->id }}" title="{{ $drq->request_number }}">{{ $drq->display_number }}</td>

                                        <!-- B. Request Date (with time) -->
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $drq->created_at ? $drq->created_at->format('M d, Y') : '-' }}</div>
                                            <small class="text-muted">{{ $drq->created_at ? $drq->created_at->format('h:i A') : '' }}</small>
                                        </td>

                                        <!-- Bill / Invoice # -->
                                        <td>
                                            @if($drq->bill)
                                                <a href="{{ route('bills.show', $drq->bill_id) }}" class="text-decoration-none fw-semibold">
                                                    <i class="fa-solid fa-file-invoice me-1 text-primary"></i>{{ $drq->bill->bill_number }}
                                                </a>
                                            @elseif($drq->pharmacySale)
                                                <a href="{{ route('pharmacy_sales.show', $drq->pharmacy_sale_id) }}" class="text-decoration-none fw-semibold text-info">
                                                    <i class="fa-solid fa-prescription-bottle-medical me-1"></i>{{ $drq->pharmacySale->invoice_number }}
                                                </a>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>

                                        <!-- Patient -->
                                        <td>
                                            @php
                                                $patient = $drq->bill?->patient ?? $drq->pharmacySale?->patient;
                                            @endphp
                                            @if($patient)
                                                <div class="fw-semibold text-dark">{{ $patient->first_name }} {{ $patient->last_name }}</div>
                                                <small class="text-muted">PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</small>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>

                                        <!-- Requested By -->
                                        <td>{{ $drq->requester->name ?? 'N/A' }}</td>

                                        <!-- Discount Amount -->
                                        <td>
                                            <span class="fw-bold text-danger">${{ number_format($drq->discount_amount, 2) }}</span>
                                            <div class="text-muted small">({{ $drq->discount_percent }}%)</div>
                                        </td>

                                        <!-- D. Expense Account (verified persistence: discount_requests.discount_account_id) -->
                                        <td>
                                            @if($drq->discountAccount)
                                                <span class="badge bg-light text-dark border">
                                                    {{ $drq->discountAccount->code }} - {{ $drq->discountAccount->name }}
                                                </span>
                                            @else
                                                <span class="text-muted small fst-italic">Unavailable</span>
                                            @endif
                                        </td>

                                        <!-- C. Approver Column -->
                                        <td>
                                            @if($drq->status === 'approved')
                                                @if($drq->approver)
                                                    <div class="fw-semibold text-dark">
                                                        <i class="fas fa-user-check text-success me-1"></i>{{ $drq->approver->name }}
                                                    </div>
                                                    <small class="text-success">
                                                        {{ $drq->applied_at ? $drq->applied_at->format('M d, Y h:i A') : ($drq->updated_at ? $drq->updated_at->format('M d, Y h:i A') : '-') }}
                                                    </small>
                                                @else
                                                    <span class="text-muted small fst-italic">Approved (Record Unavailable)</span>
                                                @endif
                                            @elseif($drq->status === 'rejected')
                                                @if($drq->approver)
                                                    <div class="fw-semibold text-dark">
                                                        <i class="fas fa-user-times text-danger me-1"></i>Rejected by: {{ $drq->approver->name }}
                                                    </div>
                                                    <small class="text-danger">
                                                        {{ $drq->updated_at ? $drq->updated_at->format('M d, Y h:i A') : '-' }}
                                                    </small>
                                                @else
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle">Rejected</span>
                                                @endif
                                            @else
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle">
                                                    <i class="fas fa-hourglass-half me-1"></i> Awaiting Approval
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Status Badge -->
                                        <td>
                                            @if($drq->status === 'approved')
                                                <span class="badge bg-success">Approved</span>
                                            @elseif($drq->status === 'pending')
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            @elseif($drq->status === 'rejected')
                                                <span class="badge bg-danger">Rejected</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst($drq->status) }}</span>
                                            @endif
                                        </td>

                                        <!-- Reason / Notes -->
                                        <td class="small text-muted" style="max-width: 180px;">
                                            <div><strong>Req:</strong> {{ Str::limit($drq->reason, 25) }}</div>
                                            @if($drq->status === 'approved' && $drq->approval_reason)
                                                <div class="text-success"><strong>Appr:</strong> {{ Str::limit($drq->approval_reason, 25) }}</div>
                                            @elseif($drq->status === 'rejected' && $drq->rejection_reason)
                                                <div class="text-danger"><strong>Rej:</strong> {{ Str::limit($drq->rejection_reason, 25) }}</div>
                                            @endif
                                        </td>

                                        <!-- Actions -->
                                        <td class="text-end pe-3">
                                            @php
                                                $canApproveDisc = auth()->user()->canShowAction('discounts.approve_request');
                                                $canRejectDisc  = auth()->user()->canShowAction('discounts.reject_request');
                                                $canCorrectDisc = auth()->user()->canShowAction('discounts.correct_approved');
                                            @endphp
                                            @if($drq->status === 'pending')
                                                @if(auth()->id() !== $drq->requested_by)
                                                    @if($canApproveDisc || $canRejectDisc)
                                                        <div class="btn-group btn-group-sm">
                                                            @if($canApproveDisc)
                                                            <button type="button" class="btn btn-sm btn-success px-2 py-1" data-bs-toggle="modal" data-bs-target="#approveModal{{ $drq->id }}" title="Approve Discount">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            @endif
                                                            @if($canRejectDisc)
                                                            <button type="button" class="btn btn-sm btn-outline-danger px-2 py-1" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $drq->id }}" title="Reject Discount">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <small class="text-muted">View Only</small>
                                                    @endif
                                                @else
                                                    <span class="badge bg-light text-muted border" title="Four-eyes rule: You cannot approve your own request">
                                                        <i class="fas fa-user-lock me-1"></i> Self-Approval Blocked
                                                    </span>
                                                @endif
                                            @elseif($drq->status === 'approved' && $canCorrectDisc)
                                                <button type="button" class="btn btn-sm btn-outline-primary px-2 py-1" data-bs-toggle="modal" data-bs-target="#correctModal{{ $drq->id }}" title="Correct Expense Account">
                                                    <i class="fas fa-edit me-1"></i> Edit Account
                                                </button>
                                            @else
                                                <small class="text-muted">Processed</small>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Approval Modals --}}
    @foreach($allRequests as $drq)
        @if($drq->status === 'pending' && auth()->id() !== $drq->requested_by && auth()->user()->canShowAction('discounts.approve_request'))
            <div class="modal fade" id="approveModal{{ $drq->id }}" tabindex="-1" aria-labelledby="approveModalLabel{{ $drq->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('discounts.requests.approve', $drq) }}" method="POST">
                        @csrf
                        <div class="modal-content text-start">
                            <div class="modal-header">
                                <h5 class="modal-title" id="approveModalLabel{{ $drq->id }}"><i class="fas fa-check-circle text-success me-1"></i> Approve Discount Request</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="bg-light p-3 rounded mb-3 border">
                                    <div class="row g-2 small">
                                        <div class="col-6"><strong>Request:</strong> {{ $drq->display_number }}</div>
                                        <div class="col-6"><strong>Discount:</strong> ${{ number_format($drq->discount_amount, 2) }} ({{ $drq->discount_percent }}%)</div>
                                        <div class="col-12"><strong>Requester:</strong> {{ $drq->requester->name ?? 'N/A' }}</div>
                                        <div class="col-12"><strong>Expense Account:</strong> {{ $drq->discountAccount ? ($drq->discountAccount->code . ' - ' . $drq->discountAccount->name) : 'Default' }}</div>
                                        <div class="col-12"><strong>Requester Justification:</strong> {{ $drq->reason ?: 'No notes provided' }}</div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Approval Reason / Authorization Note <span class="text-danger">*</span></label>
                                    <textarea name="approval_reason" class="form-control" rows="3" required placeholder="Specify authorization basis or managerial approval justification..."></textarea>
                                    <small class="text-muted">This justification will be permanently recorded in the audit trail.</small>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success"><i class="fas fa-check me-1"></i> Confirm Approval</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Rejection Modals --}}
    @foreach($allRequests as $drq)
        @if($drq->status === 'pending' && auth()->id() !== $drq->requested_by && auth()->user()->canShowAction('discounts.reject_request'))
            <div class="modal fade" id="rejectModal{{ $drq->id }}" tabindex="-1" aria-labelledby="rejectModalLabel{{ $drq->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('discounts.requests.reject', $drq) }}" method="POST">
                        @csrf
                        <div class="modal-content text-start">
                            <div class="modal-header">
                                <h5 class="modal-title" id="rejectModalLabel{{ $drq->id }}">Reject Discount Request</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                                    <textarea name="rejection_reason" class="form-control" rows="3" required minlength="3" placeholder="Specify why this discount is rejected (minimum 3 characters)..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
    {{-- Correction Modals for Approved Requests --}}
    @foreach($allRequests as $drq)
        @if($drq->status === 'approved' && auth()->user()->canShowAction('discounts.correct_approved'))
            <div class="modal fade" id="correctModal{{ $drq->id }}" tabindex="-1" aria-labelledby="correctModalLabel{{ $drq->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('discounts.requests.correct', $drq) }}" method="POST" class="correct-discount-form">
                        @csrf
                        <div class="modal-content text-start">
                            <div class="modal-header">
                                <h5 class="modal-title" id="correctModalLabel{{ $drq->id }}">
                                    <i class="fas fa-edit text-primary me-1"></i> Correct Discount Expense Account
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="bg-light p-3 rounded mb-3 border">
                                    <div class="row g-2 small">
                                        <div class="col-6"><strong>Request #:</strong> {{ $drq->display_number }}</div>
                                        <div class="col-6"><strong>Status:</strong> <span class="badge bg-success">Approved (Locked)</span></div>
                                        <div class="col-6"><strong>Approved Amount:</strong> <span class="text-danger fw-bold">${{ number_format($drq->discount_amount, 2) }} ({{ $drq->discount_percent }}%)</span></div>
                                        <div class="col-12"><strong>Current Account:</strong> {{ $drq->discountAccount ? ($drq->discountAccount->code . ' - ' . $drq->discountAccount->name) : 'Unavailable' }}</div>
                                    </div>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Approved Discount (Read-Only)</label>
                                        <input type="text" class="form-control form-control-sm bg-light" value="${{ number_format($drq->discount_amount, 2) }} ({{ $drq->discount_percent }}%)" disabled readonly>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1">Approval Status (Read-Only)</label>
                                        <input type="text" class="form-control form-control-sm bg-light" value="{{ ucfirst($drq->status) }}" disabled readonly>
                                    </div>
                                </div>
                                <div class="alert alert-info py-2 px-3 small mb-3">
                                    <i class="fas fa-info-circle me-1"></i> <strong>Accounting Safe Correction:</strong> Financial amounts, patient liability, and approval decisions cannot be modified. Updating the expense account creates an audited General Ledger reclassification journal entry.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">New Expense Account <span class="text-danger">*</span></label>
                                    <select name="discount_account_id" class="form-select" required>
                                        <option value="">-- Select GL Account --</option>
                                        @foreach($eligibleDiscountAccounts as $acc)
                                            <option value="{{ $acc->id }}" {{ (int)$drq->discount_account_id === (int)$acc->id ? 'selected' : '' }}>
                                                {{ $acc->code }} - {{ $acc->name }} ({{ ucfirst($acc->type) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Correction Justification / Audit Reason <span class="text-danger">*</span></label>
                                    <textarea name="correction_reason" class="form-control" rows="3" required minlength="5" placeholder="Specify why the expense account is being changed (e.g. misclassified upon approval)..."></textarea>
                                    <small class="text-muted">This reason will be recorded permanently in the system Audit Log and GL entry.</small>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Apply Account Correction</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(session('info'))
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'No Change Made',
                text: @json(session('info')),
                confirmButtonColor: '#d32f2f'
            });
        }
    @endif

    document.querySelectorAll('form[action*="discounts/requests/"][action*="/reject"]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const textarea = form.querySelector('textarea[name="rejection_reason"]');
            if (textarea) {
                const val = textarea.value.trim();
                if (val.length < 3) {
                    e.preventDefault();
                    alert('Please provide a valid rejection reason with at least 3 characters (whitespace alone is not permitted).');
                    textarea.focus();
                }
            }
        });
    });

    document.querySelectorAll('form.correct-discount-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const originalHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';
            }

            $.ajax({
                url: form.getAttribute('action'),
                type: 'POST',
                data: $(form).serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(res) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                    if (res && res.success) {
                        const modalEl = form.closest('.modal');
                        if (modalEl && typeof bootstrap !== 'undefined') {
                            const instance = bootstrap.Modal.getInstance(modalEl);
                            if (instance) instance.hide();
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Expense Account Updated',
                            text: res.message || 'Discount expense account updated successfully.',
                            confirmButtonColor: '#d32f2f'
                        }).then(function() {
                            window.location.reload();
                        });
                    } else if (res && res.no_change) {
                        Swal.fire({
                            icon: 'info',
                            title: 'No Change Made',
                            text: res.message || 'The selected expense account is identical to the currently assigned account.',
                            confirmButtonColor: '#d32f2f'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Correction Rejected',
                            text: (res && res.message) ? res.message : 'The requested correction was rejected.',
                            confirmButtonColor: '#d32f2f'
                        });
                    }
                },
                error: function(xhr) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                    if (typeof window.hmsHandleAjaxError === 'function') {
                        window.hmsHandleAjaxError(xhr);
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'An unexpected error occurred while processing the correction.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Correction Rejected',
                            text: msg,
                            confirmButtonColor: '#d32f2f'
                        });
                    }
                }
            });
        });
    });
});
</script>
@endpush
