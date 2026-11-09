@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-person-pregnant text-danger me-2"></i> {{ $maternity->patient->full_name ?? 'Mother Record' }}
                </h2>
                <span class="badge {{ $maternity->risk_badge }} fs-6">{{ ucfirst($maternity->risk_level) }} Risk</span>
                <span class="badge {{ $maternity->status_badge }} fs-6">{{ ucfirst($maternity->status) }}</span>
            </div>
            <p class="text-muted small mb-0">Maternity Record: <strong>{{ $maternity->maternity_number }}</strong> | Registered: {{ $maternity->created_at->format('d M Y') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
            <a href="{{ route('maternity.anc.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-outline-info btn-sm">
                <i class="fa-solid fa-stethoscope me-1"></i> New ANC Visit
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
            <a href="{{ route('maternity.deliveries.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-baby-carriage me-1"></i> Record Delivery
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.mothers.edit', $maternity->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Case
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('prescriptions.view'))
            <a href="{{ route('prescriptions.index', ['patient_id' => $maternity->patient_id, 'maternity_id' => $maternity->id]) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-prescription-bottle-medical me-1"></i> Prescriptions
            </a>
            @endif
            <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Profile Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Obstetric Score</div>
                <div class="fs-4 fw-bold text-dark mt-1">G{{ $maternity->gravida }} P{{ $maternity->para }} A{{ $maternity->abortions }} L{{ $maternity->living_children }}</div>
                <div class="small text-muted">Gravida {{ $maternity->gravida }} • Para {{ $maternity->para }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Expected Due Date (EDD)</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $maternity->edd ? $maternity->edd->format('d M Y') : 'N/A' }}</div>
                <div class="small text-muted">LMP: {{ $maternity->lmp ? $maternity->lmp->format('d M Y') : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Gestational Age</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $maternity->current_gestational_age ?? ($maternity->gestational_age_weeks ? $maternity->gestational_age_weeks . ' wks' : 'N/A') }}</div>
                <div class="small text-muted">Blood Group: <strong>{{ $maternity->blood_group ?? $maternity->patient->blood_group ?? 'N/A' }}</strong></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Care Team</div>
                <div class="fw-bold text-dark mt-1">{{ $maternity->attendingDoctor->full_name ?? 'No Doctor' }}</div>
                <div class="small text-muted">Midwife: {{ $maternity->attendingMidwife->full_name ?? 'Not assigned' }}</div>
            </div>
        </div>
    </div>

    @if($maternity->risk_factors)
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Clinical Risk Factors / Alerts:</h6>
        <div>{{ $maternity->risk_factors }}</div>
    </div>
    @endif

    <!-- Tabs for ANC Visits, Deliveries, Newborns, Case Info -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white p-0">
            <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="maternityTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-semibold" id="anc-tab" data-bs-toggle="tab" data-bs-target="#anc-pane" type="button">
                        <i class="fa-solid fa-stethoscope text-info me-1"></i> ANC Visits ({{ $maternity->ancVisits->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="partograph-tab" data-bs-toggle="tab" data-bs-target="#partograph-pane" type="button">
                        <i class="fa-solid fa-chart-line text-warning me-1"></i> Partographs ({{ $maternity->partographs->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="deliveries-tab" data-bs-toggle="tab" data-bs-target="#deliveries-pane" type="button">
                        <i class="fa-solid fa-baby-carriage text-success me-1"></i> Deliveries ({{ $maternity->deliveries->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="newborns-tab" data-bs-toggle="tab" data-bs-target="#newborns-pane" type="button">
                        <i class="fa-solid fa-baby text-primary me-1"></i> Newborns ({{ $maternity->newborns->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-pane" type="button">
                        <i class="fa-solid fa-circle-info text-secondary me-1"></i> Patient &amp; Case Details
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions-pane" type="button">
                        <i class="fa-solid fa-prescription text-danger me-1"></i> Prescriptions ({{ $prescriptions->count() }})
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="maternityTabContent">
                <!-- 1. ANC Visits Tab -->
                <div class="tab-pane fade show active" id="anc-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Antenatal Care Visit Log</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
                        <a href="{{ route('maternity.anc.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-sm btn-info text-white">
                            <i class="fa-solid fa-plus me-1"></i> Add ANC Visit
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Visit #</th>
                                    <th>Date</th>
                                    <th>G.A.</th>
                                    <th>Weight / BP</th>
                                    <th>Fundal Ht / FHR</th>
                                    <th>Urine Prot/Sug</th>
                                    <th>Hb</th>
                                    <th>Clinician</th>
                                    <th>Next Visit</th>
                                    <th>Payment</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->ancVisits as $visit)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.anc.show', $visit->id) }}" class="fw-bold text-info">
                                            {{ $visit->visit_number }}
                                        </a>
                                    </td>
                                    <td>{{ $visit->visit_date ? $visit->visit_date->format('d M Y') : '—' }}</td>
                                    <td>{{ $visit->gestational_age_weeks ? $visit->gestational_age_weeks . ' wks' : '—' }}</td>
                                    <td>
                                        <div>{{ $visit->weight ? $visit->weight . ' kg' : '—' }}</div>
                                        <div class="small text-muted">{{ $visit->systolic_bp && $visit->diastolic_bp ? $visit->systolic_bp . '/' . $visit->diastolic_bp . ' mmHg' : '—' }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $visit->fundal_height ? $visit->fundal_height . ' cm' : '—' }}</div>
                                        <div class="small text-muted">{{ $visit->fetal_heart_rate ? $visit->fetal_heart_rate . ' bpm' : '—' }}</div>
                                    </td>
                                    <td class="small">{{ $visit->urine_protein ?? '—' }} / {{ $visit->urine_sugar ?? '—' }}</td>
                                    <td>{{ $visit->hemoglobin ? $visit->hemoglobin . ' g/dL' : '—' }}</td>
                                    <td class="small">{{ $visit->staff->full_name ?? $visit->midwife->full_name ?? '—' }}</td>
                                    <td class="small text-danger fw-semibold">{{ $visit->next_visit_date ? $visit->next_visit_date->format('d M Y') : '—' }}</td>
                                    <td><span class="badge {{ $visit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($visit->payment_status ?? 'unpaid') }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.anc.show', $visit->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">No ANC visits recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Partographs / Labour Monitoring Tab -->
                <div class="tab-pane fade" id="partograph-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Partograph &amp; Labour Monitoring Logs</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create') || auth()->user()->hasPermission('maternity.create'))
                        <a href="{{ route('maternity.partograph.create', ['maternity_id' => $maternity->id, 'patient_id' => $maternity->patient_id]) }}" class="btn btn-sm btn-warning text-dark">
                            <i class="fa-solid fa-plus me-1"></i> Start New Partograph
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Partograph #</th>
                                    <th>Start Time</th>
                                    <th>ROM Time</th>
                                    <th>Latest Reading</th>
                                    <th>Attending Team</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->partographs as $pg)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.partograph.show', $pg->id) }}" class="fw-bold text-danger">
                                            {{ $pg->partograph_number }}
                                        </a>
                                    </td>
                                    <td>{{ $pg->start_time ? $pg->start_time->format('d M Y, H:i') : '—' }}</td>
                                    <td>{{ $pg->rupture_of_membranes_time ? $pg->rupture_of_membranes_time->format('d M Y, H:i') : 'Intact' }}</td>
                                    <td>
                                        @php $latest = $pg->latestObservation; @endphp
                                        @if($latest)
                                            <span class="badge bg-primary me-1">{{ $latest->cervix_dilation }} cm</span>
                                            @if($latest->fetal_heart_rate)<span class="badge bg-info text-dark">{{ $latest->fetal_heart_rate }} bpm</span>@endif
                                            <small class="text-muted d-block">{{ $pg->observations->count() }} readings</small>
                                        @else
                                            <span class="badge bg-secondary">Initial: {{ $pg->initial_cervix_dilation }} cm</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small">Doc: {{ $pg->doctor ? 'Dr. ' . $pg->doctor->full_name : '—' }}</div>
                                        <div class="small text-muted">Midwife: {{ $pg->midwife ? $pg->midwife->full_name : '—' }}</div>
                                    </td>
                                    <td><span class="{{ $pg->statusBadgeClass() }}">{{ $pg->statusLabel() }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.partograph.show', $pg->id) }}" class="btn btn-sm btn-outline-primary" title="View Chart">
                                            <i class="fa-solid fa-chart-area"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No Partograph labour monitoring charts recorded for this pregnancy.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Deliveries Tab -->
                <div class="tab-pane fade" id="deliveries-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Labour &amp; Delivery Records</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
                        <a href="{{ route('maternity.deliveries.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-sm btn-success">
                            <i class="fa-solid fa-plus me-1"></i> Record Delivery
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Delivery #</th>
                                    <th>Date &amp; Time</th>
                                    <th>Delivery Type</th>
                                    <th>Attending Team</th>
                                    <th>Blood Loss</th>
                                    <th>Placenta</th>
                                    <th>Newborns</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->deliveries as $del)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="fw-bold text-success">
                                            {{ $del->delivery_number }}
                                        </a>
                                    </td>
                                    <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                                    <td class="small">
                                        <div>Doc: {{ $del->attendingDoctor->full_name ?? '—' }}</div>
                                        <div>Midwife: {{ $del->attendingMidwife->full_name ?? '—' }}</div>
                                    </td>
                                    <td>{{ $del->blood_loss_ml ? $del->blood_loss_ml . ' ml' : '—' }}</td>
                                    <td class="small">{{ $del->placenta_delivery_mode }} ({{ $del->placenta_complete ? 'Complete' : 'Incomplete' }})</td>
                                    <td><span class="badge bg-primary">{{ $del->newborns->count() }} baby(ies)</span></td>
                                    <td><span class="badge bg-success">{{ ucfirst($del->delivery_status) }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No delivery recorded yet for this maternity case.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. Newborns Tab -->
                <div class="tab-pane fade" id="newborns-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Delivered Newborns</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
                        <a href="{{ route('maternity.newborns.create') }}" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-plus me-1"></i> Register Newborn
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Newborn #</th>
                                    <th>Baby Name</th>
                                    <th>Gender</th>
                                    <th>Birth Date &amp; Time</th>
                                    <th>Weight / Length</th>
                                    <th>APGAR (1/5/10m)</th>
                                    <th>Health Status</th>
                                    <th>Patient Profile</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->newborns as $nb)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold text-primary">
                                            {{ $nb->newborn_number }}
                                        </a>
                                    </td>
                                    <td class="fw-semibold">{{ $nb->baby_name ?: 'Baby of ' . ($maternity->patient->full_name ?? 'Mother') }}</td>
                                    <td><span class="badge {{ $nb->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">{{ ucfirst($nb->gender) }}</span></td>
                                    <td>{{ $nb->birth_date_time ? $nb->birth_date_time->format('d M Y H:i') : '—' }}</td>
                                    <td>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '—' }} / {{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}</span></td>
                                    <td><span class="badge {{ $nb->health_badge }}">{{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}</span></td>
                                    <td>
                                        @if($nb->patient_id)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> P-{{ str_pad($nb->patient_id, 5, '0', STR_PAD_LEFT) }}</span>
                                        @else
                                        <span class="text-muted small">Not created</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No newborn records for this maternity case.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4. Patient & Case Details Tab -->
                <div class="tab-pane fade" id="details-pane">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-dark border-bottom pb-2">Mother Contact &amp; Demographics</h6>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted">Full Name:</dt>
                                <dd class="col-sm-8 fw-semibold">{{ $maternity->patient->full_name ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Date of Birth / Age:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->dob ? $maternity->patient->dob->format('d M Y') . ' (' . $maternity->patient->dob->age . ' yrs)' : 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Phone:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->phone ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Address:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->address ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Blood Group:</dt>
                                <dd class="col-sm-8 fw-bold text-danger">{{ $maternity->blood_group ?? $maternity->patient->blood_group ?? 'N/A' }}</dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-dark border-bottom pb-2">Case Information</h6>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted">Maternity Case #:</dt>
                                <dd class="col-sm-8 fw-bold">{{ $maternity->maternity_number }}</dd>
                                <dt class="col-sm-4 text-muted">Admission Status:</dt>
                                <dd class="col-sm-8">{{ $maternity->admission ? 'Inpatient (Adm #' . $maternity->admission_id . ')' : 'Outpatient' }}</dd>
                                <dt class="col-sm-4 text-muted">Created By:</dt>
                                <dd class="col-sm-8">{{ $maternity->creator->name ?? 'System' }} on {{ $maternity->created_at->format('d M Y, H:i') }}</dd>
                                <dt class="col-sm-4 text-muted">Notes:</dt>
                                <dd class="col-sm-8">{{ $maternity->notes ?: 'None' }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>

                <!-- 5. Prescriptions Tab -->
                <div class="tab-pane fade" id="prescriptions-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Mother's Prescriptions</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('prescriptions.create'))
                        <a href="{{ route('prescriptions.create', ['patient_id' => $maternity->patient_id]) }}" class="btn btn-sm btn-danger-custom text-white">
                            <i class="fa-solid fa-plus me-1"></i> New Prescription
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Prescription #</th>
                                    <th>Date</th>
                                    <th>Prescribed By</th>
                                    <th>Medicines</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAnyAction('prescriptions.view', 'prescriptions.edit'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prescriptions as $rx)
                                <tr>
                                    <td>
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('prescriptions.view'))
                                        <a href="{{ route('prescriptions.show', $rx->id) }}" class="fw-bold text-danger">
                                            {{ $rx->prescription_number ?? 'RX-' . str_pad($rx->id, 5, '0', STR_PAD_LEFT) }}
                                        </a>
                                        @else
                                        <span class="fw-bold text-dark">{{ $rx->prescription_number ?? 'RX-' . str_pad($rx->id, 5, '0', STR_PAD_LEFT) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $rx->prescribed_date ? $rx->prescribed_date->format('d M Y') : ($rx->created_at ? $rx->created_at->format('d M Y') : '—') }}</td>
                                    <td class="small">{{ $rx->staff->full_name ?? ($rx->staff ? $rx->staff->first_name . ' ' . $rx->staff->last_name : '—') }}</td>
                                    <td>
                                        <span class="text-muted small" style="max-width:250px;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;" title="{{ $rx->medicines }}">
                                            {{ $rx->medicines ?: 'No medicines listed' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($rx->status === 'active')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-check me-1"></i>Active</span>
                                        @elseif($rx->status === 'dispensed')
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><i class="fa-solid fa-capsules me-1"></i>Dispensed</span>
                                        @elseif($rx->status === 'partially_dispensed')
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-circle-half-stroke me-1"></i>Partially Dispensed</span>
                                        @elseif($rx->status === 'cancelled')
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucfirst($rx->status) }}</span>
                                        @endif
                                    </td>
                                    @if(auth()->user()->canShowAnyAction('prescriptions.view', 'prescriptions.edit'))
                                    <td class="text-end">
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('prescriptions.view'))
                                        <a href="{{ route('prescriptions.show', $rx->id) }}" class="btn btn-sm btn-outline-secondary" title="View Prescription">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        @endif
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->canShowAnyAction('prescriptions.view', 'prescriptions.edit') ? 6 : 5 }}" class="text-center py-4 text-muted">
                                        No prescriptions recorded for this mother.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection