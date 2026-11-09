@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Admissions
                    </a>
                    <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hospital-user text-danger me-2"></i> Patient Admission</h3>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body p-4">
                    <form action="{{ route('admissions.store') }}" method="POST">
                        @csrf

                        <!-- Patient and Doctor Info Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Patient <span class="text-danger">*</span></label>
                                <select name="patient_id" class="form-select select2" required>
                                    <option value="">Select Patient</option>
                                    @foreach($patients as $patient)
                                        <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                            {{ $patient->full_name }} (PID: {{ $patient->id }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Doctor in Charge <span class="text-danger">*</span></label>
                                @php
                                    $isLoggedInDoctor = auth()->user()->isDoctor() && auth()->user()->staff;
                                    $loggedDoctor = $isLoggedInDoctor ? auth()->user()->staff : null;
                                @endphp
                                @if($isLoggedInDoctor)
                                    <input type="text" class="form-control bg-light" 
                                           value="Dr. {{ $loggedDoctor->user->name ?? $loggedDoctor->first_name . ' ' . $loggedDoctor->last_name }} ({{ $loggedDoctor->department->name ?? 'General' }})" 
                                           readonly disabled>
                                    <input type="hidden" name="staff_id" value="{{ $loggedDoctor->id }}">
                                @else
                                    <select name="staff_id" class="form-select select2" required>
                                        <option value="">Select Doctor</option>
                                        @foreach($doctors as $doctor)
                                            <option value="{{ $doctor->id }}" {{ old('staff_id') == $doctor->id ? 'selected' : '' }}>
                                                Dr. {{ $doctor->user->name ?? $doctor->first_name . ' ' . $doctor->last_name }} ({{ $doctor->department->name ?? 'General' }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </div>

                        <!-- Ward and Bed Selection Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ward <span class="text-danger">*</span></label>
                                <select id="ward_id" name="ward_id" class="form-select" required>
                                    <option value="">Select Ward</option>
                                    @foreach($wards as $ward)
                                        <option value="{{ $ward->id }}" {{ old('ward_id') == $ward->id ? 'selected' : '' }}>
                                            {{ $ward->name }} ({{ ucfirst($ward->ward_type) }} &bull; {{ $ward->available_beds }} beds free)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bed <span class="text-danger">*</span></label>
                                <select id="bed_id" name="bed_id" class="form-select" required>
                                    <option value="">Select Ward First</option>
                                </select>
                            </div>
                        </div>

                        <!-- Dates Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Admission Date <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="admission_date" class="form-control" 
                                       value="{{ old('admission_date', now()->format('Y-m-d\TH:i')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Estimated Discharge Date</label>
                                <input type="date" name="estimated_discharge_date" class="form-control" 
                                       value="{{ old('estimated_discharge_date') }}">
                            </div>
                        </div>

                        <!-- Diagnosis -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Diagnosis / Reason for Admission <span class="text-danger">*</span></label>
                            <textarea name="diagnosis" class="form-control" rows="3" placeholder="Enter patient diagnosis, primary complaints or admission symptoms..." required>{{ old('diagnosis') }}</textarea>
                        </div>

                        <!-- Notes -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Admission Notes (Optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any additional notes or instructions...">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-danger-custom px-4 py-2 w-100 shadow-sm">
                            <i class="fa-solid fa-hospital-user me-1"></i> Confirm Admission
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    $('#ward_id').on('change', function() {
        var wardId = $(this).val();
        var bedSelect = $('#bed_id');
        
        bedSelect.empty().append('<option value="">Loading beds...</option>');
        
        if (wardId) {
            $.ajax({
                url: '{{ url("beds/available") }}/' + wardId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    bedSelect.empty();
                    if (data.length > 0) {
                        bedSelect.append('<option value="">Select Bed</option>');
                        $.each(data, function(key, val) {
                            bedSelect.append('<option value="' + val.id + '">' + val.bed_number + '</option>');
                        });
                    } else {
                        bedSelect.append('<option value="">No available beds in this ward</option>');
                    }
                },
                error: function(xhr) {
                    bedSelect.empty().append('<option value="">No available beds</option>');
                }
            });
        } else {
            bedSelect.empty().append('<option value="">Select Ward First</option>');
        }
    });
});
</script>
@endpush
@endsection
