@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-fingerprint text-danger me-2"></i> Attendance Devices</h2>
        @if(auth()->user()->canShowAction('attendance_devices.create'))
        <a href="{{ route('attendance_devices.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Device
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

    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body px-4 py-3">
            <p class="text-muted mb-0 small">
                <i class="fa-solid fa-circle-info text-info me-1"></i>
                Attendance devices are generic data sources (biometric terminals, USB exports, etc.) that can supply attendance data to the HMS Attendance system.
                The <strong>Device Identifier</strong> must match the stable serial number embedded in the device's export files.
            </p>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Device Identifier</th>
                            <th>Device Name</th>
                            <th>Model</th>
                            <th>Status</th>
                            <th>Mappings</th>
                            @if(auth()->user()->canShowAnyAction('attendance_devices.edit', 'attendance_devices.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($devices as $device)
                        <tr>
                            <td class="ps-4">
                                <code class="small">{{ $device->device_identifier }}</code>
                            </td>
                            <td class="fw-semibold">{{ $device->device_name }}</td>
                            <td class="text-muted small">{{ $device->model_name ?? '—' }}</td>
                            <td>{!! $device->status_badge !!}</td>
                            <td>
                                @if(auth()->user()->canShowMenu('staff_device_mappings'))
                                <a href="{{ route('staff_device_mappings.index', ['attendance_device_id' => $device->id]) }}" class="badge bg-primary text-decoration-none">
                                    {{ $device->staff_mappings_count }} mapping(s)
                                </a>
                                @else
                                <span class="badge bg-secondary">{{ $device->staff_mappings_count }} mapping(s)</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('attendance_devices.edit', 'attendance_devices.delete'))
                            <td class="text-end pe-4">
                                <div class="d-flex gap-2 justify-content-end">
                                    @if(auth()->user()->canShowAction('attendance_devices.edit'))
                                    {{-- Toggle Active/Inactive --}}
                                    <form action="{{ route('attendance_devices.toggleStatus', $device) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $device->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                            title="{{ $device->status === 'active' ? 'Deactivate' : 'Activate' }}">
                                            <i class="fa-solid {{ $device->status === 'active' ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('attendance_devices.edit', $device) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->canShowAction('attendance_devices.delete') && $device->staff_mappings_count === 0)
                                    <form action="{{ route('attendance_devices.destroy', $device) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete device \'{{ $device->device_name }}\'?')">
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
                            <td colspan="{{ auth()->user()->canShowAnyAction('attendance_devices.edit', 'attendance_devices.delete') ? 6 : 5 }}" class="text-center text-muted py-5">
                                <i class="fa-solid fa-fingerprint fa-2x mb-2 d-block text-secondary opacity-50"></i>
                                No attendance devices registered yet.
                                @if(auth()->user()->canShowAction('attendance_devices.create'))
                                <a href="{{ route('attendance_devices.create') }}">Add the first device</a>.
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
