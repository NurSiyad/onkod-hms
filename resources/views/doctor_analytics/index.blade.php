@extends('layouts.app')

@section('title', 'Doctor Performance & Revenue Analytics')

@push('styles')
<style>
/* ---- Analytics Card Styles ---- */
.analytics-card {
    border: none;
    border-radius: 14px;
    transition: transform .18s, box-shadow .18s;
    overflow: hidden;
}
.analytics-card:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(0,0,0,.12); }
.analytics-card .card-icon {
    width: 52px; height: 52px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem;
}
.analytics-card .metric-value { font-size: 1.9rem; font-weight: 700; line-height: 1.1; }
.analytics-card .metric-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; }

/* ---- Gradient headers ---- */
.card-icon-red    { background: rgba(220,53,69,.15);  color: #dc3545; }
.card-icon-blue   { background: rgba(13,110,253,.15); color: #0d6efd; }
.card-icon-green  { background: rgba(25,135,84,.15);  color: #198754; }
.card-icon-orange { background: rgba(253,126,20,.15); color: #fd7e14; }
.card-icon-purple { background: rgba(111,66,193,.15); color: #6f42c1; }
.card-icon-teal   { background: rgba(32,201,151,.15); color: #20c997; }
.card-icon-pink   { background: rgba(214,51,132,.15); color: #d63384; }
.card-icon-indigo { background: rgba(102,16,242,.15); color: #6610f2; }

/* ---- Filter bar ---- */
.filter-bar { background: #fff; border-radius: 12px; padding: 1.1rem 1.4rem; box-shadow: 0 1px 8px rgba(0,0,0,.07); }
.filter-bar .form-select, .filter-bar .form-control { border-radius: 8px; font-size: .875rem; }

/* ---- Table ---- */
.analytics-table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
.analytics-table td { vertical-align: middle; }
.analytics-table tr.clickable-row { cursor: pointer; }
.analytics-table tr.clickable-row:hover td { background: #f8f9fa; }

/* ---- Period tabs ---- */
.period-btn { border-radius: 8px; font-size: .82rem; }
.period-btn.active { background: #dc3545 !important; color: #fff !important; border-color: #dc3545 !important; }

/* ---- Chart containers ---- */
.chart-wrap { position: relative; width: 100%; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-doctor text-danger me-2"></i> Doctor Performance &amp; Revenue Analytics
            </h2>
            <small class="text-muted">Read-only hospital reporting — revenue attributed to associated services, not personal doctor income</small>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('doctor_analytics.print'))
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            @endif
            @if(auth()->user()->canShowAction('doctor_analytics.export_pdf'))
            <a href="{{ route('doctor-analytics.export') }}?{{ http_build_query(request()->all()) }}" class="btn btn-sm btn-outline-danger">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </a>
            @endif
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="filter-bar mb-4">
        <form method="GET" action="{{ route('doctor-analytics.index') }}" id="filterForm">
            <div class="row g-3 align-items-end">
                {{-- Period Quick Buttons --}}
                <div class="col-12 col-md-auto">
                    <label class="form-label fw-semibold small mb-1">Period</label>
                    <div class="btn-group" role="group">
                        @foreach(['today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year','custom'=>'Custom'] as $key=>$label)
                        <button type="submit" name="period" value="{{ $key }}"
                            class="btn btn-sm btn-outline-secondary period-btn {{ $period === $key ? 'active' : '' }}">
                            {{ $label }}
                        </button>
                        @endforeach
                    </div>
                </div>

                {{-- Custom Date Range --}}
                <div class="col-6 col-md-2" id="dateFromWrap" style="{{ $period==='custom' ? '' : 'display:none' }}">
                    <label class="form-label fw-semibold small mb-1">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-6 col-md-2" id="dateToWrap" style="{{ $period==='custom' ? '' : 'display:none' }}">
                    <label class="form-label fw-semibold small mb-1">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>

                {{-- Doctor Filter --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Doctor</label>
                    <select name="doctor_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $selectedDoctor==='all' ? 'selected' : '' }}>All Doctors</option>
                        @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" {{ $selectedDoctor == $doc->id ? 'selected' : '' }}>
                            {{ $doc->first_name }} {{ $doc->last_name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- Department Filter --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Department</label>
                    <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $selectedDept==='all' ? 'selected' : '' }}>All Departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $selectedDept == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                @if($period==='custom')
                <div class="col-auto">
                    <label class="form-label invisible small mb-1">Go</label>
                    <button type="submit" class="btn btn-sm btn-danger d-block">
                        <i class="fa-solid fa-filter me-1"></i> Apply
                    </button>
                </div>
                @endif
            </div>
        </form>
    </div>

    {{-- Reporting Period Badge --}}
    <div class="mb-3">
        <span class="badge bg-light text-dark border fw-normal fs-6 px-3 py-2">
            <i class="fa-regular fa-calendar me-1 text-danger"></i>
            {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
        </span>
        @if(count($performanceData) === 0)
        <span class="badge bg-warning text-dark ms-2">No data for selected period / filters</span>
        @endif
    </div>

    {{-- Summary Cards Row 1 --}}
    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['icon'=>'fa-user-doctor', 'cls'=>'card-icon-red',    'val'=>$summary['totalDoctors'],       'lbl'=>'Active Doctors',           'fmt'=>'num'],
                ['icon'=>'fa-users',        'cls'=>'card-icon-blue',   'val'=>$summary['totalPatients'],      'lbl'=>'Total Patients Seen',       'fmt'=>'num'],
                ['icon'=>'fa-stethoscope',  'cls'=>'card-icon-green',  'val'=>$summary['totalConsultRev'],    'lbl'=>'Consultation Revenue',      'fmt'=>'money'],
                ['icon'=>'fa-flask',        'cls'=>'card-icon-orange', 'val'=>$summary['totalLabRev'],        'lbl'=>'Lab Revenue Associated',    'fmt'=>'money'],
                ['icon'=>'fa-radiation',    'cls'=>'card-icon-purple', 'val'=>$summary['totalRadRev'],        'lbl'=>'Radiology Revenue Associated','fmt'=>'money'],
                ['icon'=>'fa-dollar-sign',  'cls'=>'card-icon-teal',   'val'=>$summary['totalRev'],           'lbl'=>'Total Associated Revenue',  'fmt'=>'money'],
                ['icon'=>'fa-chart-bar',    'cls'=>'card-icon-pink',   'val'=>$summary['avgPatientsPerDoctor'],'lbl'=>'Avg Patients / Doctor',    'fmt'=>'num'],
                ['icon'=>'fa-coins',        'cls'=>'card-icon-indigo', 'val'=>$summary['avgRevPerDoctor'],    'lbl'=>'Avg Revenue / Doctor',      'fmt'=>'money'],
            ];
        @endphp

        @foreach($cards as $card)
        <div class="col-6 col-sm-4 col-xl-3">
            <div class="card analytics-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="card-icon {{ $card['cls'] }}">
                        <i class="fa-solid {{ $card['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="metric-value text-dark">
                            @if($card['fmt']==='money')
                                ${{ number_format($card['val'], 2) }}
                            @else
                                {{ number_format($card['val']) }}
                            @endif
                        </div>
                        <div class="metric-label text-muted">{{ $card['lbl'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Charts Row --}}
    <div class="row g-4 mb-4">
        {{-- Bar: Patients by Doctor --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-bar-chart text-danger me-2"></i>Patients Seen by Doctor</h6>
                    <small class="text-muted">Unique patients per doctor in period</small>
                </div>
                <div class="card-body">
                    <div class="chart-wrap" style="height:260px">
                        <canvas id="chartPatients"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bar: Revenue by Doctor --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-sack-dollar text-danger me-2"></i>Total Revenue by Doctor</h6>
                    <small class="text-muted">Associated hospital revenue per doctor</small>
                </div>
                <div class="card-body">
                    <div class="chart-wrap" style="height:260px">
                        <canvas id="chartRevenue"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Donut: Revenue Breakdown --}}
        <div class="col-12 col-md-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-pie text-danger me-2"></i>Revenue Breakdown</h6>
                    <small class="text-muted">By service category</small>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <div class="chart-wrap" style="max-width:280px; height:260px">
                        <canvas id="chartBreakdown"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Line: Trend --}}
        <div class="col-12 col-md-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-line text-danger me-2"></i>6-Month Performance Trend</h6>
                    <small class="text-muted">Monthly patients & associated revenue</small>
                </div>
                <div class="card-body">
                    <div class="chart-wrap" style="height:260px">
                        <canvas id="chartTrend"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Performance Table --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-table text-danger me-2"></i>Doctor Performance Summary</h6>
                <small class="text-muted">Click a row to view detailed activity for that doctor</small>
            </div>
            <div class="d-flex gap-2">
                <input type="text" id="tableSearch" class="form-control form-control-sm" placeholder="Search doctor..." style="width:180px">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover analytics-table mb-0" id="perfTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th class="text-center sortable" data-col="patients_seen">
                                Patients Seen <i class="fa-solid fa-sort text-muted ms-1 small"></i>
                            </th>
                            <th class="text-center">Consultations</th>
                            <th class="text-end sortable" data-col="consultation_billed">
                                Consult Revenue <i class="fa-solid fa-sort text-muted ms-1 small"></i>
                            </th>
                            <th class="text-center">Lab Refs</th>
                            <th class="text-end">Lab Revenue</th>
                            <th class="text-center">Radiology</th>
                            <th class="text-end">Radiology Rev</th>
                            <th class="text-center">Prescriptions</th>
                            <th class="text-end sortable" data-col="total_billed">
                                Total Revenue <i class="fa-solid fa-sort text-muted ms-1 small"></i>
                            </th>
                            <th class="text-end sortable" data-col="avg_per_patient">
                                Avg/Patient <i class="fa-solid fa-sort text-muted ms-1 small"></i>
                            </th>
                            @if(auth()->user()->canShowAnyAction('doctor_analytics.show_detail'))
                            <th class="text-center">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($performanceData as $i => $row)
                        <tr @if(auth()->user()->canShowAction('doctor_analytics.show_detail')) class="clickable-row"
                            data-href="{{ route('doctor-analytics.show', $row['staff_id']) }}?period={{ $period }}&date_from={{ $dateFrom }}&date_to={{ $dateTo }}" @else class="" @endif
                            data-patients="{{ $row['patients_seen'] }}"
                            data-consult="{{ $row['consultation_billed'] }}"
                            data-total="{{ $row['total_billed'] }}"
                            data-avg="{{ $row['avg_per_patient'] }}">
                            <td class="ps-3 text-muted small">{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $row['name'] }}</div>
                                <small class="text-muted">{{ $row['designation'] }}</small>
                            </td>
                            <td>{{ $row['department'] }}</td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary fw-semibold">{{ $row['patients_seen'] }}</span>
                            </td>
                            <td class="text-center">{{ $row['consultations'] }}</td>
                            <td class="text-end fw-semibold">${{ number_format($row['consultation_billed'], 2) }}</td>
                            <td class="text-center">{{ $row['lab_count'] }}</td>
                            <td class="text-end">${{ number_format($row['lab_billed'], 2) }}</td>
                            <td class="text-center">{{ $row['radiology_count'] }}</td>
                            <td class="text-end">${{ number_format($row['radiology_billed'], 2) }}</td>
                            <td class="text-center">{{ $row['prescription_count'] }}</td>
                            <td class="text-end fw-bold text-danger">${{ number_format($row['total_billed'], 2) }}</td>
                            <td class="text-end">${{ number_format($row['avg_per_patient'], 2) }}</td>
                            @if(auth()->user()->canShowAction('doctor_analytics.show_detail'))
                            <td class="text-center">
                                <a href="{{ route('doctor-analytics.show', $row['staff_id']) }}?period={{ $period }}&date_from={{ $dateFrom }}&date_to={{ $dateTo }}"
                                   class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation()">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="14" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-circle-info me-2"></i> No doctor data found for the selected period and filters.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($performanceData) > 0)
                    <tfoot class="table-light">
                        <tr class="fw-semibold">
                            <td class="ps-3" colspan="3">Totals</td>
                            <td class="text-center">{{ $summary['totalPatients'] }}</td>
                            <td></td>
                            <td class="text-end">${{ number_format($summary['totalConsultRev'], 2) }}</td>
                            <td></td>
                            <td class="text-end">${{ number_format($summary['totalLabRev'], 2) }}</td>
                            <td></td>
                            <td class="text-end">${{ number_format($summary['totalRadRev'], 2) }}</td>
                            <td></td>
                            <td class="text-end text-danger">${{ number_format($summary['totalRev'], 2) }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- Revenue Breakdown note --}}
    <div class="alert alert-light border small mb-0">
        <i class="fa-solid fa-circle-info text-primary me-2"></i>
        <strong>Revenue Definition:</strong> All revenue figures represent <em>associated hospital revenue</em> billed via the HMS billing system.
        This is <strong>not</strong> personal doctor income. Consultation revenue = appointment card/consultation fees.
        Lab & Radiology revenue = costs from tests/services linked to that doctor's orders.
        This report reads existing records without creating any accounting entries.
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Show/hide custom date pickers
    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const isCustom = this.value === 'custom';
            document.getElementById('dateFromWrap').style.display = isCustom ? '' : 'none';
            document.getElementById('dateToWrap').style.display   = isCustom ? '' : 'none';
        });
    });

    // Clickable table rows
    document.querySelectorAll('.clickable-row').forEach(row => {
        row.addEventListener('dblclick', function() {
            window.location.href = this.dataset.href;
        });
        row.addEventListener('click', function(e) {
            if (!e.target.closest('a,button')) {
                window.location.href = this.dataset.href;
            }
        });
    });

    // Table search
    document.getElementById('tableSearch').addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#perfTable tbody tr.clickable-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    // Table sort
    document.querySelectorAll('th.sortable').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', function() {
            const col = this.dataset.col;
            const tbody = document.querySelector('#perfTable tbody');
            const rows  = Array.from(tbody.querySelectorAll('tr.clickable-row'));
            const asc   = this.classList.toggle('sort-asc');
            rows.sort((a, b) => {
                const va = parseFloat(a.dataset[col.replace(/_([a-z])/g, (_, c) => c.toUpperCase())] || 0);
                const vb = parseFloat(b.dataset[col.replace(/_([a-z])/g, (_, c) => c.toUpperCase())] || 0);
                return asc ? va - vb : vb - va;
            });
            rows.forEach(r => tbody.appendChild(r));
        });
    });

    // ---- Chart Data ----
    const perfData = @json($performanceData);
    const trendData = @json($trendData);
    const summary   = @json($summary);

    const labels  = perfData.map(d => d.name);
    const patients = perfData.map(d => d.patients_seen);
    const revenues  = perfData.map(d => d.total_billed);

    const dangerColor = '#dc3545';
    const blueColor   = '#0d6efd';

    // Chart 1: Patients by Doctor
    new Chart(document.getElementById('chartPatients'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Patients Seen',
                data: patients,
                backgroundColor: blueColor + '99',
                borderColor: blueColor,
                borderWidth: 1.5,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' patients' } } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    // Chart 2: Revenue by Doctor
    new Chart(document.getElementById('chartRevenue'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Consultation Revenue',
                    data: perfData.map(d => d.consultation_billed),
                    backgroundColor: '#20c99799',
                    borderRadius: 4,
                },
                {
                    label: 'Lab Revenue',
                    data: perfData.map(d => d.lab_billed),
                    backgroundColor: '#fd7e1499',
                    borderRadius: 4,
                },
                {
                    label: 'Radiology Revenue',
                    data: perfData.map(d => d.radiology_billed),
                    backgroundColor: '#6f42c199',
                    borderRadius: 4,
                },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: ctx => ' $' + ctx.parsed.y.toFixed(2) } } },
            scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
        }
    });

    // Chart 3: Revenue Breakdown Donut
    new Chart(document.getElementById('chartBreakdown'), {
        type: 'doughnut',
        data: {
            labels: ['Consultation', 'Laboratory', 'Radiology'],
            datasets: [{
                data: [
                    summary.totalConsultRev,
                    summary.totalLabRev,
                    summary.totalRadRev,
                ],
                backgroundColor: ['#20c997', '#fd7e14', '#6f42c1'],
                hoverOffset: 8,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: ctx => ' $' + ctx.parsed.toFixed(2) } }
            },
            cutout: '60%',
        }
    });

    // Chart 4: 6-Month Trend Line
    new Chart(document.getElementById('chartTrend'), {
        type: 'line',
        data: {
            labels: trendData.map(d => d.label),
            datasets: [
                {
                    label: 'Patients Seen',
                    data: trendData.map(d => d.patients),
                    borderColor: blueColor,
                    backgroundColor: blueColor + '20',
                    fill: true,
                    tension: 0.35,
                    yAxisID: 'y',
                },
                {
                    label: 'Associated Revenue ($)',
                    data: trendData.map(d => d.revenue),
                    borderColor: dangerColor,
                    backgroundColor: dangerColor + '20',
                    fill: true,
                    tension: 0.35,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y:  { beginAtZero: true, title: { display: true, text: 'Patients' } },
                y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Revenue ($)' }, grid: { drawOnChartArea: false } }
            }
        }
    });
});
</script>
@endpush
