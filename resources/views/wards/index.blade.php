@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-bed text-danger me-2"></i> Wards & Bed Management</h2>
        <a href="{{ route('wards.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Ward
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Ward Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-hospital fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Wards</p><h5 class="fw-bold mb-0">{{ $stats['total_wards'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-bed fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Beds</p><h5 class="fw-bold mb-0">{{ $stats['total_beds'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Available Beds</p><h5 class="fw-bold mb-0 text-success">{{ $stats['available'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-person-dots-from-line fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Occupied Beds</p><h5 class="fw-bold mb-0 text-danger">{{ $stats['occupied'] }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Bar -->
    @if($wards->count() > 0)
    <div class="mb-4">
        <div class="input-group shadow-sm" style="max-width:400px;">
            <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
            <input type="text" id="wardSearch" class="form-control border-start-0 ps-0" placeholder="Search wards by name, type or department..." autocomplete="off">
        </div>
    </div>

    <!-- Ward Cards Grid -->
    <div class="row g-4" id="wardsGrid">
        @foreach($wards as $ward)
        @php
            $percent = $ward->total_beds > 0 ? round(($ward->occupied_beds / $ward->total_beds) * 100) : 0;
            $barColor = $percent >= 90 ? 'danger' : ($percent >= 60 ? 'warning' : 'success');
            $typeColors = ['general'=>'primary','ICU'=>'danger','maternity'=>'pink','pediatric'=>'info','surgical'=>'dark'];
            $typeColor = $typeColors[$ward->ward_type] ?? 'secondary';
        @endphp
        <div class="col-xl-4 col-md-6 ward-card-col" data-name="{{ strtolower($ward->name) }}" data-type="{{ strtolower($ward->ward_type) }}" data-dept="{{ strtolower($ward->department->name ?? '') }}">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">{{ $ward->name }}</h5>
                            <span class="badge bg-{{ $typeColor }} bg-opacity-10 text-{{ $typeColor }} border border-{{ $typeColor }} text-capitalize">
                                {{ $ward->ward_type }}
                            </span>
                            @if($ward->department)
                            <span class="badge bg-light text-dark border ms-1">{{ $ward->department->name }}</span>
                            @endif
                        </div>
                        <span class="badge {{ $ward->status ? 'bg-success' : 'bg-secondary' }}">
                            {{ $ward->status ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <!-- Bed Occupancy -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-muted">Bed Occupancy</span>
                            <span class="small fw-bold text-{{ $barColor }}">{{ $percent }}%</span>
                        </div>
                        <div class="progress" style="height:8px;border-radius:4px;">
                            <div class="progress-bar bg-{{ $barColor }}" style="width:{{ $percent }}%"></div>
                        </div>
                    </div>

                    <div class="row text-center g-2 mb-3">
                        <div class="col-4">
                            <div class="bg-light rounded p-2">
                                <div class="fw-bold fs-5">{{ $ward->total_beds }}</div>
                                <div class="text-muted" style="font-size:0.7rem;">Total</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-success bg-opacity-10 rounded p-2">
                                <div class="fw-bold fs-5 text-success">{{ $ward->available_beds }}</div>
                                <div class="text-muted" style="font-size:0.7rem;">Free</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-danger bg-opacity-10 rounded p-2">
                                <div class="fw-bold fs-5 text-danger">{{ $ward->occupied_beds }}</div>
                                <div class="text-muted" style="font-size:0.7rem;">Occupied</div>
                            </div>
                        </div>
                    </div>

                    @if($ward->patient)
                    <div class="alert alert-warning py-2 mb-2" style="font-size:0.8rem;">
                        <i class="fa-solid fa-user-injured me-1"></i>
                        <strong>Admitted:</strong> {{ $ward->patient->first_name }} {{ $ward->patient->last_name ?? '' }}
                    </div>
                    @endif

                    <div class="text-end d-flex justify-content-end gap-1">
                        <a href="{{ route('wards.show', $ward) }}" class="btn btn-sm btn-light border text-primary" title="View Details">
                            <i class="fa-solid fa-eye me-1"></i> View
                        </a>
                        <a href="{{ route('wards.edit', $ward) }}" class="btn btn-sm btn-light border text-success" title="Edit Ward">
                            <i class="fa-solid fa-pen me-1"></i> Edit
                        </a>
                        <form action="{{ route('wards.destroy', $ward) }}" method="POST" class="d-inline delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Ward">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div id="wardsNoResult" class="text-center py-5 text-muted d-none">
        <i class="fa-solid fa-magnifying-glass-minus fs-1 text-light mb-3 d-block"></i>
        No wards match your search.
    </div>
    @else
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-bed fs-1 text-light mb-3 d-block"></i>
            No wards created yet. Click "Add Ward" to set up the hospital infrastructure.
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('#wardSearch').on('input', function() {
        var q = $(this).val().toLowerCase().trim();
        var anyVisible = false;
        $('.ward-card-col').each(function() {
            var name = $(this).data('name') || '';
            var type = $(this).data('type') || '';
            var dept = $(this).data('dept') || '';
            var match = !q || name.includes(q) || type.includes(q) || dept.includes(q);
            $(this).toggle(match);
            if (match) anyVisible = true;
        });
        $('#wardsNoResult').toggleClass('d-none', anyVisible);
    });
});
</script>
@endpush
@endsection
