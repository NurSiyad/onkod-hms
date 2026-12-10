@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Insurance Coverage Agreements</h4>
            <p class="text-muted small mb-0">Full, Partial & Zero-Coverage Benefit Contracts</p>
        </div>
        <div>
            @if(auth()->user()->canShowMenu('insurance_dashboard'))
            <a href="{{ route('insurance.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Claims
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        @if(auth()->user()->canShowAction('insurance.plans.create'))
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Create Coverage Agreement</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('insurance.plans.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Insurance Provider</label>
                            <select name="insurance_provider_id" class="form-select" required>
                                <option value="">-- Select Provider --</option>
                                @foreach($providers as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Employer Organization (Optional)</label>
                            <select name="organization_id" class="form-select">
                                <option value="">-- Individual / Non-Corporate --</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}">{{ $org->name }} ({{ $org->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Plan / Agreement Name</label>
                            <input type="text" name="plan_name" class="form-control" required placeholder="e.g. Executive Corporate Tier 1">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Plan Code</label>
                            <input type="text" name="plan_code" class="form-control" placeholder="e.g. EXEC-T1">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Coverage Arrangement</label>
                            <select name="coverage_type" class="form-select" required id="covTypeSelect">
                                <option value="partial" selected>Partial Coverage (Custom % / Patient Copay)</option>
                                <option value="full">Full Coverage (100% Insurer, 0% Patient)</option>
                                <option value="zero">Zero Coverage (0% Insurer, 100% Patient Out-of-Pocket)</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3" id="covFieldsRow">
                            <div class="col-md-6">
                                <label class="form-label">Insurer Share (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="default_coverage_percent" value="80.00" class="form-control" required id="covPercentInput">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fixed Copay ($)</label>
                                <input type="number" step="0.01" min="0" name="default_copay_amount" value="0.00" class="form-control" id="copayAmountInput">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Annual Benefit Limit ($) (0 or blank = Unlimited)</label>
                            <input type="number" step="0.01" min="0" name="annual_limit" class="form-control" placeholder="0.00">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-plus me-1"></i> Save Coverage Agreement
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ auth()->user()->canShowAction('insurance.plans.create') ? 'col-md-8' : 'col-md-12' }}">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Active Coverage Agreements</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Plan Name</th>
                                    <th>Provider</th>
                                    <th>Employer</th>
                                    <th>Type</th>
                                    <th>Coverage %</th>
                                    <th>Annual Cap</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAnyAction('insurance.plans.edit', 'insurance.plans.delete'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($plans as $plan)
                                    <tr>
                                        <td class="fw-bold">{{ $plan->plan_name }}</td>
                                        <td>{{ $plan->provider->name ?? 'N/A' }}</td>
                                        <td>{{ $plan->organization->name ?? 'Individual' }}</td>
                                        <td>
                                            @if($plan->coverage_type === 'full')
                                                <span class="badge bg-success">100% Full</span>
                                            @elseif($plan->coverage_type === 'zero')
                                                <span class="badge bg-danger">0% Zero</span>
                                            @else
                                                <span class="badge bg-primary">Partial</span>
                                            @endif
                                        </td>
                                        <td>{{ $plan->coverage_type === 'full' ? '100%' : ($plan->coverage_type === 'zero' ? '0%' : $plan->default_coverage_percent . '%') }}</td>
                                        <td>{{ $plan->is_unlimited ? 'Unlimited' : '$' . number_format($plan->annual_limit, 2) }}</td>
                                        <td>
                                            <span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('insurance.plans.edit', 'insurance.plans.delete'))
                                        <td class="text-end">
                                            @if(auth()->user()->canShowAction('insurance.plans.edit'))
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editPlanModal{{ $plan->id }}" title="Edit Plan">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            @endif
                                            @if(auth()->user()->canShowAction('insurance.plans.delete'))
                                            <form action="{{ route('insurance.plans.destroy', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete insurance plan \'{{ addslashes($plan->plan_name) }}\'? This will fail if patient cards reference it.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Plan">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->canShowAnyAction('insurance.plans.edit', 'insurance.plans.delete') ? 8 : 7 }}" class="text-center py-4 text-muted">
                                            No coverage plans registered yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Plan Modals (rendered outside table structure) --}}
@foreach($plans as $plan)
    <div class="modal fade text-start" id="editPlanModal{{ $plan->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('insurance.plans.update', $plan) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Coverage Agreement</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Insurance Provider</label>
                            <select name="insurance_provider_id" class="form-select" required>
                                @foreach($providers as $p)
                                    <option value="{{ $p->id }}" {{ $plan->insurance_provider_id == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }} ({{ $p->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Employer Organization</label>
                            <select name="organization_id" class="form-select">
                                <option value="">-- Individual / Non-Corporate --</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $plan->organization_id == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }} ({{ $org->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Plan Name</label>
                            <input type="text" name="plan_name" class="form-control" value="{{ $plan->plan_name }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Plan Code</label>
                            <input type="text" name="plan_code" class="form-control" value="{{ $plan->plan_code }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Coverage Arrangement</label>
                            <select name="coverage_type" class="form-select" required>
                                <option value="partial" {{ $plan->coverage_type === 'partial' ? 'selected' : '' }}>Partial Coverage</option>
                                <option value="full" {{ $plan->coverage_type === 'full' ? 'selected' : '' }}>Full Coverage (100% Insurer)</option>
                                <option value="zero" {{ $plan->coverage_type === 'zero' ? 'selected' : '' }}>Zero Coverage (0% Insurer)</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Insurer Share (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="default_coverage_percent" value="{{ $plan->default_coverage_percent }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fixed Copay ($)</label>
                                <input type="number" step="0.01" min="0" name="default_copay_amount" value="{{ $plan->default_copay_amount }}" class="form-control">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Annual Benefit Limit ($)</label>
                            <input type="number" step="0.01" min="0" name="annual_limit" class="form-control" value="{{ $plan->annual_limit }}">
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activePlanSwitch{{ $plan->id }}" {{ $plan->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="activePlanSwitch{{ $plan->id }}">Active Status</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endforeach

<script>
document.getElementById('covTypeSelect').addEventListener('change', function() {
    var val = this.value;
    var pctInput = document.getElementById('covPercentInput');
    var copayInput = document.getElementById('copayAmountInput');
    if (val === 'full') {
        pctInput.value = '100.00';
        copayInput.value = '0.00';
    } else if (val === 'zero') {
        pctInput.value = '0.00';
        copayInput.value = '0.00';
    } else {
        pctInput.value = '80.00';
    }
});
</script>
@endsection
