@extends('layouts.app')

@section('title', 'Budget – ' . $budget->name)

@section('styles')
<style>
    .info-card-icon {
        width: 40px; height: 40px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
    }
    .progress { height: 8px; }
    .progress-bar.over { background-color: #ef4444 !important; }

    /* Print Styles */
    @media print {
        .no-print { display: none !important; }
        .print-header { display: block !important; }
        .print-footer { display: block !important; }
        body { font-size: 12px; }
        .card { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
    .print-header { display: none; }
    .print-footer { display: none; }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Print Header --}}
    <div class="print-header text-center mb-4">
        <h4 class="fw-bold">Hospital Management System</h4>
        <h5>Budget Report – {{ $budget->name }}</h5>
        <p class="text-muted small mb-0">Generated: {{ now()->format('d M Y, H:i') }}</p>
        <hr>
    </div>

    {{-- Page Header --}}
    <div class="d-flex align-items-start justify-content-between mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-chart-pie me-2" style="color:#3b82f6;"></i>{{ $budget->name }}
            </h4>
            <small class="text-muted">Budget Detail &amp; Utilisation Report</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('finance.budgets.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i>Back
            </a>

            @if($budget->status === 'draft')
                <a href="{{ route('finance.budgets.edit', $budget) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-edit me-1"></i>Edit
                </a>

                <form action="{{ route('finance.budgets.activate', $budget) }}" method="POST"
                      onsubmit="return confirm('Activate this budget?');" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-play me-1"></i>Activate
                    </button>
                </form>

                <form action="{{ route('finance.budgets.destroy', $budget) }}" method="POST"
                      onsubmit="return confirm('Delete this budget permanently?');" class="d-inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-trash me-1"></i>Delete
                    </button>
                </form>
            @endif

            <button onclick="window.print();" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-print me-1"></i>Print
            </button>
        </div>
    </div>

    {{-- Status Badge (visible on screen) --}}
    <div class="mb-3 no-print">
        @if($budget->status === 'active')
            <span class="badge rounded-pill fs-6 px-3 py-2" style="background:#10b981;">
                <i class="fas fa-check-circle me-1"></i>Active
            </span>
        @elseif($budget->status === 'draft')
            <span class="badge rounded-pill fs-6 px-3 py-2" style="background:#f59e0b;">
                <i class="fas fa-pencil me-1"></i>Draft
            </span>
        @else
            <span class="badge rounded-pill fs-6 px-3 py-2" style="background:#6b7280;">
                <i class="fas fa-archive me-1"></i>Closed
            </span>
        @endif
    </div>

    {{-- Info Cards --}}
    <div class="row g-3 mb-4">
        {{-- Budget Type --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(59,130,246,.12);">
                        <i class="fas fa-tag" style="color:#3b82f6;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Budget Type</div>
                        <div class="fw-semibold">{{ ucfirst($budget->budget_type) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Period --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(6,182,212,.12);">
                        <i class="fas fa-calendar-alt" style="color:#06b6d4;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Period</div>
                        <div class="fw-semibold small">
                            {{ \Carbon\Carbon::parse($budget->start_date)->format('d M Y') }}
                            – {{ \Carbon\Carbon::parse($budget->end_date)->format('d M Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fiscal Year --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(124,58,237,.12);">
                        <i class="fas fa-calendar-year" style="color:#7c3aed;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Fiscal Year</div>
                        <div class="fw-semibold">{{ $budget->fiscalYear->name ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cost Center --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(16,185,129,.12);">
                        <i class="fas fa-sitemap" style="color:#10b981;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Cost Center</div>
                        <div class="fw-semibold">{{ $budget->costCenter->name ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Budgeted --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(59,130,246,.12);">
                        <i class="fas fa-money-bill-wave" style="color:#3b82f6;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Budgeted</div>
                        <div class="fw-bold text-primary">{{ number_format($totalBudgeted, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Actual --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(6,182,212,.12);">
                        <i class="fas fa-receipt" style="color:#06b6d4;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Actual</div>
                        <div class="fw-bold" style="color:#06b6d4;">{{ number_format($totalActual, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Variance --}}
        @php $variance = $totalBudgeted - $totalActual; @endphp
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:{{ $variance >= 0 ? 'rgba(16,185,129,.12)' : 'rgba(239,68,68,.12)' }};">
                        <i class="fas fa-{{ $variance >= 0 ? 'arrow-down' : 'arrow-up' }}"
                           style="color:{{ $variance >= 0 ? '#10b981' : '#ef4444' }};"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Variance</div>
                        <div class="fw-bold" style="color:{{ $variance >= 0 ? '#10b981' : '#ef4444' }};">
                            {{ number_format(abs($variance), 2) }}
                            {{ $variance >= 0 ? 'Under' : 'Over' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Created By --}}
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="info-card-icon" style="background:rgba(245,158,11,.12);">
                        <i class="fas fa-user" style="color:#f59e0b;"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Created By</div>
                        <div class="fw-semibold">{{ $budget->createdBy->name ?? '—' }}</div>
                        <div class="text-muted" style="font-size:0.7rem;">
                            {{ \Carbon\Carbon::parse($budget->created_at)->format('d M Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Budget Lines Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-semibold text-dark">
                <i class="fas fa-list-ul me-2" style="color:#7c3aed;"></i>Budget Lines &amp; Utilisation
            </h6>
            @if($budget->notes)
                <small class="text-muted fst-italic">{{ $budget->notes }}</small>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Acct Code</th>
                            <th>Account Name</th>
                            <th>Description</th>
                            <th class="text-end">Budgeted</th>
                            <th class="text-end">Actual</th>
                            <th class="text-end">Variance</th>
                            <th style="min-width:140px;">% Used</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($linesWithData as $row)
                            @php
                                $line     = $row['line'];
                                $actual   = $row['actual'];
                                $var      = $row['variance'];
                                $pct      = $row['pct'];
                                $barPct   = min(100, $pct);
                                $isOver   = $pct > 100;
                                $varColor = $var >= 0 ? '#10b981' : '#ef4444';
                            @endphp
                            <tr>
                                <td class="ps-4 font-monospace text-muted small">{{ $line->account->code ?? '—' }}</td>
                                <td class="fw-semibold">{{ $line->account->name ?? '—' }}</td>
                                <td class="text-muted">{{ $line->description ?: '—' }}</td>
                                <td class="text-end">{{ number_format($line->budgeted_amount, 2) }}</td>
                                <td class="text-end">{{ number_format($actual, 2) }}</td>
                                <td class="text-end fw-semibold" style="color:{{ $varColor }};">
                                    {{ $var >= 0 ? '' : '-' }}{{ number_format(abs($var), 2) }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:8px;">
                                            <div class="progress-bar {{ $isOver ? 'over' : '' }}"
                                                 role="progressbar"
                                                 style="width:{{ $barPct }}%;{{ !$isOver ? 'background:#3b82f6;' : '' }}"
                                                 aria-valuenow="{{ $barPct }}"
                                                 aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small class="text-nowrap {{ $isOver ? 'text-danger fw-bold' : 'text-muted' }}">
                                            {{ number_format($pct, 1) }}%
                                        </small>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox me-2"></i>No budget lines found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="3" class="ps-4 text-end">Totals</td>
                            <td class="text-end">{{ number_format($totalBudgeted, 2) }}</td>
                            <td class="text-end">{{ number_format($totalActual, 2) }}</td>
                            <td class="text-end" style="color:{{ ($totalBudgeted - $totalActual) >= 0 ? '#10b981' : '#ef4444' }};">
                                {{ number_format(abs($totalBudgeted - $totalActual), 2) }}
                            </td>
                            <td>
                                @php $overallPct = $totalBudgeted > 0 ? ($totalActual / $totalBudgeted) * 100 : 0; @endphp
                                <small class="{{ $overallPct > 100 ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ number_format($overallPct, 1) }}%
                                </small>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Print Footer --}}
    <div class="print-footer mt-5">
        <hr>
        <div class="row text-center mt-4">
            <div class="col-4">
                <div style="border-top:1px solid #333; padding-top:4px; margin-top:40px;">Prepared By</div>
            </div>
            <div class="col-4">
                <div style="border-top:1px solid #333; padding-top:4px; margin-top:40px;">Reviewed By</div>
            </div>
            <div class="col-4">
                <div style="border-top:1px solid #333; padding-top:4px; margin-top:40px;">Approved By</div>
            </div>
        </div>
        <p class="text-center text-muted small mt-3">
            Hospital Management System &bull; Finance Module &bull; Confidential
        </p>
    </div>

</div>
@endsection
