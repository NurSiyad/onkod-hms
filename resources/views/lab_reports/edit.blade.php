@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-flask-vial text-danger me-2"></i> Edit Lab Report</h2>
        <a href="{{ route('lab_reports.show', $labReport->id) }}" class="btn btn-light border"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('lab_reports.update', $labReport->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
                        <select class="form-select @error('patient_id') is-invalid @enderror" id="patient_id" name="patient_id" required>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id', $labReport->patient_id) == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name ?? '' }} (ID: #PT-{{ 10000 + $patient->id }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="staff_id" class="form-label">Referencing Doctor</label>
                        <select class="form-select @error('staff_id') is-invalid @enderror" id="staff_id" name="staff_id">
                            <option value="" {{ !$labReport->staff_id ? 'selected' : '' }}>Self / External Referral</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" {{ old('staff_id', $labReport->staff_id) == $doctor->id ? 'selected' : '' }}>
                                    {{ $doctor->first_name }} {{ $doctor->last_name ?? '' }} @if($doctor->specialization) ({{ $doctor->specialization }}) @endif
                                </option>
                            @endforeach
                        </select>
                        @error('staff_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12">
                        <label for="lab_test_ids" class="form-label">Lab Tests <span class="text-danger">*</span></label>
                        <select class="form-select @error('lab_test_ids') is-invalid @enderror" id="lab_test_ids" name="lab_test_ids[]" multiple required>
                            @foreach($labTests->groupBy(function($item) { return strtoupper($item->category ?: 'UNCATEGORIZED'); }) as $category => $tests)
                                <optgroup label="{{ $category }}">
                                    @foreach($tests as $test)
                                        <option value="{{ $test->id }}" {{ in_array($test->id, old('lab_test_ids', $attachedTestIds)) ? 'selected' : '' }}>
                                            {{ $test->name }} @if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }}) @endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('lab_test_ids')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Hold Ctrl (or Cmd on Mac) to select multiple tests.</small>
                    </div>

                    <div class="col-md-6">
                        <label for="test_date" class="form-label">Test Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('test_date') is-invalid @enderror" id="test_date" name="test_date" value="{{ old('test_date', $labReport->test_date) }}" required>
                        @error('test_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="status_display" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select bg-light" id="status_display" disabled>
                            <option value="pending" {{ old('status', $labReport->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="completed" {{ old('status', $labReport->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                        </select>
                        <input type="hidden" name="status" value="{{ old('status', $labReport->status) }}">
                        <small class="text-muted">Status is managed automatically by laboratory workflows.</small>
                        @error('status')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="report_file" class="form-label">Update Report Attachment (PDF/Image)</label>
                        <input type="file" class="form-control @error('report_file') is-invalid @enderror" id="report_file" name="report_file">
                        <small class="text-muted">Upload to replace the current attachment. PDF, JPG, PNG, JPEG allowed. Max 2MB.</small>
                        @error('report_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="result_summary" class="form-label">Test Result / Summary</label>
                        <textarea class="form-control @error('result_summary') is-invalid @enderror" id="result_summary" name="result_summary" rows="5" placeholder="Enter findings levels, parameters values...">{{ old('result_summary', $labReport->result_summary) }}</textarea>
                        @error('result_summary')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="{{ route('lab_reports.show', $labReport->id) }}" class="btn btn-light border"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                    <button type="submit" class="btn btn-danger-custom"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#lab_test_ids').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search and select one or more lab tests...',
        allowClear: true,
        width: '100%'
    });
});
</script>
@endpush
