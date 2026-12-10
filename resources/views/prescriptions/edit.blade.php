@extends('layouts.app')

@section('content')
<style>
    /* Prevent table-responsive from clipping Select2 dropdowns */
    #rx-items-wrapper {
        overflow: visible !important;
    }
    .rx-item-row .select2-container {
        width: 100% !important;
    }
</style>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-prescription text-danger me-2"></i> Edit Prescription</h2>
        <a href="{{ route('prescriptions.index') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('prescriptions.update', $prescription) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select select2 @error('patient_id') is-invalid @enderror" required>
                            <option value="">Select Patient...</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id', $prescription->patient_id) == $p->id ? 'selected' : '' }}>
                                    {{ $p->first_name }} {{ $p->last_name ?? '' }} (ID: PT-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Doctor <span class="text-danger">*</span></label>
                        <select name="staff_id" class="form-select select2 @error('staff_id') is-invalid @enderror" required>
                            <option value="">Select Doctor...</option>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" {{ old('staff_id', $prescription->staff_id) == $d->id ? 'selected' : '' }}>
                                    {{ $d->first_name }} {{ $d->last_name ?? '' }} @if($d->specialization) — {{ $d->specialization }} @endif
                                </option>
                            @endforeach
                        </select>
                        @error('staff_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Linked Appointment <span class="text-muted">(Optional)</span></label>
                        <select name="appointment_id" class="form-select select2">
                            <option value="">None</option>
                            @foreach($appointments as $apt)
                                <option value="{{ $apt->id }}" {{ old('appointment_id', $prescription->appointment_id) == $apt->id ? 'selected' : '' }}>
                                    APT-{{ $apt->id }} — {{ $apt->patient->first_name }} {{ $apt->patient->last_name ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Prescribed Date <span class="text-danger">*</span></label>
                        <input type="date" name="prescribed_date" class="form-control @error('prescribed_date') is-invalid @enderror" value="{{ old('prescribed_date', $prescription->prescribed_date ? $prescription->prescribed_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                        @error('prescribed_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Medications &amp; Dosage <span class="text-danger">*</span></label>

                        @if($prescription->items->count() > 0)
                        {{-- ── STRUCTURED TABLE (pre-populated from existing prescription_items) ── --}}
                        <div class="table-responsive border rounded-3 mb-2" id="rx-items-wrapper">
                            <table class="table table-bordered table-hover align-middle mb-0" id="rx-items-table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:42px;" class="text-center text-muted fw-semibold">#</th>
                                        <th style="min-width:200px;">Medication</th>
                                        <th style="width:130px;">Quantity</th>
                                        <th style="width:170px;">Frequency</th>
                                        <th style="min-width:190px;">Route / Instruction</th>
                                        <th style="width:42px;" class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="rx-items-body">
                                    @foreach($prescription->items as $rxItem)
                                    @php
                                        $idx = $loop->index;
                                        // Detect if this item's frequency matches a preset
                                        $presets = ['OD — Once Daily','BD — Twice Daily','TID — Three Times Daily','QID — Four Times Daily','SOS / PRN — As Needed','Weekly'];
                                        $isCustomFreq = $rxItem->frequency && !in_array($rxItem->frequency, $presets);
                                    @endphp
                                    <tr class="rx-item-row">
                                        <td class="text-center text-muted rx-row-num fw-semibold">{{ $loop->iteration }}</td>
                                        <td>
                                            <input type="hidden" name="items[{{ $idx }}][medicine_id]" class="rx-med-id" value="{{ $rxItem->medicine_id ?? '' }}">
                                            <select class="form-select form-select-sm rx-med-select" name="items[{{ $idx }}][medication_select]" autocomplete="off">
                                                <option value="">Search medicine...</option>
                                                @foreach($medicines as $med)
                                                    <option value="{{ $med->id }}" data-name="{{ $med->name }}" {{ $rxItem->medicine_id == $med->id ? 'selected' : '' }}>{{ $med->name }} (Stock: {{ $med->stock }})</option>
                                                @endforeach
                                                <option value="_custom" {{ !$rxItem->medicine_id ? 'selected' : '' }}>— Enter custom name —</option>
                                            </select>
                                            <input type="text" class="form-control form-control-sm mt-1 rx-med-custom {{ !$rxItem->medicine_id ? '' : 'd-none' }}" name="items[{{ $idx }}][medication_name]" placeholder="Type medication name..." maxlength="200" value="{{ $rxItem->medication_name }}">
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm" name="items[{{ $idx }}][quantity]" placeholder="e.g. 20 tablets" maxlength="100" value="{{ $rxItem->quantity ?? '' }}"></td>
                                        <td>
                                            <select class="form-select form-select-sm rx-freq-select" name="items[{{ $idx }}][frequency]">
                                                <option value="">Select...</option>
                                                <option value="OD — Once Daily" {{ $rxItem->frequency === 'OD — Once Daily' ? 'selected' : '' }}>OD — Once Daily</option>
                                                <option value="BD — Twice Daily" {{ $rxItem->frequency === 'BD — Twice Daily' ? 'selected' : '' }}>BD — Twice Daily</option>
                                                <option value="TID — Three Times Daily" {{ $rxItem->frequency === 'TID — Three Times Daily' ? 'selected' : '' }}>TID — Three Times Daily</option>
                                                <option value="QID — Four Times Daily" {{ $rxItem->frequency === 'QID — Four Times Daily' ? 'selected' : '' }}>QID — Four Times Daily</option>
                                                <option value="SOS / PRN — As Needed" {{ $rxItem->frequency === 'SOS / PRN — As Needed' ? 'selected' : '' }}>SOS / PRN — As Needed</option>
                                                <option value="Weekly" {{ $rxItem->frequency === 'Weekly' ? 'selected' : '' }}>Weekly</option>
                                                <option value="_custom" {{ $isCustomFreq ? 'selected' : '' }}>Custom...</option>
                                            </select>
                                            <input type="text" class="form-control form-control-sm mt-1 rx-freq-custom {{ $isCustomFreq ? '' : 'd-none' }}" placeholder="Enter frequency..." maxlength="100" value="{{ $isCustomFreq ? $rxItem->frequency : '' }}">
                                        </td>
                                        @php
                                            $stdRoutes = ['Oral', 'IV', 'IM', 'SC', 'Topical', 'Inhalation', 'Sublingual', 'Rectal', 'Ophthalmic', 'Otic', 'Nasal', 'Transdermal'];
                                            $currRoute = $rxItem->route_instruction ?? '';
                                            $isCustomRoute = !empty($currRoute) && !in_array($currRoute, $stdRoutes);
                                        @endphp
                                        <td>
                                            <select class="form-select form-select-sm rx-route-select" name="items[{{ $idx }}][route_instruction]">
                                                <option value="">Select route...</option>
                                                @foreach($stdRoutes as $rt)
                                                    <option value="{{ $rt }}" {{ $currRoute === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                                                @endforeach
                                                @if($isCustomRoute)
                                                    <option value="{{ $currRoute }}" selected>{{ $currRoute }} (Historical)</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger rx-remove-row" title="Remove row"><i class="fa-solid fa-times"></i></button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <button type="button" id="rx-add-row" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-plus me-1"></i> Add Medication Row
                            </button>
                            <span class="text-muted small">Add one row per medication.</span>
                        </div>
                        <input type="hidden" name="medicines_list" id="rx-medicines-list-hidden">

                        @else
                        {{-- ── LEGACY FREE-TEXT FALLBACK (historical prescription — do not auto-parse) ── --}}
                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center gap-2 mb-2 text-primary fw-semibold">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                    <span>Legacy Prescription / Free-Text Medicines</span>
                                </div>
                                <p class="text-muted small mb-2">
                                    This prescription was created using free-text medication notes. The historical content is preserved verbatim below.
                                </p>
                                <textarea name="medicines_list" id="rx-medicines-list-legacy" class="form-control @error('medicines_list') is-invalid @enderror"
                                    rows="5" placeholder="Enter medications and dosage instructions...">{{ old('medicines_list', $prescription->medicines) }}</textarea>
                                @error('medicines_list')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        {{-- Optional structured table for adding new structured entries --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small text-uppercase">Upgrade / Add Structured Medication Rows (Optional)</label>
                            <div class="table-responsive border rounded-3 mb-2" id="rx-items-wrapper">
                                <table class="table table-bordered table-hover align-middle mb-0" id="rx-items-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:42px;" class="text-center text-muted fw-semibold">#</th>
                                            <th style="min-width:200px;">Medication</th>
                                            <th style="width:130px;">Quantity</th>
                                            <th style="width:170px;">Frequency</th>
                                            <th style="min-width:190px;">Route / Instruction</th>
                                            <th style="width:42px;" class="text-center"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="rx-items-body">
                                        {{-- Initially empty for legacy prescriptions until "Add Row" is clicked --}}
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" id="rx-add-row" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-plus me-1"></i> Add Medication Row
                            </button>
                        </div>
                        @endif

                        @error('items')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @error('items.*.medication_name')<div class="text-danger small mt-1">At least one medication name is required.</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">Doctor's Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional advice, dietary restrictions, follow-up instructions...">{{ old('notes', $prescription->notes) }}</textarea>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                        <i class="fa-solid fa-save me-1"></i> Update Prescription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    'use strict';

    const FREQ_OPTIONS = `
        <option value="">Select...</option>
        <option value="OD — Once Daily">OD — Once Daily</option>
        <option value="BD — Twice Daily">BD — Twice Daily</option>
        <option value="TID — Three Times Daily">TID — Three Times Daily</option>
        <option value="QID — Four Times Daily">QID — Four Times Daily</option>
        <option value="SOS / PRN — As Needed">SOS / PRN — As Needed</option>
        <option value="Weekly">Weekly</option>
        <option value="_custom">Custom...</option>
    `;

    const ROUTE_OPTIONS = `
        <option value="">Select route...</option>
        <option value="Oral">Oral</option>
        <option value="IV">IV</option>
        <option value="IM">IM</option>
        <option value="SC">SC</option>
        <option value="Topical">Topical</option>
        <option value="Inhalation">Inhalation</option>
        <option value="Sublingual">Sublingual</option>
        <option value="Rectal">Rectal</option>
        <option value="Ophthalmic">Ophthalmic</option>
        <option value="Otic">Otic</option>
        <option value="Nasal">Nasal</option>
        <option value="Transdermal">Transdermal</option>
    `;

    // Build medicine dropdown options from medicines PHP collection
    const MED_OPTIONS_HTML = `
        <option value="">Search medicine...</option>
        @foreach($medicines as $med)
            <option value="{{ $med->id }}" data-name="{{ $med->name }}">{{ $med->name }} (Stock: {{ $med->stock }})</option>
        @endforeach
        <option value="_custom">— Enter custom name —</option>
    `;

    let rowIndex = {{ max($prescription->items->count(), 1) }};

    function initMedSelect($select) {
        if (typeof $.fn.select2 !== 'undefined') {
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }
            $select.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search medicine...',
                allowClear: true
            });
        }
    }

    function bindRowEvents(row) {
        const $row = $(row);
        const $medSel = $row.find('.rx-med-select');
        const $medId  = $row.find('.rx-med-id');
        const $medCustom = $row.find('.rx-med-custom');

        $medSel.off('change.rxMed').on('change.rxMed', function() {
            const val = $(this).val();
            if (val === '_custom') {
                $medCustom.removeClass('d-none').prop('required', true).val('').focus();
                $medId.val('');
            } else if (val) {
                $medCustom.addClass('d-none').prop('required', false);
                const selectedOpt = this.options[this.selectedIndex];
                const medName = selectedOpt ? ($(selectedOpt).data('name') || $(selectedOpt).text().replace(/\s*\(Stock:.*\)/, '').trim()) : '';
                $medId.val(val);
                $medCustom.val(medName);
            } else {
                $medCustom.addClass('d-none').prop('required', false).val('');
                $medId.val('');
            }
        });

        const $freqSel = $row.find('.rx-freq-select');
        const $freqCustom = $row.find('.rx-freq-custom');
        $freqSel.off('change.rxFreq').on('change.rxFreq', function() {
            if ($(this).val() === '_custom') {
                $freqCustom.removeClass('d-none').prop('required', true).focus();
            } else {
                $freqCustom.addClass('d-none').prop('required', false).val('');
            }
        });

        $row.find('.rx-remove-row').off('click.rxDel').on('click.rxDel', function() {
            $row.remove();
            renumberRows();
        });
    }

    function addRow() {
        const idx = rowIndex++;
        const newRowHtml = `
            <tr class="rx-item-row">
                <td class="text-center text-muted rx-row-num fw-semibold"></td>
                <td>
                    <input type="hidden" name="items[${idx}][medicine_id]" class="rx-med-id">
                    <select class="form-select form-select-sm rx-med-select" name="items[${idx}][medication_select]" autocomplete="off">
                        ${MED_OPTIONS_HTML}
                    </select>
                    <input type="text" class="form-control form-control-sm mt-1 rx-med-custom d-none" name="items[${idx}][medication_name]" placeholder="Type medication name..." maxlength="200">
                </td>
                <td><input type="text" class="form-control form-control-sm" name="items[${idx}][quantity]" placeholder="e.g. 20 tablets" maxlength="100"></td>
                <td>
                    <select class="form-select form-select-sm rx-freq-select" name="items[${idx}][frequency]">${FREQ_OPTIONS}</select>
                    <input type="text" class="form-control form-control-sm mt-1 rx-freq-custom d-none" placeholder="Enter frequency..." maxlength="100">
                </td>
                <td>
                    <select class="form-select form-select-sm rx-route-select" name="items[${idx}][route_instruction]">
                        ${ROUTE_OPTIONS}
                    </select>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger rx-remove-row" title="Remove row"><i class="fa-solid fa-times"></i></button>
                </td>
            </tr>
        `;
        const $newRow = $(newRowHtml);
        $('#rx-items-body').append($newRow);
        initMedSelect($newRow.find('.rx-med-select'));
        bindRowEvents($newRow);
        renumberRows();
    }

    function renumberRows() {
        $('#rx-items-body .rx-item-row').each(function(i) {
            $(this).find('.rx-row-num').text(i + 1);
        });
    }

    function prepareSubmit() {
        $('#rx-items-body .rx-item-row').each(function() {
            const $row = $(this);
            const $freqSel = $row.find('.rx-freq-select');
            const $freqCustom = $row.find('.rx-freq-custom');
            if ($freqSel.val() === '_custom') {
                const selName = $freqSel.attr('name');
                $freqSel.attr('name', '');
                $freqCustom.attr('name', selName);
            }

            const $medSel = $row.find('.rx-med-select');
            const $medCustom = $row.find('.rx-med-custom');
            if ($medSel.val() && $medSel.val() !== '_custom') {
                const opt = $medSel[0].options[$medSel[0].selectedIndex];
                const name = opt ? ($(opt).data('name') || $(opt).text().replace(/\s*\(Stock:.*\)/, '').trim()) : '';
                $medCustom.val(name);
            }
        });

        // If structured items exist and no legacy input, build hidden medicines_list
        const legacyTa = document.getElementById('rx-medicines-list-legacy');
        const hiddenInput = document.getElementById('rx-medicines-list-hidden');
        if (!legacyTa && hiddenInput) {
            const lines = [];
            $('#rx-items-body .rx-item-row').each(function(i) {
                const $row = $(this);
                const name = $row.find('.rx-med-custom').val().trim();
                if (!name) return;
                const qty   = $row.find('[name$="[quantity]"]').val().trim();
                const freq  = $row.find('[name$="[frequency]"]').val() || $row.find('.rx-freq-custom').val();
                const route = $row.find('[name$="[route_instruction]"]').val().trim();
                const parts = [qty, freq, route].filter(Boolean);
                lines.push((i + 1) + '. ' + name + (parts.length ? ' — ' + parts.join(', ') : ''));
            });
            hiddenInput.value = lines.join('\n');
        }
        return true;
    }

    // Initialize existing rows
    $('#rx-items-body .rx-item-row').each(function() {
        initMedSelect($(this).find('.rx-med-select'));
        bindRowEvents(this);
    });

    if (typeof $.fn.select2 !== 'undefined') {
        $('select.select2:not(.rx-med-select)').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    theme: 'bootstrap-5',
                    width: '100%'
                });
            }
        });
    }

    $('#rx-add-row').on('click', addRow);
    $('form').on('submit', prepareSubmit);
});
</script>
@endpush
@endsection
