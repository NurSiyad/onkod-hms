@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Patient Insurance Cards & Policies</h4>
            <p class="text-muted small mb-0">Link Patients to Active Insurance Cards & Member Accounts</p>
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
        @if(auth()->user()->canShowAction('insurance.cards.create'))
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Register Patient Card</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('insurance.cards.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <select name="patient_id" class="form-select select2" required>
                                <option value="">-- Select Patient --</option>
                                @foreach($patients as $pt)
                                    <option value="{{ $pt->id }}">{{ $pt->first_name }} {{ $pt->last_name }} (#{{ $pt->id }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Insurance Provider</label>
                            <select name="insurance_provider_id" class="form-select" required>
                                <option value="">-- Select Provider --</option>
                                @foreach($providers as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Coverage Plan / Agreement</label>
                            <select name="insurance_plan_id" class="form-select" required>
                                <option value="">-- Select Plan --</option>
                                @foreach($plans as $pl)
                                    <option value="{{ $pl->id }}">{{ $pl->plan_name }} ({{ ucfirst($pl->coverage_type) }} - {{ $pl->default_coverage_percent }}%)</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Policy Number</label>
                            <input type="text" name="policy_number" class="form-control" required placeholder="e.g. POL-88231">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Card Number (Optional)</label>
                            <input type="text" name="card_number" class="form-control" placeholder="e.g. CRD-00129">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Relationship</label>
                                <select name="member_relationship" class="form-select" required>
                                    <option value="self">Self (Principal)</option>
                                    <option value="spouse">Spouse</option>
                                    <option value="child">Child</option>
                                    <option value="other">Other Dependent</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Principal Name</label>
                                <input type="text" name="principal_member_name" class="form-control" placeholder="If dependent">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Valid From</label>
                                <input type="date" name="valid_from" value="{{ date('Y-01-01') }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Valid To</label>
                                <input type="date" name="valid_to" value="{{ date('Y-12-31') }}" class="form-control" required>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-dark">
                                <i class="fas fa-id-card me-1"></i> Register Insurance Card
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ auth()->user()->canShowAction('insurance.cards.create') ? 'col-md-8' : 'col-md-12' }}">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Active Patient Insurance Cards</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Patient</th>
                                    <th>Provider</th>
                                    <th>Plan</th>
                                    <th>Policy #</th>
                                    <th>Validity</th>
                                    <th>Remaining Cap</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAnyAction('insurance.cards.edit', 'insurance.cards.delete'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($patientCards as $card)
                                    <tr>
                                        <td class="fw-bold">{{ $card->patient->first_name ?? '' }} {{ $card->patient->last_name ?? '' }}</td>
                                        <td>{{ $card->provider->name ?? 'N/A' }}</td>
                                        <td>{{ $card->plan->plan_name ?? 'N/A' }}</td>
                                        <td><code>{{ $card->policy_number }}</code></td>
                                        <td class="small">{{ $card->valid_from ? $card->valid_from->format('Y-m-d') : 'N/A' }} to {{ $card->valid_to ? $card->valid_to->format('Y-m-d') : 'N/A' }}</td>
                                        <td>
                                            @if($card->is_unlimited)
                                                <span class="badge bg-light text-success border">Unlimited</span>
                                            @else
                                                <span class="fw-bold">${{ number_format($card->remainingBenefit(), 2) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!$card->is_active)
                                                <span class="badge bg-secondary">Inactive</span>
                                            @elseif($card->isValidNow())
                                                <span class="badge bg-success">Valid</span>
                                            @else
                                                <span class="badge bg-danger">Expired</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('insurance.cards.edit', 'insurance.cards.delete'))
                                        <td class="text-end">
                                            @if(auth()->user()->canShowAction('insurance.cards.edit'))
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editCardModal{{ $card->id }}" title="Edit Card">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            @endif
                                            @if(auth()->user()->canShowAction('insurance.cards.delete'))
                                            <form action="{{ route('insurance.cards.destroy', $card) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete insurance card \'{{ addslashes($card->policy_number) }}\'? This will fail if bills or claims reference it.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Card">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->canShowAnyAction('insurance.cards.edit', 'insurance.cards.delete') ? 8 : 7 }}" class="text-center py-4 text-muted">
                                            No patient insurance cards registered yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($patientCards->hasPages())
                        <div class="p-3 border-top">
                            {{ $patientCards->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Card Modals (rendered outside table structure) --}}
@foreach($patientCards as $card)
    <div class="modal fade text-start" id="editCardModal{{ $card->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('insurance.cards.update', $card) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Patient Insurance Card</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <input type="text" class="form-control bg-light" value="{{ $card->patient->first_name ?? '' }} {{ $card->patient->last_name ?? '' }} (#{{ $card->patient_id }})" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Insurance Provider</label>
                            <select name="insurance_provider_id" class="form-select" required>
                                @foreach($providers as $p)
                                    <option value="{{ $p->id }}" {{ $card->insurance_provider_id == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Coverage Plan</label>
                            <select name="insurance_plan_id" class="form-select" required>
                                @foreach($plans as $pl)
                                    <option value="{{ $pl->id }}" {{ $card->insurance_plan_id == $pl->id ? 'selected' : '' }}>
                                        {{ $pl->plan_name }} ({{ ucfirst($pl->coverage_type) }} - {{ $pl->default_coverage_percent }}%)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Policy Number</label>
                            <input type="text" name="policy_number" class="form-control" value="{{ $card->policy_number }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Card Number</label>
                            <input type="text" name="card_number" class="form-control" value="{{ $card->card_number }}">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Relationship</label>
                                <select name="member_relationship" class="form-select" required>
                                    <option value="self" {{ $card->member_relationship === 'self' ? 'selected' : '' }}>Self (Principal)</option>
                                    <option value="spouse" {{ $card->member_relationship === 'spouse' ? 'selected' : '' }}>Spouse</option>
                                    <option value="child" {{ $card->member_relationship === 'child' ? 'selected' : '' }}>Child</option>
                                    <option value="other" {{ $card->member_relationship === 'other' ? 'selected' : '' }}>Other Dependent</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Principal Name</label>
                                <input type="text" name="principal_member_name" class="form-control" value="{{ $card->principal_member_name }}">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Valid From</label>
                                <input type="date" name="valid_from" value="{{ $card->valid_from ? $card->valid_from->format('Y-m-d') : '' }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Valid To</label>
                                <input type="date" name="valid_to" value="{{ $card->valid_to ? $card->valid_to->format('Y-m-d') : '' }}" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeCardSwitch{{ $card->id }}" {{ $card->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="activeCardSwitch{{ $card->id }}">Active Card Status</label>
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
@endsection
