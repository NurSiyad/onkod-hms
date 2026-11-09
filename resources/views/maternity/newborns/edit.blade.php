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

                        {{-- Birth Order & Condition (#10) --}}
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Birth Order</label>
                                <select name="birth_order" class="form-select">
                                    @for($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" {{ old('birth_order', $newborn->birth_order ?? 1) == $i ? 'selected' : '' }}>
                                        {{ $i }}{{ $i === 1 ? 'st' : ($i === 2 ? 'nd' : ($i === 3 ? 'rd' : 'th')) }} born
                                    </option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Birth Condition</label>
                                <select name="birth_condition" id="birth_condition" class="form-select">
                                    <option value="Alive — Healthy" {{ old('birth_condition', $newborn->birth_condition) === 'Alive — Healthy' || old('birth_condition', $newborn->birth_condition) === 'Alive-Healthy' ? 'selected' : '' }}>Alive — Healthy</option>
                                    <option value="Alive — Sick / Requires Medical Attention" {{ old('birth_condition', $newborn->birth_condition) === 'Alive — Sick / Requires Medical Attention' || old('birth_condition', $newborn->birth_condition) === 'Alive-Distressed' || old('birth_condition', $newborn->birth_condition) === 'Alive-Needs Resuscitation' ? 'selected' : '' }}>Alive — Sick / Requires Medical Attention</option>
                                    <option value="Stillborn — Born Without Signs of Life" {{ old('birth_condition', $newborn->birth_condition) === 'Stillborn — Born Without Signs of Life' || str_starts_with(old('birth_condition', $newborn->birth_condition ?? ''), 'Still') ? 'selected' : '' }}>Stillborn — Born Without Signs of Life</option>
                                    <option value="Other / Specify" {{ old('birth_condition', $newborn->birth_condition) === 'Other / Specify' || old('birth_condition', $newborn->birth_condition) === 'Other' ? 'selected' : '' }}>Other / Specify</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="birth_condition_other_group" style="display:{{ old('birth_condition', $newborn->birth_condition) === 'Other / Specify' || old('birth_condition', $newborn->birth_condition) === 'Other' ? 'block' : 'none' }};">
                                <label class="form-label fw-semibold">Specify Condition</label>
                                <input type="text" name="birth_condition_other" class="form-control" value="{{ old('birth_condition_other', $newborn->birth_condition_other) }}" placeholder="Describe...">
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

@push('scripts')
<script>
$(document).ready(function() {
    // Toggle birth condition "Other" text field (#10)
    $('#birth_condition').on('change', function() {
        var val = $(this).val();
        if (val === 'Other / Specify' || val === 'Other') {
            $('#birth_condition_other_group').slideDown(150);
        } else {
            $('#birth_condition_other_group').slideUp(150);
            $('input[name="birth_condition_other"]').val('');
        }
        if (val === 'Stillborn — Born Without Signs of Life') {
            $('select[name="health_status"]').val('deceased');
        }
    });
});
</script>
@endpush
@endsection