@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('leaves.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Leaves
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-minus text-danger me-2"></i> Leave Details</h2>
        </div>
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

    <div class="row g-4">
        <!-- Details Card -->
        <div class="col-lg-8" id="printable-leave">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-4 pb-2 d-print-none">
                    <h5 class="fw-bold text-dark mb-0">Request Information</h5>
                </div>
                <div class="card-body">
                    <div class="print-only mb-4">
                        @include('partials.print_header', [
                            'title' => 'LEAVE REQUEST DETAILS',
                            'subtitle' => 'Leave ID: #LR-' . $leave->id
                        ])
                    </div>
                    <div class="row mb-4">
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Staff Member</span>
                            <span class="fw-bold fs-5 text-dark">{{ $leave->staff->first_name }} {{ $leave->staff->last_name }}</span>
                            <span class="text-muted small d-block">{{ $leave->staff->department->name ?? 'N/A' }} — {{ $leave->staff->designation }}</span>
                        </div>
                        <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                            <span class="text-muted small d-block">Status</span>
                            @if($leave->status === 'approved')
                                <span class="badge bg-success fs-6 px-3 py-2 mt-1"><i class="fa-solid fa-circle-check me-1"></i> Approved</span>
                            @elseif($leave->status === 'rejected')
                                <span class="badge bg-danger fs-6 px-3 py-2 mt-1"><i class="fa-solid fa-circle-xmark me-1"></i> Rejected</span>
                            @else
                                <span class="badge bg-warning text-dark fs-6 px-3 py-2 mt-1"><i class="fa-solid fa-clock me-1"></i> Pending</span>
                            @endif
                        </div>
                    </div>

                    <hr>

                    <div class="row g-3 my-2">
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Leave Type</span>
                            <span class="fw-bold text-dark fs-6">{{ $leave->leaveType->name }}</span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Dates</span>
                            <span class="fw-bold text-dark fs-6">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} - {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                            </span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted small d-block">Total Duration</span>
                            <span class="fw-bold text-dark fs-6"><span class="badge bg-secondary fs-6">{{ $leave->days_requested }} Days</span></span>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-4">
                        <span class="text-muted small d-block mb-2">Reason for Leave</span>
                        <div class="p-3 bg-light rounded-3 text-dark">{{ $leave->reason }}</div>
                    </div>

                    @if($leave->status === 'rejected' && $leave->rejection_reason)
                    <div class="mb-4">
                        <span class="text-danger small d-block mb-2">Rejection Reason</span>
                        <div class="p-3 bg-danger bg-opacity-10 rounded-3 text-danger fw-semibold">{{ $leave->rejection_reason }}</div>
                    </div>
                    @endif

                    @if($leave->status !== 'pending' && $leave->approver)
                    <div class="p-3 bg-light rounded-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">Processed By</span>
                            <span class="fw-bold text-dark">{{ $leave->approver->name }}</span>
                        </div>
                        @if($leave->approved_at)
                        <div class="text-end">
                            <span class="text-muted small d-block">Processed Date</span>
                            <span class="fw-bold text-dark">{{ \Carbon\Carbon::parse($leave->approved_at)->format('d M Y h:i A') }}</span>
                        </div>
                        @endif
                    </div>
                    @endif

                    <div class="print-only mt-4">
                        @include('partials.print_footer')
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions Sidebar -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0">Actions</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    @if($leave->status === 'pending')
                    <form action="{{ route('leaves.approve', $leave) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success w-100 mb-2" onclick="return confirm('Approve this request?')">
                            <i class="fa-solid fa-circle-check me-2"></i> Approve Request
                        </button>
                    </form>

                    <button class="btn btn-danger w-100 mb-2" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fa-solid fa-circle-xmark me-2"></i> Reject Request
                    </button>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="{{ route('leaves.reject', $leave) }}" method="POST">
                                @csrf
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Reject Leave Request</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Reason for rejection <span class="text-danger">*</span></label>
                                            <textarea name="rejection_reason" class="form-control" rows="3" required minlength="5" placeholder="Enter reason..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">Reject Request</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif

                    <form action="{{ route('leaves.destroy', $leave) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this request?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100 mb-2">
                            <i class="fa-solid fa-trash me-2"></i> Delete Request
                        </button>
                    </form>

                    <button onclick="downloadPDF('printable-leave', 'Leave_Request_LR-{{ $leave->id }}.pdf')" class="btn btn-danger-custom w-100 mb-2">
                        <i class="fa-solid fa-file-pdf me-2"></i> Download PDF
                    </button>

                    <button onclick="window.print()" class="btn btn-outline-dark w-100">
                        <i class="fa-solid fa-print me-2"></i> Print Details
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.print-only {
    display: none !important;
}

@media print {
    /* ── Show only the printable leave details card ── */
    body * { visibility: hidden; }
    #printable-leave,
    #printable-leave * { visibility: visible; }
    #printable-leave {
        position: absolute;
        left: 0; top: 0;
        width: 100%;
        border: none !important;
        box-shadow: none !important;
        padding: 10mm 12mm !important;
        margin: 0 !important;
        box-sizing: border-box;
    }
    
    .print-only {
        display: block !important;
    }

    /* ── Hide all screen-only chrome ── */
    #sidebarMenu,
    #app > nav,
    .navbar,
    .sidebar,
    nav,
    header,
    footer,
    .modal,
    .modal-backdrop,
    .btn,
    .dropdown-menu,
    .col-lg-4,
    [class*="d-print-none"],
    .card-header.d-print-none { display: none !important; }

    /* ── Page settings ── */
@php $printPaperSize = \App\Models\Setting::get('print_paper_size', 'A4'); if (!in_array($printPaperSize, ['A4','A5','Letter','Legal'])) $printPaperSize = 'A4'; @endphp
    @page { size: {{ $printPaperSize }} portrait; margin: 12mm 12mm 15mm 12mm; }
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* Also show print header/footer when in pdf-mode (html2pdf) */
.pdf-mode .print-only {
    display: block !important;
}
.pdf-mode .card-header.d-print-none {
    display: none !important;
}
</style>
@endsection
