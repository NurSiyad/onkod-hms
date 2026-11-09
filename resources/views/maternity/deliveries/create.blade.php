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
                            <select name="maternity_id" class="form-select select2 @error('maternity_id') is-invalid @enderror" required>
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
                            <select name="admission_id" class="form-select select2">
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
                                <select name="attending_doctor_id" class="form-select select2">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id') == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife</label>
                                <select name="attending_midwife_id" class="form-select select2">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id') == $mw->id ? 'selected' : '' }}>{{ $mw->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Anesthetist (if applicable)</label>
                            <select name="anesthetist_id" class="form-select select2">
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
                                {{-- Repair Status — shown only when episiotomy is checked (#11) --}}
                                <div id="episiotomy_repair_group" class="mt-2" style="display:{{ old('episiotomy') ? 'block' : 'none' }};">
                                    <label class="form-label fw-semibold small mb-1">Repair Status</label>
                                    <select name="episiotomy_repair_status" id="episiotomy_repair_status" class="form-select form-select-sm" {{ old('episiotomy') ? '' : 'disabled' }}>
                                        <option value="">-- Select Repair Status --</option>
                                        <option value="Repair" {{ old('episiotomy_repair_status') === 'Repair' ? 'selected' : '' }}>Repair</option>
                                        <option value="Non-repair" {{ old('episiotomy_repair_status') === 'Non-repair' ? 'selected' : '' }}>Non-repair</option>
                                    </select>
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

@push('scripts')
<script>
$(document).ready(function() {
    // Toggle episiotomy repair status when checkbox changes (#11)
    $('#episiotomy').on('change', function() {
        if ($(this).is(':checked')) {
            $('#episiotomy_repair_group').slideDown(150);
            $('#episiotomy_repair_status').prop('disabled', false);
        } else {
            $('#episiotomy_repair_group').slideUp(150);
            $('#episiotomy_repair_status').val('').prop('disabled', true);
        }
    });
});
</script>
@endpush
@endsection