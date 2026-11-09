@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('subscriptions.customers.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
            <div>
                <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-building-user text-primary me-2"></i>{{ $customer->name }}</h2>
                @if($customer->registration_number)
                    <small class="text-muted">Reg: {{ $customer->registration_number }}</small>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->hasPermission('subscriptions.customers.edit'))
                <a href="{{ route('subscriptions.customers.edit', $customer) }}" class="btn btn-sm btn-warning"><i class="fa-solid fa-edit me-1"></i>Edit</a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.assign') && !$customer->currentSubscription)
                <a href="{{ route('subscriptions.assign', $customer) }}" class="btn btn-sm btn-success"><i class="fa-solid fa-link me-1"></i>Assign Plan</a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.renew') && $customer->currentSubscription)
                <a href="{{ route('subscriptions.renew', $customer) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-rotate me-1"></i>Renew</a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.payments.create') && $customer->currentSubscription)
                <a href="{{ route('subscriptions.payments.create', $customer) }}" class="btn btn-sm btn-danger-custom"><i class="fa-solid fa-plus me-1"></i>Record Payment</a>
            @endif
            @if(auth()->user()->hasPermission('subscriptions.suspend') && $customer->currentSubscription)
                <form action="{{ route('subscriptions.suspend', $customer) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('{{ $customer->currentSubscription->stored_status === 'suspended' ? 'Reactivate this subscription?' : 'Suspend this subscription?' }}')">
                    @csrf
                    @if($customer->currentSubscription->stored_status === 'suspended')
                        <button class="btn btn-sm btn-outline-success"><i class="fa-solid fa-play me-1"></i>Reactivate</button>
                    @else
                        <button class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-ban me-1"></i>Suspend</button>
                    @endif
                </form>
            @endif
            <a href="{{ route('subscriptions.history', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-clock-rotate-left me-1"></i>History</a>
            @if(auth()->user()->hasPermission('subscriptions.customers.delete'))
                <form action="{{ route('subscriptions.customers.destroy', $customer) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this customer? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-4">
        {{-- LEFT: Organisation Details + Current Subscription --}}
        <div class="col-lg-5">

            {{-- Organisation Info Card --}}
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-transparent border-bottom fw-semibold">
                    <i class="fa-solid fa-building me-2 text-muted"></i>Organisation Details
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted small">Organisation</dt>
                        <dd class="col-7 fw-semibold">{{ $customer->name }}</dd>

                        <dt class="col-5 text-muted small">Contact Person</dt>
                        <dd class="col-7">{{ $customer->contact_person ?? '—' }}</dd>

                        <dt class="col-5 text-muted small">Email</dt>
                        <dd class="col-7">{{ $customer->email ?? '—' }}</dd>

                        <dt class="col-5 text-muted small">Phone</dt>
                        <dd class="col-7">{{ $customer->phone ?? '—' }}</dd>

                        <dt class="col-5 text-muted small">Address</dt>
                        <dd class="col-7">{{ $customer->address ?? '—' }}</dd>

                        <dt class="col-5 text-muted small">Reg. Number</dt>
                        <dd class="col-7">{{ $customer->registration_number ?? '—' }}</dd>

                        <dt class="col-5 text-muted small">Account Status</dt>
                        <dd class="col-7">
                            @if($customer->status === 'active')
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </dd>

                        <dt class="col-5 text-muted small">Linked HMS Users</dt>
                        <dd class="col-7">
                            @if($customer->users && $customer->users->count() > 0)
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($customer->users as $u)
                                        <span class="badge bg-info text-dark"><i class="fa-solid fa-user me-1"></i>{{ $u->name }}</span>
                                    @endforeach
                                </div>
                            @elseif($customer->linkedUser)
                                <span class="badge bg-info text-dark">{{ $customer->linkedUser->name }}</span>
                            @else
                                <span class="text-muted small">Not linked</span>
                            @endif
                        </dd>

                        @if($customer->notes)
                        <dt class="col-5 text-muted small">Notes</dt>
                        <dd class="col-7 fst-italic text-muted small">{{ $customer->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- Current Subscription Card --}}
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
            @endphp
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent border-bottom fw-semibold">
                    <i class="fa-solid fa-id-card-clip me-2 text-muted"></i>Current Subscription
                    @if($sub)
                        <span class="badge {{ $badgeClass }} ms-2">{{ $sub->status_label }}</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($sub)
                        <dl class="row mb-0">
                            <dt class="col-5 text-muted small">Plan</dt>
                            <dd class="col-7 fw-semibold">{{ $sub->plan->name ?? '—' }}</dd>

                            <dt class="col-5 text-muted small">Plan User Limit</dt>
                            <dd class="col-7">
                                @if($sub->plan)
                                    <span class="badge bg-light text-dark border">{{ $sub->plan->user_limit }} users</span>
                                @else
                                    —
                                @endif
                            </dd>

                            <dt class="col-5 text-muted small">Active Users</dt>
                            <dd class="col-7">
                                <span>{{ $customer->active_user_count }} users</span>
                                @if($sub->plan && $customer->active_user_count > $sub->plan->user_limit)
                                    <span class="badge bg-warning text-dark ms-1" title="Active users exceed the plan limit"><i class="fa-solid fa-triangle-exclamation me-1"></i>Over Limit</span>
                                @endif
                            </dd>

                            <dt class="col-5 text-muted small">Available Slots</dt>
                            <dd class="col-7">
                                @if($sub->plan)
                                    @php $remSlots = $sub->plan->user_limit - $customer->active_user_count; @endphp
                                    @if($remSlots >= 0)
                                        <span class="text-success fw-medium">{{ $remSlots }} slots</span>
                                    @else
                                        <span class="text-danger fw-semibold">{{ $remSlots }} (Exceeded by {{ abs($remSlots) }})</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </dd>

                            <dt class="col-5 text-muted small">Billing Period</dt>
                            <dd class="col-7">{{ $sub->billing_period_label }}</dd>

                            <dt class="col-5 text-muted small">Agreed Price</dt>
                            <dd class="col-7 fw-semibold">{{ number_format($sub->agreed_price, 2) }}</dd>

                            <dt class="col-5 text-muted small">Start Date</dt>
                            <dd class="col-7">{{ $sub->start_date->format('d M Y') }}</dd>

                            <dt class="col-5 text-muted small">Expiry Date</dt>
                            <dd class="col-7">
                                {{ $sub->expiry_date->format('d M Y') }}
                                @if($statusDerived === 'expiring_soon')
                                    <span class="badge bg-warning text-dark ms-1">{{ $sub->expiry_date->diffForHumans() }}</span>
                                @elseif($statusDerived === 'expired')
                                    <span class="badge bg-danger ms-1">Expired</span>
                                @endif
                            </dd>

                            <dt class="col-5 text-muted small">Period Paid</dt>
                            <dd class="col-7 text-success fw-semibold">{{ number_format($sub->total_paid, 2) }}</dd>

                            <dt class="col-5 text-muted small">Period Balance</dt>
                            <dd class="col-7 {{ $sub->outstanding_balance > 0 ? 'text-danger' : 'text-success' }} fw-semibold">
                                {{ number_format($sub->outstanding_balance, 2) }}
                            </dd>

                            <dt class="col-5 text-muted small">Total Outstanding</dt>
                            <dd class="col-7 {{ $customer->outstanding_balance > 0 ? 'text-danger' : 'text-success' }} fw-bold">
                                {{ number_format($customer->outstanding_balance, 2) }}
                                <small class="text-muted fw-normal d-block">(All periods combined)</small>
                            </dd>
                        </dl>
                        @if($sub->plan && $sub->plan->features)
                            <hr class="my-3">
                            <div class="small fw-semibold text-muted mb-1">Included Features</div>
                            <div class="small text-muted" style="white-space: pre-line">{{ $sub->plan->features }}</div>
                        @endif
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fa-solid fa-id-card-clip fa-2x mb-2 d-block text-light"></i>
                            No active subscription.
                            @if(auth()->user()->hasPermission('subscriptions.assign'))
                                <a href="{{ route('subscriptions.assign', $customer) }}" class="btn btn-sm btn-success mt-2"><i class="fa-solid fa-link me-1"></i>Assign Plan</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- RIGHT: Payment History --}}
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="fa-solid fa-receipt me-2 text-muted"></i>Payment History</span>
                    @if(auth()->user()->hasPermission('subscriptions.payments.create') && $sub)
                        <a href="{{ route('subscriptions.payments.create', $customer) }}" class="btn btn-sm btn-danger-custom"><i class="fa-solid fa-plus me-1"></i>Record Payment</a>
                    @endif
                </div>
                <div class="card-body p-0">
                    @php
                        $allPayments = $customer->payments->sortByDesc('payment_date');
                        $totalPaid   = $allPayments->sum('amount');
                    @endphp
                    @if($allPayments->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Date</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th>Plan Period</th>
                                        <th>Recorded By</th>
                                        <th class="text-end pe-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allPayments as $payment)
                                    <tr>
                                        <td class="ps-3">{{ $payment->payment_date->format('d M Y') }}</td>
                                        <td class="fw-semibold">{{ number_format($payment->amount, 2) }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $payment->method_label }}</span>
                                        </td>
                                        <td>{{ $payment->reference_number ?? '—' }}</td>
                                        <td>
                                            @if($payment->isMultiAllocated())
                                                <div><span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><i class="fa-solid fa-layer-group me-1"></i>Multi-period ({{ $payment->allocations->count() }} periods)</span></div>
                                                <small class="text-muted" style="font-size:0.75rem">
                                                    {{ $payment->allocations->min('subscription.start_date')?->format('d M y') }} – {{ $payment->allocations->max('subscription.expiry_date')?->format('d M y') }}
                                                </small>
                                            @elseif($payment->subscription && $payment->subscription->plan)
                                                <span class="text-muted">{{ $payment->subscription->plan->name }}</span>
                                                <div class="text-muted" style="font-size:0.75rem">
                                                    {{ $payment->subscription->start_date->format('d M y') }} – {{ $payment->subscription->expiry_date->format('d M y') }}
                                                </div>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-muted">{{ $payment->recorder->name ?? '—' }}</td>
                                        <td class="text-end pe-3">
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('subscriptions.payments.show', [$customer, $payment]) }}" class="btn btn-sm btn-light border text-primary" title="Print Receipt">
                                                    <i class="fa-solid fa-receipt"></i>
                                                </a>
                                                @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.payments.edit') || auth()->user()->hasPermission('subscriptions.payments.create'))
                                                    <a href="{{ route('subscriptions.payments.edit', [$customer, $payment]) }}" class="btn btn-sm btn-light border text-warning" title="Edit Payment">
                                                        <i class="fa-solid fa-edit"></i>
                                                    </a>
                                                @endif
                                                @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('subscriptions.payments.delete'))
                                                    <form action="{{ route('subscriptions.payments.destroy', [$customer, $payment]) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Delete payment #{{ $payment->reference_number ?? $payment->id }} of ${{ number_format($payment->amount, 2) }}? This will permanently remove the transaction and update outstanding balances.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Payment">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light fw-semibold">
                                    <tr>
                                        <td class="ps-3">Total Paid</td>
                                        <td class="text-success">{{ number_format($totalPaid, 2) }}</td>
                                        <td colspan="5"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-receipt fa-2x mb-2 d-block text-light"></i>
                            No payments recorded yet.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
