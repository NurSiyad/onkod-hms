@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Maternity Case: {{ $maternity->maternity_number }}
            </h2>
            <p class="text-muted small mb-0">Update pregnancy data, risk status, care assignments</p>
        </div>
        <a href="{{ route('maternity.mothers.show', $maternity->id) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Case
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

    <form method="POST" action="{{ route('maternity.mothers.update', $maternity->id) }}">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <!-- Mother & Care Team -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-user text-danger me-2"></i> Mother &amp; Care Team</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Patient (Mother)</label>
                            <input type="text" class="form-control" value="{{ $maternity->patient->full_name ?? 'N/A' }} ({{ $maternity->patient->phone ?? '' }})" disabled readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Admission</label>
                            <select name="admission_id" class="form-select select2">
                                <option value="">-- None / Outpatient --</option>
                                @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id', $maternity->admission_id) == $adm->id ? 'selected' : '' }}>
                                    Admission #{{ $adm->id }} — {{ $adm->patient->full_name ?? 'Patient' }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group', $maternity->blood_group) == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Case Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="active" {{ old('status', $maternity->status) === 'active' ? 'selected' : '' }}>Active (Under Care)</option>
                                    <option value="delivered" {{ old('status', $maternity->status) === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="aborted" {{ old('status', $maternity->status) === 'aborted' ? 'selected' : '' }}>Aborted</option>
                                    <option value="transferred" {{ old('status', $maternity->status) === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                    <option value="closed" {{ old('status', $maternity->status) === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor</label>
                                <select name="attending_doctor_id" class="form-select select2">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id', $maternity->attending_doctor_id) == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife</label>
                                <select name="attending_midwife_id" class="form-select select2">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id', $maternity->attending_midwife_id) == $mw->id ? 'selected' : '' }}>
                                        {{ $mw->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Obstetric History & Risk -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clipboard-list text-danger me-2"></i> Obstetric History &amp; Risk</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Gravida <span class="text-danger">*</span></label>
                                <input type="number" name="gravida" min="1" max="25" class="form-control" value="{{ old('gravida', $maternity->gravida) }}" required>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Para <span class="text-danger">*</span></label>
                                <input type="number" name="para" min="0" max="25" class="form-control" value="{{ old('para', $maternity->para) }}" required>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Abortions</label>
                                <input type="number" name="abortions" min="0" max="20" class="form-control" value="{{ old('abortions', $maternity->abortions) }}">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Living</label>
                                <input type="number" name="living_children" min="0" max="25" class="form-control" value="{{ old('living_children', $maternity->living_children) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LMP Date</label>
                                <input type="date" name="lmp" id="lmp_input" class="form-control" value="{{ old('lmp', $maternity->lmp ? $maternity->lmp->toDateString() : '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">EDD Date</label>
                                <input type="date" name="edd" id="edd_input" class="form-control" value="{{ old('edd', $maternity->edd ? $maternity->edd->toDateString() : '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">G.A. (wks)</label>
                                <input type="number" step="0.1" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks', $maternity->gestational_age_weeks) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Classification <span class="text-danger">*</span></label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_low" value="low" {{ old('risk_level', $maternity->risk_level) === 'low' ? 'checked' : '' }}>
                                    <label class="form-check-label text-success fw-semibold" for="risk_low">Low Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_moderate" value="moderate" {{ old('risk_level', $maternity->risk_level) === 'moderate' ? 'checked' : '' }}>
                                    <label class="form-check-label text-warning fw-semibold" for="risk_moderate">Moderate Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_high" value="high" {{ old('risk_level', $maternity->risk_level) === 'high' ? 'checked' : '' }}>
                                    <label class="form-check-label text-danger fw-semibold" for="risk_high">High Risk</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Factors</label>
                            <textarea name="risk_factors" rows="2" class="form-control">{{ old('risk_factors', $maternity->risk_factors) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $maternity->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.mothers.show', $maternity->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Update Maternity Case
            </button>
        </div>
    </form>
</div>
@endsection