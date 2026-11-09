@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-gas-pump text-danger me-2"></i> Fuel Consumption Log
            </h2>
            <small class="text-muted">Record and monitor fuel purchases for all ambulance vehicles</small>
        </div>
        <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#addFuelModal">
            <i class="fa-solid fa-plus me-1"></i> Log Fuel Purchase
        </button>
    </div>

    @include('ambulance.tabs')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Fuel Purchased</h6>
                        <h3 class="fw-bold mb-0 text-dark">{{ number_format($fuelLogs->sum('fuel_amount'), 1) }} L</h3>
                    </div>
                    <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                        <i class="fa-solid fa-gas-pump fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Fuel Cost</h6>
                        <h3 class="fw-bold mb-0 text-dark">${{ number_format($fuelLogs->sum('cost'), 2) }}</h3>
                    </div>
                    <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                        <i class="fa-solid fa-money-bill fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted small text-uppercase fw-bold mb-1">Total Fuel Records</h6>
                        <h3 class="fw-bold mb-0 text-dark">{{ $fuelLogs->count() }}</h3>
                    </div>
                    <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                        <i class="fa-solid fa-list-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Vehicle #</th>
                            <th>Date</th>
                            <th>Fuel Amount (L)</th>
                            <th>Cost ($)</th>
                            <th>Cost/Litre</th>
                            <th>Odometer (km)</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fuelLogs as $fl)
                        <tr>
                            <td class="fw-bold">
                                <a href="{{ route('ambulances.show', $fl->ambulance) }}" class="text-danger text-decoration-none">
                                    {{ $fl->ambulance->vehicle_number }}
                                </a>
                            </td>
                            <td>{{ $fl->date->format('M d, Y') }}</td>
                            <td class="fw-bold">{{ $fl->fuel_amount }} L</td>
                            <td class="fw-bold text-danger">${{ number_format($fl->cost, 2) }}</td>
                            <td class="text-muted">${{ $fl->fuel_amount > 0 ? number_format($fl->cost / $fl->fuel_amount, 2) : 'N/A' }}/L</td>
                            <td>{{ $fl->odometer_reading ? number_format($fl->odometer_reading) . ' km' : 'N/A' }}</td>
                            <td class="text-end pe-4">
                                <form action="{{ route('ambulance_fuel_logs.destroy', $fl) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this fuel log entry?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light border"><i class="fa-solid fa-trash text-danger"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">No fuel logs found. Click 'Log Fuel Purchase' to add one.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Fuel Modal -->
<div class="modal fade" id="addFuelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-gas-pump me-2"></i> Log Fuel Purchase</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('ambulance_fuel_logs.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Select Vehicle <span class="text-danger">*</span></label>
                            <select name="ambulance_id" class="form-select select2" style="width:100%;" required>
                                <option value="">-- Select Ambulance --</option>
                                @foreach($ambulances as $amb)
                                <option value="{{ $amb->id }}">{{ $amb->vehicle_number }} – {{ $amb->brand }} {{ $amb->model }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Fuel Amount (Litres) <span class="text-danger">*</span></label>
                            <input type="number" name="fuel_amount" class="form-control" value="" min="0.1" step="0.1" placeholder="e.g. 50.5" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Total Cost ($) <span class="text-danger">*</span></label>
                            <input type="number" name="cost" class="form-control" value="" min="0" step="0.01" placeholder="e.g. 75.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Odometer Reading (km)</label>
                            <input type="number" name="odometer_reading" class="form-control" placeholder="e.g. 45250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Fuel Log
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
