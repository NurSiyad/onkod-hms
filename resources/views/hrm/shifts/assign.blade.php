@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('shifts.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Shifts
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-plus text-danger me-2"></i>
                Assign Staff – {{ $shift->name }}
            </h2>
            <div class="text-muted small mt-1">
                <i class="fa-regular fa-clock me-1"></i>
                {{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }} –
                {{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }}
                @if($shift->days_applicable)
                    &nbsp;|&nbsp;
                    @foreach($shift->days_applicable as $day)
                        <span class="badge bg-secondary text-capitalize" style="font-size:0.7rem;">{{ substr($day,0,3) }}</span>
                    @endforeach
                @endif
            </div>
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

        {{-- ── Currently Assigned Staff ─────────────────────────────── --}}
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="fa-solid fa-users text-success me-2"></i>
                        Currently Assigned Staff
                        <span class="badge bg-success ms-2">{{ $assignedStaff->count() }}</span>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Staff Member</th>
                                    <th>Department & Designation</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($assignedStaff as $staff)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark">{{ $staff->first_name }} {{ $staff->last_name }}</div>
                                        <div class="text-muted small">{{ $staff->employment_type_label }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-muted">{{ $staff->department->name ?? 'N/A' }}</div>
                                        <div class="small text-muted" style="font-size:0.78rem;">{{ $staff->designation }}</div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <form action="{{ route('shifts.removeStaff', [$shift, $staff]) }}" method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Remove from shift">
                                                <i class="fa-solid fa-user-minus me-1"></i> Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-users-slash fa-2x text-light mb-2 d-block"></i>
                                        No staff assigned to this shift yet.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Assign New Staff ─────────────────────────────────────── --}}
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2">
                    <h5 class="fw-bold mb-0">
                        <i class="fa-solid fa-user-plus text-primary me-2"></i>
                        Assign Staff Members
                        <span class="badge bg-secondary ms-2">{{ $availableStaff->count() }} available</span>
                    </h5>
                </div>
                <div class="card-body">
                    @if($availableStaff->isEmpty())
                        <div class="text-center py-4 text-muted">
                            <i class="fa-solid fa-circle-check fa-2x text-success mb-2 d-block"></i>
                            All active staff are already assigned to a shift.
                        </div>
                    @else
                        <form action="{{ route('shifts.assignStaff', $shift) }}" method="POST">
                            @csrf

                            @if($errors->any())
                                <div class="alert alert-danger small py-2 mb-3">
                                    @foreach($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Select Staff to Assign <span class="text-danger">*</span></label>
                                <div class="border rounded-3 p-2" style="max-height: 340px; overflow-y: auto;">
                                    @foreach($availableStaff as $staff)
                                    <div class="form-check py-2 px-3 border-bottom" style="border-color: #f0f0f0 !important;">
                                        <input class="form-check-input" type="checkbox"
                                               name="staff_ids[]"
                                               id="staff_{{ $staff->id }}"
                                               value="{{ $staff->id }}">
                                        <label class="form-check-label w-100" for="staff_{{ $staff->id }}">
                                            <div class="fw-semibold text-dark">{{ $staff->first_name }} {{ $staff->last_name }}</div>
                                            <div class="text-muted" style="font-size:0.75rem;">
                                                {{ $staff->department->name ?? 'N/A' }} — {{ $staff->designation }}
                                                @if($staff->shift_id)
                                                    <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">
                                                        <i class="fa-solid fa-rotate me-1"></i>Reassigning
                                                    </span>
                                                @endif
                                            </div>
                                        </label>
                                    </div>
                                    @endforeach
                                </div>
                                <div class="form-text mt-1">
                                    <a href="#" id="selectAllStaff" class="text-primary small">Select All</a>
                                    &nbsp;|&nbsp;
                                    <a href="#" id="deselectAllStaff" class="text-secondary small">Deselect All</a>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fa-solid fa-user-plus me-2"></i> Assign Selected Staff
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll   = document.getElementById('selectAllStaff');
    const deselectAll = document.getElementById('deselectAllStaff');
    const checkboxes  = document.querySelectorAll('input[name="staff_ids[]"]');

    if (selectAll) {
        selectAll.addEventListener('click', function(e) {
            e.preventDefault();
            checkboxes.forEach(cb => cb.checked = true);
        });
    }
    if (deselectAll) {
        deselectAll.addEventListener('click', function(e) {
            e.preventDefault();
            checkboxes.forEach(cb => cb.checked = false);
        });
    }
});
</script>
@endsection
