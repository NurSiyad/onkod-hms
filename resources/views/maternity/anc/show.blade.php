@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-stethoscope text-info me-2"></i> ANC Visit: {{ $ancVisit->visit_number }}
                </h2>
                <span class="badge {{ $ancVisit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                    {{ ucfirst($ancVisit->payment_status ?? 'unpaid') }}
                </span>
            </div>
            <p class="text-muted small mb-0">Mother: <strong>{{ $ancVisit->patient->full_name ?? 'N/A' }}</strong> | Date: {{ $ancVisit->visit_date ? $ancVisit->visit_date->format('d M Y') : 'N/A' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('maternity.mothers.show', $ancVisit->maternity_id) }}" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-person-pregnant me-1"></i> Maternity Case
            </a>
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.anc.edit', $ancVisit->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Visit
            </a>
            @endif
            <a href="{{ route('maternity.anc.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to ANC Log
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Vitals & Screening -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-heart-pulse text-danger me-2"></i> Maternal Vitals &amp; Labs</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Gestational Age:</dt>
                        <dd class="col-sm-7 fw-bold text-info">{{ $ancVisit->gestational_age_weeks ? $ancVisit->gestational_age_weeks . ' Weeks' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Blood Pressure:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $ancVisit->systolic_bp && $ancVisit->diastolic_bp ? $ancVisit->systolic_bp . '/' . $ancVisit->diastolic_bp . ' mmHg' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Maternal Weight:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->weight ? $ancVisit->weight . ' kg' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Urine Protein:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->urine_protein ?: 'Nil' }}</dd>

                        <dt class="col-sm-5 text-muted">Urine Sugar:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->urine_sugar ?: 'Nil' }}</dd>

                        <dt class="col-sm-5 text-muted">Hemoglobin (Hb):</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $ancVisit->hemoglobin ? $ancVisit->hemoglobin . ' g/dL' : 'Not tested' }}</dd>

                        <dt class="col-sm-5 text-muted">Next Scheduled Visit:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $ancVisit->next_visit_date ? $ancVisit->next_visit_date->format('d M Y') : 'Not scheduled' }}</dd>
                    </dl>
                </div>
            </div>

            <!-- Billing Info -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i> Charges &amp; Billing Status</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Consultation Fee:</dt>
                        <dd class="col-sm-7 fs-5 fw-bold text-success">${{ number_format($ancVisit->charges, 2) }}</dd>

                        <dt class="col-sm-5 text-muted">Payment Status:</dt>
                        <dd class="col-sm-7"><span class="badge {{ $ancVisit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($ancVisit->payment_status ?? 'unpaid') }}</span></dd>

                        <dt class="col-sm-5 text-muted">Linked Bill:</dt>
                        <dd class="col-sm-7">
                            @if($ancVisit->bill)
                            <a href="{{ route('bills.show', $ancVisit->bill_id) }}" class="fw-bold text-primary">#{{ $ancVisit->bill->bill_number }}</a>
                            @else
                            <span class="text-muted">Unbilled (Will appear in Billing Module)</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Fetal Assessment & Clinical Plan -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Fetal Assessment</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Fundal Height:</dt>
                        <dd class="col-sm-7 fw-bold">{{ $ancVisit->fundal_height ? $ancVisit->fundal_height . ' cm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Heart Rate:</dt>
                        <dd class="col-sm-7 fw-bold text-danger">{{ $ancVisit->fetal_heart_rate ? $ancVisit->fetal_heart_rate . ' bpm' : 'Not recorded' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Movement:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->fetal_movement ?: 'Normal' }}</dd>

                        <dt class="col-sm-5 text-muted">Fetal Presentation:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->fetal_presentation ?: 'Cephalic' }}</dd>

                        <dt class="col-sm-5 text-muted">Attending Doctor:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->staff->full_name ?? 'None' }}</dd>

                        <dt class="col-sm-5 text-muted">Attending Midwife:</dt>
                        <dd class="col-sm-7">{{ $ancVisit->midwife->full_name ?? 'None' }}</dd>
                    </dl>
                </div>
            </div>

            <!-- Notes & Prescriptions -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-prescription text-secondary me-2"></i> Clinical Notes &amp; Treatment</h5>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-muted small">CLINICAL OBSERVATIONS:</h6>
                    <div class="p-3 bg-light rounded-3 mb-3">
                        {{ $ancVisit->clinical_notes ?: 'No specific clinical notes entered.' }}
                    </div>

                    <h6 class="fw-bold text-muted small">TREATMENT &amp; MEDICATIONS PRESCRIBED:</h6>
                    <div class="p-3 bg-light rounded-3">
                        {{ $ancVisit->treatment_prescribed ?: 'No medications prescribed.' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection