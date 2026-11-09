@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.plans.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-layer-group text-info me-2"></i>Subscription Plans</h2>
        <a href="{{ route('subscriptions.plans.create') }}" class="btn btn-danger-custom ms-auto shadow-sm"><i class="fa-solid fa-plus me-1"></i>New Plan</a>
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
                <table id="plansTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Plan Name</th>
                            <th>Billing Period</th>
                            <th>Default Price</th>
                            <th>User Limit</th>
                            <th>Subscriptions</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                        <tr class="{{ !$plan->is_active ? 'table-secondary opacity-75' : '' }}">
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $plan->name }}</div>
                                @if($plan->description)
                                    <small class="text-muted">{{ Str::limit($plan->description, 70) }}</small>
                                @endif
                            </td>
                            <td>{{ $plan->billing_period_label }}</td>
                            <td class="fw-semibold">{{ number_format($plan->default_price, 2) }}</td>
                            <td><span class="badge bg-light text-dark border"><i class="fa-solid fa-users me-1 text-primary"></i>{{ $plan->user_limit }} users</span></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $plan->subscriptions_count }}</span></td>
                            <td>
                                @if($plan->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('subscriptions.plans.edit', $plan) }}" class="btn btn-sm btn-light border text-warning" title="Edit"><i class="fa-solid fa-edit"></i></a>
                                <form action="{{ route('subscriptions.plans.toggle', $plan) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border {{ $plan->is_active ? 'text-secondary' : 'text-success' }}" title="{{ $plan->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="fa-solid {{ $plan->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>
                                @if($plan->subscriptions_count === 0)
                                <form action="{{ route('subscriptions.plans.destroy', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete plan {{ addslashes($plan->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-layer-group fa-2x mb-2 d-block text-light"></i>
                            No plans yet. <a href="{{ route('subscriptions.plans.create') }}">Create the first plan</a>.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
$(document).ready(function() {
    $('#plansTable').DataTable({ responsive: true, pageLength: 25, order: [[0,'asc']] });
});
</script>
@endpush
