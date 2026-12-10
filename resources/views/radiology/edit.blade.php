@extends('layouts.app')

@section('title', 'Edit Radiology Request')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-x-ray text-danger me-2"></i> Edit Radiology Request: {{ $radiology->request_number }}</h2>
        <a href="{{ route('radiology.show', $radiology) }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Cancel & Back
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Please correct the errors below:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('radiology.update', $radiology) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <!-- Patient Select (Disabled in Edit) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control" value="{{ $radiology->patient->first_name }} {{ $radiology->patient->last_name }} ({{ $radiology->patient->patient_number }})" readonly disabled>
                        <input type="hidden" name="patient_id" value="{{ $radiology->patient_id }}">
                    </div>

                    <!-- Requesting Doctor -->
                    <div class="col-md-6">
                        <label for="staff_id" class="form-label fw-semibold">Requesting Doctor</label>
                        @if(auth()->user()->isDoctor() && !auth()->user()->isAdmin())
                            <select id="staff_id" class="form-select bg-light" disabled>
                                <option value="">Self / External Referral</option>
                                @foreach($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" {{ $radiology->staff_id == $doctor->id ? 'selected' : '' }}>
                                        Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->specialization ?? 'Medical Officer' }})
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="staff_id" value="{{ $radiology->staff_id }}">
                        @else
                            <select name="staff_id" id="staff_id" class="form-select select2">
                                <option value="">Self / External Referral</option>
                                @foreach($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" {{ old('staff_id', $radiology->staff_id) == $doctor->id ? 'selected' : '' }}>
                                        Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} ({{ $doctor->specialization ?? 'Medical Officer' }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <!-- Service Type -->
                    <div class="col-md-4">
                        <label for="service_type" class="form-label fw-semibold">Service Type <span class="text-danger">*</span></label>
                        <select name="service_type" id="service_type" class="form-select" required>
                            @foreach($serviceTypes as $type)
                                <option value="{{ $type->code }}" data-price="{{ number_format((float) ($type->price ?? 0), 2, '.', '') }}" {{ old('service_type', $radiology->service_type) == $type->code ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Service Name -->
                    <div class="col-md-4">
                        <label for="service_name" class="form-label fw-semibold">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="service_name" id="service_name" class="form-control" 
                               value="{{ old('service_name', $radiology->service_name) }}" required>
                    </div>

                    <!-- Request Date -->
                    <div class="col-md-4">
                        <label for="request_date" class="form-label fw-semibold">Request Date <span class="text-danger">*</span></label>
                        <input type="date" name="request_date" id="request_date" class="form-control" 
                               value="{{ old('request_date', $radiology->request_date ? $radiology->request_date->format('Y-m-d') : '') }}" required>
                    </div>

                    <!-- Technician -->
                    <div class="col-md-6">
                        <label for="technician_id" class="form-label fw-semibold">Assigned Technician</label>
                        <select name="technician_id" id="technician_id" class="form-select select2">
                            <option value="">-- Select Technician --</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}" {{ old('technician_id', $radiology->technician_id) == $tech->id ? 'selected' : '' }}>
                                    {{ $tech->name }} ({{ $tech->job_title }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cost -->
                    @if(!auth()->user()->isDoctor() && !auth()->user()->isRadiologyTechnician())
                    @php
                        $selectedTypeObj = $serviceTypes->firstWhere('code', old('service_type', $radiology->service_type));
                        $prefillCostVal = ($radiology->bill_id === null && (float) $radiology->cost <= 0 && $selectedTypeObj && (float) ($selectedTypeObj->price ?? 0) > 0)
                            ? number_format((float) $selectedTypeObj->price, 2, '.', '')
                            : $radiology->cost;
                    @endphp
                    <div class="col-md-6">
                        <label for="cost" class="form-label fw-semibold">Cost ($)</label>
                        <input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control" 
                               value="{{ old('cost', $prefillCostVal) }}" {{ $radiology->bill_id ? 'readonly' : '' }}>
                        @if($radiology->bill_id)
                            <small class="text-muted">Linked to an existing bill; stored cost is preserved.</small>
                        @endif
                    </div>
                    @endif

                    <!-- Request Status (Read-only) -->
                    <div class="col-md-6">
                        <label for="status_display" class="form-label fw-semibold">Request Status <span class="text-danger">*</span></label>
                        <select id="status_display" class="form-select bg-light" disabled>
                            <option value="pending" {{ old('status', $radiology->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="in_progress" {{ old('status', $radiology->status) == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="completed" {{ old('status', $radiology->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $radiology->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <input type="hidden" name="status" value="{{ old('status', $radiology->status) }}">
                        <small class="text-muted">Request status is managed automatically by radiology workflow actions.</small>
                    </div>

                    <!-- Clinical Notes -->
                    <div class="col-12">
                        <label for="clinical_notes" class="form-label fw-semibold">Clinical Notes</label>
                        <textarea name="clinical_notes" id="clinical_notes" class="form-control" rows="3">{{ old('clinical_notes', $radiology->clinical_notes) }}</textarea>
                    </div>

                    @if(!auth()->user()->isReceptionist() || auth()->user()->isAdmin())
                    <!-- Report File -->
                    <div class="col-md-6">
                        <label for="report_file" class="form-label fw-semibold">Report File / Attachment</label>
                        <input type="file" name="report_file" id="report_file" class="form-control">
                        @if($radiology->report_file)
                            <div class="form-text text-muted small mt-1">Current file: <a href="{{ asset('storage/' . $radiology->report_file) }}" target="_blank">Download file</a></div>
                        @endif
                    </div>

                    <!-- Findings -->
                    <div class="col-12">
                        <label for="findings" class="form-label fw-semibold">Findings</label>
                        <textarea name="findings" id="findings" class="form-control" rows="5" placeholder="Detailed reports findings...">{{ old('findings', $radiology->findings) }}</textarea>
                    </div>

                    <!-- Impression -->
                    <div class="col-12">
                        <label for="impression" class="form-label fw-semibold">Impression / Conclusion</label>
                        <textarea name="impression" id="impression" class="form-control" rows="3" placeholder="Summary conclusion...">{{ old('impression', $radiology->impression) }}</textarea>
                    </div>

                    <!-- Result Summary -->
                    <div class="col-12">
                        <label for="result_summary" class="form-label fw-semibold">Result Summary</label>
                        <textarea name="result_summary" id="result_summary" class="form-control" rows="2" placeholder="Brief result summary...">{{ old('result_summary', $radiology->result_summary) }}</textarea>
                    </div>

                    <!-- Recommendations -->
                    <div class="col-md-6">
                        <label for="recommendations" class="form-label fw-semibold">Recommendations</label>
                        <textarea name="recommendations" id="recommendations" class="form-control" rows="3" placeholder="Follow-up recommendations...">{{ old('recommendations', $radiology->recommendations) }}</textarea>
                    </div>

                    <!-- Result Notes -->
                    <div class="col-md-6">
                        <label for="result_notes" class="form-label fw-semibold">Notes</label>
                        <textarea name="result_notes" id="result_notes" class="form-control" rows="3" placeholder="Any additional notes...">{{ old('result_notes', $radiology->result_notes) }}</textarea>
                    </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('radiology.show', $radiology) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    const hasBill = {{ $radiology->bill_id ? 'true' : 'false' }};
    const originalStoredCost = {{ (float) $radiology->cost }};
    $('#service_type').on('change', function() {
        const costInput = $('#cost');
        if (!costInput.length || hasBill || originalStoredCost > 0) return;
        const currentCost = parseFloat(costInput.val()) || 0;
        if (currentCost <= 0) {
            const typePrice = parseFloat($(this).find('option:selected').attr('data-price') || 0);
            if (typePrice > 0) {
                costInput.val(typePrice.toFixed(2));
            }
        }
    });
});
</script>
@endpush
