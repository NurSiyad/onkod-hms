@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-hand-holding-dollar text-danger me-2"></i> Salary Advances</h2>
        <a href="{{ route('advances.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Request Salary Advance
        </a>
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

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-hourglass-half fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Pending Requests</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['pending'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Approved Advances</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['approved'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-notch fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Recovered Fully</p>
                        <h5 class="fw-bold mb-0 text-dark">{{ $stats['recovered'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-wallet fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Total Approved</p>
                        <h5 class="fw-bold mb-0 text-dark">${{ number_format($stats['total_amount'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Advances Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Request Date</th>
                            <th>Amount</th>
                            <th>Repayment</th>
                            <th>Recovered</th>
                            <th>Recovered Months</th>
                            <th>Status</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('advances.approve', 'advances.create'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($advances as $adv)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $adv->staff->first_name }} {{ $adv->staff->last_name }}</div>
                                <div class="text-muted small">{{ $adv->staff->department->name ?? 'N/A' }} — {{ $adv->staff->designation }}</div>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($adv->request_date)->format('d M Y') }}</td>
                            <td class="fw-semibold text-danger">${{ number_format($adv->amount, 2) }}</td>
                            <td><span class="badge bg-secondary">{{ $adv->repayment_months }} Months</span></td>
                            <td>
                                <div class="small fw-bold text-success">${{ number_format($adv->recovered_amount, 2) }}</div>
                                <div class="progress mt-1" style="height: 6px; border-radius: 3px; max-width: 120px;">
                                    @php
                                        $percent = $adv->amount > 0 ? round(($adv->recovered_amount / $adv->amount) * 100) : 0;
                                    @endphp
                                    <div class="progress-bar bg-success" style="width: {{ $percent }}%"></div>
                                </div>
                            </td>
                            <td><span class="badge bg-info text-dark">{{ $adv->recovered_months }} Months</span></td>
                            <td>
                                @if($adv->status === 'approved')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>
                                @elseif($adv->status === 'rejected')
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected</span>
                                @elseif($adv->status === 'recovered')
                                    <span class="badge bg-info text-dark">Recovered</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('advances.approve', 'advances.create'))
                            <td class="text-end pe-4">
                                @if($adv->status === 'pending')
                                <a href="{{ route('advances.edit', $adv) }}" class="btn btn-sm btn-light border text-warning" title="Edit Advance"><i class="fa-solid fa-pen-to-square"></i></a>
                                @elseif(
                                    $adv->status === 'approved' &&
                                    (float) $adv->recovered_amount === 0.0 &&
                                    (
                                        auth()->user()->isRootAdmin() ||
                                        auth()->user()->hasPermission('advances.approve') ||
                                        auth()->user()->hasPermission('hrm.approve') ||
                                        auth()->user()->hasPermission('hrm.manage')
                                    )
                                )
                                <a href="{{ route('advances.edit', $adv) }}" class="btn btn-sm btn-light border text-primary" title="Correct Approved Advance"><i class="fa-solid fa-pen-to-square"></i></a>
                                @endif
                                @if($adv->status === 'pending' && auth()->user()->canShowAction('advances.approve'))
                                <button class="btn btn-sm btn-light border text-success" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#approveModal-{{ $adv->id }}" 
                                    title="Approve – select accounts">
                                    <i class="fa-solid fa-circle-check"></i>
                                </button>
                                <button class="btn btn-sm btn-light border text-danger" data-bs-toggle="modal" data-bs-target="#rejectModal-{{ $adv->id }}" title="Reject"><i class="fa-solid fa-circle-xmark"></i></button>
                                @endif
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('advances.approve'))
                                <form action="{{ route('advances.destroy', $adv) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-muted" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-hand-holding-dollar fs-1 text-light mb-3 d-block"></i>
                                No salary advance requests found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Reject & Approve Modals (rendered outside table for valid DOM placement) -->
    @foreach($advances as $adv)
        @if($adv->status === 'pending')

        {{-- ── Approve Modal ────────────────────────────────────────────── --}}
        <div class="modal fade text-start" id="approveModal-{{ $adv->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-md">
                <form action="{{ route('advances.approve', $adv) }}" method="POST">
                    @csrf
                    <div class="modal-content shadow-lg border-0 rounded-3">
                        <div class="modal-header bg-success text-white rounded-top">
                            <h5 class="modal-title fw-bold">
                                <i class="fa-solid fa-circle-check me-2"></i>Approve Salary Advance
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            {{-- Summary card --}}
                            <div class="alert alert-light border rounded-3 mb-4">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Staff Member</span>
                                    <span class="fw-bold small">{{ $adv->staff->first_name }} {{ $adv->staff->last_name }}</span>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="text-muted small">Advance Amount</span>
                                    <span class="fw-bold small text-danger">${{ number_format($adv->amount, 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="text-muted small">Repayment Period</span>
                                    <span class="fw-bold small">{{ $adv->repayment_months }} months</span>
                                </div>
                            </div>

                            {{-- Source Account (Credit side – where cash comes from) --}}
                            <div class="mb-3">
                                <label for="source_acct_{{ $adv->id }}" class="form-label fw-semibold">
                                    <i class="fa-solid fa-building-columns me-1 text-danger"></i>
                                    Source Account <span class="text-danger">*</span>
                                    <small class="text-muted fw-normal">(Cash / Bank / E-Dahab to pay from) — <em>Credit</em></small>
                                </label>
                                <select name="account_id" id="source_acct_{{ $adv->id }}" class="form-select select2-searchable" required>
                                    <option value="">— Select Source Account —</option>
                                    @foreach($sourceAccounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">This account will be <strong>Credited</strong> (funds leave this account).</div>
                            </div>

                            {{-- Advance Asset Account (Debit side – receivable) --}}
                            <div class="mb-2">
                                <label for="advance_acct_{{ $adv->id }}" class="form-label fw-semibold">
                                    <i class="fa-solid fa-hand-holding-dollar me-1 text-success"></i>
                                    Advance Asset Account <span class="text-danger">*</span>
                                    <small class="text-muted fw-normal">(Employee Advance Receivable) — <em>Debit</em></small>
                                </label>
                                <select name="advance_account_id" id="advance_acct_{{ $adv->id }}" class="form-select select2-searchable" required>
                                    <option value="">— Select Advance Account —</option>
                                    @foreach($assetAccounts as $acc)
                                        <option value="{{ $acc->id }}" {{ str_starts_with($acc->code ?? '', '103') ? 'selected' : '' }}>
                                            {{ $acc->code }} – {{ $acc->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">This account will be <strong>Debited</strong> (advance recorded as an asset).</div>
                            </div>

                            <div class="alert alert-info border-0 small mt-3 mb-0 py-2">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                A double-entry journal will be posted automatically:
                                <strong>Dr</strong> Advance Account / <strong>Cr</strong> Source Account for ${{ number_format($adv->amount, 2) }}.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">
                                <i class="fa-solid fa-circle-check me-1"></i> Approve &amp; Post Journal
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Reject Modal ────────────────────────────────────────────── --}}
        <div class="modal fade text-start" id="rejectModal-{{ $adv->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('advances.reject', $adv) }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Reject Salary Advance</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Reason for rejection (optional)</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Enter reason..."></textarea>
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
    @endforeach
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('.modal').on('shown.bs.modal', function () {
        $(this).find('.select2-searchable').select2({
            theme: 'bootstrap-5',
            dropdownParent: $(this),
            width: '100%',
            placeholder: 'Search by Account Code or Name...'
        });
    });
});
</script>
@endpush
@endsection

