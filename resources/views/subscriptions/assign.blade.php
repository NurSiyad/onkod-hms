@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('subscriptions.customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-link text-success me-2"></i>Assign Subscription — {{ $customer->name }}</h2>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4">

                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form action="{{ route('subscriptions.assign.store', $customer) }}" method="POST">
                        @csrf
                        @include('subscriptions._subscription_form', ['plans' => $plans])
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-success"><i class="fa-solid fa-link me-1"></i>Assign Subscription</button>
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
// Auto-fill price when plan is selected
document.getElementById('plan_id')?.addEventListener('change', function() {
    const prices = @json($plans->pluck('default_price', 'id'));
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
