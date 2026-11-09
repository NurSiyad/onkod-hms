@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-calculator text-danger me-2"></i> Asset Depreciation Run</h2>
            <p class="text-muted mb-0">Compute and post straight-line depreciation runs for active fixed assets to the general ledger.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
    @endif

    <!-- Assets Depreciation List Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark">Depreciation Register</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Asset Number</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Acquisition date</th>
                            <th>Purchase Cost</th>
                            <th>Salvage Value</th>
                            <th>Monthly Deprec.</th>
                            <th>Accum. Deprec.</th>
                            <th>Book Value</th>
                            @if(auth()->user()->canShowAction('assets.edit'))
                            <th class="text-end pe-3">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $asset)
                        <tr>
                            <td class="ps-3 fw-bold">
                                <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">
                                    {{ $asset->asset_number }}
                                </a>
                            </td>
                            <td class="fw-bold">{{ $asset->name }}</td>
                            <td>{{ optional($asset->category)->name ?? 'N/A' }}</td>
                            <td>{{ $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : 'N/A' }}</td>
                            <td>${{ number_format($asset->purchase_cost, 2) }}</td>
                            <td>${{ number_format($asset->salvage_value, 2) }}</td>
                            <td class="fw-semibold text-danger">-${{ number_format($asset->deprec_info['monthly_depreciation'], 2) }}</td>
                            <td class="fw-semibold text-danger">-${{ number_format($asset->deprec_info['accumulated'], 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($asset->deprec_info['book_value'], 2) }}</td>
                            @if(auth()->user()->canShowAction('assets.edit'))
                            <td class="text-end pe-3">
                                @if($asset->deprec_info['book_value'] > 0)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#postDeprecModal{{ $asset->id }}">
                                        Post Monthly
                                    </button>
                                @else
                                    <span class="badge bg-secondary">Fully Depreciated</span>
                                @endif
                            </td>
                            @endif
                        </tr>

                        <!-- Post Deprec Modal -->
                        @if($asset->deprec_info['book_value'] > 0 && auth()->user()->canShowAction('assets.edit'))
                        <div class="modal fade" id="postDeprecModal{{ $asset->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form action="{{ route('assets.items.depreciate', $asset) }}" method="POST">
                                    @csrf
                                    <div class="modal-content text-start">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Post Depreciation: {{ $asset->asset_number }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="text-muted small">
                                                This action will generate and post a balanced double-entry accounting transaction to the general ledger for monthly depreciation.
                                            </p>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Posting Date <span class="text-danger">*</span></label>
                                                <input type="date" name="depreciation_date" class="form-control" value="{{ now()->toDateString() }}" required>
                                            </div>
                                            <div class="p-3 bg-light rounded small">
                                                Asset: <strong>{{ $asset->name }}</strong><br>
                                                Monthly Amount: <strong class="text-danger">${{ number_format($asset->deprec_info['monthly_depreciation'], 2) }}</strong>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger">Confirm Post</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @endif

                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No depreciable assets in system.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
