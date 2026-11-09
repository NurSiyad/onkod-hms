@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-rotate text-primary me-2"></i>Renew Subscription — {{ $customer->name }}</h2>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7">

            {{-- Current subscription summary --}}
            @if($current)
            <div class="alert alert-info mb-4">
                <strong>Current Period:</strong>
                {{ $current->plan->name ?? '—' }} &nbsp;|&nbsp;
                {{ $current->start_date->format('d M Y') }} – {{ $current->expiry_date->format('d M Y') }}
                &nbsp;<span class="badge {{ $current->status_badge_class }}">{{ $current->status_label }}</span>
                <br><small class="text-muted">A new subscription period will be created. The current period record will be preserved in history.</small>
            </div>
            @endif

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4">

                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form action="{{ route('subscriptions.renew.store', $customer) }}" method="POST">
                        @csrf
                        @include('subscriptions._subscription_form', ['plans' => $plans, 'current' => $current])
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-rotate me-1"></i>Confirm Renewal</button>
                            <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('plan_id')?.addEventListener('change', function() {
    const prices  = @json($plans->pluck('default_price', 'id'));
    const periods = @json($plans->pluck('billing_period', 'id'));
    const id = this.value;
    if (id && prices[id] !== undefined) {
        document.getElementById('agreed_price').value = parseFloat(prices[id]).toFixed(2);
    }
    if (id && periods[id]) {
        document.getElementById('billing_period').value = periods[id];
    }
});
</script>
@endpush
