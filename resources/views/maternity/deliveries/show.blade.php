@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-baby-carriage text-success me-2"></i> Delivery: {{ $delivery->delivery_number }}
                </h2>
                <span class="badge {{ $delivery->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">
                    {{ ucfirst($delivery->delivery_status) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Mother: <strong>{{ $delivery->patient->full_name ?? 'N/A' }}</strong> | Delivery Date: {{ $delivery->delivery_date ? $delivery->delivery_date->format('d M Y, H:i') : 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
            <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-baby me-1"></i> Register Newborn for this Delivery
            </a>
            @endif
            <a href="{{ route('maternity.mothers.show', $delivery->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Case
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.deliveries.edit', $delivery->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
            </a>
            @endif
            <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Summary Details -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-notes-medical text-danger me-2"></i> Procedure Summary</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Delivery Type / Mode:</dt>
                        <dd class="col-sm-7 fw-bold"><span class="badge bg-light text-dark border fs-6">{{ $delivery->delivery_type }}</span></dd>

                        <dt class="col-sm-5 text-muted">Labour Start Time:</dt>
                        <dd class="col-sm-7">{{ $delivery->labour_start_time ? $delivery->labour_start_time->format('d M Y H:i') : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery Time:</dt>
                        <dd class="col-sm-7 fw-semibold text-danger">{{ $delivery->delivery_date ? $delivery->delivery_date->format('d M Y H:i') : 'N/A' }}</dd>

                        <dt class="col-sm-5 text-muted">Episiotomy:</dt>
                        <dd class="col-sm-7">{{ $delivery->episiotomy ? 'Yes' : 'No' }}</dd>

                        <dt class="col-sm-5 text-muted">Episiotomy Repair:</dt>
                        <dd class="col-sm-7">
                            @if($delivery->episiotomy)
                                <span class="badge {{ $delivery->episiotomy_repair_status === 'Repair' ? 'bg-success' : ($delivery->episiotomy_repair_status === 'Non-repair' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ $delivery->episiotomy_repair_status ?? 'Not recorded' }}
                                </span>
                            @else
                                <span class="text-muted">Not applicable</span>
                            @endif
                        </dd>

                        <dt class="col-sm-5 text-muted">Perineal Tear:</dt>
                        <dd class="col-sm-7">{{ $delivery->perineal_tear ?: 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Blood Loss (ml):</dt>
                        <dd class="col-sm-7 fw-bold">{{ $delivery->blood_loss_ml ? $delivery->blood_loss_ml . ' ml' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Placenta:</dt>
                        <dd class="col-sm-7">{{ $delivery->placenta_delivery_mode }} ({{ $delivery->placenta_complete ? 'Complete' : 'Incomplete' }})</dd>
                    </dl>
                </div>
            </div>

            <!-- Attending Team -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users text-primary me-2"></i> Attending Team &amp; Billing</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Obstetrician:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $delivery->attendingDoctor->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Midwife:</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $delivery->attendingMidwife->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Anesthetist:</dt>
                        <dd class="col-sm-7">{{ $delivery->anesthetist->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Delivery Charges:</dt>
                        <dd class="col-sm-7 fs-5 fw-bold text-success">${{ number_format($delivery->charges, 2) }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Newborns from this delivery -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Registered Newborns ({{ $delivery->newborns->count() }})</h5>
                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
                    <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-plus me-1"></i> Add Baby
                    </a>
                    @endif
                </div>
                <div class="card-body">
                    @forelse($delivery->newborns as $nb)
                    <div class="p-3 border rounded-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold fs-6 text-primary text-decoration-none">
                                    {{ $nb->newborn_number }} — {{ $nb->baby_name ?: 'Baby of ' . ($delivery->patient->full_name ?? 'Mother') }}
                                </a>
                                <div class="small text-muted mt-1">
                                    Gender: <strong>{{ ucfirst($nb->gender) }}</strong> | Weight: <strong>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : 'N/A' }}</strong> | Length: <strong>{{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : 'N/A' }}</strong>
                                </div>
                                <div class="small text-muted mt-1">
                                    APGAR (1m / 5m / 10m): <strong>{{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}</strong>
                                </div>
                            </div>
                            <span class="badge {{ $nb->health_badge }}">{{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}</span>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-baby fa-2x mb-2 text-secondary d-block"></i>
                        No newborn registered for this delivery yet.
                        <div class="mt-3">
                            <a href="{{ route('maternity.newborns.create', ['delivery_id' => $delivery->id]) }}" class="btn btn-sm btn-primary">
                                Register Newborn Now
                            </a>
                        </div>
                    </div>
                    @endforelse

                    @if($delivery->complications)
                    <div class="alert alert-warning border-0 mt-3">
                        <strong>Complications:</strong> {{ $delivery->complications }}
                    </div>
                    @endif

                    @if($delivery->notes)
                    <div class="mt-3">
                        <h6 class="fw-bold small text-muted">PROCEDURE NOTES:</h6>
                        <div class="p-3 bg-white border rounded">{{ $delivery->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection