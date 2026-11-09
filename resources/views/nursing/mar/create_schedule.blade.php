@extends('layouts.app')

@section('title', 'Transcribe Prescription to Medication Schedule')

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('nursing.dashboard') }}">Nursing Station</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('nursing_mar.index') }}">Medication Sheet (MAR)</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('nursing_mar.patient', $prescription->patient_id) }}">{{ $prescription->patient->name ?? 'Patient' }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Transcribe Prescription</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-signature text-danger me-2"></i> Transcribe Doctor Prescription to MAR
            </h2>
        </div>
        <div>
            <a href="{{ route('nursing_mar.patient', $prescription->patient_id) }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Patient MAR
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Please correct the following errors:</h6>
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- LEFT COLUMN: Authoritative Doctor Prescription (READ-ONLY) -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 rounded-3 mb-4 sticky-top" style="top: 20px;">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="fa-solid fa-prescription me-2 text-danger"></i> Doctor's Medical Order
                    </h5>
                    <span class="badge bg-danger">READ-ONLY</span>
                </div>
                <div class="card-body p-4">
                    <!-- Prescription Header Info -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="row g-2 small">
                            <div class="col-6">
                                <span class="text-muted">Prescription No:</span>
                                <div class="fw-bold text-dark">{{ $prescription->prescription_number ?? 'RX-#' . $prescription->id }}</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Prescribed Date:</span>
                                <div class="fw-bold text-dark">{{ \Carbon\Carbon::parse($prescription->prescribed_date)->format('M d, Y') }}</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Prescribing Doctor:</span>
                                <div class="fw-bold text-dark">Dr. {{ $prescription->staff->name ?? ($prescription->staff->user->name ?? 'Attending') }}</div>
                            </div>
                            <div class="col-6">
                                <span class="text-muted">Patient:</span>
                                <div class="fw-bold text-dark">{{ $prescription->patient->name ?? ($prescription->patient->first_name . ' ' . $prescription->patient->last_name) }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Original Unstructured Prescription Text -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small text-uppercase">Prescribed Medications & Instructions:</label>
                        <div class="p-3 bg-white rounded-3 border border-2 border-danger bg-opacity-10 text-dark font-monospace" style="white-space: pre-wrap; font-size: 0.9rem; max-height: 250px; overflow-y: auto;">{{ $prescription->medicines }}</div>
                    </div>

                    @if($prescription->notes)
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Doctor's Clinical Notes:</label>
                            <div class="p-2 bg-light rounded-2 small text-muted fst-italic">
                                {{ $prescription->notes }}
                            </div>
                        </div>
                    @endif

                    <div class="alert alert-info py-2 px-3 small mb-0">
                        <i class="fa-solid fa-shield-halved me-1"></i>
                        <strong>Integrity Protection:</strong> Transcribing creates a structured administration schedule without modifying the doctor's original text order above.
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Structured MAR Schedule Transcription Form -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-calendar-plus text-danger me-2"></i> Create Structured Medication Schedule
                    </h5>
                    <p class="text-muted small mb-0">Translate a prescribed medication line into a timed bedside nursing schedule</p>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('nursing_mar.schedule.store') }}" method="POST" id="scheduleForm">
                        @csrf
                        <input type="hidden" name="prescription_id" value="{{ $prescription->id }}">
                        <input type="hidden" name="patient_id" value="{{ $prescription->patient_id }}">
                        <input type="hidden" name="admission_id" value="{{ $prescription->admission_id }}">

                        <!-- Medicine Selector -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Medicine / Drug <span class="text-danger">*</span></label>
                            <select name="medicine_id" id="medicine_select" class="form-select select2-basic" onchange="handleMedicineSelection(this)">
                                <option value="">-- Select from Pharmacy Inventory (Optional) --</option>
                                @foreach($medicines as $med)
                                    <option value="{{ $med->id }}" data-name="{{ $med->name }}" data-unit="{{ $med->unit_name }}">
                                        {{ $med->name }} ({{ $med->category ?? 'General' }}) — Stock: {{ $med->stock }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Manual Medicine Name (Fallback / Custom) -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Medicine Name <span class="text-danger">*</span></label>
                            <input type="text" name="medicine_name" id="medicine_name_input" class="form-control" placeholder="e.g. Amoxicillin 500mg" required value="{{ old('medicine_name') }}">
                            <div class="form-text text-muted">Auto-filled from catalogue or type manually if custom prescribed.</div>
                        </div>

                        <!-- Dose & Route -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Dose <span class="text-danger">*</span></label>
                                <input type="text" name="dose" class="form-control" placeholder="e.g. 500 mg, 1 tablet, 10 ml" required value="{{ old('dose') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Route <span class="text-danger">*</span></label>
                                <select name="route" class="form-select" required>
                                    <option value="Oral" {{ old('route') == 'Oral' ? 'selected' : '' }}>Oral (PO)</option>
                                    <option value="Intravenous" {{ old('route') == 'Intravenous' ? 'selected' : '' }}>Intravenous (IV)</option>
                                    <option value="Intramuscular" {{ old('route') == 'Intramuscular' ? 'selected' : '' }}>Intramuscular (IM)</option>
                                    <option value="Subcutaneous" {{ old('route') == 'Subcutaneous' ? 'selected' : '' }}>Subcutaneous (SC)</option>
                                    <option value="Sublingual" {{ old('route') == 'Sublingual' ? 'selected' : '' }}>Sublingual (SL)</option>
                                    <option value="Topical" {{ old('route') == 'Topical' ? 'selected' : '' }}>Topical</option>
                                    <option value="Inhalation" {{ old('route') == 'Inhalation' ? 'selected' : '' }}>Inhalation / Nebulization</option>
                                    <option value="Rectal" {{ old('route') == 'Rectal' ? 'selected' : '' }}>Rectal (PR)</option>
                                    <option value="Eye Drops" {{ old('route') == 'Eye Drops' ? 'selected' : '' }}>Ophthalmic (Eye Drops)</option>
                                    <option value="Ear Drops" {{ old('route') == 'Ear Drops' ? 'selected' : '' }}>Otic (Ear Drops)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Frequency & Presets -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Frequency <span class="text-danger">*</span></label>
                            <div class="input-group mb-2">
                                <input type="text" name="frequency" id="frequency_input" class="form-control" placeholder="e.g. Twice Daily, TDS, Every 8 Hours" required value="{{ old('frequency', 'Twice Daily') }}">
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Presets</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('Once Daily (OD)', ['08:00'])">Once Daily (08:00)</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('Twice Daily (BD)', ['08:00', '20:00'])">Twice Daily (08:00, 20:00)</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('Three Times Daily (TDS)', ['08:00', '14:00', '20:00'])">Three Times Daily (08:00, 14:00, 20:00)</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('Four Times Daily (QDS)', ['06:00', '12:00', '18:00', '00:00'])">Four Times Daily (06:00, 12:00, 18:00, 00:00)</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('Every 8 Hours (Q8H)', ['06:00', '14:00', '22:00'])">Every 8 Hours (06:00, 14:00, 22:00)</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="setFrequencyPreset('At Bedtime (HS)', ['21:00'])">At Bedtime (21:00)</a></li>
                                </ul>
                            </div>
                        </div>

                        <!-- Scheduled Times Checkboxes / Inputs -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Daily Administration Times (HH:MM) <span class="text-danger">*</span></label>
                            <div id="scheduled_times_container" class="d-flex flex-wrap gap-2 mb-2">
                                <div class="input-group input-group-sm" style="width: 140px;">
                                    <span class="input-group-text"><i class="fa-regular fa-clock"></i></span>
                                    <input type="time" name="scheduled_times[]" class="form-control" value="08:00" required>
                                </div>
                                <div class="input-group input-group-sm" style="width: 140px;">
                                    <span class="input-group-text"><i class="fa-regular fa-clock"></i></span>
                                    <input type="time" name="scheduled_times[]" class="form-control" value="20:00">
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addTimeInput()">
                                <i class="fa-solid fa-plus me-1"></i> Add Another Time Slot
                            </button>
                        </div>

                        <!-- Date Range -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', today()->toDateString()) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">End Date <span class="text-muted small">(Optional)</span></label>
                                <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" placeholder="Leave blank for ongoing">
                            </div>
                        </div>

                        <!-- Special Instructions -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">Nurse Instructions / Food Relation</label>
                            <textarea name="instructions" rows="2" class="form-control" placeholder="e.g. Give with meals; monitor blood pressure before dose...">{{ old('instructions') }}</textarea>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('nursing_mar.patient', $prescription->patient_id) }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger fw-bold shadow-sm px-4">
                                <i class="fa-solid fa-check me-1"></i> Save Schedule & Open MAR
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing Schedules for this Prescription -->
            @if($existingSchedules->count() > 0)
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check me-2 text-primary"></i> Schedules Already Transcribed for this Prescription ({{ $existingSchedules->count() }})</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Medicine</th>
                                        <th>Dose & Route</th>
                                        <th>Frequency</th>
                                        <th>Times</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($existingSchedules as $es)
                                        <tr>
                                            <td class="fw-bold">{{ $es->medicine_name }}</td>
                                            <td>{{ $es->dose }} ({{ $es->route }})</td>
                                            <td>{{ $es->frequency }}</td>
                                            <td>
                                                @php $times = is_array($es->scheduled_times) ? $es->scheduled_times : (json_decode($es->scheduled_times, true) ?: []); @endphp
                                                <span class="badge bg-light text-dark border">{{ implode(', ', $times) }}</span>
                                            </td>
                                            <td>{!! $es->status_badge !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function handleMedicineSelection(select) {
    var selectedOption = select.options[select.selectedIndex];
    var medName = selectedOption.getAttribute('data-name');
    if (medName) {
        document.getElementById('medicine_name_input').value = medName;
    }
}

function setFrequencyPreset(freqLabel, timesArray) {
    document.getElementById('frequency_input').value = freqLabel;
    var container = document.getElementById('scheduled_times_container');
    container.innerHTML = '';
    timesArray.forEach(function(t) {
        var div = document.createElement('div');
        div.className = 'input-group input-group-sm';
        div.style.width = '140px';
        div.innerHTML = '<span class="input-group-text"><i class="fa-regular fa-clock"></i></span>' +
                        '<input type="time" name="scheduled_times[]" class="form-control" value="' + t + '" required>';
        container.appendChild(div);
    });
}

function addTimeInput() {
    var container = document.getElementById('scheduled_times_container');
    var div = document.createElement('div');
    div.className = 'input-group input-group-sm';
    div.style.width = '140px';
    div.innerHTML = '<span class="input-group-text"><i class="fa-regular fa-clock"></i></span>' +
                    '<input type="time" name="scheduled_times[]" class="form-control" value="12:00" required>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>';
    container.appendChild(div);
}
</script>
@endsection
