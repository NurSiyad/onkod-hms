@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-warehouse text-danger me-2"></i> Blood Stock Inventory
            </h2>
            <small class="text-muted">Monitor available, reserved, and expired blood bags in stock</small>
        </div>
    </div>

    <!-- Navigation Tabs -->
    @include('blood_bank.tabs')

    <!-- stock grid -->
    <div class="row g-3 mb-4">
        @foreach($inventories as $inv)
        @php
            $cardBg = 'bg-white';
            $border = '';
            $alertText = '';
            if ($inv->available_units <= 2) {
                $cardBg = 'bg-danger bg-opacity-10';
                $border = 'border border-danger';
                $alertText = '<div class="text-danger small mt-1 fw-bold"><i class="fa-solid fa-triangle-exclamation"></i> Critical Low Stock!</div>';
            } elseif ($inv->available_units <= 5) {
                $cardBg = 'bg-warning bg-opacity-10';
                $border = 'border border-warning';
                $alertText = '<div class="text-warning small mt-1 fw-bold"><i class="fa-solid fa-triangle-exclamation"></i> Low Stock Alert</div>';
            }
        @endphp
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card shadow-sm border-0 rounded-3 {{ $cardBg }} {{ $border }} h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center justify-content-center bg-danger rounded-circle text-white fw-bold" style="width: 55px; height: 55px; font-size: 1.5rem;">
                            {{ $inv->blood_group }}
                        </div>
                        <div class="text-end">
                            <span class="text-muted small text-uppercase fw-bold d-block">Available Stock</span>
                            <span class="fs-2 fw-bold text-dark">{{ $inv->available_units }} <span class="fs-6 text-muted">bag(s)</span></span>
                        </div>
                    </div>

                    <div class="border-top pt-2 mt-2 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Bags Received:</span>
                            <span class="fw-bold">{{ $inv->quantity }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-primary">
                            <span>Reserved for Patients:</span>
                            <span class="fw-bold">{{ $inv->reserved_units }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-success">
                            <span>Total Bags Issued:</span>
                            <span class="fw-bold">{{ $inv->issued_units }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-danger">
                            <span>Expired Bags:</span>
                            <span class="fw-bold">{{ $inv->expired_units }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-0">
                            <span class="text-muted">Storage Location:</span>
                            <span class="fw-semibold text-muted">{{ $inv->storage_location ?? 'Blood Fridge 1' }}</span>
                        </div>
                    </div>
                    {!! $alertText !!}
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Inventory table details -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list me-2"></i> Inventory Storage Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Blood Group</th>
                            <th>Total Collections</th>
                            <th>Available Units (In Stock)</th>
                            <th>Reserved Units</th>
                            <th>Issued Units</th>
                            <th>Expired Units</th>
                            <th>Storage Fridge / Location</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($inventories as $inv)
                        <tr>
                            <td><span class="badge bg-danger px-2.5 py-1.5 fs-6">{{ $inv->blood_group }}</span></td>
                            <td class="fw-bold">{{ $inv->quantity }} unit(s)</td>
                            <td class="fw-bold text-success fs-5">{{ $inv->available_units }} unit(s)</td>
                            <td class="text-primary">{{ $inv->reserved_units }} unit(s)</td>
                            <td class="text-success">{{ $inv->issued_units }} unit(s)</td>
                            <td class="text-danger">{{ $inv->expired_units }} unit(s)</td>
                            <td><i class="fa-solid fa-box-tissue text-muted me-1"></i> {{ $inv->storage_location ?? 'Blood Fridge 1' }}</td>
                            <td>
                                @if($inv->available_units <= 2)
                                <span class="badge bg-danger text-uppercase">Critical Low</span>
                                @elseif($inv->available_units <= 5)
                                <span class="badge bg-warning text-dark text-uppercase">Low Stock</span>
                                @else
                                <span class="badge bg-success text-uppercase">Normal</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
