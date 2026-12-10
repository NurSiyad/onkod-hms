@extends('layouts.app')

@section('title', 'Financial Accounts')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-building-columns text-danger me-2"></i> Financial Accounts</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('accounts.transfer') }}" class="btn btn-outline-primary shadow-sm">
                <i class="fa-solid fa-money-bill-transfer me-1"></i> Transfer Funds
            </a>
            <a href="{{ route('accounts.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> New Account
            </a>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="mb-4">
        <div class="input-group shadow-sm" style="max-width:400px;">
            <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
            <input type="text" id="accountSearch" class="form-control border-start-0 ps-0" placeholder="Search by name or type..." autocomplete="off">
        </div>
    </div>

    <div class="row g-3 mb-4" id="accountsGrid">
        @forelse($accounts as $account)
        @php
            $isSystem = $account->isSystemProtected();
            $blockReason = $deletionBlocks[$account->id] ?? $account->deletionBlockReason();
        @endphp
        <div class="col-md-4 account-card-col" data-name="{{ strtolower($account->name) }}" data-type="{{ strtolower($account->type) }}">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">{{ $account->name }}</h5>
                            <span class="badge bg-{{ $account->type == 'asset' ? 'success' : ($account->type == 'income' ? 'primary' : 'warning text-dark') }}">
                                {{ ucfirst($account->type) }}
                            </span>
                            @if($isSystem)
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1" title="Core system-created account required by HMS">
                                    <i class="fa-solid fa-shield-halved me-1"></i>System Account
                                </span>
                            @endif
                        </div>
                        <div class="text-end">
                            <div class="fs-4 fw-bold text-{{ $account->balance >= 0 ? 'success' : 'danger' }}">
                                ${{ number_format(abs($account->balance), 2) }}
                            </div>
                            <small class="text-muted">Current Balance</small>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex gap-2">
                        <a href="{{ route('accounts.show', $account) }}" class="btn btn-sm btn-outline-primary flex-fill">
                            <i class="fa-solid fa-eye me-1"></i> View
                        </a>
                        <a href="{{ route('accounts.edit', $account) }}" class="btn btn-sm btn-outline-secondary flex-fill">
                            <i class="fa-solid fa-pen me-1"></i> Edit
                        </a>
                        @if($blockReason)
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill opacity-50" disabled title="{{ $blockReason }}" style="cursor: not-allowed;">
                            <i class="fa-solid {{ $isSystem ? 'fa-lock' : 'fa-trash' }} me-1"></i> {{ $isSystem ? 'Protected' : 'In Use' }}
                        </button>
                        @else
                        <form action="{{ route('accounts.destroy', $account) }}" method="POST" class="flex-fill delete-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                <i class="fa-solid fa-trash me-1"></i> Delete
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm text-center py-5">
                <div class="card-body text-muted">
                    <i class="fa-solid fa-building-columns fs-1 text-light mb-3 d-block"></i>
                    No financial accounts found. Create your first account to get started.
                </div>
            </div>
        </div>
        @endforelse
    </div>
    <div id="accountsNoResult" class="text-center py-5 text-muted d-none">
        <i class="fa-solid fa-magnifying-glass-minus fs-1 text-light mb-3 d-block"></i>
        No accounts match your search.
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('#accountSearch').on('input', function() {
        var q = $(this).val().toLowerCase().trim();
        var anyVisible = false;
        $('.account-card-col').each(function() {
            var name = $(this).data('name') || '';
            var type = $(this).data('type') || '';
            var match = !q || name.includes(q) || type.includes(q);
            $(this).toggle(match);
            if (match) anyVisible = true;
        });
        $('#accountsNoResult').toggleClass('d-none', anyVisible);
    });
});
</script>
@endpush
@endsection
