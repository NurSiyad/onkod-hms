@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Partograph: {{ $partograph->partograph_number }}
            </h2>
            <p class="text-muted small mb-0">Update labour monitoring configuration, care team, and status</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('maternity.partograph.show', $partograph->id) }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-chart-area me-1"></i> View Chart
            </a>
            <a href="{{ route('maternity.partograph.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to List
            </a>
        </div>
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

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-sliders text-danger me-2"></i> Partograph Configuration & Status
            </h6>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('maternity.partograph.update', $partograph->id) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control bg-light" value="{{ $partograph->patient->full_name }} ({{ $partograph->patient->patient_number }})" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="in_progress" {{ old('status', $partograph->status) == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="delivered" {{ old('status', $partograph->status) == 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="completed" {{ old('status', $partograph->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="emergency_cesarean" {{ old('status', $partograph->status) == 'emergency_cesarean' ? 'selected' : '' }}>Emergency C-Section</option>
                            <option value="transferred" {{ old('status', $partograph->status) == 'transferred' ? 'selected' : '' }}>Transferred</option>
                            <option value="cancelled" {{ old('status', $partograph->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Active Labour Start Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="start_time" class="form-control" value="{{ old('start_time', $partograph->start_time ? $partograph->start_time->format('Y-m-d\TH:i') : '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Initial Cervical Dilation (cm)</label>
                        <input type="number" step="0.5" min="0" max="10" name="initial_cervix_dilation" class="form-control" value="{{ old('initial_cervix_dilation', $partograph->initial_cervix_dilation) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Rupture of Membranes (ROM) Time</label>
                        <input type="datetime-local" name="rupture_of_membranes_time" class="form-control" value="{{ old('rupture_of_membranes_time', $partograph->rupture_of_membranes_time ? $partograph->rupture_of_membranes_time->format('Y-m-d\TH:i') : '') }}">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Attending Doctor</label>
                        <select name="doctor_id" class="form-select select2">
                            <option value="">-- Select Doctor --</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ old('doctor_id', $partograph->doctor_id) == $doc->id ? 'selected' : '' }}>
                                    Dr. {{ $doc->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Attending Midwife</label>
                        <select name="midwife_id" class="form-select select2">
                            <option value="">-- Select Midwife --</option>
                            @foreach($midwives as $mid)
                                <option value="{{ $mid->id }}" {{ old('midwife_id', $partograph->midwife_id) == $mid->id ? 'selected' : '' }}>
                                    {{ $mid->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Clinical Notes / Labour Progression Summary</label>
                    <textarea name="clinical_notes" class="form-control" rows="4">{{ old('clinical_notes', $partograph->clinical_notes) }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('maternity.partograph.show', $partograph->id) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
