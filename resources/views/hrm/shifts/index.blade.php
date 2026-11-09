@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-business-time text-danger me-2"></i> Shifts Management</h2>
        <a href="{{ route('shifts.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Shift
        </a>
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

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Shift Name</th>
                            <th>Timing</th>
                            <th>Days Applicable</th>
                            <th>Staff Count</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAction('shifts.manage'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $shift)
                        <tr>
                            <td class="ps-4 fw-semibold text-dark">{{ $shift->name }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }}
                                </span>
                            </td>
                            <td>
                                @if($shift->days_applicable)
                                    @foreach($shift->days_applicable as $day)
                                        <span class="badge bg-secondary text-capitalize small">{{ substr($day, 0, 3) }}</span>
                                    @endforeach
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary rounded-circle" style="width:24px; height:24px; line-height:16px;">{{ $shift->staff_count }}</span>
                            </td>
                            <td>
                                @if($shift->status)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAction('shifts.manage'))
                            <td class="text-end pe-4">
                                <a href="{{ route('shifts.assign', $shift) }}" class="btn btn-sm btn-light border text-success" title="Assign Staff">
                                    <i class="fa-solid fa-user-plus"></i>
                                </a>
                                <a href="{{ route('shifts.edit', $shift) }}" class="btn btn-sm btn-light border text-primary" title="Edit Shift"><i class="fa-solid fa-pen"></i></a>
                                <form action="{{ route('shifts.destroy', $shift) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Shift"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAction('shifts.manage') ? 6 : 5 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-clock fs-1 text-light mb-3 d-block"></i>
                                No shifts found. Click "Add Shift" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
