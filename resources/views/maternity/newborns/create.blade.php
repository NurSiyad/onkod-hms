@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby text-primary me-2"></i> Register Newborn Baby(ies)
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

        {{-- Delivery link at top --}}
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-link text-primary me-2"></i> Delivery & Mother Link</h5>
            </div>
            <div class="card-body">
                <div class="mb-0">
                    <label class="form-label fw-semibold">Delivery Record <span class="text-danger">*</span></label>
                    <select name="delivery_id" class="form-select select2 @error('delivery_id') is-invalid @enderror" required>
                        <option value="">-- Select Delivery Record --</option>
                        @foreach($deliveries as $del)
                        <option value="{{ $del->id }}" {{ (old('delivery_id', $selectedDelivery->id ?? '') == $del->id) ? 'selected' : '' }}>
                            {{ $del->delivery_number }} — Mother: {{ $del->patient->full_name ?? 'Mother' }} ({{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '' }})
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Multi-baby repeater --}}
        <div id="babies-container">
            {{-- Template for JS cloning (hidden) --}}
            <template id="baby-template">
                <div class="baby-card card border-0 shadow-sm rounded-3 mb-4" data-index="__IDX__">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark baby-title">
                            <i class="fa-solid fa-baby text-primary me-2"></i> Baby #<span class="baby-num">__NUM__</span>
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-baby" style="display:none;">
                            <i class="fa-solid fa-times me-1"></i> Remove
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Baby Name (Optional)</label>
                                        <input type="text" name="babies[__IDX__][baby_name]" class="form-control" placeholder="e.g. Baby of Jane Doe">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                                        <select name="babies[__IDX__][gender]" class="form-select" required>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other / Ambiguous</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Birth Order</label>
                                        <select name="babies[__IDX__][birth_order]" class="form-select birth-order-select">
                                            <option value="1">1st born</option>
                                            <option value="2">2nd born</option>
                                            <option value="3">3rd born</option>
                                            <option value="4">4th born</option>
                                            <option value="5">5th born</option>
                                            <option value="6">6th born</option>
                                        </select>
                                        <div class="form-text small">For multiples: 1st, 2nd, 3rd born, etc.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Birth Condition</label>
                                        <select name="babies[__IDX__][birth_condition]" class="form-select birth-condition-select">
                                            <option value="Alive — Healthy" selected>Alive — Healthy</option>
                                            <option value="Alive — Sick / Requires Medical Attention">Alive — Sick / Requires Medical Attention</option>
                                            <option value="Stillborn — Born Without Signs of Life">Stillborn — Born Without Signs of Life</option>
                                            <option value="Other / Specify">Other / Specify</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 birth-condition-other-group" style="display:none;">
                                        <label class="form-label fw-semibold">Specify Condition</label>
                                        <input type="text" name="babies[__IDX__][birth_condition_other]" class="form-control" placeholder="Describe...">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Birth Date & Time <span class="text-danger">*</span></label>
                                        <input type="datetime-local" name="babies[__IDX__][birth_date_time]" class="form-control" value="{{ date('Y-m-d\TH:i') }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Gestational Age at Birth (wks)</label>
                                        <input type="number" step="0.1" min="20" max="45" name="babies[__IDX__][gestational_age_at_birth]" class="form-control" value="39.0">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Birth Weight (kg)</label>
                                        <input type="number" step="0.01" min="0" max="10" name="babies[__IDX__][birth_weight_kg]" class="form-control" placeholder="3.25">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Birth Length (cm)</label>
                                        <input type="number" step="0.1" min="0" max="70" name="babies[__IDX__][birth_length_cm]" class="form-control" placeholder="50.0">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Head Circumference (cm)</label>
                                        <input type="number" step="0.1" min="0" max="50" name="babies[__IDX__][head_circumference_cm]" class="form-control" placeholder="34.5">
                                    </div>
                                </div>

                                {{-- Create patient profile --}}
                                <div class="p-3 bg-light rounded-3 border create-patient-block">
                                    <div class="form-check">
                                        <input class="form-check-input create-patient-cb" type="checkbox" name="babies[__IDX__][create_patient]" value="1" id="create_patient___IDX__" checked>
                                        <label class="form-check-label fw-semibold text-dark" for="create_patient___IDX__">
                                            <i class="fa-solid fa-id-card text-success me-1"></i> Automatically Create Patient Record for Newborn
                                        </label>
                                    </div>
                                    <div class="form-text small text-muted mt-1">
                                        Creates a permanent patient ID linked to the mother for future pediatric care, immunizations, and billing.
                                        <span class="stillborn-note text-danger d-none"><strong>Disabled:</strong> Stillborn babies do not receive a patient profile.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                {{-- APGAR --}}
                                <div class="card border-0 bg-light rounded-3 mb-3">
                                    <div class="card-header bg-transparent py-2">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-heart-circle-bolt text-danger me-2"></i> APGAR Scores</h6>
                                    </div>
                                    <div class="card-body py-2">
                                        <div class="row g-3 mb-2">
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold small">1 Min (0-10)</label>
                                                <input type="number" min="0" max="10" name="babies[__IDX__][apgar_score_1min]" class="form-control form-control-sm" value="8">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold small">5 Min (0-10)</label>
                                                <input type="number" min="0" max="10" name="babies[__IDX__][apgar_score_5min]" class="form-control form-control-sm" value="9">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold small">10 Min (0-10)</label>
                                                <input type="number" min="0" max="10" name="babies[__IDX__][apgar_score_10min]" class="form-control form-control-sm" value="10">
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Cry at Birth</label>
                                                <select name="babies[__IDX__][cry_status]" class="form-select form-select-sm">
                                                    <option value="Immediate Vigorous" selected>Immediate Vigorous Cry</option>
                                                    <option value="Delayed Cry">Delayed Cry</option>
                                                    <option value="Weak / Whimpering">Weak / Whimpering</option>
                                                    <option value="No Cry / Apneic">No Cry / Apneic</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end pb-1">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="babies[__IDX__][resuscitation_done]" value="1" id="resuscitation___IDX__">
                                                    <label class="form-check-label fw-semibold small" for="resuscitation___IDX__">Resuscitation Required</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Health Status <span class="text-danger">*</span></label>
                                    <select name="babies[__IDX__][health_status]" class="form-select health-status-select" required>
                                        <option value="healthy" selected>Healthy</option>
                                        <option value="in_nicu">Transferred to NICU</option>
                                        <option value="under_observation">Under Observation</option>
                                        <option value="critical">Critical</option>
                                        <option value="deceased">Deceased</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Birth Vaccines Given</label>
                                    <input type="text" name="babies[__IDX__][vaccines_given]" class="form-control" value="BCG, OPV-0, Hepatitis B" placeholder="e.g. BCG, OPV 0, Hep B">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Congenital / Birth Defects (if any)</label>
                                    <textarea name="babies[__IDX__][birth_defects]" rows="2" class="form-control" placeholder="None detected..."></textarea>
                                </div>

                                <div>
                                    <label class="form-label fw-semibold">Clinical Notes</label>
                                    <textarea name="babies[__IDX__][clinical_notes]" rows="2" class="form-control" placeholder="Pediatric examination observations..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Initial Baby 1 card (rendered statically) --}}
            <div class="baby-card card border-0 shadow-sm rounded-3 mb-4" data-index="0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark baby-title">
                        <i class="fa-solid fa-baby text-primary me-2"></i> Baby #<span class="baby-num">1</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-baby" style="display:none;">
                        <i class="fa-solid fa-times me-1"></i> Remove
                    </button>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Baby Name (Optional)</label>
                                    <input type="text" name="babies[0][baby_name]" class="form-control" value="{{ old('babies.0.baby_name') }}" placeholder="e.g. Baby of Jane Doe">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                                    <select name="babies[0][gender]" class="form-select" required>
                                        <option value="male" {{ old('babies.0.gender') === 'male' ? 'selected' : '' }}>Male</option>
                                        <option value="female" {{ old('babies.0.gender') === 'female' ? 'selected' : '' }}>Female</option>
                                        <option value="other" {{ old('babies.0.gender') === 'other' ? 'selected' : '' }}>Other / Ambiguous</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Birth Order</label>
                                    <select name="babies[0][birth_order]" class="form-select birth-order-select">
                                        @for($i = 1; $i <= 6; $i++)
                                        <option value="{{ $i }}" {{ old('babies.0.birth_order', 1) == $i ? 'selected' : '' }}>
                                            {{ $i }}{{ $i === 1 ? 'st' : ($i === 2 ? 'nd' : ($i === 3 ? 'rd' : 'th')) }} born
                                        </option>
                                        @endfor
                                    </select>
                                    <div class="form-text small">For multiples: 1st, 2nd, 3rd born, etc.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Birth Condition</label>
                                    <select name="babies[0][birth_condition]" id="birth_condition_0" class="form-select birth-condition-select">
                                        <option value="Alive — Healthy" {{ old('babies.0.birth_condition', 'Alive — Healthy') === 'Alive — Healthy' ? 'selected' : '' }}>Alive — Healthy</option>
                                        <option value="Alive — Sick / Requires Medical Attention" {{ old('babies.0.birth_condition') === 'Alive — Sick / Requires Medical Attention' ? 'selected' : '' }}>Alive — Sick / Requires Medical Attention</option>
                                        <option value="Stillborn — Born Without Signs of Life" {{ old('babies.0.birth_condition') === 'Stillborn — Born Without Signs of Life' ? 'selected' : '' }}>Stillborn — Born Without Signs of Life</option>
                                        <option value="Other / Specify" {{ old('babies.0.birth_condition') === 'Other / Specify' ? 'selected' : '' }}>Other / Specify</option>
                                    </select>
                                </div>
                                <div class="col-md-4 birth-condition-other-group" style="display:{{ old('babies.0.birth_condition') === 'Other / Specify' ? 'block' : 'none' }};">
                                    <label class="form-label fw-semibold">Specify Condition</label>
                                    <input type="text" name="babies[0][birth_condition_other]" class="form-control" value="{{ old('babies.0.birth_condition_other') }}" placeholder="Describe...">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Birth Date & Time <span class="text-danger">*</span></label>
                                    <input type="datetime-local" name="babies[0][birth_date_time]" class="form-control" value="{{ old('babies.0.birth_date_time', date('Y-m-d\TH:i')) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Gestational Age at Birth (wks)</label>
                                    <input type="number" step="0.1" min="20" max="45" name="babies[0][gestational_age_at_birth]" class="form-control" value="{{ old('babies.0.gestational_age_at_birth', '39.0') }}">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Birth Weight (kg)</label>
                                    <input type="number" step="0.01" min="0" max="10" name="babies[0][birth_weight_kg]" class="form-control" value="{{ old('babies.0.birth_weight_kg') }}" placeholder="3.25">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Birth Length (cm)</label>
                                    <input type="number" step="0.1" min="0" max="70" name="babies[0][birth_length_cm]" class="form-control" value="{{ old('babies.0.birth_length_cm') }}" placeholder="50.0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Head Circumference (cm)</label>
                                    <input type="number" step="0.1" min="0" max="50" name="babies[0][head_circumference_cm]" class="form-control" value="{{ old('babies.0.head_circumference_cm') }}" placeholder="34.5">
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 border create-patient-block">
                                <div class="form-check">
                                    <input class="form-check-input create-patient-cb" type="checkbox" name="babies[0][create_patient]" value="1" id="create_patient_0" {{ old('babies.0.create_patient', 1) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold text-dark" for="create_patient_0">
                                        <i class="fa-solid fa-id-card text-success me-1"></i> Automatically Create Patient Record for Newborn
                                    </label>
                                </div>
                                <div class="form-text small text-muted mt-1">
                                    Creates a permanent patient ID linked to the mother for future pediatric care, immunizations, and billing.
                                    <span class="stillborn-note text-danger d-none"><strong>Disabled:</strong> Stillborn babies do not receive a patient profile.</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card border-0 bg-light rounded-3 mb-3">
                                <div class="card-header bg-transparent py-2">
                                    <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-heart-circle-bolt text-danger me-2"></i> APGAR Scores</h6>
                                </div>
                                <div class="card-body py-2">
                                    <div class="row g-3 mb-2">
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">1 Min (0-10)</label>
                                            <input type="number" min="0" max="10" name="babies[0][apgar_score_1min]" class="form-control form-control-sm" value="{{ old('babies.0.apgar_score_1min', 8) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">5 Min (0-10)</label>
                                            <input type="number" min="0" max="10" name="babies[0][apgar_score_5min]" class="form-control form-control-sm" value="{{ old('babies.0.apgar_score_5min', 9) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">10 Min (0-10)</label>
                                            <input type="number" min="0" max="10" name="babies[0][apgar_score_10min]" class="form-control form-control-sm" value="{{ old('babies.0.apgar_score_10min', 10) }}">
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Cry at Birth</label>
                                            <select name="babies[0][cry_status]" class="form-select form-select-sm">
                                                <option value="Immediate Vigorous" {{ old('babies.0.cry_status', 'Immediate Vigorous') === 'Immediate Vigorous' ? 'selected' : '' }}>Immediate Vigorous Cry</option>
                                                <option value="Delayed Cry" {{ old('babies.0.cry_status') === 'Delayed Cry' ? 'selected' : '' }}>Delayed Cry</option>
                                                <option value="Weak / Whimpering" {{ old('babies.0.cry_status') === 'Weak / Whimpering' ? 'selected' : '' }}>Weak / Whimpering</option>
                                                <option value="No Cry / Apneic" {{ old('babies.0.cry_status') === 'No Cry / Apneic' ? 'selected' : '' }}>No Cry / Apneic</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 d-flex align-items-end pb-1">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="babies[0][resuscitation_done]" value="1" id="resuscitation_0" {{ old('babies.0.resuscitation_done') ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold small" for="resuscitation_0">Resuscitation Required</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Health Status <span class="text-danger">*</span></label>
                                <select name="babies[0][health_status]" class="form-select health-status-select" required>
                                    <option value="healthy" {{ old('babies.0.health_status', 'healthy') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                                    <option value="in_nicu" {{ old('babies.0.health_status') === 'in_nicu' ? 'selected' : '' }}>Transferred to NICU</option>
                                    <option value="under_observation" {{ old('babies.0.health_status') === 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                                    <option value="critical" {{ old('babies.0.health_status') === 'critical' ? 'selected' : '' }}>Critical</option>
                                    <option value="deceased" {{ old('babies.0.health_status') === 'deceased' ? 'selected' : '' }}>Deceased</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Birth Vaccines Given</label>
                                <input type="text" name="babies[0][vaccines_given]" class="form-control" value="{{ old('babies.0.vaccines_given', 'BCG, OPV-0, Hepatitis B') }}" placeholder="e.g. BCG, OPV 0, Hep B">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Congenital / Birth Defects (if any)</label>
                                <textarea name="babies[0][birth_defects]" rows="2" class="form-control" placeholder="None detected...">{{ old('babies.0.birth_defects') }}</textarea>
                            </div>

                            <div>
                                <label class="form-label fw-semibold">Clinical Notes</label>
                                <textarea name="babies[0][clinical_notes]" rows="2" class="form-control" placeholder="Pediatric examination observations...">{{ old('babies.0.clinical_notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-2 mb-4">
            <button type="button" id="add-baby-btn" class="btn btn-outline-primary">
                <i class="fa-solid fa-plus me-1"></i> Add Another Baby
            </button>
            <div class="d-flex gap-2">
                <a href="{{ route('maternity.newborns.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                    <i class="fa-solid fa-save me-1"></i> Save Newborn Record(s)
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    var babyCount = 1;

    // Birth condition toggle for the initial static baby
    bindBabyEvents($('.baby-card[data-index="0"]'));

    // Add another baby
    $('#add-baby-btn').on('click', function() {
        var idx = babyCount;
        var num = babyCount + 1;
        babyCount++;

        var template = document.getElementById('baby-template').innerHTML;
        template = template.replace(/__IDX__/g, idx).replace(/__NUM__/g, num);

        var $newCard = $(template);
        $('#babies-container').append($newCard);

        // Auto-set birth order to match position
        $newCard.find('.birth-order-select').val(num > 6 ? 6 : num);

        bindBabyEvents($newCard);
        updateRemoveButtons();
        updateCardTitles();
    });

    // Remove baby (delegated)
    $('#babies-container').on('click', '.remove-baby', function() {
        var $card = $(this).closest('.baby-card');
        $card.remove();
        babyCount--;
        updateRemoveButtons();
        updateCardTitles();
    });

    function bindBabyEvents($card) {
        $card.find('.birth-condition-select').on('change', function() {
            var val = $(this).val();
            var $otherGroup = $card.find('.birth-condition-other-group');
            var $createPatientCb = $card.find('.create-patient-cb');
            var $createPatientBlock = $card.find('.create-patient-block');
            var $stillbornNote = $card.find('.stillborn-note');
            var $healthStatus = $card.find('.health-status-select');
            var $cryStatus = $card.find('select[name$="[cry_status]"]');

            if (val === 'Other / Specify') {
                $otherGroup.slideDown(150);
            } else {
                $otherGroup.slideUp(150);
                $otherGroup.find('input').val('');
            }

            if (val === 'Stillborn — Born Without Signs of Life') {
                $createPatientCb.prop('checked', false).prop('disabled', true);
                $stillbornNote.removeClass('d-none');
                $createPatientBlock.addClass('bg-warning-subtle border-warning');
                $healthStatus.val('deceased');
                $cryStatus.val('No Cry / Apneic');
            } else {
                $createPatientCb.prop('disabled', false);
                $stillbornNote.addClass('d-none');
                $createPatientBlock.removeClass('bg-warning-subtle border-warning');
                if ($healthStatus.val() === 'deceased') {
                    $healthStatus.val('healthy');
                }
                if ($cryStatus.val() === 'No Cry / Apneic') {
                    $cryStatus.val('Immediate Vigorous');
                }
            }
        });
    }

    function updateRemoveButtons() {
        var $cards = $('.baby-card');
        $cards.find('.remove-baby').each(function(i) {
            if ($cards.length > 1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    function updateCardTitles() {
        $('.baby-card').each(function(i) {
            $(this).find('.baby-num').text(i + 1);
        });
    }
});
</script>
@endpush
@endsection
