@extends('layouts.app')

@section('content')
<style>
.stats-flex-container {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 1.5rem !important;
}
.stat-card-col {
    flex: 1 1 240px !important;
    min-width: 220px !important;
    margin-bottom: 0 !important;
}
.dashboard-flex-row {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 1.5rem !important;
}
.dashboard-flex-col {
    flex: 1 1 350px !important;
    min-width: 280px !important;
    margin-bottom: 0 !important;
}
.live-pulse {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #198754;
    border-radius: 50%;
    margin-left: 8px;
    animation: pulse 1.5s infinite;
    vertical-align: middle;
}
@keyframes pulse {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
    }
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 5px rgba(25, 135, 84, 0);
    }
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
    }
}
</style>
<div class="container-fluid py-4">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-chart-line text-danger me-2"></i> Dashboard Overview <span class="live-pulse" title="Live Polling Active"></span></h2>
            <p class="text-muted mb-0">
                @if($greeting = \App\Models\Setting::get('dashboard_header_text'))
                    {{ str_replace('{name}', Auth::user()->name, $greeting) }}
                @else
                    Welcome back, <strong>{{ Auth::user()->name }}</strong>! Here's what's happening at the hospital today
                @endif
                — <span class="text-danger fw-semibold">{{ now()->format('l, F j, Y') }}</span>.
            </p>
        </div>
    </div>

    <!-- Stats Cards Row 1 -->
    <div class="stats-flex-container mb-4" id="statsCardsRow">
        @if(auth()->user()->hasPermission('patients.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-primary border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Total Patients</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-total-patients">{{ number_format($stats['total_patients']) }}</h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-users fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        @if(auth()->user()->canShowAction('patients.quick_create'))
                        <a href="{{ route('patients.create') }}" class="text-primary small fw-bold text-decoration-none">
                            <i class="fa-solid fa-plus me-1"></i> Register Patient
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('staff.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-success border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Active Doctors</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-total-doctors">{{ number_format($stats['total_doctors']) }}</h3>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-user-doctor fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        @if(auth()->user()->canShowAction('staff.create'))
                        <a href="{{ route('staff.create') }}" class="text-success small fw-bold text-decoration-none">
                            <i class="fa-solid fa-plus me-1"></i> Add Staff
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('appointments.view') || auth()->user()->hasPermission('queue.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-warning border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Today's Appointments</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-today-appointments">{{ number_format($stats['today_appointments']) }}</h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-calendar-check fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        @if($stats['pending_appointments'] > 0)
                        <span class="text-warning small fw-bold"><i class="fa-solid fa-clock me-1"></i>{{ $stats['pending_appointments'] }} Pending</span>
                        @else
                        <span class="text-success small fw-bold"><i class="fa-solid fa-check me-1"></i> All Clear</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('billing.view') || auth()->user()->hasPermission('finance_reports.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-danger border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Revenue (Paid Bills)</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-total-revenue">${{ number_format($stats['total_revenue'], 2) }}</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-wallet fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3" id="stat-pending-bills-container">
                        @if($stats['pending_bills'] > 0)
                        <span class="text-danger small fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $stats['pending_bills'] }} Pending {{ $stats['pending_bills'] == 1 ? 'Bill' : 'Bills' }}</span>
                        @else
                        <span class="text-success small fw-bold"><i class="fa-solid fa-check me-1"></i> No Pending Bills</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Stats Cards Row 2 -->
    <div class="row g-4 mb-4">
        @if(auth()->user()->hasPermission('wards.view') || auth()->user()->hasPermission('beds.view'))
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;">
                        <i class="fa-solid fa-bed fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Available Beds</p>
                        <h5 class="fw-bold mb-0 text-dark" id="stat-available-beds">{{ $stats['available_beds'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('medicines.view'))
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="{{ $stats['low_stock_medicines'] > 0 ? 'bg-danger' : 'bg-success' }} bg-opacity-10 {{ $stats['low_stock_medicines'] > 0 ? 'text-danger' : 'text-success' }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;">
                        <i class="fa-solid fa-pills fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Low Stock Medicines</p>
                        <h5 class="fw-bold mb-0 {{ $stats['low_stock_medicines'] > 0 ? 'text-danger' : 'text-dark' }}" id="stat-low-stock-medicines">{{ $stats['low_stock_medicines'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('appointments.create') || auth()->user()->hasPermission('admissions.create') || auth()->user()->hasPermission('billing.create') || auth()->user()->hasPermission('prescriptions.create'))
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2 py-2">
                    @if(auth()->user()->canShowAction('appointments.quick_book'))
                    <div class="text-center">
                        <a href="{{ route('appointments.create') }}" class="btn btn-danger-custom btn-sm px-3 shadow-sm">
                            <i class="fa-solid fa-calendar-plus me-1"></i> Book Appointment
                        </a>
                    </div>
                    @endif
                    @if(auth()->user()->canShowAction('admissions.create'))
                    <div class="text-center">
                        <a href="{{ route('admissions.create') }}" class="btn btn-info btn-sm text-white px-3 shadow-sm">
                            <i class="fa-solid fa-hospital-user me-1"></i> Admit Patient
                        </a>
                    </div>
                    @endif
                    @if(auth()->user()->canShowAction('billing.create'))
                    <div class="text-center">
                        <a href="{{ route('bills.create') }}" class="btn btn-outline-secondary btn-sm px-3">
                            <i class="fa-solid fa-file-invoice me-1"></i> New Bill
                        </a>
                    </div>
                    @endif
                    @if(auth()->user()->canShowAction('prescriptions.create'))
                    <div class="text-center">
                        <a href="{{ route('prescriptions.create') }}" class="btn btn-outline-secondary btn-sm px-3">
                            <i class="fa-solid fa-prescription me-1"></i> Write Rx
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- IPD Stats Row -->
    @if(auth()->user()->hasPermission('admissions.view') || auth()->user()->hasPermission('wards.view') || auth()->user()->hasPermission('beds.view'))
    <div class="stats-flex-container mb-4">
        @if(auth()->user()->hasPermission('admissions.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-info border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Currently Admitted (IPD)</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-admitted-patients">{{ number_format($stats['admitted_patients']) }}</h3>
                        </div>
                        <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-hospital-user fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('admissions.index') }}" class="text-info small fw-bold text-decoration-none">
                            <i class="fa-solid fa-arrow-right me-1"></i> View Admissions
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-danger border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Critical Patients</p>
                            <h3 class="fw-bold mb-0 text-danger" id="stat-critical-patients">{{ number_format($stats['critical_patients']) }}</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-triangle-exclamation fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small">Requires urgent attention</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-secondary border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Discharged Today</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-discharged-today">{{ number_format($stats['discharged_today']) }}</h3>
                        </div>
                        <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-door-open fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small">Discharged patients today</span>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('wards.view') || auth()->user()->hasPermission('beds.view'))
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-primary border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">IPD Bed Occupancy</p>
                            <h3 class="fw-bold mb-0 text-dark" id="stat-occupied-beds">{{ $stats['occupied_beds'] }} / {{ $stats['total_beds'] }}</h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-bed fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" id="stat-bed-progressbar" role="progressbar" style="width: {{ $stats['total_beds'] > 0 ? ($stats['occupied_beds'] / $stats['total_beds']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Bottom Row: Recent Patients + Recent Appointments + Recent Admissions -->
    <div class="dashboard-flex-row">
        <!-- Recent Patients -->
        @if(auth()->user()->hasPermission('patients.view'))
        <div class="dashboard-flex-col">
            <div class="card shadow-sm border-0 rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Recent Patients</h5>
                    <a href="{{ route('patients.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                </div>
                <div class="card-body pt-0">
                    @forelse($recent_patients as $patient)
                    <div class="d-flex align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold flex-shrink-0" style="width:38px;height:38px;font-size:0.8rem;">
                            {{ substr($patient->first_name, 0, 1) }}{{ substr($patient->last_name ?? '', 0, 1) }}
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-semibold" style="font-size:0.9rem;">{{ $patient->first_name }} {{ $patient->last_name }}</h6>
                            <small class="text-muted">{{ $patient->gender ?? '—' }} &bull; {{ $patient->blood_group ?? 'Unknown Blood' }}</small>
                        </div>
                        @if(auth()->user()->canShowAction('patients.view'))
                        <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-sm btn-light border ms-2"><i class="fa-solid fa-eye small"></i></a>
                        @endif
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-users fs-2 d-block mb-2 text-light"></i>
                        No patients registered yet.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Appointments -->
        @if(auth()->user()->hasPermission('appointments.view') || auth()->user()->hasPermission('queue.view'))
        <div class="dashboard-flex-col">
            <div class="card shadow-sm border-0 rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Recent Appointments</h5>
                    <a href="{{ route('appointments.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Patient</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_appointments as $apt)
                                <tr>
                                    <td class="ps-3 fw-semibold" style="font-size:0.9rem;">{{ ($apt->patient->first_name ?? '') . ' ' . ($apt->patient->last_name ?? 'N/A') }}</td>
                                    <td class="text-muted small">{{ $apt->staff ? $apt->staff->first_name . ' ' . $apt->staff->last_name : 'N/A' }}</td>
                                    <td>
                                        @if($apt->status === 'pending')
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @elseif($apt->status === 'confirmed')
                                            <span class="badge bg-primary">Confirmed</span>
                                        @elseif($apt->status === 'in_progress' || $apt->status === 'in-progress')
                                            <span class="badge bg-info text-dark">In Progress</span>
                                        @elseif($apt->status === 'completed')
                                            <span class="badge bg-success">Completed</span>
                                        @elseif($apt->status === 'cancelled')
                                            <span class="badge bg-danger">Cancelled</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucwords(str_replace('_', ' ', $apt->status)) }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No appointments.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Admissions -->
        @if(auth()->user()->hasPermission('admissions.view'))
        <div class="dashboard-flex-col">
            <div class="card shadow-sm border-0 rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Recent Admissions</h5>
                    <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                </div>
                <div class="card-body pt-0">
                    @forelse($recent_admissions as $admission)
                    <div class="d-flex align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="bg-info text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase fw-bold flex-shrink-0" style="width:38px;height:38px;font-size:0.8rem;">
                            {{ substr($admission->patient->first_name, 0, 1) }}{{ substr($admission->patient->last_name ?? '', 0, 1) }}
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-semibold" style="font-size:0.9rem;">
                                {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}
                            </h6>
                            <small class="text-muted">
                                Ward: {{ $admission->ward->name }} &bull; Bed: {{ $admission->bed->bed_number }}
                            </small>
                            <div class="mt-1">
                                {!! $admission->status_badge !!}
                            </div>
                        </div>
                        @if(auth()->user()->canShowAction('admissions.view'))
                        <a href="{{ route('admissions.show', $admission->id) }}" class="btn btn-sm btn-light border ms-2"><i class="fa-solid fa-eye small"></i></a>
                        @endif
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-hospital-user fs-2 d-block mb-2 text-light"></i>
                        No active admissions.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    function updateDashboardStats() {
        $.ajax({
            url: "{{ route('dashboard.stats') }}",
            type: "GET",
            dataType: "json",
            success: function(stats) {
                // Update Row 1 counters
                if ($('#stat-total-patients').length) $('#stat-total-patients').text(Number(stats.total_patients).toLocaleString());
                if ($('#stat-total-doctors').length) $('#stat-total-doctors').text(Number(stats.total_doctors).toLocaleString());
                if ($('#stat-today-appointments').length) $('#stat-today-appointments').text(Number(stats.today_appointments).toLocaleString());
                
                if ($('#stat-total-revenue').length) {
                    let formattedRevenue = '$' + Number(stats.total_revenue).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    $('#stat-total-revenue').text(formattedRevenue);
                }

                if ($('#stat-pending-bills-container').length) {
                    let count = Number(stats.pending_bills);
                    if (count > 0) {
                        $('#stat-pending-bills-container').html('<span class="text-danger small fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>' + count + ' Pending ' + (count === 1 ? 'Bill' : 'Bills') + '</span>');
                    } else {
                        $('#stat-pending-bills-container').html('<span class="text-success small fw-bold"><i class="fa-solid fa-check me-1"></i> No Pending Bills</span>');
                    }
                }

                // Update Row 2 and IPD counters
                if ($('#stat-available-beds').length) $('#stat-available-beds').text(stats.available_beds);
                if ($('#stat-low-stock-medicines').length) $('#stat-low-stock-medicines').text(stats.low_stock_medicines);
                if ($('#stat-admitted-patients').length) $('#stat-admitted-patients').text(Number(stats.admitted_patients).toLocaleString());
                if ($('#stat-critical-patients').length) $('#stat-critical-patients').text(Number(stats.critical_patients).toLocaleString());
                if ($('#stat-discharged-today').length) $('#stat-discharged-today').text(Number(stats.discharged_today).toLocaleString());
                if ($('#stat-occupied-beds').length) {
                    $('#stat-occupied-beds').text(stats.occupied_beds + ' / ' + stats.total_beds);
                }
                if ($('#stat-bed-progressbar').length) {
                    let occupancyPercent = stats.total_beds > 0 ? (stats.occupied_beds / stats.total_beds) * 100 : 0;
                    $('#stat-bed-progressbar').css('width', occupancyPercent + '%');
                }
            },
            error: function(err) {
                console.error("Dashboard stats update failed:", err);
            }
        });
    }

    // Poll every 30 seconds
    setInterval(updateDashboardStats, 30000);
});
</script>
@endpush
@endsection
