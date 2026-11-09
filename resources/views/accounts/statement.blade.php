@extends('layouts.app')

@section('title', 'Account Statement - ' . $account->name)

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none text-dark">
        <div>
            <a href="{{ route('accounts.show', $account) }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Account
            </a>
            <h2 class="fw-bold mb-0">Account Statement: {{ $account->name }}</h2>
        </div>
        <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print me-1"></i> Print Statement</button>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 d-print-none">
        <div class="card-body">
            <form action="{{ route('accounts.statement', $account) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="from" class="form-label fw-semibold text-muted small">From Date</label>
                    <input type="date" name="from" id="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-5">
                    <label for="to" class="form-label fw-semibold text-muted small">To Date</label>
                    <input type="date" name="to" id="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-spin me-1"></i> Load Statement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Print Header -->
    <div class="d-none d-print-block mb-4">
        @include('partials.print_header', [
            'title'      => 'ACCOUNT STATEMENT',
            'subtitle'   => $account->name . ' (' . ucfirst($account->type) . ' Account) | Period: ' . \Carbon\Carbon::parse($from)->format('d M Y') . ' to ' . \Carbon\Carbon::parse($to)->format('d M Y'),
            'reportDate' => now()->format('F d, Y  H:i')
        ])
    </div>

    <!-- Statement Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date / Time</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th class="pe-4">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $tx->created_at->format('d M Y h:i A') }}</td>
                            <td class="fw-semibold text-dark">
                                @php
                                    $mainDesc  = $tx->formatted_description;
                                    $rawPerson = $tx->related_person;

                                    if ($rawPerson && str_starts_with($rawPerson, 'User:')) {
                                        $rawPerson = null;
                                    }

                                    if ($rawPerson) {
                                        $personNameOnly = str_contains($rawPerson, ':') ? trim(substr($rawPerson, strpos($rawPerson, ':') + 1)) : $rawPerson;
                                        if (!empty($personNameOnly)) {
                                            $mainDesc = preg_replace('/(\s+to)?[\s\x{2013}\x{2014}\x{2012}\-–—]+\s*' . preg_quote($personNameOnly, '/') . '\s*$/iu', '', $mainDesc);
                                            $mainDesc = preg_replace('/\s+to\s+' . preg_quote($personNameOnly, '/') . '\s*$/iu', '', $mainDesc);
                                            $mainDesc = preg_replace('/\s+to$/i', '', $mainDesc);
                                            $mainDesc = trim($mainDesc);
                                        }
                                    }
                                @endphp
                                {{ $mainDesc }}
                                @if($rawPerson)
                                    <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>{{ $rawPerson }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $tx->category ?? '-' }}</span></td>
                            <td>
                                @if($tx->type === 'income')
                                    <span class="badge bg-success bg-opacity-10 text-success fw-bold">Credit</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger fw-bold">Debit</span>
                                @endif
                            </td>
                            <td class="fw-bold text-{{ $tx->type === 'income' ? 'success' : 'danger' }}">
                                {{ $tx->type === 'income' ? '+' : '-' }}${{ number_format($tx->amount, 2) }}
                            </td>
                            <td class="pe-4 fw-bold text-dark">
                                ${{ number_format($tx->running_balance, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No transactions found for the selected date range.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Print Footer (Print Only) -->
    <div class="d-none d-print-block">
        @include('partials.print_footer')
    </div>

</div>

<style>
@media print {
    body {
        background: white !important;
        color: black !important;
    }
    .card {
        box-shadow: none !important;
        border: none !important;
    }
    .d-print-none {
        display: none !important;
    }
}
</style>
@endsection
