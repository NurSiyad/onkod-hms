@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">
                <i class="fa-solid fa-folder-open text-purple me-2" style="color:#7c3aed"></i>Financial Statements & Reports
            </h2>
            <p class="text-muted small mb-0">Generate, view, and analyze hospital financial statement logs</p>
        </div>
    </div>

    <div class="row g-4">
        {{-- Standard Statements Card --}}
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-4 pb-0 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:rgba(124,58,237,0.1);color:#7c3aed">
                            <i class="fa-solid fa-balance-scale fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Core Statements</h5>
                    </div>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small">Standard compliance statements generated in real-time from double-entry general ledger books.</p>
                    <div class="list-group list-group-flush">
                        <a href="{{ route('finance.reports.profit_loss') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-calculator text-muted me-2"></i> Profit & Loss (Income Statement)</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.reports.balance_sheet') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-building text-muted me-2"></i> Balance Sheet (Financial Position)</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.reports.cash_flow') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-money-bill-transfer text-muted me-2"></i> Cash Flow Statement</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Verification & Audit Reports --}}
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-4 pb-0 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:rgba(59,130,246,0.1);color:#3b82f6">
                            <i class="fa-solid fa-shield-halved fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Verification & Audit</h5>
                    </div>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small">Reconciliation tools to check balance status, trace audit logs, and detail ledger accounts.</p>
                    <div class="list-group list-group-flush">
                        <a href="{{ route('finance.reports.trial_balance') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-scale-unbalanced text-muted me-2"></i> Trial Balance</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.reports.general_ledger') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-book-bookmark text-muted me-2"></i> General Ledger</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.reports.journal') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-receipt text-muted me-2"></i> Journal Entries Log</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Analytical Reports --}}
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-4 pb-0 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:rgba(16,185,129,0.1);color:#10b981">
                            <i class="fa-solid fa-chart-simple fs-5"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Management Analytics</h5>
                    </div>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small">Operational reporting and segment insights for executive management and administrators.</p>
                    <div class="list-group list-group-flush">
                        <a href="{{ route('finance.reports.summary') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-chart-pie text-muted me-2"></i> Executive Financial Summary</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.reports.account_ledger') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-magnifying-glass-chart text-muted me-2"></i> Account Ledger Inspector</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                        <a href="{{ route('finance.custom_report.builder') }}" class="list-group-item list-group-item-action border-0 px-0 d-flex justify-content-between align-items-center">
                            <span><i class="fa-solid fa-sliders text-muted me-2"></i> Custom Report Builder</span>
                            <i class="fa-solid fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
