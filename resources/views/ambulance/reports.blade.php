@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Ambulance Fleet Reports
            </h2>
            <small class="text-muted">Analyse trips, revenue, maintenance costs, fuel usage, and driver performance</small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-light border">
                <i class="fa-solid fa-print me-1"></i> Print Report
            </button>
            <button onclick="downloadPDF()" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </button>
        </div>
    </div>

    <div class="no-print">
        @include('ambulance.tabs')
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('ambulance.reports') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Report Type</label>
                    <select name="type" class="form-select">
                        <option value="trips"       {{ $type === 'trips'       ? 'selected' : '' }}>All Trips Log</option>
                        <option value="revenue"     {{ $type === 'revenue'     ? 'selected' : '' }}>Revenue / Billing</option>
                        <option value="usage"       {{ $type === 'usage'       ? 'selected' : '' }}>Vehicle Usage Summary</option>
                        <option value="drivers"     {{ $type === 'drivers'     ? 'selected' : '' }}>Driver Performance</option>
                        <option value="maintenance" {{ $type === 'maintenance' ? 'selected' : '' }}>Maintenance Costs</option>
                        <option value="fuel"        {{ $type === 'fuel'        ? 'selected' : '' }}>Fuel Consumption</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $start_date }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $end_date }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-danger-custom w-100">
                        <i class="fa-solid fa-filter me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Printable Report -->
    <div class="card shadow-sm border-0 rounded-3" id="printable-report">
        <div class="card-body p-4 p-md-5">
            @include('partials.print_header', [
                'title'    => 'AMBULANCE FLEET REPORT',
                'subtitle' => 'Report: ' . ucwords(str_replace('_', ' ', $type)) .
                              "\nPeriod: " . \Carbon\Carbon::parse($start_date)->format('M d, Y') .
                              ' to ' . \Carbon\Carbon::parse($end_date)->format('M d, Y')
            ])

            <div class="mt-4 table-responsive">
                {{-- ── TRIPS ──────────────────────────────────────────────────── --}}
                @if($type === 'trips')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Trip #</th>
                                <th>Patient</th>
                                <th>Vehicle</th>
                                <th>Driver</th>
                                <th>Pickup Time</th>
                                <th>Distance (km)</th>
                                <th>Charges ($)</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $trip)
                            <tr>
                                <td>{{ $trip->trip_number }}</td>
                                <td>{{ $trip->patient_name }}</td>
                                <td>{{ $trip->ambulance->vehicle_number ?? 'N/A' }}</td>
                                <td>{{ $trip->driver->name ?? 'N/A' }}</td>
                                <td>{{ $trip->pickup_time ? $trip->pickup_time->format('M d, Y h:i A') : 'N/A' }}</td>
                                <td>{{ $trip->distance }}</td>
                                <td>${{ number_format($trip->charges, 2) }}</td>
                                <td>{{ ucfirst($trip->payment_status) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center py-4">No trips found in this period.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="5" class="text-end">Totals:</td>
                                <td>{{ $data->sum('distance') }} km</td>
                                <td>${{ number_format($data->sum('charges'), 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                {{-- ── REVENUE ────────────────────────────────────────────────── --}}
                @elseif($type === 'revenue')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Trip #</th>
                                <th>Patient</th>
                                <th>Completion Date</th>
                                <th>Charges ($)</th>
                                <th>Bill Number</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $trip)
                            <tr>
                                <td>{{ $trip->trip_number }}</td>
                                <td>{{ $trip->patient_name }}</td>
                                <td>{{ $trip->completion_time ? $trip->completion_time->format('M d, Y') : 'N/A' }}</td>
                                <td class="fw-bold">${{ number_format($trip->charges, 2) }}</td>
                                <td>{{ $trip->bill ? $trip->bill->bill_number : 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center py-4">No revenue data for this period.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">Total Revenue:</td>
                                <td class="text-success">${{ number_format($data->sum('charges'), 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                {{-- ── VEHICLE USAGE ──────────────────────────────────────────── --}}
                @elseif($type === 'usage')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Vehicle Number</th>
                                <th>Brand / Model</th>
                                <th>Total Trips</th>
                                <th>Total Distance (km)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $row)
                            <tr>
                                <td class="fw-bold">{{ $row->ambulance->vehicle_number ?? 'N/A' }}</td>
                                <td>{{ $row->ambulance ? $row->ambulance->brand . ' ' . $row->ambulance->model : 'N/A' }}</td>
                                <td>{{ $row->total_trips }}</td>
                                <td>{{ number_format($row->total_distance, 1) }} km</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center py-4">No vehicle usage data found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                {{-- ── DRIVER PERFORMANCE ─────────────────────────────────────── --}}
                @elseif($type === 'drivers')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Driver Name</th>
                                <th>License #</th>
                                <th>Total Trips</th>
                                <th>Total Revenue ($)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $row)
                            <tr>
                                <td class="fw-bold">{{ $row->driver->name ?? 'N/A' }}</td>
                                <td>{{ $row->driver->license_number ?? 'N/A' }}</td>
                                <td>{{ $row->total_trips }}</td>
                                <td>${{ number_format($row->total_revenue, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center py-4">No driver trip data found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                {{-- ── MAINTENANCE ────────────────────────────────────────────── --}}
                @elseif($type === 'maintenance')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Vehicle #</th>
                                <th>Service Date</th>
                                <th>Maintenance Type</th>
                                <th>Vendor</th>
                                <th>Cost ($)</th>
                                <th>Next Service Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $mt)
                            <tr>
                                <td class="fw-bold">{{ $mt->ambulance->vehicle_number ?? 'N/A' }}</td>
                                <td>{{ $mt->service_date->format('M d, Y') }}</td>
                                <td>{{ $mt->maintenance_type }}</td>
                                <td>{{ $mt->vendor ?? 'N/A' }}</td>
                                <td>${{ number_format($mt->cost, 2) }}</td>
                                <td>{{ $mt->next_service_date ? $mt->next_service_date->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center py-4">No maintenance records found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="4" class="text-end">Total Cost:</td>
                                <td class="text-danger">${{ number_format($data->sum('cost'), 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>

                {{-- ── FUEL ───────────────────────────────────────────────────── --}}
                @elseif($type === 'fuel')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Vehicle #</th>
                                <th>Date</th>
                                <th>Fuel Amount (L)</th>
                                <th>Cost ($)</th>
                                <th>Cost/Litre</th>
                                <th>Odometer (km)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $fl)
                            <tr>
                                <td class="fw-bold">{{ $fl->ambulance->vehicle_number ?? 'N/A' }}</td>
                                <td>{{ $fl->date->format('M d, Y') }}</td>
                                <td>{{ $fl->fuel_amount }} L</td>
                                <td>${{ number_format($fl->cost, 2) }}</td>
                                <td>${{ $fl->fuel_amount > 0 ? number_format($fl->cost / $fl->fuel_amount, 2) : 'N/A' }}/L</td>
                                <td>{{ $fl->odometer_reading ? number_format($fl->odometer_reading) . ' km' : 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center py-4">No fuel data found.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Totals:</td>
                                <td>{{ number_format($data->sum('fuel_amount'), 1) }} L</td>
                                <td class="text-danger">${{ number_format($data->sum('cost'), 2) }}</td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>

            <div class="mt-5 border-top pt-4">
                @include('partials.print_footer')
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function downloadPDF() {
    const element = document.getElementById('printable-report');
    html2pdf().set({
        margin: 0.5,
        filename: 'ambulance_report_{{ $type }}.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
    }).from(element).save();
}
</script>
@endsection
