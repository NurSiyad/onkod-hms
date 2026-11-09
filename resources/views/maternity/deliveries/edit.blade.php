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
                                <select name="attending_doctor_id" class="form-select select2">
                                    <option value="">-- None --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id', $delivery->attending_doctor_id) == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Midwife</label>
                                <select name="attending_midwife_id" class="form-select select2">
                                    <option value="">-- None --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id', $delivery->attending_midwife_id) == $mw->id ? 'selected' : '' }}>{{ $mw->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Anesthetist</label>
                            <select name="anesthetist_id" class="form-select select2">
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
                                {{-- Repair Status — shown only when episiotomy is checked (#11) --}}
                                <div id="episiotomy_repair_group" class="mt-2" style="display:{{ old('episiotomy', $delivery->episiotomy) ? 'block' : 'none' }};">
                                    <label class="form-label fw-semibold small mb-1">Repair Status</label>
                                    <select name="episiotomy_repair_status" id="episiotomy_repair_status" class="form-select form-select-sm" {{ old('episiotomy', $delivery->episiotomy) ? '' : 'disabled' }}>
                                        <option value="" {{ old('episiotomy_repair_status', $delivery->episiotomy_repair_status) === null ? 'selected' : '' }}>-- Select Repair Status --</option>
                                        <option value="Repair" {{ old('episiotomy_repair_status', $delivery->episiotomy_repair_status) === 'Repair' ? 'selected' : '' }}>Repair</option>
                                        <option value="Non-repair" {{ old('episiotomy_repair_status', $delivery->episiotomy_repair_status) === 'Non-repair' ? 'selected' : '' }}>Non-repair</option>
                                    </select>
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