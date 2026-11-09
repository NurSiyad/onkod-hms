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
                                <select name="staff_id" class="form-select select2">
                                    <option value="">-- None --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('staff_id', $ancVisit->staff_id) == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Midwife</label>
                                <select name="midwife_id" class="form-select select2">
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