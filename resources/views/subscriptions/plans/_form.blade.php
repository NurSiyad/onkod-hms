{{-- Shared form partial for plan create / edit --}}

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Plan Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $plan->name ?? '') }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">Default Price <span class="text-danger">*</span></label>
        <input type="number" name="default_price" step="0.01" min="0"
               class="form-control @error('default_price') is-invalid @enderror"
               value="{{ old('default_price', $plan->default_price ?? '0.00') }}" required>
        @error('default_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">User Limit <span class="text-danger">*</span></label>
        <input type="number" name="user_limit" min="1" step="1"
               class="form-control @error('user_limit') is-invalid @enderror"
               value="{{ old('user_limit', $plan->user_limit ?? 10) }}" required>
        @error('user_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Default Billing Period <span class="text-danger">*</span></label>
        <select name="billing_period" class="form-select @error('billing_period') is-invalid @enderror" required>
            @foreach(['monthly' => 'Monthly', 'quarterly' => 'Quarterly (3 months)', 'semi_annual' => 'Semi-Annual (6 months)', 'annual' => 'Annual (12 months)', 'custom' => 'Custom'] as $val => $lbl)
                <option value="{{ $val }}" @selected(old('billing_period', $plan->billing_period ?? 'monthly') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('billing_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch ms-2 mt-2">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                   {{ old('is_active', $plan->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold" for="is_active">Plan is Active</label>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Description</label>
        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3"
                  placeholder="Brief description of this plan…">{{ old('description', $plan->description ?? '') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Included Features
            <small class="text-muted fw-normal">(one per line — shown on the customer's My Subscription page)</small>
        </label>
        <textarea name="features" class="form-control @error('features') is-invalid @enderror" rows="5"
                  placeholder="e.g.&#10;Up to 50 concurrent users&#10;24/7 support&#10;EMR module access">{{ old('features', $plan->features ?? '') }}</textarea>
        @error('features')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
