@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">

    {{-- Back Navigation --}}
    <div class="mb-3 d-print-none">
        <a href="{{ route('insurance.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Insurance Dashboard
        </a>
    </div>

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-0 text-dark fw-bold">
                <i class="fas fa-id-card-alt text-primary me-2"></i>Patient Insurance Claims
            </h4>
            <p class="text-muted small mb-0">Individual Claims &amp; Insurer Receivable Settlements</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print Statement
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Patient Summary Header Card --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center"
                             style="width:52px;height:52px;flex-shrink:0;">
                            <i class="fas fa-user-injured fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">{{ $patient->first_name }} {{ $patient->last_name }}</h5>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border small mt-1">
                                {{ $patient->patient_number ?: 'PAT-' . str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
                            </span>
                            <div class="small text-muted mt-1">
                                <i class="fas fa-phone me-1"></i>{{ $patient->phone ?? '—' }}
                                @if($patient->gender)
                                    | <i class="fas fa-venus-mars me-1"></i>{{ ucfirst($patient->gender) }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="row g-2 text-center text-md-end">
                        <div class="col-6 col-sm-3 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Billed</div>
                                <div class="fw-bold text-dark fs-6">${{ number_format($totalBilled, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Pt. Share</div>
                                <div class="fw-bold text-muted fs-6">${{ number_format($totalCopay, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Pt. Paid</div>
                                <div class="fw-bold text-success fs-6">${{ number_format($totalPatientPaid, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Pt. Due</div>
                                <div class="fw-bold {{ $totalPatientRemaining > 0 ? 'text-danger' : 'text-success' }} fs-6">${{ number_format($totalPatientRemaining, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Ins. Claim</div>
                                <div class="fw-bold text-primary fs-6">${{ number_format($totalClaimAmount, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Remitted</div>
                                <div class="fw-bold text-success fs-6">${{ number_format($totalRemitted, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-lg">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted small text-uppercase">Insurer AR</div>
                                <div class="fw-bold {{ $totalOutstanding > 0 ? 'text-danger' : 'text-success' }} fs-6">
                                    ${{ number_format($totalOutstanding, 2) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Individual Claims Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="fas fa-file-medical-alt me-2 text-primary"></i>Insurance Claims Register
            </h6>
            <span class="badge bg-primary bg-opacity-10 text-primary border">
                {{ $claims->count() }} {{ \Illuminate\Support\Str::plural('Record', $claims->count()) }}
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="patientClaimsDetailTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Claim #</th>
                            <th>Date</th>
                            <th>Bill / Rx #</th>
                            <th>Plan &amp; Provider</th>
                            <th class="text-end">Total Billed</th>
                            <th class="text-end">Patient Copay</th>
                            <th class="text-end">Patient Paid</th>
                            <th class="text-end">Patient Due</th>
                            <th class="text-end">Claim Amount</th>
                            <th class="text-end">Adjudicated</th>
                            <th class="text-end">Remitted</th>
                            <th class="text-end">Insurer AR</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($claims as $claim)
                            @php
                                $rowPatientCopay = $claim->bill ? (float)$claim->bill->patient_copay : (float)$claim->patient_copay_amount;
                                $rowPatientPaid = $claim->bill ? (float)$claim->bill->paid_amount : ($claim->pharmacySale ? (float)$claim->pharmacySale->paid_amount : 0.00);
                                $rowPatientRemaining = $claim->bill ? $claim->bill->patient_balance : max(0.00, round($rowPatientCopay - $rowPatientPaid, 2));
                            @endphp
                            <tr>
                                <td class="ps-3 fw-bold text-dark">{{ $claim->claim_number }}</td>
                                <td class="small text-muted">{{ $claim->created_at ? $claim->created_at->format('M d, Y') : 'N/A' }}</td>
                                <td>
                                    @if($claim->bill)
                                        <a href="{{ route('bills.show', $claim->bill_id) }}" class="text-decoration-none fw-semibold">
                                            <i class="fa-solid fa-file-invoice me-1 text-primary"></i>{{ $claim->bill->bill_number }}
                                        </a>
                                        <div class="small text-muted">Bill: {{ ucfirst(str_replace('_', ' ', $claim->bill->payment_status)) }}</div>
                                    @elseif($claim->pharmacySale)
                                        <a href="{{ route('pharmacy_sales.show', $claim->pharmacy_sale_id) }}" class="text-decoration-none fw-semibold">
                                            <i class="fa-solid fa-prescription-bottle-medical me-1 text-info"></i>{{ $claim->pharmacySale->invoice_number }}
                                        </a>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $claim->provider->name ?? 'N/A' }}</div>
                                    <small class="text-muted">{{ $claim->patientInsurance?->plan?->plan_name ?? 'Standard Plan' }}</small>
                                </td>
                                <td class="text-end text-muted">${{ number_format($claim->total_bill_amount, 2) }}</td>
                                <td class="text-end text-muted">${{ number_format($rowPatientCopay, 2) }}</td>
                                <td class="text-end fw-semibold text-success">${{ number_format($rowPatientPaid, 2) }}</td>
                                <td class="text-end fw-bold {{ $rowPatientRemaining > 0 ? 'text-danger' : 'text-success' }}">
                                    ${{ number_format($rowPatientRemaining, 2) }}
                                </td>
                                <td class="text-end fw-bold text-primary">${{ number_format($claim->claim_amount, 2) }}</td>
                                <td class="text-end small">
                                    @if($claim->adjudicated_amount > 0 || $claim->disallowed_amount > 0)
                                        <span class="text-success fw-semibold">${{ number_format($claim->adjudicated_amount, 2) }}</span>
                                        @if($claim->disallowed_amount > 0)
                                            <span class="text-danger ms-1">(-${{ number_format($claim->disallowed_amount, 2) }})</span>
                                        @endif
                                    @else
                                        <span class="text-muted">Pending</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-success">${{ number_format($claim->remitted_amount, 2) }}</td>
                                <td class="text-end fw-bold {{ $claim->outstanding_insurer_receivable > 0 ? 'text-danger' : 'text-success' }}">
                                    ${{ number_format($claim->outstanding_insurer_receivable, 2) }}
                                </td>
                                <td class="text-center">
                                    @if($claim->status === 'settled')
                                        <span class="badge bg-success">Settled</span>
                                    @elseif($claim->status === 'partially_remitted')
                                        <span class="badge bg-info">Partially Remitted</span>
                                    @elseif($claim->status === 'adjudicated')
                                        <span class="badge bg-primary">Adjudicated</span>
                                    @elseif($claim->status === 'disputed')
                                        <span class="badge bg-warning text-dark">Disputed</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($claim->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        {{-- Adjudication EOB Button --}}
                                        @if(in_array($claim->status, ['submitted', 'partially_adjudicated']) && auth()->user()->canShowAction('insurance.claims.adjudicate'))
                                            <button type="button" class="btn btn-outline-primary py-0 px-2"
                                                data-bs-toggle="modal" data-bs-target="#adjModal"
                                                data-claim-number="{{ $claim->claim_number }}"
                                                data-claim-amount="{{ $claim->claim_amount }}"
                                                data-adj-url="{{ route('insurance.claims.adjudicate', $claim) }}"
                                                title="Adjudicate EOB">
                                                Adjudicate
                                            </button>
                                        @endif

                                        {{-- Cash Remittance Button --}}
                                        @if($claim->outstanding_insurer_receivable > 0 && auth()->user()->canShowAction('insurance.claims.remittance'))
                                            <button type="button" class="btn btn-outline-success py-0 px-2"
                                                data-bs-toggle="modal" data-bs-target="#remitModal"
                                                data-claim-number="{{ $claim->claim_number }}"
                                                data-outstanding="{{ $claim->outstanding_insurer_receivable }}"
                                                data-remit-url="{{ route('insurance.claims.remittance', $claim) }}"
                                                title="Record Cash Remittance">
                                                Remit
                                            </button>
                                        @endif

                                        {{-- Resolve Dispute Button --}}
                                        @if($claim->status === 'disputed' && auth()->user()->canShowAction('insurance.claims.resolve_dispute'))
                                            <button type="button" class="btn btn-outline-warning py-0 px-2"
                                                data-bs-toggle="modal" data-bs-target="#dispModal"
                                                data-claim-number="{{ $claim->claim_number }}"
                                                data-disputed-amount="{{ $claim->disputed_amount }}"
                                                data-disp-url="{{ route('insurance.claims.resolve_dispute', $claim) }}"
                                                title="Resolve Dispute">
                                                Resolve
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block text-muted opacity-50"></i>
                                    No insurance claims recorded for this patient yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($claims->isNotEmpty())
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="4" class="ps-3 text-muted text-uppercase small">Totals</td>
                                <td class="text-end text-muted">${{ number_format($totalBilled, 2) }}</td>
                                <td class="text-end text-muted">${{ number_format($totalCopay, 2) }}</td>
                                <td class="text-end text-success">${{ number_format($totalPatientPaid, 2) }}</td>
                                <td class="text-end {{ $totalPatientRemaining > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($totalPatientRemaining, 2) }}</td>
                                <td class="text-end text-primary">${{ number_format($totalClaimAmount, 2) }}</td>
                                <td class="text-end"></td>
                                <td class="text-end text-success">${{ number_format($totalRemitted, 2) }}</td>
                                <td class="text-end {{ $totalOutstanding > 0 ? 'text-danger' : 'text-success' }}">
                                    ${{ number_format($totalOutstanding, 2) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

{{--
    ═══════════════════════════════════════════════════════════════════════
    SHARED MODALS — rendered OUTSIDE the table structure
    ═══════════════════════════════════════════════════════════════════════
--}}

<!-- Shared Adjudication Modal -->
<div class="modal fade" id="adjModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="adjForm" action="" method="POST">
            @csrf
            <div class="modal-content text-start">
                <div class="modal-header">
                    <h5 class="modal-title">Adjudicate Claim <span id="adjClaimNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Gross Claim Amount: <strong id="adjClaimAmount"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Approved Amount ($)</label>
                        <input type="number" step="0.01" min="0" id="adjApprovedAmount" name="approved_amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Disallowed Amount ($)</label>
                        <input type="number" step="0.01" min="0" name="disallowed_amount" value="0.00" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="dispute_disallowed" value="1" class="form-check-input" id="dispCheckShared">
                        <label class="form-check-label" for="dispCheckShared">File Dispute / Appeal for Disallowed portion</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">EOB Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Adjudication</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Shared Remittance Modal -->
<div class="modal fade" id="remitModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="remitForm" action="" method="POST">
            @csrf
            <div class="modal-content text-start">
                <div class="modal-header">
                    <h5 class="modal-title">Record Remittance: <span id="remitClaimNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Outstanding Insurer Receivable: <strong id="remitOutstanding"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Remitted Amount Received ($)</label>
                        <input type="number" step="0.01" min="0.01" id="remitAmount" name="remitted_amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bank / Cash Account</label>
                        <select name="bank_account_id" class="form-select" required>
                            @if($bankAccounts->isEmpty())
                                <option value="">No active destination accounts available</option>
                            @else
                                @foreach($bankAccounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->code }}) — Bal: ${{ number_format($acc->balance, 2) }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payer Remittance Ref / Cheque #</label>
                        <input type="text" name="remittance_reference" class="form-control" required placeholder="e.g. EFT-982341">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remittance Date</label>
                        <input type="date" name="remittance_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Post Cash Remittance</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Shared Dispute Resolution Modal -->
<div class="modal fade" id="dispModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="dispForm" action="" method="POST">
            @csrf
            <div class="modal-content text-start">
                <div class="modal-header">
                    <h5 class="modal-title">Resolve Dispute: <span id="dispClaimNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Disputed Amount Held: <strong id="dispAmount"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Recovered from Insurer ($)</label>
                        <input type="number" step="0.01" min="0" name="recovered_amount" value="0.00" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Transfer to Patient Responsibility ($)</label>
                        <input type="number" step="0.01" min="0" name="transfer_to_patient_amount" value="0.00" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Authorized Bad Debt Write-Off ($)</label>
                        <input type="number" step="0.01" min="0" name="write_off_amount" value="0.00" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Resolution Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Apply Dispute Resolution</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    // Populate shared Adjudication modal from data-* attributes on trigger button
    var adjModal = document.getElementById('adjModal');
    if (adjModal) {
        adjModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var amount = parseFloat(btn.dataset.claimAmount || 0);
            document.getElementById('adjForm').action = btn.dataset.adjUrl;
            document.getElementById('adjClaimNumber').textContent = '#' + btn.dataset.claimNumber;
            document.getElementById('adjClaimAmount').textContent = '$' + amount.toFixed(2);
            var approvedInput = document.getElementById('adjApprovedAmount');
            approvedInput.value = amount.toFixed(2);
            approvedInput.max = amount;
            document.getElementById('dispCheckShared').checked = false;
        });
    }

    // Populate shared Remittance modal
    var remitModal = document.getElementById('remitModal');
    if (remitModal) {
        remitModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var outstanding = parseFloat(btn.dataset.outstanding || 0);
            document.getElementById('remitForm').action = btn.dataset.remitUrl;
            document.getElementById('remitClaimNumber').textContent = '#' + btn.dataset.claimNumber;
            document.getElementById('remitOutstanding').textContent = '$' + outstanding.toFixed(2);
            var remitInput = document.getElementById('remitAmount');
            remitInput.value = outstanding.toFixed(2);
            remitInput.max = outstanding;
        });
    }

    // Populate shared Dispute Resolution modal
    var dispModal = document.getElementById('dispModal');
    if (dispModal) {
        dispModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var disputed = parseFloat(btn.dataset.disputedAmount || 0);
            document.getElementById('dispForm').action = btn.dataset.dispUrl;
            document.getElementById('dispClaimNumber').textContent = '#' + btn.dataset.claimNumber;
            document.getElementById('dispAmount').textContent = '$' + disputed.toFixed(2);
        });
    }
}());
</script>
@endsection
