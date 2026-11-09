{{-- Shared subscription form partial (assign + renew) --}}

<div class="row g-3">
    <div class="col-12">
        <label class="form-label fw-semibold">Subscription Plan <span class="text-danger">*</span></label>
        <select name="plan_id" id="plan_id" class="form-select select2 @error('plan_id') is-invalid @enderror" required>
            <option value="">— Select a plan —</option>
            @foreach($plans as $plan)
                <option value="{{ $plan->id }}"
                        data-price="{{ $plan->default_price }}"
                        data-period="{{ $plan->billing_period }}"
                        @selected(old('plan_id', $current->plan_id ?? '') == $plan->id)>
                    {{ $plan->name }} — {{ $plan->billing_period_label }}
                </option>
            @endforeach
        </select>
        @error('plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Agreed Price <span class="text-danger">*</span></label>
        <input type="number" name="agreed_price" id="agreed_price" step="0.01" min="0"
               class="form-control @error('agreed_price') is-invalid @enderror"
               value="{{ old('agreed_price', $current->agreed_price ?? '') }}" required>
        <div class="form-text">Override the plan's default price if a different price was negotiated.</div>
        @error('agreed_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Billing Period <span class="text-danger">*</span></label>
        <select name="billing_period" id="billing_period" class="form-select @error('billing_period') is-invalid @enderror" required>
            @foreach(['monthly' => 'Monthly', 'quarterly' => 'Quarterly (3 months)', 'semi_annual' => 'Semi-Annual (6 months)', 'annual' => 'Annual (12 months)', 'custom' => 'Custom'] as $val => $lbl)
                <option value="{{ $val }}" @selected(old('billing_period', $current->billing_period ?? 'monthly') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('billing_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
        <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
               value="{{ old('start_date', now()->toDateString()) }}" required>
        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Expiry Date <span class="text-danger">*</span></label>
        <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror"
               value="{{ old('expiry_date') }}" required>
        @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Notes</label>
        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2"
                  placeholder="Optional notes for this subscription period…">{{ old('notes', $current->notes ?? '') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
