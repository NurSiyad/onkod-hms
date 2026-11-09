@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <a href="{{ route('admissions.show', $admission) }}" class="btn btn-sm btn-outline-secondary mb-2">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Admission
                    </a>
                    <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen text-danger me-2"></i> Edit Admission — {{ $admission->admission_number }}</h3>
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
                    <form action="{{ route('admissions.update', $admission) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Status -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="admitted" {{ $admission->status === 'admitted' ? 'selected' : '' }}>Admitted</option>
                                <option value="under_treatment" {{ $admission->status === 'under_treatment' ? 'selected' : '' }}>Under Treatment</option>
                                <option value="critical" {{ $admission->status === 'critical' ? 'selected' : '' }}>Critical</option>
                                <option value="stable" {{ $admission->status === 'stable' ? 'selected' : '' }}>Stable</option>
                            </select>
                        </div>

                        <!-- Patient and Doctor Info Row -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Patient</label>
                                <input type="text" class="form-control bg-light" 
                                       value="{{ $admission->patient->full_name }}" 
                                       disabled>
                                <small class="text-muted">Patient cannot be changed after admission.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Doctor in Charge <span class="text-danger">*</span></label>
                                <select name="staff_id" class="form-select select2" required>
                                    <option value="">Select Doctor</option>
                                    @foreach($doctors as $doctor)
                                        <option value="{{ $doctor->id }}" {{ $admission->staff_id == $doctor->id ? 'selected' : '' }}>
                                            Dr. {{ $doctor->user->name ?? $doctor->first_name . ' ' . $doctor->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Ward and Bed -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ward <span class="text-danger">*</span></label>
                                <select id="ward_id" name="ward_id" class="form-select" required>
                                    <option value="">Select Ward</option>
                                    @foreach($wards as $ward)
                                        <option value="{{ $ward->id }}" {{ $admission->ward_id == $ward->id ? 'selected' : '' }}>
                                            {{ $ward->name }} ({{ ucfirst($ward->ward_type) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bed <span class="text-danger">*</span></label>
                                <select id="bed_id" name="bed_id" class="form-select" required>
                                    <option value="{{ $admission->bed_id }}">{{ $admission->bed->bed_number ?? 'Current Bed' }} (Current)</option>
                                    @foreach($availableBeds as $bed)
                                        <option value="{{ $bed->id }}" {{ $admission->bed_id == $bed->id ? 'selected' : '' }}>{{ $bed->bed_number }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Dates -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Admission Date <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="admission_date" class="form-control" 
                                       value="{{ \Carbon\Carbon::parse($admission->admission_date)->format('Y-m-d\TH:i') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Estimated Discharge Date</label>
                                <input type="date" name="estimated_discharge_date" class="form-control" 
                                       value="{{ $admission->estimated_discharge_date ? \Carbon\Carbon::parse($admission->estimated_discharge_date)->format('Y-m-d') : '' }}">
                            </div>
                        </div>

                        <!-- Diagnosis -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Diagnosis <span class="text-danger">*</span></label>
                            <textarea name="diagnosis" class="form-control" rows="3" required>{{ old('diagnosis', $admission->diagnosis) }}</textarea>
                        </div>

                        <!-- Notes -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Notes (Optional)</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $admission->notes) }}</textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admissions.show', $admission) }}" class="btn btn-secondary flex-fill">Cancel</a>
                            <button type="submit" class="btn btn-danger-custom flex-fill shadow-sm">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });

    $('#ward_id').on('change', function() {
        var wardId = $(this).val();
        var bedSelect = $('#bed_id');
        var currentBedId = {{ $admission->bed_id ?? 'null' }};
        var currentBedNumber = '{{ $admission->bed->bed_number ?? 'Current Bed' }}';

        bedSelect.empty().append('<option value="">Loading beds...</option>');

        if (wardId) {
            $.ajax({
                url: '{{ url("beds/available") }}/' + wardId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    bedSelect.empty();
                    if (wardId == {{ $admission->ward_id }}) {
                        bedSelect.append('<option value="' + currentBedId + '">' + currentBedNumber + ' (Current)</option>');
                    } else {
                        bedSelect.append('<option value="">Select Bed</option>');
                    }
                    var hasOthers = false;
                    $.each(data, function(key, val) {
                        if (val.id != currentBedId) {
                            bedSelect.append('<option value="' + val.id + '">' + val.bed_number + '</option>');
                            hasOthers = true;
                        }
                    });
                    if (!hasOthers && wardId != {{ $admission->ward_id }}) {
                        bedSelect.empty().append('<option value="">No available beds in this ward</option>');
                    }
                },
                error: function(xhr) {
                    bedSelect.empty().append('<option value="">No available beds</option>');
                }
            });
        }
    });
});
</script>
@endpush
@endsection
