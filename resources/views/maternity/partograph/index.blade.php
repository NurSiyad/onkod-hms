@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-chart-line text-danger me-2"></i> Partograph / Labour Monitoring
            </h2>
            <p class="text-muted small mb-0">Monitor labour progression, cervical dilation, fetal heart rate, and maternal condition</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create') || auth()->user()->hasPermission('maternity.create'))
        <a href="{{ route('maternity.partograph.create') }}" class="btn btn-danger shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Start New Partograph
        </a>
        @endif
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

    <!-- Search / Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.partograph.index') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="patient_id" class="form-select form-select-sm select2">
                        <option value="">-- All Patients --</option>
                        @foreach($patients as $p)
                            <option value="{{ $p->id }}" {{ request('patient_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->full_name }} ({{ $p->patient_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- All Statuses --</option>
                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="emergency_cesarean" {{ request('status') == 'emergency_cesarean' ? 'selected' : '' }}>Emergency C-Section</option>
                        <option value="transferred" {{ request('status') == 'transferred' ? 'selected' : '' }}>Transferred</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="doctor_id" class="form-select form-select-sm select2">
                        <option value="">-- Attending Doctor --</option>
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}" {{ request('doctor_id') == $doc->id ? 'selected' : '' }}>
                                Dr. {{ $doc->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" placeholder="From date">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" placeholder="To date">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-danger w-100"><i class="fa-solid fa-filter"></i></button>
                    @if(request()->hasAny(['patient_id', 'status', 'doctor_id', 'date_from', 'date_to']))
                    <a href="{{ route('maternity.partograph.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-xmark"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small">
                        <tr>
                            <th class="ps-3">Partograph #</th>
                            <th>Patient</th>
                            <th>Labour Start</th>
                            <th>Rupture of Memb.</th>
                            <th>Latest Progress</th>
                            <th>Care Team</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($partographs as $pg)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">
                                <a href="{{ route('maternity.partograph.show', $pg->id) }}" class="text-decoration-none text-danger">
                                    {{ $pg->partograph_number }}
                                </a>
                                @if($pg->maternity)
                                <div class="small text-muted font-monospace">{{ $pg->maternity->maternity_number }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $pg->patient->full_name ?? '—' }}</div>
                                <small class="text-muted">{{ $pg->patient->patient_number ?? '—' }} | {{ $pg->patient->age ?? '—' }}y</small>
                            </td>
                            <td>
                                <div>{{ $pg->start_time ? $pg->start_time->format('d M Y') : '—' }}</div>
                                <small class="text-muted">{{ $pg->start_time ? $pg->start_time->format('H:i') : '' }}</small>
                            </td>
                            <td>
                                @if($pg->rupture_of_membranes_time)
                                    <div>{{ $pg->rupture_of_membranes_time->format('d M Y') }}</div>
                                    <small class="text-muted">{{ $pg->rupture_of_membranes_time->format('H:i') }}</small>
                                @else
                                    <span class="badge bg-light text-muted">Intact</span>
                                @endif
                            </td>
                            <td>
                                @php $latest = $pg->latestObservation; @endphp
                                @if($latest)
                                    <div>
                                        <span class="badge bg-primary me-1">{{ $latest->cervix_dilation ?? $pg->initial_cervix_dilation }} cm</span>
                                        @if($latest->fetal_heart_rate)
                                            <span class="badge bg-info text-dark">{{ $latest->fetal_heart_rate }} bpm</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $latest->recorded_at->format('H:i') }} ({{ $pg->observations->count() }} readings)</small>
                                @else
                                    <span class="badge bg-secondary">Initial: {{ $pg->initial_cervix_dilation }} cm</span>
                                @endif
                            </td>
                            <td>
                                <div class="small text-dark">Doc: {{ $pg->doctor ? 'Dr. ' . $pg->doctor->full_name : '—' }}</div>
                                <div class="small text-muted">Midwife: {{ $pg->midwife ? $pg->midwife->full_name : '—' }}</div>
                            </td>
                            <td>
                                <span class="{{ $pg->statusBadgeClass() }}">{{ $pg->statusLabel() }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.partograph.show', $pg->id) }}" class="btn btn-outline-primary" title="View Chart & Progress">
                                        <i class="fa-solid fa-chart-area"></i> Chart
                                    </a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit') || auth()->user()->hasPermission('maternity.edit'))
                                    <a href="{{ route('maternity.partograph.edit', $pg->id) }}" class="btn btn-outline-secondary" title="Edit Partograph">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delete') || auth()->user()->hasPermission('maternity.delete'))
                                    <form action="{{ route('maternity.partograph.destroy', $pg->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete Partograph {{ $pg->partograph_number }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete Partograph">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-chart-line fa-3x mb-3 text-light d-block"></i>
                                <h5>No Partograph Records Found</h5>
                                <p class="small mb-3">No labour progress charts have been recorded yet.</p>
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create') || auth()->user()->hasPermission('maternity.create'))
                                <a href="{{ route('maternity.partograph.create') }}" class="btn btn-sm btn-danger">
                                    <i class="fa-solid fa-plus me-1"></i> Start First Partograph
                                </a>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($partographs->hasPages())
            <div class="p-3 border-top">
                {{ $partographs->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
