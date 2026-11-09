@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>Subscription History — {{ $customer->name }}</h2>
            <small class="text-muted">Full record of all subscription periods, renewals, agreed prices, and payments.</small>
        </div>
        <div class="ms-auto d-flex gap-2">
            @if(auth()->user()->hasPermission('subscriptions.renew'))
                <a href="{{ route('subscriptions.renew', $customer) }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-rotate me-1"></i>Renew Subscription</a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Period</th>
                            <th>Plan</th>
                            <th>Agreed Price</th>
                            <th>Billing Period</th>
                            <th>Total Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Current?</th>
                            <th>Assigned / Renewed By</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $sub)
                        <tr class="{{ $sub->is_current ? 'table-success bg-opacity-10' : '' }}">
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $sub->start_date->format('d M Y') }} – {{ $sub->expiry_date->format('d M Y') }}</div>
                                <small class="text-muted">Duration: {{ $sub->start_date->diffInDays($sub->expiry_date) }} days</small>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark">{{ $sub->plan->name ?? 'Deleted Plan' }}</span>
                            </td>
                            <td class="fw-semibold">${{ number_format($sub->agreed_price, 2) }}</td>
                            <td>{{ $sub->billing_period_label }}</td>
                            <td class="text-success fw-semibold">${{ number_format($sub->total_paid, 2) }}</td>
                            <td class="{{ $sub->outstanding_balance > 0 ? 'text-danger' : 'text-success' }} fw-semibold">
                                ${{ number_format($sub->outstanding_balance, 2) }}
                            </td>
                            <td>
                                <span class="badge {{ $sub->status_badge_class }}">{{ $sub->status_label }}</span>
                            </td>
                            <td>
                                @if($sub->is_current)
                                    <span class="badge bg-primary"><i class="fa-solid fa-check me-1"></i>Current</span>
                                @else
                                    <span class="badge bg-light text-muted border">Archived</span>
                                @endif
                            </td>
                            <td>
                                @if($sub->renewed_by)
                                    <div><i class="fa-solid fa-rotate fa-xs text-muted me-1"></i>{{ $sub->renewer->name ?? 'Admin' }}</div>
                                    <small class="text-muted">{{ $sub->renewed_at ? $sub->renewed_at->format('d M Y H:i') : '' }}</small>
                                @elseif($sub->creator)
                                    <div><i class="fa-solid fa-user-plus fa-xs text-muted me-1"></i>{{ $sub->creator->name }}</div>
                                    <small class="text-muted">{{ $sub->created_at->format('d M Y') }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm">
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.edit') || auth()->user()->hasPermission('subscriptions.assign'))
                                        <a href="{{ route('subscriptions.edit', [$customer, $sub]) }}" class="btn btn-sm btn-light border text-warning" title="Edit Subscription Period">
                                            <i class="fa-solid fa-edit"></i>
                                        </a>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.delete'))
                                        @if($sub->total_paid > 0)
                                            <button type="button" class="btn btn-sm btn-light border text-muted" title="Cannot delete period with associated payments (${{ number_format($sub->total_paid, 2) }} paid)" disabled>
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('subscriptions.destroy', [$customer, $sub]) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete subscription period {{ $sub->start_date->format('d M Y') }} – {{ $sub->expiry_date->format('d M Y') }}? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Subscription Period">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-clock-rotate-left fa-2x mb-2 d-block text-light"></i>
                                No subscription history found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
