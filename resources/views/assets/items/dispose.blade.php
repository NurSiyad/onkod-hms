@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark">
                <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                Dispose Fixed Asset: {{ $asset->name }} ({{ $asset->asset_number }})
            </h2>
            <p class="text-muted mb-0">Retire the asset from active duty. The system will calculate gain/loss and post balancing accounting entries.</p>
        </div>
    </div>

    <!-- Disposal Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
            @endif

            <!-- Asset book values info block -->
            <div class="row mb-4 p-3 bg-light rounded g-3 text-dark small ms-0 me-0">
                <div class="col-md-3">Original Purchase Cost: <strong>${{ number_format($asset->purchase_cost, 2) }}</strong></div>
                <div class="col-md-3">Accumulated Depreciation: <strong>-${{ number_format($deprecInfo['accumulated'], 2) }}</strong></div>
                <div class="col-md-3">Net Book Value: <strong class="text-success">${{ number_format($deprecInfo['book_value'], 2) }}</strong></div>
                <div class="col-md-3">Useful Life Remaining: <strong>{{ max(0, $asset->useful_life - $deprecInfo['years_elapsed']) }} Years</strong></div>
            </div>

            <form action="{{ route('assets.items.dispose', $asset) }}" method="POST">
                @csrf

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Disposal Method <span class="text-danger">*</span></label>
                        <select name="disposal_method" id="disposal_method" class="form-select" required onchange="toggleDisposalFields()">
                            <option value="">-- Choose Method --</option>
                            <option value="sale">Sale (Sold to third party)</option>
                            <option value="scrap">Scrap (Discarded / Salvaged)</option>
                            <option value="donation">Donation (Given away for free)</option>
                            <option value="write_off">Write-off (Theft, total loss, damage)</option>
                        </select>
                    </div>

                    <!-- Disposal Date -->
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label fw-semibold">Disposal Date <span class="text-danger">*</span></label>
                        <input type="date" name="disposal_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>

                    <!-- Sale Proceeds -->
                    <div class="col-md-4 col-sm-6 d-none" id="field_proceeds">
                        <label class="form-label fw-semibold">Sale Proceeds ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="proceeds" id="proceeds" class="form-control" placeholder="0.00" value="0.00" oninput="calculateGainLoss()">
                    </div>

                    <!-- Payment Account -->
                    <div class="col-md-4 d-none" id="field_account">
                        <label class="form-label fw-semibold">Receiving Cash/Bank Account <span class="text-danger">*</span></label>
                        <select name="payment_account_id" id="payment_account_id" class="form-select">
                            <option value="">-- Choose Account --</option>
                            @foreach($paymentAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Gain/Loss Projection -->
                    <div class="col-md-4 d-none" id="field_gain_loss">
                        <label class="form-label fw-semibold">Gain / Loss Projection</label>
                        <input type="text" id="gain_loss_projection" class="form-control bg-light fw-bold" readonly value="$0.00">
                    </div>

                    <!-- Notes -->
                    <div class="col-12">
                        <label class="form-label fw-semibold">Disposal Reason & Audit Notes <span class="text-danger">*</span></label>
                        <input type="text" name="notes" class="form-control" placeholder="Provide reason details, disposal authorization reference..." required>
                    </div>
                </div>

                <div class="border-top pt-3 d-flex justify-content-end">
                    <a href="{{ route('assets.items.show', $asset) }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Confirm Disposal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var bookValue = {{ $deprecInfo['book_value'] }};

function toggleDisposalFields() {
    var method = document.getElementById('disposal_method').value;
    var proceedsField = document.getElementById('field_proceeds');
    var accountField = document.getElementById('field_account');
    var gainLossField = document.getElementById('field_gain_loss');

    var proceedsInput = document.getElementById('proceeds');
    var accountSelect = document.getElementById('payment_account_id');

    if (method === 'sale') {
        proceedsField.classList.remove('d-none');
        accountField.classList.remove('d-none');
        gainLossField.classList.remove('d-none');
        proceedsInput.required = true;
        accountSelect.required = true;
    } else {
        proceedsField.classList.add('d-none');
        accountField.classList.add('d-none');
        gainLossField.classList.add('d-none');
        proceedsInput.required = false;
        accountSelect.required = false;
        proceedsInput.value = "0.00";
    }
    calculateGainLoss();
}

function calculateGainLoss() {
    var proceedsVal = parseFloat(document.getElementById('proceeds').value) || 0;
    var gainLoss = proceedsVal - bookValue;
    var projectionInput = document.getElementById('gain_loss_projection');

    if (gainLoss > 0) {
        projectionInput.value = "Gain of $" + gainLoss.toFixed(2);
        projectionInput.className = "form-control bg-light fw-bold text-success";
    } else if (gainLoss < 0) {
        projectionInput.value = "Loss of $" + Math.abs(gainLoss).toFixed(2);
        projectionInput.className = "form-control bg-light fw-bold text-danger";
    } else {
        projectionInput.value = "Break-even ($0.00)";
        projectionInput.className = "form-control bg-light fw-bold text-dark";
    }
}
</script>
@endsection
