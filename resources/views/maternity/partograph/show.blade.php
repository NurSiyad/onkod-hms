@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger fs-3">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h3 class="fw-bold text-dark mb-0">{{ $partograph->partograph_number }}</h3>
                            <span class="{{ $partograph->statusBadgeClass() }} fs-6">{{ $partograph->statusLabel() }}</span>
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="fa-solid fa-user me-1 text-danger"></i>
                            <strong>{{ $partograph->patient->full_name }}</strong> ({{ $partograph->patient->patient_number }})
                            @if($partograph->patient->age) • {{ $partograph->patient->age }} yrs @endif
                            @if($partograph->patient->blood_group) • Blood Group: <span class="badge bg-danger">{{ $partograph->patient->blood_group }}</span> @endif
                            @if($partograph->maternity)
                                • Maternity: <a href="{{ route('maternity.mothers.show', $partograph->maternity->id) }}" class="text-decoration-none fw-semibold text-danger">{{ $partograph->maternity->maternity_number }}</a>
                                (G{{ $partograph->maternity->gravida }}P{{ $partograph->maternity->para }})
                            @endif
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit') || auth()->user()->hasPermission('maternity.edit'))
                    <button type="button" class="btn btn-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#addObservationModal">
                        <i class="fa-solid fa-plus me-1"></i> Record Reading / Observation
                    </button>
                    <a href="{{ route('maternity.partograph.edit', $partograph->id) }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit Details
                    </a>
                    @endif
                    <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                        <i class="fa-solid fa-print me-1"></i> Print Partograph
                    </button>
                    <a href="{{ route('maternity.partograph.index') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <hr class="my-3 text-muted">

            <!-- Summary Meta Row -->
            <div class="row g-3 text-dark small">
                <div class="col-6 col-md-3">
                    <div class="text-muted">Active Labour Started</div>
                    <div class="fw-bold">{{ $partograph->start_time ? $partograph->start_time->format('d M Y, H:i') : '—' }}</div>
                    <small class="text-muted">Initial Dilation: {{ $partograph->initial_cervix_dilation }} cm</small>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Rupture of Membranes (ROM)</div>
                    <div class="fw-bold">
                        @if($partograph->rupture_of_membranes_time)
                            {{ $partograph->rupture_of_membranes_time->format('d M Y, H:i') }}
                        @else
                            <span class="badge bg-light text-muted border">Membranes Intact</span>
                        @endif
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Care Team</div>
                    <div class="fw-semibold">Doc: {{ $partograph->doctor ? 'Dr. ' . $partograph->doctor->full_name : 'Not Assigned' }}</div>
                    <div class="text-muted">Midwife: {{ $partograph->midwife ? $partograph->midwife->full_name : 'Not Assigned' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted">Latest Status</div>
                    @php $latest = $partograph->latestObservation; @endphp
                    @if($latest)
                        <div class="fw-bold text-danger">
                            Cervix: {{ $latest->cervix_dilation }} cm | FHR: {{ $latest->fetal_heart_rate ?? '—' }} bpm
                        </div>
                        <small class="text-muted">Recorded: {{ $latest->recorded_at->format('H:i') }} (Total {{ $observations->count() }} readings)</small>
                    @else
                        <div class="text-muted">No observations recorded yet</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Alert / Action Line Advisory Banner -->
    @if($observations->isNotEmpty())
        @php
            $lastObs = $observations->last();
            $hoursFromStart = $lastObs ? Carbon\Carbon::parse($partograph->start_time)->diffInMinutes($lastObs->recorded_at) / 60.0 : 0;
            $initialDilation = (float) $partograph->initial_cervix_dilation;
            $expectedAlertDilation = min(10.0, $initialDilation + $hoursFromStart);
            $expectedActionDilation = ($hoursFromStart >= 4.0) ? min(10.0, $initialDilation + ($hoursFromStart - 4.0)) : 0;
            $actualDilation = (float) ($lastObs->cervix_dilation ?? 0);
        @endphp
        @if($actualDilation > 0 && $hoursFromStart >= 4.0 && $actualDilation < $expectedActionDilation)
            <div class="alert alert-danger shadow-sm d-flex align-items-center mb-4">
                <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-0">ACTION LINE CROSSED: Prolonged Labour Warning</h6>
                    <span class="small">Cervical dilation ({{ $actualDilation }} cm at {{ number_format($hoursFromStart, 1) }}h) has crossed to the right of the Action Line. Immediate obstetrician review, augmentation assessment, or operative delivery may be required.</span>
                </div>
            </div>
        @elseif($actualDilation > 0 && $actualDilation < $expectedAlertDilation && $hoursFromStart >= 1.0)
            <div class="alert alert-warning shadow-sm d-flex align-items-center mb-4">
                <i class="fa-solid fa-circle-exclamation fa-2x me-3 text-warning"></i>
                <div>
                    <h6 class="fw-bold mb-0">ALERT LINE CROSSED: Slow Labour Progression</h6>
                    <span class="small">Cervical dilation ({{ $actualDilation }} cm at {{ number_format($hoursFromStart, 1) }}h) is progressing slower than 1 cm/hr alert line rate. Closely monitor contractions and fetal heart rate.</span>
                </div>
            </div>
        @endif
    @endif

    <!-- Visual Partograph Charts Grid -->
    <div class="row g-4 mb-4">
        <!-- 1. Cervical Dilation & Fetal Head Descent Curve -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-arrow-trend-up text-danger me-2"></i> Labour Progress: Cervical Dilation & Head Descent
                    </h6>
                    <span class="badge bg-light text-muted border">WHO Active Phase Partograph</span>
                </div>
                <div class="card-body p-3">
                    <div class="partograph-chart-container" style="position: relative; height: 320px; width: 100%;">
                        <canvas id="cervixChart"></canvas>
                    </div>
                    <div class="d-flex justify-content-center gap-4 mt-2 small text-muted flex-wrap">
                        <span><span class="badge" style="background:#dc3545;">●</span> Cervical Dilation (cm)</span>
                        <span><span class="badge" style="background:#fd7e14;">●</span> Fetal Head Descent (0-5)</span>
                        <span><span class="badge" style="background:#ffc107; color:#000;">---</span> Alert Line (1 cm/hr)</span>
                        <span><span class="badge" style="background:#6c757d;">---</span> Action Line (+4 hrs)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Fetal Heart Rate Monitoring -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-heart-pulse text-danger me-2"></i> Fetal Heart Rate (bpm)
                    </h6>
                    <span class="badge bg-success bg-opacity-10 text-success">Normal: 120-160</span>
                </div>
                <div class="card-body p-3">
                    <div class="partograph-chart-container" style="position: relative; height: 320px; width: 100%;">
                        <canvas id="fhrChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Maternal Vitals Graph (Pulse & Blood Pressure) -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-heart text-danger me-2"></i> Maternal Vitals & Blood Pressure Progression
            </h6>
        </div>
        <div class="card-body p-3">
            <div class="partograph-chart-container" style="position: relative; height: 220px; width: 100%;">
                <canvas id="maternalChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Chronological Labour Observations Table -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-table-list text-danger me-2"></i> Chronological Labour Monitoring Log ({{ $observations->count() }} Readings)
            </h6>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit') || auth()->user()->hasPermission('maternity.edit'))
            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#addObservationModal">
                <i class="fa-solid fa-plus me-1"></i> Add Reading
            </button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0 text-center small">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th rowspan="2" class="align-middle bg-light">Time</th>
                            <th colspan="3" class="bg-danger bg-opacity-10 text-danger fw-bold">Fetal Monitoring</th>
                            <th colspan="3" class="bg-primary bg-opacity-10 text-primary fw-bold">Labour Progression</th>
                            <th colspan="4" class="bg-success bg-opacity-10 text-success fw-bold">Maternal Vitals</th>
                            <th colspan="3" class="bg-warning bg-opacity-10 text-dark fw-bold">Medications &amp; Fluids</th>
                            <th rowspan="2" class="align-middle bg-light">Staff / Remarks</th>
                            <th rowspan="2" class="align-middle bg-light">Actions</th>
                        </tr>
                        <tr>
                            <!-- Fetal -->
                            <th>FHR (bpm)</th>
                            <th>Liquor</th>
                            <th>Moulding</th>
                            <!-- Progress -->
                            <th>Cervix (cm)</th>
                            <th>Descent (5ths)</th>
                            <th>Contractions (/10m)</th>
                            <!-- Maternal -->
                            <th>BP (mmHg)</th>
                            <th>Pulse (bpm)</th>
                            <th>Temp (°C)</th>
                            <th>Urine</th>
                            <!-- Meds -->
                            <th>Oxytocin</th>
                            <th>IV Fluids</th>
                            <th>Drugs Given</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($observations as $obs)
                        <tr>
                            <td class="fw-bold text-dark text-nowrap">
                                {{ $obs->recorded_at->format('H:i') }}
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $obs->recorded_at->format('d M') }}</div>
                            </td>
                            <!-- Fetal -->
                            <td>
                                @if($obs->fetal_heart_rate)
                                    <span class="badge {{ ($obs->fetal_heart_rate < 120 || $obs->fetal_heart_rate > 160) ? 'bg-danger' : 'bg-success' }}">
                                        {{ $obs->fetal_heart_rate }}
                                    </span>
                                @else — @endif
                            </td>
                            <td>{{ $obs->amniotic_fluid ?? '—' }}</td>
                            <td>{{ $obs->moulding ?? '—' }}</td>
                            <!-- Progress -->
                            <td class="fw-bold text-primary">{{ $obs->cervix_dilation !== null ? $obs->cervix_dilation . ' cm' : '—' }}</td>
                            <td>{{ $obs->fetal_head_descent !== null ? $obs->fetal_head_descent . '/5' : '—' }}</td>
                            <td>
                                @if($obs->contractions_count)
                                    <span class="fw-bold">{{ $obs->contractions_count }}</span>/10m
                                    @if($obs->contractions_duration)
                                        <span class="badge bg-secondary" style="font-size:0.7rem;">{{ ucfirst($obs->contractions_duration) }}</span>
                                    @endif
                                @else — @endif
                            </td>
                            <!-- Maternal -->
                            <td>
                                @if($obs->systolic_bp && $obs->diastolic_bp)
                                    {{ $obs->systolic_bp }}/{{ $obs->diastolic_bp }}
                                @else — @endif
                            </td>
                            <td>{{ $obs->pulse ?? '—' }}</td>
                            <td>{{ $obs->temperature ? $obs->temperature . '°' : '—' }}</td>
                            <td>
                                @if($obs->urine_protein || $obs->urine_glucose || $obs->urine_volume_ml)
                                    P:{{ $obs->urine_protein ?? '-' }} G:{{ $obs->urine_glucose ?? '-' }}
                                    @if($obs->urine_volume_ml) ({{ $obs->urine_volume_ml }}ml) @endif
                                @else — @endif
                            </td>
                            <!-- Meds -->
                            <td>
                                @if($obs->oxytocin_units)
                                    {{ $obs->oxytocin_units }} U ({{ $obs->oxytocin_drops_per_min ?? 0 }} dpm)
                                @else — @endif
                            </td>
                            <td class="text-truncate" style="max-width: 120px;">{{ $obs->iv_fluids ?? '—' }}</td>
                            <td class="text-truncate" style="max-width: 120px;">{{ $obs->drugs_given ?? '—' }}</td>
                            <!-- Staff / Remarks -->
                            <td class="text-start">
                                @if($obs->recordedBy)
                                    <div class="fw-semibold">{{ $obs->recordedBy->full_name }}</div>
                                @endif
                                @if($obs->remarks)
                                    <div class="text-muted font-italic small">{{ $obs->remarks }}</div>
                                @endif
                            </td>
                            <td>
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit') || auth()->user()->hasPermission('maternity.edit'))
                                <form action="{{ route('maternity.partograph.observations.destroy', [$partograph->id, $obs->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this observation reading?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger p-1" title="Delete reading">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="15" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-clipboard-list fa-2x mb-2 text-muted d-block"></i>
                                No labour readings recorded yet. Click <strong>"Record Reading / Observation"</strong> to plot the first finding.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add Labour Observation -->
<div class="modal fade" id="addObservationModal" tabindex="-1" aria-labelledby="addObservationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('maternity.partograph.observations.store', $partograph->id) }}">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="addObservationModalLabel">
                        <i class="fa-solid fa-plus-circle me-2"></i> Record Labour Observation / Progress
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Observation Date &amp; Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="recorded_at" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Recorded By (Staff)</label>
                            <select name="recorded_by" class="form-select select2">
                                <option value="">-- Select Attending Staff --</option>
                                @foreach($midwives as $mid)
                                    <option value="{{ $mid->id }}">{{ $mid->full_name }} (Midwife/Nurse)</option>
                                @endforeach
                                @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}">Dr. {{ $doc->full_name }} (Doctor)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Fetal Condition -->
                    <div class="card bg-light border-0 rounded-3 mb-3">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-baby me-2"></i> 1. Fetal Condition</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Fetal Heart Rate (bpm)</label>
                                    <input type="number" name="fetal_heart_rate" class="form-control form-control-sm" placeholder="120-160 bpm">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Liquor / Amniotic Fluid</label>
                                    <select name="amniotic_fluid" class="form-select form-select-sm">
                                        <option value="">-- Select --</option>
                                        <option value="I">I - Intact membranes</option>
                                        <option value="C">C - Clear liquor</option>
                                        <option value="M">M - Meconium stained</option>
                                        <option value="B">B - Blood stained</option>
                                        <option value="A">A - Absent liquor</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Moulding</label>
                                    <select name="moulding" class="form-select form-select-sm">
                                        <option value="">-- Select --</option>
                                        <option value="0">0 - Bones separated</option>
                                        <option value="+">+ - Bones touching</option>
                                        <option value="++">++ - Overlapping reducible</option>
                                        <option value="+++">+++ - Overlapping irreducible</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Labour Progression -->
                    <div class="card bg-light border-0 rounded-3 mb-3">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-arrow-trend-up me-2"></i> 2. Labour Progress</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Cervical Dilation (0 - 10 cm)</label>
                                    <input type="number" step="0.5" min="0" max="10" name="cervix_dilation" class="form-control form-control-sm" placeholder="e.g. 6.0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Fetal Head Descent (Fifths)</label>
                                    <select name="fetal_head_descent" class="form-select form-select-sm">
                                        <option value="">-- Select --</option>
                                        <option value="5">5/5 - Above brim (High)</option>
                                        <option value="4">4/5 - High</option>
                                        <option value="3">3/5 - Mid-pelvis</option>
                                        <option value="2">2/5 - Engaged</option>
                                        <option value="1">1/5 - Low</option>
                                        <option value="0">0/5 - Deeply engaged</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Contractions in 10 mins</label>
                                    <input type="number" min="0" max="10" name="contractions_count" class="form-control form-control-sm" placeholder="e.g. 3">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Contraction Duration / Intensity</label>
                                    <select name="contractions_duration" class="form-select form-select-sm">
                                        <option value="">-- Select Duration --</option>
                                        <option value="mild">Mild (< 20 seconds)</option>
                                        <option value="moderate">Moderate (20 - 40 seconds)</option>
                                        <option value="strong">Strong (> 40 seconds)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Contraction Exact Duration (secs)</label>
                                    <input type="number" name="contractions_intensity_seconds" class="form-control form-control-sm" placeholder="e.g. 35">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Maternal Vitals -->
                    <div class="card bg-light border-0 rounded-3 mb-3">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-heart me-2"></i> 3. Maternal Condition &amp; Vitals</h6>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Pulse (bpm)</label>
                                    <input type="number" name="pulse" class="form-control form-control-sm" placeholder="80">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Systolic BP</label>
                                    <input type="number" name="systolic_bp" class="form-control form-control-sm" placeholder="120">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Diastolic BP</label>
                                    <input type="number" name="diastolic_bp" class="form-control form-control-sm" placeholder="80">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Temperature (°C)</label>
                                    <input type="number" step="0.1" name="temperature" class="form-control form-control-sm" placeholder="36.8">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Urine Protein</label>
                                    <input type="text" name="urine_protein" class="form-control form-control-sm" placeholder="Nil / + / ++">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Urine Glucose</label>
                                    <input type="text" name="urine_glucose" class="form-control form-control-sm" placeholder="Nil / + / ++">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Urine Volume (ml)</label>
                                    <input type="number" name="urine_volume_ml" class="form-control form-control-sm" placeholder="e.g. 150">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Interventions, Medications & IV Fluids -->
                    <div class="card bg-light border-0 rounded-3 mb-0">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-warning mb-3"><i class="fa-solid fa-syringe me-2"></i> 4. Interventions, Medications &amp; Fluids</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Oxytocin (Units/L)</label>
                                    <input type="number" step="0.5" name="oxytocin_units" class="form-control form-control-sm" placeholder="e.g. 5">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Oxytocin (Drops / min)</label>
                                    <input type="number" name="oxytocin_drops_per_min" class="form-control form-control-sm" placeholder="e.g. 15">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">IV Fluids</label>
                                    <input type="text" name="iv_fluids" class="form-control form-control-sm" placeholder="e.g. Normal Saline 500ml">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Drugs &amp; Medications Given</label>
                                    <input type="text" name="drugs_given" class="form-control form-control-sm" placeholder="e.g. Pethidine 100mg IM">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Clinical Remarks</label>
                                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Patient bearing down well, head crowning...">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4">
                        <i class="fa-solid fa-check me-1"></i> Save Reading &amp; Update Chart
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @php
        $startTime = Carbon\Carbon::parse($partograph->start_time);
        $initialDilation = (float) ($partograph->initial_cervix_dilation ?? 4.0);

        // Pre-compute observation data points with timestamps
        $timelineLabels = [];
        $dilationPoints = [];
        $descentPoints = [];
        $fhrPoints = [];
        $pulsePoints = [];
        $systolicPoints = [];
        $diastolicPoints = [];

        // Build 12 hourly intervals from labour start
        for ($h = 0; $h <= 12; $h++) {
            $slot = $startTime->copy()->addHours($h);
            $timelineLabels[] = $h . 'h (' . $slot->format('H:i') . ')';
        }

        // Map real observations into chart arrays
        $obsChartMap = [];
        foreach ($observations as $obs) {
            $diffHours = $startTime->diffInMinutes($obs->recorded_at) / 60.0;
            $obsChartMap[] = [
                'x' => round($diffHours, 2),
                'time_label' => $obs->recorded_at->format('H:i'),
                'dilation' => $obs->cervix_dilation !== null ? (float)$obs->cervix_dilation : null,
                'descent' => $obs->fetal_head_descent !== null ? (float)$obs->fetal_head_descent : null,
                'fhr' => $obs->fetal_heart_rate,
                'pulse' => $obs->pulse,
                'systolic' => $obs->systolic_bp,
                'diastolic' => $obs->diastolic_bp,
            ];
        }
    @endphp

    const obsData = @json($obsChartMap);
    const initialDil = {{ $initialDilation }};

    // ── 1. Cervical Dilation & Head Descent Chart ──────────────────────────
    const cervixCtx = document.getElementById('cervixChart');
    if (cervixCtx) {
        // Alert line coordinates: (0, initialDil) -> (10 - initialDil, 10)
        const alertLineHours = Math.max(0, 10 - initialDil);
        const alertLineData = [
            { x: 0, y: initialDil },
            { x: alertLineHours, y: 10 }
        ];

        // Action line coordinates: (4, initialDil) -> (4 + alertLineHours, 10)
        const actionLineData = [
            { x: 4, y: initialDil },
            { x: 4 + alertLineHours, y: 10 }
        ];

        // Actual Cervix Dilation series
        const actualCervixData = obsData
            .filter(d => d.dilation !== null)
            .map(d => ({ x: d.x, y: d.dilation }));

        // Actual Head Descent series (0/5 to 5/5)
        const actualDescentData = obsData
            .filter(d => d.descent !== null)
            .map(d => ({ x: d.x, y: d.descent }));

        new Chart(cervixCtx, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Cervical Dilation (cm)',
                        data: actualCervixData,
                        showLine: true,
                        borderColor: '#dc3545',
                        backgroundColor: '#dc3545',
                        borderWidth: 3,
                        pointRadius: 6,
                        pointHoverRadius: 8,
                    },
                    {
                        label: 'Fetal Head Descent (0-5)',
                        data: actualDescentData,
                        showLine: true,
                        borderColor: '#fd7e14',
                        backgroundColor: '#fd7e14',
                        borderWidth: 2,
                        pointStyle: 'triangle',
                        pointRadius: 6,
                    },
                    {
                        label: 'Alert Line (1 cm/hr)',
                        data: alertLineData,
                        showLine: true,
                        borderColor: '#ffc107',
                        borderDash: [6, 4],
                        borderWidth: 2,
                        pointRadius: 0,
                    },
                    {
                        label: 'Action Line (+4 hrs)',
                        data: actionLineData,
                        showLine: true,
                        borderColor: '#6c757d',
                        borderDash: [6, 4],
                        borderWidth: 2,
                        pointRadius: 0,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,
                        max: 12,
                        title: { display: true, text: 'Hours in Active Labour' },
                        ticks: { stepSize: 1 }
                    },
                    y: {
                        min: 0,
                        max: 10,
                        title: { display: true, text: 'Cervix Dilation (cm) / Head Descent (5ths)' },
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }

    // ── 2. Fetal Heart Rate Chart ─────────────────────────────────────────
    const fhrCtx = document.getElementById('fhrChart');
    if (fhrCtx) {
        const fhrData = obsData
            .filter(d => d.fhr !== null)
            .map(d => ({ x: d.x, y: d.fhr }));

        new Chart(fhrCtx, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Fetal Heart Rate (bpm)',
                        data: fhrData,
                        showLine: true,
                        borderColor: '#0d6efd',
                        backgroundColor: '#0d6efd',
                        borderWidth: 2,
                        pointRadius: 5,
                    },
                    {
                        label: 'Upper Limit (160)',
                        data: [{ x: 0, y: 160 }, { x: 12, y: 160 }],
                        showLine: true,
                        borderColor: '#dc3545',
                        borderDash: [4, 4],
                        borderWidth: 1,
                        pointRadius: 0,
                    },
                    {
                        label: 'Lower Limit (120)',
                        data: [{ x: 0, y: 120 }, { x: 12, y: 120 }],
                        showLine: true,
                        borderColor: '#dc3545',
                        borderDash: [4, 4],
                        borderWidth: 1,
                        pointRadius: 0,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,
                        max: 12,
                        title: { display: true, text: 'Hours' },
                        ticks: { stepSize: 2 }
                    },
                    y: {
                        min: 80,
                        max: 200,
                        title: { display: true, text: 'FHR (bpm)' },
                        ticks: { stepSize: 20 }
                    }
                }
            }
        });
    }

    // ── 3. Maternal Vitals Chart (BP & Pulse) ──────────────────────────────
    const maternalCtx = document.getElementById('maternalChart');
    if (maternalCtx) {
        const pulseData = obsData.filter(d => d.pulse !== null).map(d => ({ x: d.x, y: d.pulse }));
        const systolicData = obsData.filter(d => d.systolic !== null).map(d => ({ x: d.x, y: d.systolic }));
        const diastolicData = obsData.filter(d => d.diastolic !== null).map(d => ({ x: d.x, y: d.diastolic }));

        new Chart(maternalCtx, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Systolic BP (mmHg)',
                        data: systolicData,
                        showLine: true,
                        borderColor: '#e83e8c',
                        backgroundColor: '#e83e8c',
                        borderWidth: 2,
                        pointRadius: 4,
                    },
                    {
                        label: 'Diastolic BP (mmHg)',
                        data: diastolicData,
                        showLine: true,
                        borderColor: '#6f42c1',
                        backgroundColor: '#6f42c1',
                        borderWidth: 2,
                        pointRadius: 4,
                    },
                    {
                        label: 'Maternal Pulse (bpm)',
                        data: pulseData,
                        showLine: true,
                        borderColor: '#198754',
                        backgroundColor: '#198754',
                        borderWidth: 2,
                        pointRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,
                        max: 12,
                        title: { display: true, text: 'Hours in Labour' },
                        ticks: { stepSize: 1 }
                    },
                    y: {
                        min: 40,
                        max: 200,
                        title: { display: true, text: 'BP / Pulse (bpm)' },
                        ticks: { stepSize: 20 }
                    }
                }
            }
        });
    }

    $('#addObservationModal').on('shown.bs.modal', function () {
        $(this).find('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $('#addObservationModal')
        });
    });
});
</script>
@endpush
@endsection
