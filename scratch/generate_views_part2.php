<?php

$views = [];

// 6. ANC INDEX
$views['resources/views/maternity/anc/index.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-stethoscope text-danger me-2"></i> Antenatal Care (ANC) Visits
            </h2>
            <p class="text-muted small mb-0">Record antenatal consultations, maternal vitals, fetal monitoring, and treatment</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
        <a href="{{ route('maternity.anc.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record New ANC Visit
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

    <!-- Search / Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.anc.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by visit #, patient name, maternity #..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" placeholder="From date">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" placeholder="To date">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'date_from', 'date_to']))
                    <a href="{{ route('maternity.anc.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>Visit #</th>
                            <th>Mother / Maternity #</th>
                            <th>Visit Date</th>
                            <th>G.A.</th>
                            <th>Vitals (BP / Wt)</th>
                            <th>Fetal (Ht / FHR)</th>
                            <th>Lab (Prot/Hb)</th>
                            <th>Clinician</th>
                            <th>Next Visit</th>
                            <th>Payment</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visits as $v)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.anc.show', $v->id) }}" class="fw-bold text-info">
                                    {{ $v->visit_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $v->patient->full_name ?? 'N/A' }}</div>
                                <div class="small">
                                    <a href="{{ route('maternity.mothers.show', $v->maternity_id) }}" class="text-muted text-decoration-none">
                                        <i class="fa-solid fa-link me-1"></i>{{ $v->maternity->maternity_number ?? 'Mat #' . $v->maternity_id }}
                                    </a>
                                </div>
                            </td>
                            <td>{{ $v->visit_date ? $v->visit_date->format('d M Y') : '—' }}</td>
                            <td>{{ $v->gestational_age_weeks ? $v->gestational_age_weeks . ' wks' : '—' }}</td>
                            <td>
                                <div>{{ $v->systolic_bp && $v->diastolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '—' }} mmHg</div>
                                <div class="small text-muted">{{ $v->weight ? $v->weight . ' kg' : '' }}</div>
                            </td>
                            <td>
                                <div>{{ $v->fundal_height ? $v->fundal_height . ' cm' : '—' }}</div>
                                <div class="small text-muted">{{ $v->fetal_heart_rate ? $v->fetal_heart_rate . ' bpm' : '' }}</div>
                            </td>
                            <td class="small">
                                <div>Prot: {{ $v->urine_protein ?? '—' }}</div>
                                <div>Hb: {{ $v->hemoglobin ? $v->hemoglobin . ' g/dL' : '—' }}</div>
                            </td>
                            <td class="small">{{ $v->staff->full_name ?? $v->midwife->full_name ?? '—' }}</td>
                            <td class="small fw-semibold text-danger">{{ $v->next_visit_date ? $v->next_visit_date->format('d M Y') : '—' }}</td>
                            <td>
                                <span class="badge {{ $v->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ ucfirst($v->payment_status ?? 'unpaid') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.anc.show', $v->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.anc.edit', $v->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-stethoscope fa-2x mb-2 text-secondary d-block"></i>
                                No ANC visits found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($visits->hasPages())
            <div class="p-3 border-top">
                {{ $visits->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
BLADE;

// 7. ANC CREATE
$views['resources/views/maternity/anc/create.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-stethoscope text-danger me-2"></i> Record Antenatal Care (ANC) Visit
            </h2>
            <p class="text-muted small mb-0">Record clinical examination, maternal-fetal observations, lab findings, and medications</p>
        </div>
        <a href="{{ route('maternity.anc.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Visits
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

    <form method="POST" action="{{ route('maternity.anc.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Left Column: Mother & Vitals -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-person-pregnant text-danger me-2"></i> Patient &amp; Visit Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Active Maternity Case <span class="text-danger">*</span></label>
                            <select name="maternity_id" class="form-select @error('maternity_id') is-invalid @enderror" required>
                                <option value="">-- Select Active Maternity Case --</option>
                                @foreach($maternities as $m)
                                <option value="{{ $m->id }}" {{ (old('maternity_id', $selectedMaternity->id ?? '') == $m->id) ? 'selected' : '' }}>
                                    {{ $m->maternity_number }} — {{ $m->patient->full_name ?? 'Patient' }} (EDD: {{ $m->edd ? $m->edd->format('d M Y') : 'N/A' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Visit Date <span class="text-danger">*</span></label>
                                <input type="date" name="visit_date" class="form-control" value="{{ old('visit_date', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Gestational Age (weeks)</label>
                                <input type="number" step="0.1" min="0" max="45" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks') }}" placeholder="e.g. 24.5">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Weight (kg)</label>
                                <input type="number" step="0.1" min="0" max="300" name="weight" class="form-control" value="{{ old('weight') }}" placeholder="65.5">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Systolic BP (mmHg)</label>
                                <input type="number" min="0" max="300" name="systolic_bp" class="form-control" value="{{ old('systolic_bp') }}" placeholder="120">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Diastolic BP (mmHg)</label>
                                <input type="number" min="0" max="200" name="diastolic_bp" class="form-control" value="{{ old('diastolic_bp') }}" placeholder="80">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor / Obstetrician</label>
                                <select name="staff_id" class="form-select">
                                    <option value="">-- None / Midwife Only --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('staff_id') == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife / Nurse</label>
                                <select name="midwife_id" class="form-select">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('midwife_id') == $mw->id ? 'selected' : '' }}>
                                        {{ $mw->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Billing Section -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i> Charges &amp; Billing</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Consultation / ANC Charge ($)</label>
                                <input type="number" step="0.01" min="0" name="charges" class="form-control" value="{{ old('charges', '0.00') }}">
                                <div class="form-text small">Will be automatically available in Billing Module</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Next Scheduled Visit</label>
                                <input type="date" name="next_visit_date" class="form-control" value="{{ old('next_visit_date') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Fetal & Clinical Observations -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-info me-2"></i> Fetal Assessment &amp; Lab Tests</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Symphysis Fundal Height (cm)</label>
                                <input type="number" step="0.5" min="0" max="50" name="fundal_height" class="form-control" value="{{ old('fundal_height') }}" placeholder="e.g. 24">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Fetal Heart Rate (bpm)</label>
                                <input type="number" min="0" max="250" name="fetal_heart_rate" class="form-control" value="{{ old('fetal_heart_rate') }}" placeholder="e.g. 140">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Fetal Movement</label>
                                <select name="fetal_movement" class="form-select">
                                    <option value="Present - Active" {{ old('fetal_movement') === 'Present - Active' ? 'selected' : '' }}>Present - Active</option>
                                    <option value="Present - Reduced" {{ old('fetal_movement') === 'Present - Reduced' ? 'selected' : '' }}>Present - Reduced</option>
                                    <option value="Absent" {{ old('fetal_movement') === 'Absent' ? 'selected' : '' }}>Absent</option>
                                    <option value="Not Applicable (<18 wks)" {{ old('fetal_movement') === 'Not Applicable (<18 wks)' ? 'selected' : '' }}>Not Applicable (&lt;18 wks)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Fetal Presentation</label>
                                <select name="fetal_presentation" class="form-select">
                                    <option value="Cephalic" {{ old('fetal_presentation') === 'Cephalic' ? 'selected' : '' }}>Cephalic (Vertex)</option>
                                    <option value="Breech" {{ old('fetal_presentation') === 'Breech' ? 'selected' : '' }}>Breech</option>
                                    <option value="Transverse" {{ old('fetal_presentation') === 'Transverse' ? 'selected' : '' }}>Transverse</option>
                                    <option value="Oblique" {{ old('fetal_presentation') === 'Oblique' ? 'selected' : '' }}>Oblique</option>
                                    <option value="Unstable" {{ old('fetal_presentation') === 'Unstable' ? 'selected' : '' }}>Unstable</option>
                                </select>
                            </div>
                        </div>

                        <!-- Rapid Lab Screening -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Urine Protein</label>
                                <select name="urine_protein" class="form-select">
                                    <option value="Nil" {{ old('urine_protein') === 'Nil' ? 'selected' : '' }}>Nil (Negative)</option>
                                    <option value="Trace" {{ old('urine_protein') === 'Trace' ? 'selected' : '' }}>Trace</option>
                                    <option value="+1" {{ old('urine_protein') === '+1' ? 'selected' : '' }}>+1</option>
                                    <option value="+2" {{ old('urine_protein') === '+2' ? 'selected' : '' }}>+2</option>
                                    <option value="+3" {{ old('urine_protein') === '+3' ? 'selected' : '' }}>+3</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Urine Sugar</label>
                                <select name="urine_sugar" class="form-select">
                                    <option value="Nil" {{ old('urine_sugar') === 'Nil' ? 'selected' : '' }}>Nil (Negative)</option>
                                    <option value="Trace" {{ old('urine_sugar') === 'Trace' ? 'selected' : '' }}>Trace</option>
                                    <option value="+1" {{ old('urine_sugar') === '+1' ? 'selected' : '' }}>+1</option>
                                    <option value="+2" {{ old('urine_sugar') === '+2' ? 'selected' : '' }}>+2</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Hb (g/dL)</label>
                                <input type="number" step="0.1" min="0" max="25" name="hemoglobin" class="form-control" value="{{ old('hemoglobin') }}" placeholder="11.5">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Clinical Examination Notes</label>
                            <textarea name="clinical_notes" rows="2" class="form-control" placeholder="Physical exam findings, edema, symptoms...">{{ old('clinical_notes') }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Treatment Prescribed / Supplements</label>
                            <textarea name="treatment_prescribed" rows="2" class="form-control" placeholder="e.g. Iron & Folic Acid, Calcium, Tetanus Toxoid...">{{ old('treatment_prescribed') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.anc.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Save ANC Visit
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

// 8. ANC SHOW
$views['resources/views/maternity/anc/show.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-stethoscope text-info me-2"></i> ANC Visit: {{ $ancVisit->visit_number }}
                </h2>
                <span class="badge {{ $ancVisit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                    {{ ucfirst($ancVisit->payment_status ?? 'unpaid') }}
                </span>
            </div>
            <p class="text-muted small mb-0">Mother: <strong>{{ $ancVisit->patient->full_name ?? 'N/A' }}</strong> | Date: {{ $ancVisit->visit_date ? $ancVisit->visit_date->format('d M Y') : 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('maternity.mothers.show', $ancVisit->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Case
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.anc.edit', $ancVisit->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Visit
            </a>
            @endif
            <a href="{{ route('maternity.anc.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to ANC Log
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Vitals & Screening -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-heart-pulse text-danger me-2"></i> Maternal Vitals &amp; Labs</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Gestational Age:</dt>
                        <dd class="col-sm-7 fw-bold text-info">{{ $ancVisit->gestational_age_weeks ? $ancVisit->gestational_age_weeks . ' Weeks' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Blood Pressure:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $ancVisit->systolic_bp && $ancVisit->diastolic_bp ? $ancVisit->systolic_bp . '/' . $ancVisit->diastolic_bp . ' mmHg' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Maternal Weight:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->weight ? $ancVisit->weight . ' kg' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Urine Protein:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->urine_protein ?: 'Nil' }}</dd>

                        <dt class="col-sm-5 text-muted">Urine Sugar:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->urine_sugar ?: 'Nil' }}</dd>

                        <dt class="col-sm-5 text-muted">Hemoglobin (Hb):</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $ancVisit->hemoglobin ? $ancVisit->hemoglobin . ' g/dL' : 'Not tested' }}</dd>

                        <dt class="col-sm-5 text-muted">Next Scheduled Visit:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $ancVisit->next_visit_date ? $ancVisit->next_visit_date->format('d M Y') : 'Not scheduled' }}</dd>
                    </dl>
                </div>
            </div>

            <!-- Billing Info -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i> Charges &amp; Billing Status</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Consultation Fee:</dt>
                        <dd class="col-sm-7 fs-5 fw-bold text-success">${{ number_format($ancVisit->charges, 2) }}</dd>

                        <dt class="col-sm-5 text-muted">Payment Status:</dt>
                        <dd class="col-sm-7"><span class="badge {{ $ancVisit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($ancVisit->payment_status ?? 'unpaid') }}</span></dd>

                        <dt class="col-sm-5 text-muted">Linked Bill:</dt>
                        <dd class="col-sm-7">
                            @if($ancVisit->bill)
                            <a href="{{ route('bills.show', $ancVisit->bill_id) }}" class="fw-bold text-primary">#{{ $ancVisit->bill->bill_number }}</a>
                            @else
                            <span class="text-muted">Unbilled (Will appear in Billing Module)</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Fetal Assessment & Clinical Plan -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Fetal Assessment</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Fundal Height:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $ancVisit->fundal_height ? $ancVisit->fundal_height . ' cm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Heart Rate:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $ancVisit->fetal_heart_rate ? $ancVisit->fetal_heart_rate . ' bpm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Movement:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->fetal_movement ?: 'Normal' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Presentation:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->fetal_presentation ?: 'Cephalic' }}</dd>

                        <dt class="col-sm-5 text-muted">Attending Doctor:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->staff->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Attending Midwife:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->midwife->full_name ?? 'None' }}</dd>
                    </dl>
                </div>
            </div>

            <!-- Notes & Prescriptions -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-prescription text-secondary me-2"></i> Clinical Notes &amp; Treatment</h5>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-muted small">CLINICAL OBSERVATIONS:</h6>
                    <div class="p-3 bg-light rounded-3 mb-3">
                        {{ $ancVisit->clinical_notes ?: 'No specific clinical notes entered.' }}
                    </div>

                    <h6 class="fw-bold text-muted small">TREATMENT &amp; MEDICATIONS PRESCRIBED:</h6>
                    <div class="p-3 bg-light rounded-3">
                        {{ $ancVisit->treatment_prescribed ?: 'No medications prescribed.' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
BLADE;

// 9. ANC EDIT
$views['resources/views/maternity/anc/edit.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit ANC Visit: {{ $ancVisit->visit_number }}
            </h2>
            <p class="text-muted small mb-0">Mother: {{ $ancVisit->patient->full_name ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('maternity.anc.show', $ancVisit->id) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Visit
        </a>
    </div>

    <form method="POST" action="{{ route('maternity.anc.update', $ancVisit->id) }}">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Visit &amp; Maternal Vitals</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Visit Date</label>
                                <input type="date" name="visit_date" class="form-control" value="{{ old('visit_date', $ancVisit->visit_date ? $ancVisit->visit_date->toDateString() : '') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">G.A. (weeks)</label>
                                <input type="number" step="0.1" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks', $ancVisit->gestational_age_weeks) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Weight (kg)</label>
                                <input type="number" step="0.1" name="weight" class="form-control" value="{{ old('weight', $ancVisit->weight) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Systolic BP</label>
                                <input type="number" name="systolic_bp" class="form-control" value="{{ old('systolic_bp', $ancVisit->systolic_bp) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Diastolic BP</label>
                                <input type="number" name="diastolic_bp" class="form-control" value="{{ old('diastolic_bp', $ancVisit->diastolic_bp) }}">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Doctor</label>
                                <select name="staff_id" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('staff_id', $ancVisit->staff_id) == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Midwife</label>
                                <select name="midwife_id" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('midwife_id', $ancVisit->midwife_id) == $mw->id ? 'selected' : '' }}>{{ $mw->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Charges &amp; Schedule</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Charges ($)</label>
                                <input type="number" step="0.01" name="charges" class="form-control" value="{{ old('charges', $ancVisit->charges) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Next Visit Date</label>
                                <input type="date" name="next_visit_date" class="form-control" value="{{ old('next_visit_date', $ancVisit->next_visit_date ? $ancVisit->next_visit_date->toDateString() : '') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Fetal &amp; Lab Observations</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Fundal Height (cm)</label>
                                <input type="number" step="0.5" name="fundal_height" class="form-control" value="{{ old('fundal_height', $ancVisit->fundal_height) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">FHR (bpm)</label>
                                <input type="number" name="fetal_heart_rate" class="form-control" value="{{ old('fetal_heart_rate', $ancVisit->fetal_heart_rate) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Urine Protein</label>
                                <input type="text" name="urine_protein" class="form-control" value="{{ old('urine_protein', $ancVisit->urine_protein) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Urine Sugar</label>
                                <input type="text" name="urine_sugar" class="form-control" value="{{ old('urine_sugar', $ancVisit->urine_sugar) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Hb (g/dL)</label>
                                <input type="number" step="0.1" name="hemoglobin" class="form-control" value="{{ old('hemoglobin', $ancVisit->hemoglobin) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="clinical_notes" rows="3" class="form-control">{{ old('clinical_notes', $ancVisit->clinical_notes) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Treatment Prescribed</label>
                            <textarea name="treatment_prescribed" rows="3" class="form-control">{{ old('treatment_prescribed', $ancVisit->treatment_prescribed) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.anc.show', $ancVisit->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Update ANC Visit
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

// 10. DELIVERIES INDEX
$views['resources/views/maternity/deliveries/index.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby-carriage text-danger me-2"></i> Labour &amp; Delivery Log
            </h2>
            <p class="text-muted small mb-0">Record births, delivery procedures, attending surgical/midwife teams, newborn links</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
        <a href="{{ route('maternity.deliveries.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record New Delivery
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
            <form method="GET" action="{{ route('maternity.deliveries.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search delivery #, patient name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="delivery_type" class="form-select form-select-sm">
                        <option value="">All Delivery Types</option>
                        @foreach($deliveryTypes as $dt)
                        <option value="{{ $dt }}" {{ request('delivery_type') === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'delivery_type', 'date_from']))
                    <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>Delivery #</th>
                            <th>Mother Name</th>
                            <th>Date &amp; Time</th>
                            <th>Delivery Mode</th>
                            <th>Attending Doctor / Midwife</th>
                            <th>Blood Loss</th>
                            <th>Newborns</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $del)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="fw-bold text-success">
                                    {{ $del->delivery_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $del->patient->full_name ?? 'N/A' }}</div>
                                <div class="small">
                                    <a href="{{ route('maternity.mothers.show', $del->maternity_id) }}" class="text-muted text-decoration-none">
                                        <i class="fa-solid fa-link me-1"></i>{{ $del->maternity->maternity_number ?? 'Mat #' . $del->maternity_id }}
                                    </a>
                                </div>
                            </td>
                            <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                            <td class="small">
                                <div><i class="fa-solid fa-user-doctor me-1 text-muted"></i>{{ $del->attendingDoctor->full_name ?? '—' }}</div>
                                <div><i class="fa-solid fa-user-nurse me-1 text-muted"></i>{{ $del->attendingMidwife->full_name ?? '—' }}</div>
                            </td>
                            <td>{{ $del->blood_loss_ml ? $del->blood_loss_ml . ' ml' : '—' }}</td>
                            <td>
                                <span class="badge bg-primary">
                                    <i class="fa-solid fa-baby me-1"></i> {{ $del->newborns->count() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $del->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">
                                    {{ ucfirst($del->delivery_status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.deliveries.edit', $del->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-baby-carriage fa-2x mb-2 text-secondary d-block"></i>
                                No delivery records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($deliveries->hasPages())
            <div class="p-3 border-top">
                {{ $deliveries->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
BLADE;

// 11. DELIVERIES CREATE
$views['resources/views/maternity/deliveries/create.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby-carriage text-danger me-2"></i> Record Labour &amp; Delivery
            </h2>
            <p class="text-muted small mb-0">Record delivery details, surgical team, placenta delivery, complications</p>
        </div>
        <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Log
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

    <form method="POST" action="{{ route('maternity.deliveries.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Delivery Basics -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-person-pregnant text-danger me-2"></i> Mother &amp; Timing</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Maternity Case (Mother) <span class="text-danger">*</span></label>
                            <select name="maternity_id" class="form-select @error('maternity_id') is-invalid @enderror" required>
                                <option value="">-- Select Active Maternity Case --</option>
                                @foreach($maternities as $m)
                                <option value="{{ $m->id }}" {{ (old('maternity_id', $selectedMaternity->id ?? '') == $m->id) ? 'selected' : '' }}>
                                    {{ $m->maternity_number }} — {{ $m->patient->full_name ?? 'Patient' }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Labour Onset Time</label>
                                <input type="datetime-local" name="labour_start_time" class="form-control" value="{{ old('labour_start_time') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="delivery_date" class="form-control" value="{{ old('delivery_date', date('Y-m-d\TH:i')) }}" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Mode / Type <span class="text-danger">*</span></label>
                                <select name="delivery_type" class="form-select" required>
                                    @foreach($deliveryTypes as $dt)
                                    <option value="{{ $dt }}" {{ old('delivery_type') === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Outcome Status <span class="text-danger">*</span></label>
                                <select name="delivery_status" class="form-select" required>
                                    <option value="successful" {{ old('delivery_status', 'successful') === 'successful' ? 'selected' : '' }}>Successful</option>
                                    <option value="complicated" {{ old('delivery_status') === 'complicated' ? 'selected' : '' }}>Complicated</option>
                                    <option value="referred" {{ old('delivery_status') === 'referred' ? 'selected' : '' }}>Referred Out</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Admission (Optional)</label>
                            <select name="admission_id" class="form-select">
                                <option value="">-- None / Direct Delivery Room --</option>
                                @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id') == $adm->id ? 'selected' : '' }}>
                                    Adm #{{ $adm->id }} — {{ $adm->patient->full_name ?? 'Patient' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Attending Team -->
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users text-primary me-2"></i> Attending Medical Team</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Obstetrician / Doctor</label>
                                <select name="attending_doctor_id" class="form-select">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id') == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife</label>
                                <select name="attending_midwife_id" class="form-select">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id') == $mw->id ? 'selected' : '' }}>{{ $mw->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Anesthetist (if applicable)</label>
                            <select name="anesthetist_id" class="form-select">
                                <option value="">-- None / Local Anesthesia --</option>
                                @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ old('anesthetist_id') == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Surgical Details & Placenta -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-notes-medical text-danger me-2"></i> Clinical &amp; Perineal Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="episiotomy" value="1" id="episiotomy" {{ old('episiotomy') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="episiotomy">Episiotomy Performed</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Perineal Tear</label>
                                <select name="perineal_tear" class="form-select">
                                    <option value="None" {{ old('perineal_tear') === 'None' ? 'selected' : '' }}>None (Intact)</option>
                                    <option value="1st Degree" {{ old('perineal_tear') === '1st Degree' ? 'selected' : '' }}>1st Degree</option>
                                    <option value="2nd Degree" {{ old('perineal_tear') === '2nd Degree' ? 'selected' : '' }}>2nd Degree</option>
                                    <option value="3rd Degree" {{ old('perineal_tear') === '3rd Degree' ? 'selected' : '' }}>3rd Degree</option>
                                    <option value="4th Degree" {{ old('perineal_tear') === '4th Degree' ? 'selected' : '' }}>4th Degree</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Estimated Blood Loss (ml)</label>
                                <input type="number" min="0" max="5000" name="blood_loss_ml" class="form-control" value="{{ old('blood_loss_ml', 200) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Placenta Delivery Mode</label>
                                <select name="placenta_delivery_mode" class="form-select">
                                    <option value="Spontaneous" {{ old('placenta_delivery_mode') === 'Spontaneous' ? 'selected' : '' }}>Spontaneous / Controlled Traction</option>
                                    <option value="Manual Removal" {{ old('placenta_delivery_mode') === 'Manual Removal' ? 'selected' : '' }}>Manual Removal</option>
                                    <option value="Surgical / C-Section" {{ old('placenta_delivery_mode') === 'Surgical / C-Section' ? 'selected' : '' }}>Surgical (C-Section)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="placenta_complete" value="1" id="placenta_complete" {{ old('placenta_complete', 1) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-success" for="placenta_complete">Placenta &amp; Membranes Complete</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Complications (if any)</label>
                            <textarea name="complications" rows="2" class="form-control" placeholder="PPH, Shoulder dystocia, cord prolapse...">{{ old('complications') }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Delivery Procedure Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Detailed procedure description...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i> Delivery Charges</h5>
                    </div>
                    <div class="card-body">
                        <div>
                            <label class="form-label fw-semibold">Delivery / Theatre Fee ($)</label>
                            <input type="number" step="0.01" min="0" name="charges" class="form-control" value="{{ old('charges', '0.00') }}">
                            <div class="form-text small">Linked to Billing Module automatically</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Save Delivery Record
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

// 12. DELIVERIES SHOW
$views['resources/views/maternity/deliveries/show.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-baby-carriage text-success me-2"></i> Delivery: {{ $delivery->delivery_number }}
                </h2>
                <span class="badge {{ $delivery->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">
                    {{ ucfirst($delivery->delivery_status) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Mother: <strong>{{ $delivery->patient->full_name ?? 'N/A' }}</strong> | Delivery Date: {{ $delivery->delivery_date ? $delivery->delivery_date->format('d M Y, H:i') : 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
            <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-baby me-1"></i> Register Newborn for this Delivery
            </a>
            @endif
            <a href="{{ route('maternity.mothers.show', $delivery->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Case
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.deliveries.edit', $delivery->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
            </a>
            @endif
            <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Summary Details -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-notes-medical text-danger me-2"></i> Procedure Summary</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Delivery Type / Mode:</dt>
                        <dd class="col-sm-7 fw-bold"><span class="badge bg-light text-dark border fs-6">{{ $delivery->delivery_type }}</span></dd>

                        <dt class="col-sm-5 text-muted">Labour Start Time:</dt>
                        <dd class="col-sm-7">{{ $delivery->labour_start_time ? $delivery->labour_start_time->format('d M Y H:i') : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery Time:</dt>
                        <dd class="col-sm-7 fw-semibold text-danger">{{ $delivery->delivery_date ? $delivery->delivery_date->format('d M Y H:i') : 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Episiotomy:</dt>
                        <dd class="col-sm-7">{{ $delivery->episiotomy ? 'Yes' : 'No' }}</dd>

                        <dt class="col-sm-5 text-muted">Perineal Tear:</dt>
                        <dd class="col-sm-7">{{ $delivery->perineal_tear ?: 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Blood Loss (ml):</dt>
                        <dd class="col-sm-7 fw-bold">{{ $delivery->blood_loss_ml ? $delivery->blood_loss_ml . ' ml' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Placenta:</dt>
                        <dd class="col-sm-7">{{ $delivery->placenta_delivery_mode }} ({{ $delivery->placenta_complete ? 'Complete' : 'Incomplete' }})</dd>
                    </dl>
                </div>
            </div>

            <!-- Attending Team -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users text-primary me-2"></i> Attending Team &amp; Billing</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Obstetrician:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $delivery->attendingDoctor->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Midwife:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $delivery->attendingMidwife->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Anesthetist:</dt>
                        <dd class="col-sm-7">{{ $delivery->anesthetist->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery Charges:</dt>
                        <dd class="col-sm-7 fs-5 fw-bold text-success">${{ number_format($delivery->charges, 2) }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Newborns from this delivery -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Registered Newborns ({{ $delivery->newborns->count() }})</h5>
                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
                    <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-plus me-1"></i> Add Baby
                    </a>
                    @endif
                </div>
                <div class="card-body">
                    @forelse($delivery->newborns as $nb)
                    <div class="p-3 border rounded-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold fs-6 text-primary text-decoration-none">
                                    {{ $nb->newborn_number }} — {{ $nb->baby_name ?: 'Baby of ' . ($delivery->patient->full_name ?? 'Mother') }}
                                </a>
                                <div class="small text-muted mt-1">
                                    Gender: <strong>{{ ucfirst($nb->gender) }}</strong> | Weight: <strong>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : 'N/A' }}</strong> | Length: <strong>{{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : 'N/A' }}</strong>
                                </div>
                                <div class="small text-muted mt-1">
                                    APGAR (1m / 5m / 10m): <strong>{{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}</strong>
                                </div>
                            </div>
                            <span class="badge {{ $nb->health_badge }}">{{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}</span>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-baby fa-2x mb-2 text-secondary d-block"></i>
                        No newborn registered for this delivery yet.
                        <div class="mt-3">
                            <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-sm btn-primary">
                                Register Newborn Now
                            </a>
                        </div>
                    </div>
                    @endforelse

                    @if($delivery->complications)
                    <div class="alert alert-warning border-0 mt-3">
                        <strong>Complications:</strong> {{ $delivery->complications }}
                    </div>
                    @endif

                    @if($delivery->notes)
                    <div class="mt-3">
                        <h6 class="fw-bold small text-muted">PROCEDURE NOTES:</h6>
                        <div class="p-3 bg-white border rounded">{{ $delivery->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
BLADE;

// 13. DELIVERIES EDIT
$views['resources/views/maternity/deliveries/edit.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Delivery: {{ $delivery->delivery_number }}
            </h2>
            <p class="text-muted small mb-0">Mother: {{ $delivery->patient->full_name ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('maternity.deliveries.show', $delivery->id) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Delivery
        </a>
    </div>

    <form method="POST" action="{{ route('maternity.deliveries.update', $delivery->id) }}">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Delivery Info</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Labour Onset</label>
                                <input type="datetime-local" name="labour_start_time" class="form-control" value="{{ old('labour_start_time', $delivery->labour_start_time ? $delivery->labour_start_time->format('Y-m-d\TH:i') : '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Time</label>
                                <input type="datetime-local" name="delivery_date" class="form-control" value="{{ old('delivery_date', $delivery->delivery_date ? $delivery->delivery_date->format('Y-m-d\TH:i') : '') }}" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Type</label>
                                <select name="delivery_type" class="form-select">
                                    @foreach($deliveryTypes as $dt)
                                    <option value="{{ $dt }}" {{ old('delivery_type', $delivery->delivery_type) === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Outcome Status</label>
                                <select name="delivery_status" class="form-select">
                                    <option value="successful" {{ old('delivery_status', $delivery->delivery_status) === 'successful' ? 'selected' : '' }}>Successful</option>
                                    <option value="complicated" {{ old('delivery_status', $delivery->delivery_status) === 'complicated' ? 'selected' : '' }}>Complicated</option>
                                    <option value="referred" {{ old('delivery_status', $delivery->delivery_status) === 'referred' ? 'selected' : '' }}>Referred</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Attending Team</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Obstetrician</label>
                                <select name="attending_doctor_id" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id', $delivery->attending_doctor_id) == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Midwife</label>
                                <select name="attending_midwife_id" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id', $delivery->attending_midwife_id) == $mw->id ? 'selected' : '' }}>{{ $mw->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Anesthetist</label>
                            <select name="anesthetist_id" class="form-select">
                                <option value="">-- None --</option>
                                @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ old('anesthetist_id', $delivery->anesthetist_id) == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark">Clinical Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="episiotomy" value="1" id="episiotomy" {{ old('episiotomy', $delivery->episiotomy) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="episiotomy">Episiotomy Performed</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Perineal Tear</label>
                                <input type="text" name="perineal_tear" class="form-control" value="{{ old('perineal_tear', $delivery->perineal_tear) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Blood Loss (ml)</label>
                                <input type="number" name="blood_loss_ml" class="form-control" value="{{ old('blood_loss_ml', $delivery->blood_loss_ml) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Delivery Fee ($)</label>
                                <input type="number" step="0.01" name="charges" class="form-control" value="{{ old('charges', $delivery->charges) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Complications</label>
                            <textarea name="complications" rows="2" class="form-control">{{ old('complications', $delivery->complications) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $delivery->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.deliveries.show', $delivery->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Update Delivery
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

foreach ($views as $path => $content) {
    file_put_contents($path, $content);
    echo "Wrote $path\n";
}

