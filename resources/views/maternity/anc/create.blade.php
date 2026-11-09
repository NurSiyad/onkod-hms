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
                            <select name="maternity_id" class="form-select select2 @error('maternity_id') is-invalid @enderror" required>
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
                                <select name="staff_id" class="form-select select2">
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
                                <select name="midwife_id" class="form-select select2">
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