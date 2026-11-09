@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-person-pregnant text-danger me-2"></i> Register New Maternity Case
            </h2>
            <p class="text-muted small mb-0">Create mother profile, baseline obstetric history, risk assessment</p>
        </div>
        <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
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

    <form method="POST" action="{{ route('maternity.mothers.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Mother & Admission Details -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-user text-danger me-2"></i> Mother Identification</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Patient (Mother) <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror" required>
                                <option value="">-- Select Female Patient --</option>
                                @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->full_name }} (DOB: {{ $p->dob ?? 'N/A' }} | Phone: {{ $p->phone ?? 'N/A' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Inpatient Admission (Optional)</label>
                            <select name="admission_id" class="form-select select2">
                                <option value="">-- None / Outpatient --</option>
                                @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id') == $adm->id ? 'selected' : '' }}>
                                    Admission #{{ $adm->id }} — {{ $adm->patient->full_name ?? 'Patient' }} (Ward/Bed: {{ $adm->bed->bed_number ?? 'N/A' }})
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
                                    <option value="{{ $bg }}" {{ old('blood_group') == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Case Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Under Care)</option>
                                    <option value="delivered" {{ old('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="aborted" {{ old('status') === 'aborted' ? 'selected' : '' }}>Aborted</option>
                                    <option value="transferred" {{ old('status') === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                    <option value="closed" {{ old('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor / Obstetrician</label>
                                <select name="attending_doctor_id" class="form-select select2">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id') == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name }} ({{ $doc->designation }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Primary Midwife / Nurse</label>
                                <select name="attending_midwife_id" class="form-select select2">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id') == $mw->id ? 'selected' : '' }}>
                                        {{ $mw->full_name }} ({{ $mw->designation }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Obstetric Profile & Risk Assessment -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clipboard-list text-danger me-2"></i> Obstetric History &amp; Risk</h5>
                    </div>
                    <div class="card-body">
                        <!-- Gravida / Para / Abortions / Living -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Gravida <span class="text-danger">*</span></label>
                                <input type="number" name="gravida" min="1" max="25" class="form-control" value="{{ old('gravida', 1) }}" required>
                                <div class="form-text small">Total Pregnancies</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Para <span class="text-danger">*</span></label>
                                <input type="number" name="para" min="0" max="25" class="form-control" value="{{ old('para', 0) }}" required>
                                <div class="form-text small">Births >20 wks</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Abortions</label>
                                <input type="number" name="abortions" min="0" max="20" class="form-control" value="{{ old('abortions', 0) }}">
                                <div class="form-text small">Miscarriage/Termination</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Living</label>
                                <input type="number" name="living_children" min="0" max="25" class="form-control" value="{{ old('living_children', 0) }}">
                                <div class="form-text small">Living Children</div>
                            </div>
                        </div>

                        <!-- LMP & EDD -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LMP Date</label>
                                <input type="date" name="lmp" id="lmp_input" class="form-control" value="{{ old('lmp') }}">
                                <div class="form-text small">Last Menstrual Period</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">EDD Date</label>
                                <input type="date" name="edd" id="edd_input" class="form-control" value="{{ old('edd') }}">
                                <div class="form-text small">Est. Due Date (Auto +280d)</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Baseline G.A. (wks)</label>
                                <input type="number" step="0.1" min="0" max="45" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks') }}" placeholder="e.g. 12.5">
                            </div>
                        </div>

                        <!-- Risk Assessment -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Classification <span class="text-danger">*</span></label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_low" value="low" {{ old('risk_level', 'low') === 'low' ? 'checked' : '' }}>
                                    <label class="form-check-label text-success fw-semibold" for="risk_low">Low Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_moderate" value="moderate" {{ old('risk_level') === 'moderate' ? 'checked' : '' }}>
                                    <label class="form-check-label text-warning fw-semibold" for="risk_moderate">Moderate Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_high" value="high" {{ old('risk_level') === 'high' ? 'checked' : '' }}>
                                    <label class="form-check-label text-danger fw-semibold" for="risk_high">High Risk</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Factors / Medical Alert</label>
                            <textarea name="risk_factors" rows="2" class="form-control" placeholder="e.g., Previous C-section, Gestational Diabetes, Pre-eclampsia, Rh Negative...">{{ old('risk_factors') }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="General clinical and maternity notes...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Save Maternity Record
            </button>
        </div>
    </form>
</div>

<script>
document.getElementById('lmp_input')?.addEventListener('change', function() {
    const lmpVal = this.value;
    if (lmpVal && !document.getElementById('edd_input').value) {
        const d = new Date(lmpVal);
        d.setDate(d.getDate() + 280);
        document.getElementById('edd_input').value = d.toISOString().split('T')[0];
    }
});
</script>
@endsection