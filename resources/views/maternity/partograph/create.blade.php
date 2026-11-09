@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-chart-line text-danger me-2"></i> Start New Partograph
            </h2>
            <p class="text-muted small mb-0">Initiate active labour monitoring and progress tracking</p>
        </div>
        <a href="{{ route('maternity.partograph.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Partographs
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <h6 class="alert-heading fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i> Please correct the errors:</h6>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('maternity.partograph.store') }}" class="needs-validation" novalidate>
        @csrf
        <div class="row g-4">
            <!-- Left Column: Patient & Episode Information -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-person-pregnant text-danger me-2"></i> 1. Patient & Labour Episode
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Patient <span class="text-danger">*</span></label>
                            <select name="patient_id" id="patientSelect" class="form-select select2" required>
                                <option value="">-- Search & Select Patient --</option>
                                @foreach($patients as $p)
                                    <option value="{{ $p->id }}" {{ old('patient_id', $selectedPatientId) == $p->id ? 'selected' : '' }}>
                                        {{ $p->full_name }} ({{ $p->patient_number }}) - {{ $p->phone ?? 'No Phone' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Maternity Profile / Episode (Optional)</label>
                            <select name="maternity_id" id="maternitySelect" class="form-select select2">
                                <option value="">-- Select Active Maternity Record --</option>
                                @foreach($activeMaternities as $mat)
                                    <option value="{{ $mat->id }}" data-patient="{{ $mat->patient_id }}" {{ old('maternity_id', $selectedMaternityId) == $mat->id ? 'selected' : '' }}>
                                        {{ $mat->maternity_number }} — {{ $mat->patient->full_name ?? 'Patient' }} (G{{ $mat->gravida }}P{{ $mat->para }}, EDD: {{ $mat->edd ? \Carbon\Carbon::parse($mat->edd)->format('d M Y') : '—' }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Links this labour monitoring directly to the mother's pregnancy episode.</small>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Active Labour Start Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="start_time" class="form-control" value="{{ old('start_time', now()->format('Y-m-d\TH:i')) }}" required>
                                <small class="text-muted">Time cervix reached active phase (≥4cm)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Initial Cervical Dilation (cm)</label>
                                <input type="number" step="0.5" min="0" max="10" name="initial_cervix_dilation" class="form-control" value="{{ old('initial_cervix_dilation', '4.0') }}" placeholder="e.g. 4.0">
                                <small class="text-muted">Active phase starts at 4cm (Alert line start)</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Rupture of Membranes (ROM) Time</label>
                            <input type="datetime-local" name="rupture_of_membranes_time" class="form-control" value="{{ old('rupture_of_membranes_time') }}">
                            <small class="text-muted">Leave blank if membranes are still intact</small>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor / Obstetrician</label>
                                <select name="doctor_id" class="form-select select2">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                            Dr. {{ $doc->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife / Nurse</label>
                                <select name="midwife_id" class="form-select select2">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mid)
                                        <option value="{{ $mid->id }}" {{ old('midwife_id') == $mid->id ? 'selected' : '' }}>
                                            {{ $mid->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Clinical Notes / Admission Summary</label>
                            <textarea name="clinical_notes" class="form-control" rows="3" placeholder="Parity, risk factors, high-risk notes, presenting complaints...">{{ old('clinical_notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Initial Labour Observations -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-heart-pulse text-danger me-2"></i> 2. Baseline Labour Observation (Optional)
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted small mb-3">You can record the initial baseline findings now, or add progressive readings later on the chart.</p>

                        <!-- Fetal Condition -->
                        <h6 class="fw-semibold text-danger small text-uppercase mb-2"><i class="fa-solid fa-baby me-1"></i> Fetal Condition</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Fetal Heart Rate (bpm)</label>
                                <input type="number" name="fetal_heart_rate" class="form-control form-control-sm" placeholder="120-160 bpm" value="{{ old('fetal_heart_rate') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Amniotic Fluid / Liquor</label>
                                <select name="amniotic_fluid" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="I" {{ old('amniotic_fluid') == 'I' ? 'selected' : '' }}>I - Intact membranes</option>
                                    <option value="C" {{ old('amniotic_fluid') == 'C' ? 'selected' : '' }}>C - Clear liquor</option>
                                    <option value="M" {{ old('amniotic_fluid') == 'M' ? 'selected' : '' }}>M - Meconium stained</option>
                                    <option value="B" {{ old('amniotic_fluid') == 'B' ? 'selected' : '' }}>B - Blood stained</option>
                                    <option value="A" {{ old('amniotic_fluid') == 'A' ? 'selected' : '' }}>A - Absent liquor</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Moulding</label>
                                <select name="moulding" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="0" {{ old('moulding') == '0' ? 'selected' : '' }}>0 - Bones separated</option>
                                    <option value="+" {{ old('moulding') == '+' ? 'selected' : '' }}>+ - Bones touching</option>
                                    <option value="++" {{ old('moulding') == '++' ? 'selected' : '' }}>++ - Overlapping reducible</option>
                                    <option value="+++" {{ old('moulding') == '+++' ? 'selected' : '' }}>+++ - Overlapping irreducible</option>
                                </select>
                            </div>
                        </div>

                        <!-- Labour Progress -->
                        <h6 class="fw-semibold text-danger small text-uppercase mb-2"><i class="fa-solid fa-arrow-trend-up me-1"></i> Labour Progress</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cervix Dilation (cm)</label>
                                <input type="number" step="0.5" min="0" max="10" name="cervix_dilation" class="form-control form-control-sm" placeholder="4.0" value="{{ old('cervix_dilation', '4.0') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Head Descent (Fifths)</label>
                                <select name="fetal_head_descent" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="5" {{ old('fetal_head_descent') === '5' ? 'selected' : '' }}>5/5 - Above brim (High)</option>
                                    <option value="4" {{ old('fetal_head_descent') === '4' ? 'selected' : '' }}>4/5 - High</option>
                                    <option value="3" {{ old('fetal_head_descent') === '3' ? 'selected' : '' }}>3/5 - Mid cavity</option>
                                    <option value="2" {{ old('fetal_head_descent') === '2' ? 'selected' : '' }}>2/5 - Engaged</option>
                                    <option value="1" {{ old('fetal_head_descent') === '1' ? 'selected' : '' }}>1/5 - Low</option>
                                    <option value="0" {{ old('fetal_head_descent') === '0' ? 'selected' : '' }}>0/5 - Deeply engaged</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Contractions / 10 min</label>
                                <input type="number" min="0" max="10" name="contractions_count" class="form-control form-control-sm" placeholder="e.g. 3" value="{{ old('contractions_count') }}">
                            </div>
                        </div>

                        <!-- Maternal Vitals -->
                        <h6 class="fw-semibold text-danger small text-uppercase mb-2"><i class="fa-solid fa-heart me-1"></i> Maternal Vitals</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Pulse (bpm)</label>
                                <input type="number" name="pulse" class="form-control form-control-sm" placeholder="80" value="{{ old('pulse') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Systolic BP</label>
                                <input type="number" name="systolic_bp" class="form-control form-control-sm" placeholder="120" value="{{ old('systolic_bp') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Diastolic BP</label>
                                <input type="number" name="diastolic_bp" class="form-control form-control-sm" placeholder="80" value="{{ old('diastolic_bp') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Temp (°C)</label>
                                <input type="number" step="0.1" name="temperature" class="form-control form-control-sm" placeholder="36.8" value="{{ old('temperature') }}">
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-danger btn-lg shadow-sm">
                                <i class="fa-solid fa-check me-2"></i> Start Partograph & Open Chart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
