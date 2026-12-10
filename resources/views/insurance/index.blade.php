@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Insurance Management &amp; Claims</h4>
            <p class="text-muted small mb-0">Separate Patient vs Insurer Receivables &amp; Claim Settlements</p>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowMenu('insurance_providers'))
            <a href="{{ route('insurance.providers.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-building me-1"></i> Providers
            </a>
            @endif
            @if(auth()->user()->canShowMenu('insurance_organizations'))
            <a href="{{ route('insurance.organizations.index') }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-sitemap me-1"></i> Employers
            </a>
            @endif
            @if(auth()->user()->canShowMenu('insurance_plans'))
            <a href="{{ route('insurance.plans.index') }}" class="btn btn-outline-success btn-sm">
                <i class="fas fa-file-contract me-1"></i> Plans
            </a>
            @endif
            @if(auth()->user()->canShowMenu('insurance_cards'))
            <a href="{{ route('insurance.cards.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fas fa-id-card me-1"></i> Patient Cards
            </a>
            @endif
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

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-white-50">Gross Claims Submitted</div>
                            <h4 class="fw-bold mb-0">${{ number_format($totalClaimsSubmitted, 2) }}</h4>
                        </div>
                        <i class="fas fa-paper-plane fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-white-50">Cash Remittances Received</div>
                            <h4 class="fw-bold mb-0">${{ number_format($totalRemitted, 2) }}</h4>
                        </div>
                        <i class="fas fa-hand-holding-usd fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-dark">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">Disputed Claims Under Appeal</div>
                            <h4 class="fw-bold mb-0">${{ number_format($totalDisputed, 2) }}</h4>
                        </div>
                        <i class="fas fa-gavel fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-white-50">Outstanding Insurer Receivable</div>
                            <h4 class="fw-bold mb-0">${{ number_format($totalOutstandingInsurerAR, 2) }}</h4>
                        </div>
                        <i class="fas fa-file-invoice-dollar fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Double-click Tip Alert -->
    <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-3">
        <i class="fas fa-info-circle me-2"></i>
        <span><strong>Tip:</strong> Double-click any patient row to open their complete insurance claims and receivable detail view.</span>
    </div>

    <!-- Claims List Table (Grouped by Patient) -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h6 class="mb-0 fw-bold">Submitted Insurance Claims by Patient</h6>
                <small class="text-muted">Total {{ $totalClaimsCount }} claim(s) across {{ $paginatedPatients->total() }} patient account(s)</small>
            </div>
            <form method="GET" action="{{ route('insurance.index') }}" id="insuranceFilterForm" class="insurance-filter-form d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                <div class="insurance-filter-provider">
                    <select name="provider_id" id="insuranceProviderSelect" class="form-select form-select-sm select2" data-placeholder="All Insurance Providers" aria-label="Filter by Insurance Provider">
                        <option value="">All Providers</option>
                        @foreach($providers as $prov)
                            @php
                                $isDupProvName = ($duplicateProviderNames[$prov->name] ?? 0) > 1;
                                $provLabel = $isDupProvName ? ($prov->name . ' (ID #' . $prov->id . ')') : $prov->name;
                            @endphp
                            <option value="{{ $prov->id }}" {{ (string)request('provider_id') === (string)$prov->id ? 'selected' : '' }}>{{ $provLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="insurance-filter-status">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter by Claim Status">
                        <option value="">-- All Statuses --</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Submitted / Pending</option>
                        <option value="adjudicated" {{ request('status') === 'adjudicated' ? 'selected' : '' }}>Adjudicated</option>
                        <option value="partially_remitted" {{ request('status') === 'partially_remitted' ? 'selected' : '' }}>Partially Remitted</option>
                        <option value="settled" {{ request('status') === 'settled' ? 'selected' : '' }}>Settled</option>
                        <option value="disputed" {{ request('status') === 'disputed' ? 'selected' : '' }}>Disputed</option>
                    </select>
                </div>
                @if(request('status') || request('provider_id'))
                    <a href="{{ route('insurance.index') }}" class="btn btn-sm btn-outline-secondary insurance-filter-reset">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="insuranceSummaryTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Patient</th>
                            <th>Provider(s)</th>
                            <th class="text-center">Claims</th>
                            <th class="text-end">Total Billed</th>
                            <th class="text-end">Patient Copay</th>
                            <th class="text-end">Patient Paid</th>
                            <th class="text-end">Patient Due</th>
                            <th class="text-end">Claim Amount</th>
                            <th class="text-end">Remitted</th>
                            <th class="text-end">Insurer AR</th>
                            <th class="text-center pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($paginatedPatients as $pg)
                            <tr class="patient-row" style="cursor: pointer;"
                                data-patient-id="{{ $pg->patient_id }}"
                                data-detail-url="{{ route('insurance.patient.show', $pg->patient_id) }}"
                                title="Double-click to view patient claims detail">
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $pg->patient_name }}</div>
                                    <div class="small text-muted">{{ $pg->patient_number }}</div>
                                </td>
                                <td>
                                    @if(!empty($pg->provider_names))
                                        @foreach($pg->provider_names as $pname)
                                            <span class="badge bg-light text-dark border me-1">{{ $pname }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted small">N/A</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2">
                                        {{ $pg->total_claims }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold text-dark">${{ number_format($pg->total_billed, 2) }}</td>
                                <td class="text-end text-muted">${{ number_format($pg->total_copay, 2) }}</td>
                                <td class="text-end fw-semibold text-success">${{ number_format($pg->total_patient_paid, 2) }}</td>
                                <td class="text-end fw-bold {{ $pg->total_patient_remaining > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($pg->total_patient_remaining, 2) }}</td>
                                <td class="text-end fw-bold text-primary">${{ number_format($pg->total_claim_amount, 2) }}</td>
                                <td class="text-end fw-bold text-success">${{ number_format($pg->total_remitted, 2) }}</td>
                                <td class="text-end fw-bold {{ $pg->total_outstanding > 0 ? 'text-danger' : 'text-success' }}">
                                    ${{ number_format($pg->total_outstanding, 2) }}
                                </td>
                                <td class="text-center pe-3">
                                    @if($pg->status_summary === 'All Settled')
                                        <span class="badge bg-success">All Settled</span>
                                    @elseif($pg->status_summary === 'Disputed')
                                        <span class="badge bg-warning text-dark">Disputed</span>
                                    @elseif($pg->status_summary === 'Pending Adjudication' || $pg->status_summary === 'Pending Action')
                                        <span class="badge bg-info text-dark">{{ $pg->status_summary }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $pg->status_summary }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    No insurance claims recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($paginatedPatients->hasPages())
                <div class="p-3 border-top">
                    {{ $paginatedPatients->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.patient-row:hover {
    background-color: rgba(13, 110, 253, 0.05) !important;
}
.insurance-filter-form .insurance-filter-provider {
    width: 240px;
    flex: 0 0 240px;
}
.insurance-filter-form .insurance-filter-status {
    width: 185px;
    flex: 0 0 185px;
}
.insurance-filter-form .insurance-filter-reset {
    flex: 0 0 auto;
    white-space: nowrap;
}
.insurance-filter-form .form-select-sm,
.insurance-filter-form .select2-container--bootstrap-5 .select2-selection--single,
.insurance-filter-form .insurance-filter-reset {
    min-height: calc(1.5em + 0.5rem + 2px);
    height: calc(1.5em + 0.5rem + 2px);
    font-size: 0.875rem;
    line-height: 1.5;
}
.insurance-filter-form .select2-container--bootstrap-5 .select2-selection--single {
    padding: 0.25rem 2.25rem 0.25rem 0.5rem;
    display: flex;
    align-items: center;
}
.insurance-filter-form .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
    line-height: 1.5;
    padding-left: 0;
}
@media (max-width: 575.98px) {
    .insurance-filter-form {
        width: 100%;
    }
    .insurance-filter-form .insurance-filter-provider,
    .insurance-filter-form .insurance-filter-status,
    .insurance-filter-form .insurance-filter-reset {
        width: 100%;
        flex: 0 0 auto;
    }
}
</style>

@push('scripts')
<script>
$(document).ready(function() {
    const $providerSel = $('#insuranceProviderSelect');
    if ($providerSel.length && $.fn.select2) {
        if ($providerSel.hasClass('select2-hidden-accessible')) {
            $providerSel.select2('destroy');
        }
        $providerSel.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'All Insurance Providers',
            allowClear: true,
            selectionCssClass: 'select2--small',
            dropdownCssClass: 'select2--small'
        });
        $providerSel.on('change select2:clear', function() {
            document.getElementById('insuranceFilterForm').submit();
        });
    }
});
</script>
@endpush

<script>
document.addEventListener('DOMContentLoaded', function () {
    var rows = document.querySelectorAll('.patient-row');
    rows.forEach(function (row) {
        row.addEventListener('click', function () {
            rows.forEach(function (r) { r.classList.remove('table-active'); });
            row.classList.add('table-active');
        });
        row.addEventListener('dblclick', function () {
            var url = row.getAttribute('data-detail-url');
            if (url) {
                window.location.href = url;
            }
        });
    });
});
</script>
@endsection
