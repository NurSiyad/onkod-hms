@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-trash-can-arrow-up text-danger me-2"></i> Asset Disposals</h2>
            <p class="text-muted mb-0">Review past retired assets, sale proceeds, and audited gain/loss results.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif

    <!-- Disposals List Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Disposal Date</th>
                            <th>Asset</th>
                            <th>Category</th>
                            <th>Method</th>
                            <th>Purchase Cost</th>
                            <th>Net Book Value</th>
                            <th>Sale Proceeds</th>
                            <th>Gain / Loss</th>
                            <th>Journal Entry</th>
                            <th>Approved By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($disposals as $disp)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $disp->disposal_date->format('Y-m-d') }}</td>
                            <td class="fw-bold">
                                <a href="{{ route('assets.items.show', $disp->asset) }}" class="text-danger text-decoration-none">
                                    {{ $disp->asset->asset_number }}
                                </a>
                                <span class="d-block small text-muted">{{ $disp->asset->name }}</span>
                            </td>
                            <td>{{ optional($disp->asset->category)->name }}</td>
                            <td class="text-capitalize">{{ $disp->disposal_method }}</td>
                            <td>${{ number_format($disp->asset->purchase_cost, 2) }}</td>
                            <td>${{ number_format($disp->net_book_value, 2) }}</td>
                            <td>${{ number_format($disp->proceeds, 2) }}</td>
                            <td>
                                <span class="fw-bold text-{{ $disp->gain_loss >= 0 ? 'success' : 'danger' }}">
                                    ${{ number_format($disp->gain_loss, 2) }} ({{ $disp->gain_loss_label }})
                                </span>
                            </td>
                            <td>
                                @if($disp->journal_entry_id)
                                    <a href="{{ route('erp.journal-entries.index') }}?entry_id={{ $disp->journal_entry_id }}" class="text-danger fw-bold">#{{ $disp->journal_entry_id }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ optional($disp->approver)->name }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No disposal activities recorded.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($disposals->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $disposals->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
