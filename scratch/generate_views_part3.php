<?php

$views = [];

// 14. NEWBORNS INDEX
$views['resources/views/maternity/newborns/index.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby text-danger me-2"></i> Newborn Birth Records
            </h2>
            <p class="text-muted small mb-0">Record newborn clinical metrics, APGAR scores, health status, and mother linkage</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
        <a href="{{ route('maternity.newborns.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register New Baby
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.newborns.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search newborn #, baby name, mother name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="gender" class="form-select form-select-sm">
                        <option value="">All Genders</option>
                        <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="health_status" class="form-select form-select-sm">
                        <option value="">All Health Statuses</option>
                        <option value="healthy" {{ request('health_status') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                        <option value="in_nicu" {{ request('health_status') === 'in_nicu' ? 'selected' : '' }}>In NICU</option>
                        <option value="under_observation" {{ request('health_status') === 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                        <option value="critical" {{ request('health_status') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="deceased" {{ request('health_status') === 'deceased' ? 'selected' : '' }}>Deceased</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'gender', 'health_status']))
                    <a href="{{ route('maternity.newborns.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Newborn #</th>
                            <th>Baby Name</th>
                            <th>Mother Name</th>
                            <th>Gender</th>
                            <th>Birth Date &amp; Time</th>
                            <th>Weight / Length</th>
                            <th>APGAR (1/5/10m)</th>
                            <th>Health Status</th>
                            <th>Patient Profile</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($newborns as $nb)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold text-primary">
                                    {{ $nb->newborn_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $nb->baby_name ?: 'Baby of ' . ($nb->mother->full_name ?? 'Mother') }}</div>
                                <div class="small text-muted">Delivery: {{ $nb->delivery->delivery_number ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $nb->mother->full_name ?? 'N/A' }}</div>
                                <div class="small text-muted">{{ $nb->mother->phone ?? '' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $nb->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">
                                    {{ ucfirst($nb->gender) }}
                                </span>
                            </td>
                            <td>{{ $nb->birth_date_time ? $nb->birth_date_time->format('d M Y H:i') : '—' }}</td>
                            <td>
                                <div>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '—' }}</div>
                                <div class="small text-muted">{{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : '' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $nb->health_badge }}">
                                    {{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}
                                </span>
                            </td>
                            <td>
                                @if($nb->patient_id)
                                <a href="{{ route('patients.show', $nb->patient_id) }}" class="badge bg-success text-decoration-none">
                                    <i class="fa-solid fa-id-card me-1"></i> P-{{ str_pad($nb->patient_id, 5, '0', STR_PAD_LEFT) }}
                                </a>
                                @else
                                <span class="text-muted small">Not linked</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.newborns.edit', $nb->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-baby fa-2x mb-2 text-secondary d-block"></i>
                                No newborn records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($newborns->hasPages())
            <div class="p-3 border-top">
                {{ $newborns->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
BLADE;

// 15. NEWBORNS CREATE
$views['resources/views/maternity/newborns/create.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby text-primary me-2"></i> Register Newborn Baby
            </h2>
            <p class="text-muted small mb-0">Record APGAR scores, anthropometric measurements, birth details, and optional patient profile creation</p>
        </div>
        <a href="{{ route('maternity.newborns.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Newborns
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('maternity.newborns.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Left Column: Delivery & Demographics -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-link text-primary me-2"></i> Delivery &amp; Mother Link</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Delivery Record <span class="text-danger">*</span></label>
                            <select name="delivery_id" class="form-select @error('delivery_id') is-invalid @enderror" required>
                                <option value="">-- Select Delivery Record --</option>
                                @foreach($deliveries as $del)
                                <option value="{{ $del->id }}" {{ (old('delivery_id', $selectedDelivery->id ?? '') == $del->id) ? 'selected' : '' }}>
                                    {{ $del->delivery_number }} — Mother: {{ $del->patient->full_name ?? 'Mother' }} ({{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Baby Name (Optional)</label>
                                <input type="text" name="baby_name" class="form-control" value="{{ old('baby_name') }}" placeholder="e.g. Baby of Jane Doe">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select" required>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other / Ambiguous</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Birth Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="birth_date_time" class="form-control" value="{{ old('birth_date_time', date('Y-m-d\TH:i')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Gestational Age at Birth (wks)</label>
                                <input type="number" step="0.1" min="20" max="45" name="gestational_age_at_birth" class="form-control" value="{{ old('gestational_age_at_birth', '39.0') }}">
                            </div>
                        </div>

                        <!-- Auto create patient profile -->
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="create_patient" value="1" id="create_patient" {{ old('create_patient', 1) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark" for="create_patient">
                                    <i class="fa-solid fa-id-card text-success me-1"></i> Automatically Create Patient Record for Newborn
                                </label>
                            </div>
                            <div class="form-text small text-muted mt-1">
                                Creates a permanent patient ID linked to the mother for future pediatric care, immunizations, and billing.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Anthropometric Measurements -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-weight-scale text-primary me-2"></i> Anthropometric Measurements</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Birth Weight (kg)</label>
                                <input type="number" step="0.01" min="0" max="10" name="birth_weight_kg" class="form-control" value="{{ old('birth_weight_kg') }}" placeholder="3.25">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Birth Length (cm)</label>
                                <input type="number" step="0.1" min="0" max="70" name="birth_length_cm" class="form-control" value="{{ old('birth_length_cm') }}" placeholder="50.0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Head Circumference (cm)</label>
                                <input type="number" step="0.1" min="0" max="50" name="head_circumference_cm" class="form-control" value="{{ old('head_circumference_cm') }}" placeholder="34.5">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: APGAR & Clinical -->
            <div class="col-lg-6">
                <!-- APGAR Scores -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-heart-circle-bolt text-danger me-2"></i> APGAR Scores</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">1 Minute Score (0-10)</label>
                                <input type="number" min="0" max="10" name="apgar_score_1min" class="form-control" value="{{ old('apgar_score_1min', 8) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">5 Minute Score (0-10)</label>
                                <input type="number" min="0" max="10" name="apgar_score_5min" class="form-control" value="{{ old('apgar_score_5min', 9) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">10 Minute Score (0-10)</label>
                                <input type="number" min="0" max="10" name="apgar_score_10min" class="form-control" value="{{ old('apgar_score_10min', 10) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Cry at Birth</label>
                                <select name="cry_status" class="form-select">
                                    <option value="Immediate Vigorous" {{ old('cry_status') === 'Immediate Vigorous' ? 'selected' : '' }}>Immediate Vigorous Cry</option>
                                    <option value="Delayed Cry" {{ old('cry_status') === 'Delayed Cry' ? 'selected' : '' }}>Delayed Cry</option>
                                    <option value="Weak / Whimpering" {{ old('cry_status') === 'Weak / Whimpering' ? 'selected' : '' }}>Weak / Whimpering</option>
                                    <option value="No Cry / Apneic" {{ old('cry_status') === 'No Cry / Apneic' ? 'selected' : '' }}>No Cry / Apneic</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" name="resuscitation_done" value="1" id="resuscitation_done" {{ old('resuscitation_done') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="resuscitation_done">Resuscitation Required</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Health Status <span class="text-danger">*</span></label>
                            <select name="health_status" class="form-select" required>
                                <option value="healthy" {{ old('health_status', 'healthy') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                                <option value="in_nicu" {{ old('health_status') === 'in_nicu' ? 'selected' : '' }}>Transferred to NICU</option>
                                <option value="under_observation" {{ old('health_status') === 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                                <option value="critical" {{ old('health_status') === 'critical' ? 'selected' : '' }}>Critical</option>
                                <option value="deceased" {{ old('health_status') === 'deceased' ? 'selected' : '' }}>Deceased</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Birth Vaccines Given</label>
                            <input type="text" name="vaccines_given" class="form-control" value="{{ old('vaccines_given', 'BCG, OPV-0, Hepatitis B') }}" placeholder="e.g. BCG, OPV 0, Hep B">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Congenital / Birth Defects (if any)</label>
                            <textarea name="birth_defects" rows="2" class="form-control" placeholder="None detected...">{{ old('birth_defects') }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="clinical_notes" rows="2" class="form-control" placeholder="Pediatric examination observations...">{{ old('clinical_notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.newborns.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Save Newborn Record
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

// 16. NEWBORNS SHOW
$views['resources/views/maternity/newborns/show.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-baby text-primary me-2"></i> {{ $newborn->baby_name ?: 'Baby of ' . ($newborn->mother->full_name ?? 'Mother') }}
                </h2>
                <span class="badge {{ $newborn->health_badge }}">
                    {{ ucfirst(str_replace('_', ' ', $newborn->health_status)) }}
                </span>
                <span class="badge {{ $newborn->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">
                    {{ ucfirst($newborn->gender) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Newborn Record: <strong>{{ $newborn->newborn_number }}</strong> | Delivery: {{ $newborn->delivery->delivery_number ?? 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('maternity.deliveries.show', $newborn->delivery_id) }}" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-baby-carriage me-1"></i> Delivery Record
            </a>
            <a href="{{ route('maternity.mothers.show', $newborn->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Mother Profile
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.newborns.edit', $newborn->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Record
            </a>
            @endif
            <a href="{{ route('maternity.newborns.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Birth Weight</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $newborn->birth_weight_kg ? $newborn->birth_weight_kg . ' kg' : 'N/A' }}</div>
                <div class="small text-muted">Length: {{ $newborn->birth_length_cm ? $newborn->birth_length_cm . ' cm' : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">APGAR Scores</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $newborn->apgar_score_1min ?? '-' }} / {{ $newborn->apgar_score_5min ?? '-' }} / {{ $newborn->apgar_score_10min ?? '-' }}</div>
                <div class="small text-muted">1 min / 5 min / 10 min</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Birth Date &amp; Time</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $newborn->birth_date_time ? $newborn->birth_date_time->format('d M Y') : 'N/A' }}</div>
                <div class="small text-muted">{{ $newborn->birth_date_time ? $newborn->birth_date_time->format('H:i') : '' }} | G.A.: {{ $newborn->gestational_age_at_birth ? $newborn->gestational_age_at_birth . ' wks' : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Permanent Patient ID</div>
                <div class="fs-4 fw-bold text-primary mt-1">
                    @if($newborn->patient_id)
                    P-{{ str_pad($newborn->patient_id, 5, '0', STR_PAD_LEFT) }}
                    @else
                    None
                    @endif
                </div>
                <div class="small text-muted">Linked to mother profile</div>
            </div>
        </div>
    </div>

    <!-- Clinical Details -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-notes-medical text-primary me-2"></i> Clinical &amp; Anthropometric Profile</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Head Circumference:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $newborn->head_circumference_cm ? $newborn->head_circumference_cm . ' cm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Cry at Birth:</dt>
                        <dd class="col-sm-7">{{ $newborn->cry_status ?: 'Normal' }}</dd>

                        <dt class="col-sm-5 text-muted">Resuscitation Done:</dt>
                        <dd class="col-sm-7">{{ $newborn->resuscitation_done ? 'Yes' : 'No' }}</dd>

                        <dt class="col-sm-5 text-muted">Vaccines Given:</dt>
                        <dd class="col-sm-7 fw-semibold text-success">{{ $newborn->vaccines_given ?: 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Birth Defects:</dt>
                        <dd class="col-sm-7">{{ $newborn->birth_defects ?: 'None detected' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-person-pregnant text-danger me-2"></i> Mother &amp; Parent Details</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Mother Name:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $newborn->mother->full_name ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Mother Phone:</dt>
                        <dd class="col-sm-7">{{ $newborn->mother->phone ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Mother Blood Group:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $newborn->mother->blood_group ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery #:</dt>
                        <dd class="col-sm-7">
                            <a href="{{ route('maternity.deliveries.show', $newborn->delivery_id) }}" class="fw-bold text-success">
                                {{ $newborn->delivery->delivery_number ?? 'N/A' }}
                            </a>
                        </dd>

                        <dt class="col-sm-5 text-muted">Recorded By:</dt>
                        <dd class="col-sm-7">{{ $newborn->creator->name ?? 'Staff' }} on {{ $newborn->created_at->format('d M Y, H:i') }}</dd>
                    </dl>
                </div>
            </div>

            @if($newborn->clinical_notes)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">Clinical Notes</h6>
                </div>
                <div class="card-body">
                    {{ $newborn->clinical_notes }}
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
BLADE;

// 17. NEWBORNS EDIT
$views['resources/views/maternity/newborns/edit.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Newborn Record: {{ $newborn->newborn_number }}
            </h2>
            <p class="text-muted small mb-0">Mother: {{ $newborn->mother->full_name ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('maternity.newborns.show', $newborn->id) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Record
        </a>
    </div>

    <form method="POST" action="{{ route('maternity.newborns.update', $newborn->id) }}">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Identification &amp; Anthropometrics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Baby Name</label>
                                <input type="text" name="baby_name" class="form-control" value="{{ old('baby_name', $newborn->baby_name) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="male" {{ old('gender', $newborn->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender', $newborn->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender', $newborn->gender) === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Birth Date &amp; Time</label>
                                <input type="datetime-local" name="birth_date_time" class="form-control" value="{{ old('birth_date_time', $newborn->birth_date_time ? $newborn->birth_date_time->format('Y-m-d\TH:i') : '') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">G.A. at Birth (wks)</label>
                                <input type="number" step="0.1" name="gestational_age_at_birth" class="form-control" value="{{ old('gestational_age_at_birth', $newborn->gestational_age_at_birth) }}">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Weight (kg)</label>
                                <input type="number" step="0.01" name="birth_weight_kg" class="form-control" value="{{ old('birth_weight_kg', $newborn->birth_weight_kg) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Length (cm)</label>
                                <input type="number" step="0.1" name="birth_length_cm" class="form-control" value="{{ old('birth_length_cm', $newborn->birth_length_cm) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Head Circ (cm)</label>
                                <input type="number" step="0.1" name="head_circumference_cm" class="form-control" value="{{ old('head_circumference_cm', $newborn->head_circumference_cm) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">APGAR &amp; Clinical Health</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">APGAR 1 min</label>
                                <input type="number" min="0" max="10" name="apgar_score_1min" class="form-control" value="{{ old('apgar_score_1min', $newborn->apgar_score_1min) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">APGAR 5 min</label>
                                <input type="number" min="0" max="10" name="apgar_score_5min" class="form-control" value="{{ old('apgar_score_5min', $newborn->apgar_score_5min) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">APGAR 10 min</label>
                                <input type="number" min="0" max="10" name="apgar_score_10min" class="form-control" value="{{ old('apgar_score_10min', $newborn->apgar_score_10min) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Health Status</label>
                                <select name="health_status" class="form-select">
                                    <option value="healthy" {{ old('health_status', $newborn->health_status) === 'healthy' ? 'selected' : '' }}>Healthy</option>
                                    <option value="in_nicu" {{ old('health_status', $newborn->health_status) === 'in_nicu' ? 'selected' : '' }}>In NICU</option>
                                    <option value="under_observation" {{ old('health_status', $newborn->health_status) === 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                                    <option value="critical" {{ old('health_status', $newborn->health_status) === 'critical' ? 'selected' : '' }}>Critical</option>
                                    <option value="deceased" {{ old('health_status', $newborn->health_status) === 'deceased' ? 'selected' : '' }}>Deceased</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Cry Status</label>
                                <input type="text" name="cry_status" class="form-control" value="{{ old('cry_status', $newborn->cry_status) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Vaccines Given</label>
                            <input type="text" name="vaccines_given" class="form-control" value="{{ old('vaccines_given', $newborn->vaccines_given) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Birth Defects</label>
                            <textarea name="birth_defects" rows="2" class="form-control">{{ old('birth_defects', $newborn->birth_defects) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="clinical_notes" rows="2" class="form-control">{{ old('clinical_notes', $newborn->clinical_notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.newborns.show', $newborn->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Update Newborn Record
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

// 18. REPORTS
$views['resources/views/maternity/reports.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-file-waveform text-danger me-2"></i> Maternal &amp; Child Module Reports
            </h2>
            <p class="text-muted small mb-0">Delivery mode analytics, antenatal care summaries, newborn statistics, clinical outcomes</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.reports') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>
                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Generate Report</button>
                    <a href="{{ route('maternity.reports') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-danger border-4">
                <div class="text-muted small">Registered Mothers</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($maternities->count()) }}</div>
                <div class="small text-muted">In filtered date range</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-info border-4">
                <div class="text-muted small">ANC Visits Conducted</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ number_format($ancVisits->count()) }}</div>
                <div class="small text-muted">Antenatal consultations</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-success border-4">
                <div class="text-muted small">Total Deliveries</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ number_format($deliveries->count()) }}</div>
                <div class="small text-muted">All delivery modes</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-primary border-4">
                <div class="text-muted small">Live Newborns Registered</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($newborns->count()) }}</div>
                <div class="small text-muted">Registered babies</div>
            </div>
        </div>
    </div>

    <!-- Delivery Breakdown by Mode -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-chart-pie text-success me-2"></i> Deliveries by Mode / Procedure</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Delivery Mode</th>
                                    <th class="text-center">Count</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalDel = max(1, $deliveries->count()); @endphp
                                @foreach($deliverySummary as $type => $count)
                                <tr>
                                    <td class="fw-semibold">{{ $type }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border fs-6">{{ $count }}</span></td>
                                    <td class="text-end fw-bold">{{ number_format(($count / $totalDel) * 100, 1) }}%</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Newborn Health Outcomes</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Health Status</th>
                                    <th class="text-center">Count</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                $totalNb = max(1, $newborns->count());
                                $statuses = ['healthy' => 'Healthy', 'in_nicu' => 'In NICU', 'under_observation' => 'Under Observation', 'critical' => 'Critical', 'deceased' => 'Deceased'];
                                @endphp
                                @foreach($statuses as $k => $label)
                                @php $c = $newborns->where('health_status', $k)->count(); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $label }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border fs-6">{{ $c }}</span></td>
                                    <td class="text-end fw-bold">{{ number_format(($c / $totalNb) * 100, 1) }}%</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Deliveries in Range -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list text-danger me-2"></i> Deliveries Log in Period</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Delivery #</th>
                            <th>Mother Name</th>
                            <th>Date</th>
                            <th>Mode</th>
                            <th>Attending Doctor</th>
                            <th>Attending Midwife</th>
                            <th>Outcome</th>
                            <th class="text-end">Fee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $del)
                        <tr>
                            <td class="fw-bold text-success">{{ $del->delivery_number }}</td>
                            <td>{{ $del->patient->full_name ?? 'N/A' }}</td>
                            <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y') : '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                            <td>{{ $del->attendingDoctor->full_name ?? '—' }}</td>
                            <td>{{ $del->attendingMidwife->full_name ?? '—' }}</td>
                            <td><span class="badge {{ $del->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($del->delivery_status) }}</span></td>
                            <td class="text-end fw-bold text-success">${{ number_format($del->charges, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No delivery records found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
BLADE;

foreach ($views as $path => $content) {
    file_put_contents($path, $content);
    echo "Wrote $path\n";
}

