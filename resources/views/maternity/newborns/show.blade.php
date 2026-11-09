@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-baby text-primary me-2"></i> {{ $newborn->baby_name ?: 'Baby of ' . ($newborn->mother->full_name ?? 'Mother') }}
                </h2>
                <span class="badge {{ $newborn->health_badge }}">
                    {{ ucfirst(str_replace('_', ' ', $newborn->health_status)) }}
                </span>
                <span class="badge {{ $newborn->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">
                    {{ ucfirst($newborn->gender) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Newborn Record: <strong>{{ $newborn->newborn_number }}</strong> | Delivery: {{ $newborn->delivery->delivery_number ?? 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('maternity.deliveries.show', $newborn->delivery_id) }}" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-baby-carriage me-1"></i> Delivery Record
            </a>
            <a href="{{ route('maternity.mothers.show', $newborn->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Mother Profile
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.newborns.edit', $newborn->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Record
            </a>
            @endif
            <a href="{{ route('maternity.newborns.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Birth Weight</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $newborn->birth_weight_kg ? $newborn->birth_weight_kg . ' kg' : 'N/A' }}</div>
                <div class="small text-muted">Length: {{ $newborn->birth_length_cm ? $newborn->birth_length_cm . ' cm' : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">APGAR Scores</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $newborn->apgar_score_1min ?? '-' }} / {{ $newborn->apgar_score_5min ?? '-' }} / {{ $newborn->apgar_score_10min ?? '-' }}</div>
                <div class="small text-muted">1 min / 5 min / 10 min</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Birth Date &amp; Time</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $newborn->birth_date_time ? $newborn->birth_date_time->format('d M Y') : 'N/A' }}</div>
                <div class="small text-muted">{{ $newborn->birth_date_time ? $newborn->birth_date_time->format('H:i') : '' }} | G.A.: {{ $newborn->gestational_age_at_birth ? $newborn->gestational_age_at_birth . ' wks' : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Permanent Patient ID</div>
                <div class="fs-4 fw-bold text-primary mt-1">
                    @if($newborn->patient_id)
                    P-{{ str_pad($newborn->patient_id, 5, '0', STR_PAD_LEFT) }}
                    @else
                    None
                    @endif
                </div>
                <div class="small text-muted">Linked to mother profile</div>
            </div>
        </div>
    </div>

    <!-- Clinical Details -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-notes-medical text-primary me-2"></i> Clinical &amp; Anthropometric Profile</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Head Circumference:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $newborn->head_circumference_cm ? $newborn->head_circumference_cm . ' cm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Birth Order:</dt>
                        <dd class="col-sm-7">{{ $newborn->birth_order ?? 1 }}{{ ($newborn->birth_order ?? 1) === 1 ? 'st' : (($newborn->birth_order ?? 1) === 2 ? 'nd' : (($newborn->birth_order ?? 1) === 3 ? 'rd' : 'th')) }} born</dd>

                        <dt class="col-sm-5 text-muted">Birth Condition:</dt>
                        <dd class="col-sm-7">
                            {{ $newborn->birth_condition ?? 'Alive — Healthy' }}
                            @if(in_array($newborn->birth_condition ?? '', ['Other / Specify', 'Other']) && $newborn->birth_condition_other)
                                <span class="text-muted small">({{ $newborn->birth_condition_other }})</span>
                            @endif
                        </dd>

                        <dt class="col-sm-5 text-muted">Cry at Birth:</dt>
                        <dd class="col-sm-7">{{ $newborn->cry_status ?: 'Normal' }}</dd>

                        <dt class="col-sm-5 text-muted">Resuscitation Done:</dt>
                        <dd class="col-sm-7">{{ $newborn->resuscitation_done ? 'Yes' : 'No' }}</dd>

                        <dt class="col-sm-5 text-muted">Vaccines Given:</dt>
                        <dd class="col-sm-7 fw-semibold text-success">{{ $newborn->vaccines_given ?: 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Birth Defects:</dt>
                        <dd class="col-sm-7">{{ $newborn->birth_defects ?: 'None detected' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-person-pregnant text-danger me-2"></i> Mother &amp; Parent Details</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Mother Name:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $newborn->mother->full_name ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Mother Phone:</dt>
                        <dd class="col-sm-7">{{ $newborn->mother->phone ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Mother Blood Group:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $newborn->mother->blood_group ?? 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery #:</dt>
                        <dd class="col-sm-7">
                            <a href="{{ route('maternity.deliveries.show', $newborn->delivery_id) }}" class="fw-bold text-success">
                                {{ $newborn->delivery->delivery_number ?? 'N/A' }}
                            </a>
                        </dd>

                        <dt class="col-sm-5 text-muted">Recorded By:</dt>
                        <dd class="col-sm-7">{{ $newborn->creator->name ?? 'Staff' }} on {{ $newborn->created_at->format('d M Y, H:i') }}</dd>
                    </dl>
                </div>
            </div>

            @if($newborn->clinical_notes)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">Clinical Notes</h6>
                </div>
                <div class="card-body">
                    {{ $newborn->clinical_notes }}
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection