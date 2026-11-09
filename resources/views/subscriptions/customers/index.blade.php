@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0">
            <i class="fa-solid fa-building-user text-primary me-2"></i>Subscription Customers
        </h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->hasPermission('subscriptions.customers.create'))
            <a href="{{ route('subscriptions.customers.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Customer
            </a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.plans.manage'))
            <a href="{{ route('subscriptions.plans.index') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-layer-group me-1"></i> Plans
            </a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.payments.view'))
            <a href="{{ route('subscriptions.payments.index') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-receipt me-1"></i> All Payments
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0"><i class="fa-solid fa-users fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total</p><h5 class="fw-bold mb-0">{{ $stats['total'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Active</p><h5 class="fw-bold mb-0">{{ $stats['active'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0"><i class="fa-solid fa-triangle-exclamation fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Expiring Soon</p><h5 class="fw-bold mb-0">{{ $stats['expiring_soon'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0"><i class="fa-solid fa-calendar-xmark fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Expired</p><h5 class="fw-bold mb-0">{{ $stats['expired'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0"><i class="fa-solid fa-ban fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Suspended</p><h5 class="fw-bold mb-0">{{ $stats['suspended'] }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('subscriptions.customers.index') }}" class="mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search name, email, contact…" value="{{ $request->get('search') }}">
            </div>
            <div class="col-md-2">
                <select name="sub_status" class="form-select">
                    <option value="all" @selected(!$request->get('sub_status') || $request->get('sub_status') === 'all')>All Statuses</option>
                    <option value="active"        @selected($request->get('sub_status') === 'active')>Active</option>
                    <option value="expiring_soon" @selected($request->get('sub_status') === 'expiring_soon')>Expiring Soon</option>
                    <option value="expired"       @selected($request->get('sub_status') === 'expired')>Expired</option>
                    <option value="suspended"     @selected($request->get('sub_status') === 'suspended')>Suspended</option>
                    <option value="none"          @selected($request->get('sub_status') === 'none')>No Subscription</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="plan_id" class="form-select">
                    <option value="">All Plans</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected($request->get('plan_id') == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="{{ route('subscriptions.customers.index') }}" class="btn btn-outline-secondary ms-1">Reset</a>
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="customersTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Organisation</th>
                            <th>Contact</th>
                            <th>Current Plan</th>
                            <th>Expiry</th>
                            <th>Sub Status</th>
                            <th>Outstanding Bal</th>
                            <th>Account Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                        @php
                            $sub = $customer->currentSubscription;
                            $statusDerived = $sub ? $sub->derived_status : 'none';
                            $badgeClass = match($statusDerived) {
                                'active'        => 'bg-success',
                                'expiring_soon' => 'bg-warning text-dark',
                                'expired'       => 'bg-danger',
                                'suspended'     => 'bg-secondary',
                                default         => 'bg-light text-muted border',
                            };
                            $statusLabel = match($statusDerived) {
                                'active'        => 'Active',
                                'expiring_soon' => 'Expiring Soon',
                                'expired'       => 'Expired',
                                'suspended'     => 'Suspended',
                                default         => 'No Subscription',
                            };
                            $custBal = $customer->outstanding_balance;
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $customer->name }}</div>
                                @if($customer->registration_number)
                                    <small class="text-muted">Reg: {{ $customer->registration_number }}</small>
                                @endif
                            </td>
                            <td>
                                @if($customer->contact_person)<div class="small fw-medium">{{ $customer->contact_person }}</div>@endif
                                @if($customer->email)<div class="small text-muted"><i class="fa-solid fa-envelope fa-xs me-1"></i>{{ $customer->email }}</div>@endif
                                @if($customer->phone)<div class="small text-muted"><i class="fa-solid fa-phone fa-xs me-1"></i>{{ $customer->phone }}</div>@endif
                            </td>
                            <td>
                                @if($sub && $sub->plan)
                                    <span class="badge bg-info text-dark">{{ $sub->plan->name }}</span>
                                    <div class="small text-muted">{{ $sub->billing_period_label }}</div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if($sub)
                                    <div>{{ $sub->expiry_date->format('d M Y') }}</div>
                                    @if($statusDerived === 'expiring_soon')
                                        <small class="text-warning fw-semibold">{{ $sub->expiry_date->diffForHumans() }}</small>
                                    @elseif($statusDerived === 'expired')
                                        <small class="text-danger">Expired {{ $sub->expiry_date->diffForHumans() }}</small>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                            <td>
                                <span class="fw-semibold {{ $custBal > 0 ? 'text-danger' : 'text-success' }}">
                                    ${{ number_format($custBal, 2) }}
                                </span>
                            </td>
                            <td>
                                @if($customer->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                @if(auth()->user()->hasPermission('subscriptions.customers.edit'))
                                    <a href="{{ route('subscriptions.customers.edit', $customer) }}" class="btn btn-sm btn-light border text-warning" title="Edit"><i class="fa-solid fa-edit"></i></a>
                                @endif
                                @if(auth()->user()->hasPermission('subscriptions.assign') && !$sub)
                                    <a href="{{ route('subscriptions.assign', $customer) }}" class="btn btn-sm btn-light border text-success" title="Assign Plan"><i class="fa-solid fa-link"></i></a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-building-user fa-2x mb-2 d-block text-light"></i>
                            No customers found. <a href="{{ route('subscriptions.customers.create') }}">Add one</a>.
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
    $('#customersTable').DataTable({ responsive: true, pageLength: 25, order: [[0, 'asc']], searching: false });
});
</script>
@endpush
