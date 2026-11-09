@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-sliders me-2" style="color:#7c3aed"></i>Custom Report Builder
            </h2>
            <p class="text-muted small mb-0">Configure any financial report with custom filters and generate it on demand.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Builder Form -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-wand-magic-sparkles text-purple me-2" style="color:#7c3aed"></i>Report Configuration</h5>
                    <p class="text-muted small mt-1">Fill in the parameters below, then click Generate.</p>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('finance.custom_report.generate') }}" id="reportBuilderForm">
                        @csrf

                        <!-- Report Type -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">Report Type <span class="text-danger">*</span></label>
                            <select name="report_type" id="report_type" class="form-select bg-light" required onchange="toggleDateFields()">
                                <option value="">-- Select Report Type --</option>
                                @foreach($reportTypes as $key => $label)
                                <option value="{{ $key }}" {{ old('report_type') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Date Fields (most reports) -->
                        <div id="dateRangeFields">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-muted">From Date</label>
                                <input type="date" name="from" class="form-control bg-light" value="{{ old('from', $fyDefaults['from']) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-muted">To Date</label>
                                <input type="date" name="to" class="form-control bg-light" value="{{ old('to', $fyDefaults['to']) }}">
                            </div>
                        </div>

                        <!-- As-Of Date (Balance Sheet only) -->
                        <div id="asOfField" style="display:none">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-muted">As Of Date</label>
                                <input type="date" name="as_of" class="form-control bg-light" value="{{ old('as_of', now()->format('Y-m-d')) }}">
                            </div>
                        </div>

                        <!-- Optional: Account Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">Filter by Account <span class="text-muted fw-normal">(Optional)</span></label>
                            <select name="account_id" class="form-select bg-light">
                                <option value="">All Accounts</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->code }} — {{ $acc->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Optional: Cost Center Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">Filter by Cost Center <span class="text-muted fw-normal">(Optional)</span></label>
                            <select name="cost_center_id" class="form-select bg-light">
                                <option value="">All Cost Centers</option>
                                @foreach($costCenters as $cc)
                                <option value="{{ $cc->id }}" {{ old('cost_center_id') == $cc->id ? 'selected' : '' }}>
                                    {{ $cc->code }} — {{ $cc->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <hr>

                        <button type="submit" class="btn btn-danger w-100 fw-semibold">
                            <i class="fa-solid fa-play me-2"></i>Generate Report
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Guide / Info Panel -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-circle-info text-primary me-2"></i>Available Report Types</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        @php
                        $reportInfo = [
                            'trial_balance'     => ['icon' => 'fa-scale-unbalanced', 'color' => 'primary', 'desc' => 'Summarized balances for all chart of accounts to verify double-entry integrity.'],
                            'profit_loss'       => ['icon' => 'fa-calculator', 'color' => 'success', 'desc' => 'Income statement showing revenue earned minus expenses incurred for the period.'],
                            'balance_sheet'     => ['icon' => 'fa-building', 'color' => 'info', 'desc' => 'Snapshot of assets, liabilities, and equity at a specific point in time.'],
                            'cash_flow'         => ['icon' => 'fa-money-bill-transfer', 'color' => 'warning', 'desc' => 'Cash inflows and outflows from operating, investing, and financing activities.'],
                            'general_ledger'    => ['icon' => 'fa-book-bookmark', 'color' => 'danger', 'desc' => 'Detailed transaction history for each chart of account over a selected period.'],
                            'journal_report'    => ['icon' => 'fa-receipt', 'color' => 'secondary', 'desc' => 'Complete listing of all journal entry lines with voucher references.'],
                            'account_ledger'    => ['icon' => 'fa-magnifying-glass-chart', 'color' => 'primary', 'desc' => 'Drill-down into a single account\'s debit and credit movements.'],
                            'cost_center_pl'    => ['icon' => 'fa-landmark', 'color' => 'success', 'desc' => 'Profit and loss analysis segmented by cost center or department.'],
                            'financial_summary' => ['icon' => 'fa-chart-pie', 'color' => 'danger', 'desc' => 'High-level financial scorecard with KPIs for executive reporting.'],
                        ];
                        @endphp
                        @foreach($reportTypes as $key => $label)
                        @php $info = $reportInfo[$key] ?? ['icon' => 'fa-file-chart-pie', 'color' => 'secondary', 'desc' => '']; @endphp
                        <div class="col-md-6">
                            <div class="d-flex gap-3 p-3 rounded-3 border bg-light align-items-start h-100" style="cursor:pointer" onclick="document.querySelector('#report_type').value='{{ $key }}'; toggleDateFields();">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 bg-{{ $info['color'] }} bg-opacity-10 text-{{ $info['color'] }}" style="width:40px;height:40px">
                                    <i class="fa-solid {{ $info['icon'] }}"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark mb-1">{{ $label }}</div>
                                    <div class="text-muted small">{{ $info['desc'] }}</div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDateFields() {
    var type = document.getElementById('report_type').value;
    var dateRange = document.getElementById('dateRangeFields');
    var asOf = document.getElementById('asOfField');

    if (type === 'balance_sheet') {
        dateRange.style.display = 'none';
        asOf.style.display = 'block';
    } else {
        dateRange.style.display = 'block';
        asOf.style.display = 'none';
    }
}

// Initialize on load
toggleDateFields();
</script>
@endsection
