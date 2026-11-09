@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Attendance Logs
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-import text-danger me-2"></i> Import Attendance Data</h2>
            <p class="text-muted small mb-0 mt-1">
                Upload raw attendance export files from biometric terminals or attendance machines.
                Data is previewed and resolved against Staff Device Mappings before committing to the HMS core.
            </p>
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

    <div class="row g-4">
        {{-- Step 1: Upload Form --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-upload text-danger me-2"></i> Step 1: Upload &amp; Configure Scope
                    </h5>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form action="{{ route('attendance.import.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Attendance Device <span class="text-danger">*</span></label>
                            <select name="attendance_device_id" class="form-select @error('attendance_device_id') is-invalid @enderror" required>
                                <option value="">— Select Attendance Device —</option>
                                @foreach($devices as $d)
                                    <option value="{{ $d->id }}" {{ old('attendance_device_id') == $d->id ? 'selected' : '' }}>
                                        {{ $d->device_name }} ({{ $d->device_identifier }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Select the device from which the attendance file was downloaded.</div>
                            @error('attendance_device_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Attendance File <span class="text-danger">*</span></label>
                            <input type="file" name="attendance_file" class="form-control @error('attendance_file') is-invalid @enderror"
                                   accept=".dat,.txt,.csv" required>
                            <div class="form-text">Supported formats: ZKTeco <code>.dat</code>, text files, or standard attendance logs. Max 20MB.</div>
                            @error('attendance_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date', $defaultStartDate) }}"
                                       class="form-control @error('start_date') is-invalid @enderror" required>
                                <div class="form-text">Defaults to 1st of current month.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date', $defaultEndDate) }}"
                                       class="form-control @error('end_date') is-invalid @enderror" required>
                                <div class="form-text">Defaults to today.</div>
                            </div>
                        </div>

                        @if(auth()->user()->canShowAction('attendance_import.create'))
                        <button type="submit" class="btn btn-danger-custom w-100 py-2">
                            <i class="fa-solid fa-magnifying-glass-chart me-1"></i> Parse &amp; Preview Punches
                        </button>
                        @else
                        <div class="alert alert-secondary text-center small mb-0">
                            <i class="fa-solid fa-lock me-1"></i> You do not have permission to upload or parse attendance import files.
                        </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        {{-- Info Box & Recent Batches --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 rounded-3 mb-4 bg-light">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-shield-halved text-success me-2"></i> Non-Destructive Ingestion Safeguards</h6>
                    <ul class="text-muted small mb-0 ps-3">
                        <li class="mb-1"><strong>Level 1 Deduplication:</strong> Identical raw punches already recorded in the database are detected and skipped automatically.</li>
                        <li class="mb-1"><strong>Staff PIN Mapping:</strong> Punches are resolved strictly through configured Staff Device Mappings — external IDs are never assumed to equal internal staff IDs.</li>
                        <li class="mb-1"><strong>Conflict Protection:</strong> Manual records (e.g. approved Leave or manual Absent) will NOT be silently overwritten; they are highlighted in the preview for your decision.</li>
                        <li><strong>Permanent Audit Log:</strong> Every raw punch is permanently retained in the raw punch log for traceability.</li>
                    </ul>
                </div>
            </div>

            {{-- Recent Import Batches --}}
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Recent Import Batches
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Batch Ref</th>
                                    <th>Device</th>
                                    <th>Date Range</th>
                                    <th>Imported</th>
                                    <th class="pe-3">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentBatches as $b)
                                <tr>
                                    <td class="ps-3 fw-semibold"><code>{{ $b->batch_reference }}</code></td>
                                    <td>{{ $b->attendanceDevice->device_name ?? '—' }}</td>
                                    <td>{{ $b->date_range_start->format('M d') }} - {{ $b->date_range_end->format('M d, Y') }}</td>
                                    <td><span class="badge bg-success">{{ $b->imported_attendances }} records</span></td>
                                    <td class="pe-3 text-muted">{{ $b->created_at->format('M d, H:i') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No previous import batches found.</td>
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
