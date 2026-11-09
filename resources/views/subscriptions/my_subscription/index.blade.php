@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-id-card text-primary me-2"></i>My Subscription</h2>
            <small class="text-muted">Subscription details and payment history for <strong>{{ $customer->name }}</strong></small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if(isset($linkedCustomers) && $linkedCustomers->count() > 1)
                <div class="dropdown">
                    <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-building me-1"></i>Switch Organisation
                    </button>
                    <ul class="dropdown-menu shadow-sm dropdown-menu-end">
                        @foreach($linkedCustomers as $lc)
                            <li>
                                <a class="dropdown-item {{ $lc->id === $customer->id ? 'active fw-bold' : '' }}" href="{{ route('subscriptions.my', ['customer_id' => $lc->id]) }}">
                                    {{ $lc->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-print me-1"></i>Print Statement</button>
        </div>
    </div>

    @if(!$currentSubscription)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            No active subscription record found for your organization. Please contact the hospital administrator to assign or renew your subscription plan.
        </div>
    @else
        @php
            $statusDerived = $currentSubscription->derived_status;
            $badgeClass = match($statusDerived) {
                'active'        => 'bg-success',
                'expiring_soon' => 'bg-warning text-dark',
                'expired'       => 'bg-danger',
                'suspended'     => 'bg-secondary',
                default         => 'bg-light text-muted',
            };
        @endphp

        @if($isOverLimit)
            <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center">
                <div class="me-3 fs-3 text-warning">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h5 class="alert-heading fw-bold mb-1">Subscription User Limit Exceeded</h5>
                    <div class="text-dark">
                        Your organization currently has <strong>{{ $activeUserCount }} active users</strong>, which exceeds your subscription plan limit of <strong>{{ $planUserLimit }} users</strong> (by {{ $activeUserCount - $planUserLimit }} user{{ ($activeUserCount - $planUserLimit) > 1 ? 's' : '' }}). Please contact your administrator to upgrade your subscription plan.
                    </div>
                    <div class="small text-muted mt-1">
                        <i class="fa-solid fa-circle-info me-1"></i>System access and core clinical workflows remain operational. No accounts have been locked or deactivated.
                    </div>
                </div>
            </div>
        @endif

        {{-- Subscription Overview Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Current Plan</div>
                        <h4 class="fw-bold mb-0 text-primary">{{ $currentSubscription->plan->name ?? 'Custom Plan' }}</h4>
                        <div class="small text-muted mt-1">{{ $currentSubscription->billing_period_label }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Status</div>
                        <div><span class="badge {{ $badgeClass }} fs-6">{{ $currentSubscription->status_label }}</span></div>
                        <div class="small text-muted mt-1">Expires: {{ $currentSubscription->expiry_date->format('d M Y') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Agreed Price</div>
                        <h4 class="fw-bold mb-0 text-dark">${{ number_format($currentSubscription->agreed_price, 2) }}</h4>
                        <div class="small text-muted mt-1">Per {{ $currentSubscription->billing_period_label }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Total Outstanding Balance</div>
                        <h4 class="fw-bold mb-0 {{ $outstandingBalance > 0 ? 'text-danger' : 'text-success' }}">
                            ${{ number_format($outstandingBalance, 2) }}
                        </h4>
                        <div class="small text-muted mt-1">Total Paid: ${{ number_format($totalPaid, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Plan User Capacity --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1"><i class="fa-solid fa-users-gear text-primary me-1"></i>Plan User Limit</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $planUserLimit }} <small class="text-muted fs-6 fw-normal">Users</small></h4>
                        <div class="small text-muted mt-1">Allowed operational accounts</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1"><i class="fa-solid fa-user-check text-info me-1"></i>Active System Users</div>
                        <h4 class="fw-bold mb-0 text-dark">{{ $activeUserCount }} <small class="text-muted fs-6 fw-normal">Active</small></h4>
                        <div class="small text-muted mt-1">Hospital staff & management accounts</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1"><i class="fa-solid fa-user-plus text-success me-1"></i>Available User Slots</div>
                        @if($remainingSlots > 0)
                            <h4 class="fw-bold mb-0 text-success">{{ $remainingSlots }} <small class="text-muted fs-6 fw-normal">Available</small></h4>
                            <div class="small text-success mt-1"><i class="fa-solid fa-circle-check me-1"></i>Within plan limit</div>
                        @elseif($remainingSlots === 0)
                            <h4 class="fw-bold mb-0 text-warning">0 Available</h4>
                            <div class="small text-warning mt-1"><i class="fa-solid fa-circle-exclamation me-1"></i>Plan at maximum capacity</div>
                        @else
                            <h4 class="fw-bold mb-0 text-danger">{{ $remainingSlots }} Slots</h4>
                            <div class="small text-danger mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Exceeded by {{ abs($remainingSlots) }} user{{ abs($remainingSlots) > 1 ? 's' : '' }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Plan Details & Included Features --}}
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-transparent fw-semibold border-bottom">
                        <i class="fa-solid fa-circle-info me-2 text-primary"></i>Subscription Agreement Details
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 text-muted small">Organization Name</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $customer->name }}</dd>

                            <dt class="col-sm-5 text-muted small">Plan Description</dt>
                            <dd class="col-sm-7">{{ $currentSubscription->plan->description ?? 'Standard subscription agreement.' }}</dd>

                            <dt class="col-sm-5 text-muted small">Plan User Limit</dt>
                            <dd class="col-sm-7">{{ $planUserLimit }} users</dd>

                            <dt class="col-sm-5 text-muted small">Active Accounts</dt>
                            <dd class="col-sm-7">{{ $activeUserCount }} users</dd>

                            <dt class="col-sm-5 text-muted small">Remaining Slots</dt>
                            <dd class="col-sm-7">
                                @if($remainingSlots >= 0)
                                    <span class="text-success fw-medium">{{ $remainingSlots }} slots</span>
                                @else
                                    <span class="text-danger fw-semibold">{{ $remainingSlots }} (Over Limit by {{ abs($remainingSlots) }})</span>
                                @endif
                            </dd>

                            <dt class="col-sm-5 text-muted small">Start Date</dt>
                            <dd class="col-sm-7">{{ $currentSubscription->start_date->format('d M Y') }}</dd>

                            <dt class="col-sm-5 text-muted small">Expiry Date</dt>
                            <dd class="col-sm-7">
                                {{ $currentSubscription->expiry_date->format('d M Y') }}
                                @if($statusDerived === 'expiring_soon')
                                    <span class="badge bg-warning text-dark ms-1">Renewal required soon</span>
                                @elseif($statusDerived === 'expired')
                                    <span class="badge bg-danger ms-1">Expired</span>
                                @endif
                            </dd>

                            <dt class="col-sm-5 text-muted small">Billing Term</dt>
                            <dd class="col-sm-7">{{ $currentSubscription->billing_period_label }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-transparent fw-semibold border-bottom">
                        <i class="fa-solid fa-list-check me-2 text-success"></i>Included Features & Modules
                    </div>
                    <div class="card-body">
                        @if($currentSubscription->plan && $currentSubscription->plan->features)
                            <div class="text-secondary small" style="white-space: pre-line; line-height: 1.7;">
                                {{ $currentSubscription->plan->features }}
                            </div>
                        @else
                            <div class="text-muted small">Comprehensive HMS clinical, administrative, and reporting suite.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Payment History (Read-only) --}}
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-transparent fw-semibold border-bottom">
                <i class="fa-solid fa-receipt me-2 text-primary"></i>Official Payment History (Recorded Payments)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Payment Date</th>
                                <th>Amount Paid</th>
                                <th>Payment Method</th>
                                <th>Receipt / Ref #</th>
                                <th>Period Covered</th>
                                <th>Recorded By</th>
                                <th class="text-end pe-4">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allPayments as $p)
                            <tr>
                                <td class="ps-4 fw-medium">{{ $p->payment_date->format('d M Y') }}</td>
                                <td class="text-success fw-bold">${{ number_format($p->amount, 2) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $p->method_label }}</span></td>
                                <td><code>{{ $p->reference_number ?? '—' }}</code></td>
                                <td>
                                    @if($p->subscription && $p->subscription->plan)
                                        {{ $p->subscription->start_date->format('d M Y') }} – {{ $p->subscription->expiry_date->format('d M Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $p->recorder->name ?? 'System Administrator' }}</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('subscriptions.payments.show', [$customer, $p]) }}" class="btn btn-sm btn-light border" title="Print Receipt">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-receipt fa-2x mb-2 d-block text-light"></i>
                                    No payments have been recorded yet.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="ps-4">Total Paid to Date</td>
                                <td class="text-success">${{ number_format($totalPaid, 2) }}</td>
                                <td colspan="5"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
