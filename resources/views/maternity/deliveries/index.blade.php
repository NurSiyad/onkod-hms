@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby-carriage text-danger me-2"></i> Labour &amp; Delivery Log
            </h2>
            <p class="text-muted small mb-0">Record births, delivery procedures, attending surgical/midwife teams, newborn links</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
        <a href="{{ route('maternity.deliveries.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record New Delivery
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

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.deliveries.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search delivery #, patient name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="delivery_type" class="form-select form-select-sm">
                        <option value="">All Delivery Types</option>
                        @foreach($deliveryTypes as $dt)
                        <option value="{{ $dt }}" {{ request('delivery_type') === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'delivery_type', 'date_from']))
                    <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                    <thead class="table-light">
                        <tr>
                            <th>Delivery #</th>
                            <th>Mother Name</th>
                            <th>Date &amp; Time</th>
                            <th>Delivery Mode</th>
                            <th>Attending Doctor / Midwife</th>
                            <th>Blood Loss</th>
                            <th>Newborns</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $del)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="fw-bold text-success">
                                    {{ $del->delivery_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $del->patient->full_name ?? 'N/A' }}</div>
                                <div class="small">
                                    <a href="{{ route('maternity.mothers.show', $del->maternity_id) }}" class="text-muted text-decoration-none">
                                        <i class="fa-solid fa-link me-1"></i>{{ $del->maternity->maternity_number ?? 'Mat #' . $del->maternity_id }}
                                    </a>
                                </div>
                            </td>
                            <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                            <td class="small">
                                <div><i class="fa-solid fa-user-doctor me-1 text-muted"></i>{{ $del->attendingDoctor->full_name ?? '—' }}</div>
                                <div><i class="fa-solid fa-user-nurse me-1 text-muted"></i>{{ $del->attendingMidwife->full_name ?? '—' }}</div>
                            </td>
                            <td>{{ $del->blood_loss_ml ? $del->blood_loss_ml . ' ml' : '—' }}</td>
                            <td>
                                <span class="badge bg-primary">
                                    <i class="fa-solid fa-baby me-1"></i> {{ $del->newborns->count() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $del->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">
                                    {{ ucfirst($del->delivery_status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.deliveries.edit', $del->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-baby-carriage fa-2x mb-2 text-secondary d-block"></i>
                                No delivery records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($deliveries->hasPages())
            <div class="p-3 border-top">
                {{ $deliveries->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection