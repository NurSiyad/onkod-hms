@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('attendance_devices.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Devices
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-link text-danger me-2"></i> Staff Device Mappings
                @if($deviceId)
                    @php $selectedDevice = $devices->firstWhere('id', $deviceId); @endphp
                    @if($selectedDevice)
                        <span class="fs-5 text-muted fw-normal ms-2">— {{ $selectedDevice->device_name }}</span>
                    @endif
                @endif
            </h2>
        </div>
        @if(auth()->user()->canShowAction('staff_device_mappings.create'))
        <a href="{{ route('staff_device_mappings.create', $deviceId ? ['attendance_device_id' => $deviceId] : []) }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Mapping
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

    {{-- Filter --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('staff_device_mappings.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold text-muted small">Filter by Device</label>
                    <select name="attendance_device_id" class="form-select">
                        <option value="">All Devices</option>
                        @foreach($devices as $d)
                            <option value="{{ $d->id }}" {{ $deviceId == $d->id ? 'selected' : '' }}>
                                {{ $d->device_name }} ({{ $d->device_identifier }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Department</th>
                            <th>Device</th>
                            <th>External User ID</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('staff_device_mappings.edit', 'staff_device_mappings.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mappings as $mapping)
                        <tr class="{{ !$mapping->is_active ? 'opacity-60' : '' }}">
                            <td class="ps-4 fw-semibold">{{ $mapping->staff->full_name ?? '—' }}</td>
                            <td class="text-muted small">{{ $mapping->staff->department->name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border small">{{ $mapping->attendanceDevice->device_name ?? '—' }}</span>
                            </td>
                            <td>
                                <code class="small">{{ $mapping->external_user_id }}</code>
                            </td>
                            <td>{!! $mapping->status_badge !!}</td>
                            @if(auth()->user()->canShowAnyAction('staff_device_mappings.edit', 'staff_device_mappings.delete'))
                            <td class="text-end pe-4">
                                <div class="d-flex gap-2 justify-content-end">
                                    @if(auth()->user()->canShowAction('staff_device_mappings.edit'))
                                    {{-- Toggle active/inactive --}}
                                    <form action="{{ route('staff_device_mappings.toggleStatus', $mapping) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                            class="btn btn-sm {{ $mapping->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                            title="{{ $mapping->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="fa-solid {{ $mapping->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('staff_device_mappings.edit', $mapping) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('staff_device_mappings.delete'))
                                    <form action="{{ route('staff_device_mappings.destroy', $mapping) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this mapping?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('staff_device_mappings.edit', 'staff_device_mappings.delete') ? 6 : 5 }}" class="text-center text-muted py-5">
                                <i class="fa-solid fa-link-slash fa-2x mb-2 d-block text-secondary opacity-50"></i>
                                No mappings found.
                                @if(auth()->user()->canShowAction('staff_device_mappings.create'))
                                <a href="{{ route('staff_device_mappings.create', $deviceId ? ['attendance_device_id' => $deviceId] : []) }}">Add the first mapping</a>.
                                @endif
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
