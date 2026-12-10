@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-screwdriver-wrench text-danger me-2"></i> System Maintenance Center
            </h2>
            <small class="text-muted">Backup, restore, archive old records, and reset demo data — all in one place</small>
        </div>
        <a href="{{ route('root_admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ROW 1: Backup & Restore (existing, unchanged layout)                  --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-4">

        {{-- Trigger Backup --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold">
                    <i class="fa-solid fa-circle-plus text-success me-2"></i> Create New Backup
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Generate a system backup archive (ZIP) containing the database dump and current system settings.
                        Backups are stored securely in the server's storage directory.
                    </p>
                    <div class="alert alert-warning small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        <strong>Note:</strong> For MySQL/MariaDB databases, this creates a JSON dump of all tables.
                        For SQLite, it backs up the database file directly.
                    </div>
                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.backups.trigger') || auth()->user()->canShowAction('system_backups.trigger'))
                    <form action="{{ route('root_admin.backups.trigger') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success shadow-sm w-100">
                            <i class="fa-solid fa-download me-2"></i> Generate Backup Now
                        </button>
                    </form>
                    @else
                    <div class="alert alert-secondary small mb-0">
                        <i class="fa-solid fa-lock me-1"></i> You do not have permission to trigger manual backups.
                    </div>
                    @endif
                </div>
            </div>

            {{-- Restore from existing --}}
            @if(count($backups) > 0 && (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.backups.restore') || auth()->user()->canShowAction('system_backups.restore')))
            <div class="card border-0 shadow-sm mt-4 border-warning" style="border: 1px solid #ffc107 !important;">
                <div class="card-header bg-warning bg-opacity-10 border-bottom fw-semibold">
                    <i class="fa-solid fa-rotate-left text-warning me-2"></i> Restore from Backup
                </div>
                <div class="card-body">
                    <div class="alert alert-danger small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        <strong>Danger!</strong> Restoring a backup will overwrite all current data. This action is irreversible. Only proceed if you are certain.
                    </div>
                    <form action="{{ route('root_admin.backups.restore') }}" method="POST" id="restoreForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Select Backup to Restore</label>
                            <select name="filename" class="form-select" required>
                                <option value="">-- Select a backup --</option>
                                @foreach($backups as $backup)
                                    <option value="{{ $backup['filename'] }}">
                                        {{ $backup['filename'] }} ({{ $backup['size'] }}) — {{ $backup['date'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold">
                            <i class="fa-solid fa-rotate-left me-2"></i> Restore Selected Backup
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>

        {{-- Backup History --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom fw-semibold d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-clock-rotate-left text-muted me-2"></i> Backup History</span>
                    <span class="badge bg-secondary">{{ count($backups) }} backups</span>
                </div>
                <div class="card-body p-0">
                    @if(count($backups) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Filename</th>
                                    <th>Size</th>
                                    <th>Created At</th>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.backups.restore') || auth()->user()->canShowAction('system_backups.restore'))
                                    <th class="text-end pe-3">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($backups as $backup)
                                <tr>
                                    <td class="ps-3">
                                        <i class="fa-solid fa-file-zipper text-warning me-2"></i>
                                        <span class="small fw-semibold">{{ $backup['filename'] }}</span>
                                    </td>
                                    <td><small class="text-muted">{{ $backup['size'] }}</small></td>
                                    <td><small class="text-muted">{{ $backup['date'] }}</small></td>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('ra.backups.restore') || auth()->user()->canShowAction('system_backups.restore'))
                                    <td class="text-end pe-3">
                                        <div class="d-flex gap-1 justify-content-end">
                                            <a href="{{ route('root_admin.backups.download', $backup['filename']) }}"
                                               class="btn btn-sm btn-outline-primary" title="Download">
                                                <i class="fa-solid fa-download"></i>
                                            </a>
                                            <form action="{{ route('root_admin.backups.destroy', $backup['filename']) }}" method="POST" class="d-inline delete-form">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Delete Backup">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-database fa-3x mb-3 d-block opacity-25"></i>
                        <p class="mb-1 fw-semibold">No backups available yet.</p>
                        <small>Click "Generate Backup Now" to create your first backup.</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>

    </div>{{-- /row 1 --}}

    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ROW 2: Archive Old Records                                             --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #6366f1 !important;">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-box-archive text-indigo me-2" style="color:#6366f1"></i> Archive Old Records</h6>
                        <small class="text-muted">Move old transactional data to archive — records remain safe, searchable, and restorable at any time</small>
                    </div>
                    @php $totalArchived = array_sum($archiveCounts); @endphp
                    <span class="badge rounded-pill" style="background:#6366f1;font-size:.85rem">{{ number_format($totalArchived) }} archived records</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">

                        {{-- Archive Form --}}
                        <div class="col-lg-5">
                            <h6 class="fw-semibold text-dark mb-3"><i class="fa-solid fa-layer-group me-1 text-muted"></i> Run Archiving Process</h6>
                            <div class="alert alert-info small mb-3">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                <strong>Safe Operation:</strong> Archived records are hidden from normal pages but never deleted. You can restore them at any time.
                            </div>
                            <form action="{{ route('root_admin.backups.archive') }}" method="POST" id="archiveForm">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Record Type</label>
                                    <select name="record_type" id="archiveRecordType" class="form-select form-select-sm" required>
                                        <option value="all">All Transaction Types</option>
                                        <option value="appointments">Appointments</option>
                                        <option value="bills">Billing Invoices</option>
                                        <option value="expenses">Expenses</option>
                                        <option value="pharmacy_sales">Pharmacy Sales</option>
                                        <option value="lab_reports">Lab Reports</option>
                                        <option value="radiology_requests">Radiology Requests</option>
                                        <option value="admissions">Inpatient Admissions</option>
                                        <option value="vital_signs">Vital Signs</option>
                                        <option value="erp_journal_entries">ERP Journal Entries</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Retention Period</label>
                                    <select name="retention_period" id="retentionPeriod" class="form-select form-select-sm" required>
                                        <option value="1_year">Older than 1 Year</option>
                                        <option value="2_years">Older than 2 Years</option>
                                        <option value="5_years">Older than 5 Years</option>
                                        <option value="custom">Custom Date Range</option>
                                    </select>
                                </div>
                                <div id="customDateRange" class="d-none">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">From Date</label>
                                        <input type="date" name="from_date" id="archiveFromDate" class="form-control form-control-sm">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">To Date</label>
                                        <input type="date" name="to_date" id="archiveToDate" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <button type="submit" class="btn w-100 fw-semibold" style="background:#6366f1;color:#fff">
                                    <i class="fa-solid fa-box-archive me-2"></i> Run Archiving Process
                                </button>
                            </form>
                        </div>

                        {{-- Archive Summary + Restore All --}}
                        <div class="col-lg-7">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-semibold text-dark mb-0"><i class="fa-solid fa-table-list me-1 text-muted"></i> Archive Summary</h6>
                                <div class="d-flex gap-2">
                                    <input type="text" id="archiveSearchInput" class="form-control form-control-sm" placeholder="Search archived records..." style="width:200px">
                                    <select id="archiveSearchType" class="form-select form-select-sm" style="width:170px">
                                        <option value="appointments">Appointments</option>
                                        <option value="bills">Bills</option>
                                        <option value="expenses">Expenses</option>
                                        <option value="pharmacy_sales">Pharmacy Sales</option>
                                        <option value="lab_reports">Lab Reports</option>
                                        <option value="radiology_requests">Radiology</option>
                                        <option value="admissions">Admissions</option>
                                        <option value="vital_signs">Vital Signs</option>
                                        <option value="erp_journal_entries">Journal Entries</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-secondary" id="btnSearchArchive"><i class="fa-solid fa-magnifying-glass"></i></button>
                                </div>
                            </div>

                            <div class="table-responsive mb-3">
                                <table class="table table-hover align-middle small mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Record Type</th>
                                            <th class="text-center">Archived Count</th>
                                            <th class="text-end pe-3">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                        $typeLabels = [
                                            'appointments'       => ['Appointments',        'fa-calendar-check',  'text-primary'],
                                            'bills'              => ['Billing Invoices',     'fa-file-invoice',    'text-success'],
                                            'expenses'           => ['Expenses',             'fa-receipt',         'text-danger'],
                                            'pharmacy_sales'     => ['Pharmacy Sales',       'fa-pills',           'text-warning'],
                                            'lab_reports'        => ['Lab Reports',          'fa-flask',           'text-info'],
                                            'radiology_requests' => ['Radiology Requests',   'fa-radiation',       'text-purple'],
                                            'admissions'         => ['Inpatient Admissions', 'fa-bed',             'text-secondary'],
                                            'vital_signs'        => ['Vital Signs',          'fa-heartbeat',       'text-danger'],
                                            'erp_journal_entries'=> ['ERP Journal Entries',  'fa-book-open',       'text-dark'],
                                        ];
                                        @endphp
                                        @foreach($archiveCounts as $tbl => $cnt)
                                        @php [$label, $icon, $color] = $typeLabels[$tbl]; @endphp
                                        <tr>
                                            <td class="ps-3">
                                                <i class="fa-solid {{ $icon }} {{ $color }} me-2"></i>
                                                {{ $label }}
                                            </td>
                                            <td class="text-center">
                                                @if($cnt > 0)
                                                    <span class="badge rounded-pill" style="background:#6366f1">{{ number_format($cnt) }}</span>
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-3">
                                                @if($cnt > 0)
                                                <form action="{{ route('root_admin.backups.restore_records') }}" method="POST" class="d-inline restore-archive-form" data-type="{{ $label }}">
                                                    @csrf
                                                    <input type="hidden" name="record_type" value="{{ $tbl }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Restore all {{ $label }}">
                                                        <i class="fa-solid fa-rotate-left me-1"></i> Restore All
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{-- Search Results Panel --}}
                            <div id="archiveSearchResults" class="d-none">
                                <h6 class="fw-semibold small text-muted mb-2">Search Results</h6>
                                <div class="table-responsive border rounded">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-secondary">
                                            <tr>
                                                <th class="ps-3">ID</th>
                                                <th>Details</th>
                                                <th>Archived At</th>
                                                <th class="text-end pe-3">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="archiveSearchBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>{{-- /row 2 --}}

    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ROW 3: Reset Transactions Only                                         --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #ef4444 !important;">

                {{-- Card Header --}}
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-danger">
                            <i class="fa-solid fa-fire-flame-curved me-2"></i>
                            Reset Transactions Only
                            <span class="badge bg-warning text-dark ms-2" style="font-size:.72rem">TESTING / TRAINING / DEMO</span>
                        </h6>
                        <small class="text-muted">
                            Permanently clears all transactional data while preserving system configuration, master data, users, and ERP setup.
                        </small>
                    </div>
                    @if($isProduction)
                        <span class="badge bg-secondary px-3 py-2"><i class="fa-solid fa-lock me-1"></i> Disabled in Production</span>
                    @else
                        <span class="badge bg-success px-3 py-2"><i class="fa-solid fa-flask me-1"></i> Active — Demo / Testing Environment</span>
                    @endif
                </div>

                <div class="card-body">
                @if($isProduction)
                    {{-- Production lock --}}
                    <div class="alert alert-secondary d-flex align-items-center gap-3 mb-0">
                        <i class="fa-solid fa-lock fa-2x text-muted flex-shrink-0"></i>
                        <div>
                            <strong>Feature Disabled in Production Mode</strong><br>
                            <small class="text-muted">
                                Reset Transactions is automatically disabled when <code>APP_ENV=production</code> to protect live hospital data.
                                Switch the environment to <code>local</code> or <code>staging</code> to enable this feature.
                            </small>
                        </div>
                    </div>
                @else
                    <div class="row g-4">

                        {{-- ── LEFT COLUMN: Warning + Form ── --}}
                        <div class="col-lg-5">

                            {{-- Warning banner --}}
                            <div class="alert alert-danger border-danger small mb-3" style="border-left: 4px solid #dc3545 !important;">
                                <p class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> This action will permanently remove all transactional data while preserving system configuration and master data.</p>
                                <p class="mb-0">This <strong>cannot be undone</strong>. Take a full database backup before proceeding.</p>
                            </div>

                            <div class="alert alert-success small mb-3">
                                <i class="fa-solid fa-shield-halved me-1"></i>
                                <strong>Master Data Preserved (Always):</strong> Users, Staff, Roles, Permissions, Departments, Warehouses, Chart of Accounts, Fiscal Years, Cost Centers, Insurance Providers & Plans, Discount Limits, Settings, and all ERP configuration.
                            </div>

                            <form action="{{ route('root_admin.backups.reset_transactions') }}" method="POST" id="resetTransactionsForm" autocomplete="off">
                                @csrf

                                {{-- ── STEP 1: Options ── --}}
                                <div class="card border mb-3">
                                    <div class="card-header bg-light py-2 small fw-semibold">
                                        <i class="fa-solid fa-sliders me-1 text-muted"></i> Step 1 — Select Reset Options
                                    </div>
                                    <div class="card-body py-2 px-3">

                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="clear_audit_logs" id="optClearAudit" value="1">
                                            <label class="form-check-label small" for="optClearAudit">
                                                <strong>Clear Audit Logs</strong>
                                                <span class="d-block text-muted" style="font-size:.75rem">Removes all system audit trail entries</span>
                                            </label>
                                        </div>

                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="keep_financial" id="optKeepFinancial" value="1" checked>
                                            <label class="form-check-label small" for="optKeepFinancial">
                                                <strong>Keep Financial Setup</strong>
                                                <span class="d-block text-muted" style="font-size:.75rem">Preserves Budgets and Budget Lines</span>
                                            </label>
                                        </div>

                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="optKeepMaster" checked disabled>
                                            <label class="form-check-label small text-muted" for="optKeepMaster">
                                                <strong>Keep System Configuration</strong>
                                                <span class="badge bg-secondary ms-1" style="font-size:.68rem">Always Enabled</span>
                                                <span class="d-block" style="font-size:.75rem">Users, Staff, Roles, Permissions, Chart of Accounts — never deleted</span>
                                            </label>
                                        </div>

                                    </div>
                                </div>

                                {{-- ── STEP 2: Password Confirmation ── --}}
                                <div class="card border mb-3">
                                    <div class="card-header bg-light py-2 small fw-semibold">
                                        <i class="fa-solid fa-key me-1 text-muted"></i> Step 2 — Verify Your Password
                                    </div>
                                    <div class="card-body py-2 px-3">
                                        <input type="password"
                                               name="password_confirm"
                                               id="resetPasswordConfirm"
                                               class="form-control form-control-sm"
                                               placeholder="Enter your administrator password"
                                               required>
                                        <div class="form-text">Root Administrator password required to authorise this action.</div>
                                    </div>
                                </div>

                                {{-- ── STEP 3: Type RESET ── --}}
                                <div class="card border mb-3">
                                    <div class="card-header bg-light py-2 small fw-semibold">
                                        <i class="fa-solid fa-keyboard me-1 text-muted"></i> Step 3 — Type Confirmation
                                    </div>
                                    <div class="card-body py-2 px-3">
                                        <input type="text"
                                               name="confirm_text"
                                               id="confirmResetText"
                                               class="form-control form-control-sm font-monospace"
                                               placeholder='Type RESET to confirm'
                                               autocomplete="off"
                                               spellcheck="false">
                                        <div class="form-text">Type <strong class="text-danger">RESET</strong> (uppercase) exactly.</div>
                                    </div>
                                </div>

                                {{-- ── STEP 4: Final Checkbox ── --}}
                                <div class="card border border-danger mb-3">
                                    <div class="card-body py-2 px-3">
                                        <div class="form-check">
                                            <input class="form-check-input border-danger" type="checkbox"
                                                   name="confirm_checkbox" id="confirmCheckbox" value="1">
                                            <label class="form-check-label small fw-semibold text-danger" for="confirmCheckbox">
                                                I understand this action is irreversible. I have taken a database backup and I confirm I want to permanently delete all transactional data.
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-danger w-100 fw-bold" id="btnReset" disabled>
                                    <i class="fa-solid fa-fire-flame-curved me-2"></i> Reset All Transactions Now
                                </button>

                            </form>
                        </div>{{-- /left col --}}

                        {{-- ── RIGHT COLUMN: What Gets Cleared / What is Safe ── --}}
                        <div class="col-lg-7">

                            {{-- WILL BE CLEARED --}}
                            <h6 class="fw-semibold small text-danger mb-2"><i class="fa-solid fa-trash me-1"></i> Data That WILL Be Permanently Deleted</h6>

                            <div class="row g-0 mb-3">

                                {{-- Clinical --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#fff5f5">
                                        <span class="small fw-semibold text-danger d-block mb-1">🏥 Clinical Operations</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Patients','Reusable Patient ID Pool','Appointments','OPD Queue','Admissions','Admission Notes','Vital Signs','Nursing Notes','Operations','Referrals','Emergency Cases','Prescriptions & Rx Items'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Maternal & Child --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#fff0f6">
                                        <span class="small fw-semibold d-block mb-1" style="color:#d63384">🤰 Maternal & Child / Maternity</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Maternity / Pregnancy Profiles','ANC Visits','Partographs & Labour Monitoring','Labour Observations','Deliveries','Newborn Records'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Diagnostics --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#fff8f0">
                                        <span class="small fw-semibold text-warning d-block mb-1">🔬 Diagnostics & Pharmacy</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Lab Requests','Lab Results & Sub-tests','Radiology Requests','Radiology Results','Pharmacy Sales & Sale Items','Pharmacy Returns & Items'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Finance --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#f0fff4">
                                        <span class="small fw-semibold text-success d-block mb-1">💰 Finance & Billing</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Bills','Payments','Receipts','Expenses','Journal Entries','GL Transactions','Transaction Logs','Vendor Payments'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Discount Control & Insurance --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#eef2ff">
                                        <span class="small fw-semibold d-block mb-1" style="color:#4f46e5">🛡️ Discount Control & Insurance</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Discount Requests','Insurance Claims','Insurance Claim Remittances','Patient Insurance Cards'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Procurement & Inventory --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#f0f8ff">
                                        <span class="small fw-semibold text-primary d-block mb-1">📦 Procurement & Inventory Transactions</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Purchase Requisitions','Purchase Orders','Purchase Invoices','Goods Receipt Notes','Inventory Movements','Stock Requests','Stock Transfers','Warehouse Stock'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Supplier Returns --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#fff3e0">
                                        <span class="small fw-semibold d-block mb-1" style="color:#e65100">🔄 Supplier Returns / Return to Supplier</span>
                                        <div class="row g-1 small text-muted">
                                            @foreach(['Supplier Returns','Supplier Return Items','Supplier Return Asset Records','Supplier Return Stock Movements','Supplier Return Accounting Journals'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- HR / Other --}}
                                <div class="col-12 mb-2">
                                    <div class="px-2 py-1 rounded" style="background:#faf5ff">
                                        <span class="small fw-semibold" style="color:#7c3aed">👥 HR, Payroll & Operations</span>
                                        <div class="row g-1 small text-muted mt-1">
                                            @foreach(['Attendance Records & Biometric Logs','Attendance Import Batches','Leave Requests','Salary Advances','Payroll','Asset Depreciations','Asset Transfers','Asset Maintenances','Asset Disposals','Asset Assignments','Blood Donations','Blood Issues','Blood Requests','Blood Transfers','Ambulance Requests','Ambulance Trips','Ambulance Fuel Logs','Ambulance Maintenances','Notifications','Activity Logs'] as $i)
                                            <div class="col-6"><span class="text-danger me-1">✕</span>{{ $i }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                            </div>

                            {{-- WILL NOT BE CLEARED --}}
                            <h6 class="fw-semibold small text-success mb-2"><i class="fa-solid fa-shield-halved me-1"></i> Master Data That Will NEVER Be Deleted</h6>
                            <div class="row g-1 small">
                                @foreach([
                                    'Hospital Settings','Branding & Theme','Users','Staff','Roles','Permissions',
                                    'Sidebar Access','Departments','Doctors','Medicine Master (Stock zeroed)',
                                    'Vendors (Balance reset)','Wards & Beds Master','Ambulances Fleet','Fixed Asset Register',
                                    'Units','Lab Test Masters','Radiology Services','Blood Types','OT Setup','Nursing Setup',
                                    'Chart of Accounts','Fiscal Years','Cost Centers','Inventory Items Master','Warehouses',
                                    'Asset Categories','System Configuration','Report Templates','Footer & Header Settings',
                                    'Insurance Providers','Insurance Organizations','Insurance Plans','Discount Role Limits',
                                ] as $safe)
                                <div class="col-6 text-success">
                                    <span class="me-1">✓</span> {{ $safe }}
                                </div>
                                @endforeach
                            </div>

                        </div>{{-- /right col --}}

                    </div>{{-- /row g-4 --}}
                @endif
                </div>{{-- /card-body --}}
            </div>{{-- /card --}}
        </div>
    </div>{{-- /row 3 --}}

    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ROW 4: Rebuild Financial Data                                          --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="row g-4 mt-2 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-left: 4px solid #3b82f6 !important;">
                <div class="card-header bg-white border-bottom">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-arrows-rotate me-2"></i>
                        Rebuild Financial Data
                    </h6>
                    <small class="text-muted">
                        Re-synchronizes and rebuilds all double-entry ledger postings and Chart of Accounts balances from existing transactions.
                    </small>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        This tool does <strong>NOT</strong> delete any transactions. It scans all existing Billing, Pharmacy Sales, Expenses, Payroll, Salary Advances, Fixed Assets, and Inventory Stock Movements, automatically posts any missing balanced double-entry journal entries, recalculates account balances for the entire Chart of Accounts, and refreshes the financial reporting and BI/analytics caches.
                    </p>
                    <form action="{{ route('root_admin.backups.rebuild_financial') }}" method="POST" id="rebuildFinancialForm">
                        @csrf
                        <div class="row align-items-center g-3">
                            <div class="col-md-8">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="rebuildForceRecalc" name="force_recalculate" value="1" checked disabled>
                                    <label class="form-check-label small fw-semibold text-muted" for="rebuildForceRecalc">
                                        Force Recalculation of All Account Balances (Always Enabled)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <button type="submit" class="btn btn-primary w-100 fw-bold" id="btnRebuild">
                                    <i class="fa-solid fa-arrows-rotate me-2"></i> Rebuild & Sync Financials Now
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
// ── Confirm: Restore from backup ─────────────────────────────────────────────
document.getElementById('restoreForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let form = this;
    let filename = form.querySelector('select[name="filename"]').value;
    if (!filename) return;
    Swal.fire({
        title: 'Restore Database?',
        html: `This will <strong>overwrite all current data</strong> with backup:<br><code>${filename}</code><br><br>This action is <strong>irreversible</strong>.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Restore Now!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });
});

// ── Archive form: Show/hide custom date range ─────────────────────────────────
document.getElementById('retentionPeriod')?.addEventListener('change', function() {
    const customRange = document.getElementById('customDateRange');
    if (this.value === 'custom') {
        customRange.classList.remove('d-none');
        document.getElementById('archiveFromDate').required = true;
        document.getElementById('archiveToDate').required = true;
    } else {
        customRange.classList.add('d-none');
        document.getElementById('archiveFromDate').required = false;
        document.getElementById('archiveToDate').required = false;
    }
});

// ── Confirm: Archive form ─────────────────────────────────────────────────────
document.getElementById('archiveForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let form = this;
    let type = document.getElementById('archiveRecordType').value;
    let period = document.getElementById('retentionPeriod').options[document.getElementById('retentionPeriod').selectedIndex].text;
    Swal.fire({
        title: 'Archive Records?',
        html: `Archive <strong>${type === 'all' ? 'All Transaction Types' : type}</strong> — <em>${period}</em>.<br><br>
               Records will be hidden from normal pages but remain safe and restorable.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#6366f1',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Archive Records',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });
});

// ── Confirm: Restore archived records ────────────────────────────────────────
document.querySelectorAll('.restore-archive-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        let f = this;
        let label = f.dataset.type;
        Swal.fire({
            title: 'Restore All Archived Records?',
            html: `All archived <strong>${label}</strong> will be restored to the active database and visible in normal pages again.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Restore All',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) f.submit();
        });
    });
});

// ── Reset Transactions: real-time validation (all 3 gates must pass) ─────────
function checkResetReady() {
    const btn      = document.getElementById('btnReset');
    if (!btn) return;
    const textOk   = (document.getElementById('confirmResetText')?.value || '').toUpperCase().trim() === 'RESET';
    const passOk   = (document.getElementById('resetPasswordConfirm')?.value || '').length >= 1;
    const checkOk  = document.getElementById('confirmCheckbox')?.checked === true;
    btn.disabled   = !(textOk && passOk && checkOk);
    // Visual feedback on the text field
    const tf = document.getElementById('confirmResetText');
    if (tf) {
        tf.classList.toggle('border-success', textOk);
        tf.classList.toggle('border-danger',  !textOk && tf.value.length > 0);
    }
}
document.getElementById('confirmResetText')?.addEventListener('input',   checkResetReady);
document.getElementById('resetPasswordConfirm')?.addEventListener('input', checkResetReady);
document.getElementById('confirmCheckbox')?.addEventListener('change',    checkResetReady);

// ── Confirm: Reset Transactions — double SweetAlert for extra safety ──────────
document.getElementById('resetTransactionsForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const form = this;
    // First confirmation
    Swal.fire({
        title: '⚠️ Confirm Reset',
        html: `You are about to <strong>permanently delete ALL transactional data</strong> from this system.<br><br>
               This action is <strong>irreversible</strong>. Are you absolutely sure?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, continue',
        cancelButtonText: 'Cancel — Go Back',
        focusCancel: true,
    }).then((r1) => {
        if (!r1.isConfirmed) return;
        // Second (final) confirmation
        Swal.fire({
            title: '🔥 FINAL WARNING',
            html: `<div class="text-start">
                       <p>This is your <strong>last chance</strong> to cancel.</p>
                       <p>Clicking <strong>"RESET NOW"</strong> will <span class="text-danger fw-bold">permanently erase all transactions</span>. Master data and system settings will be preserved.</p>
                       <p class="mb-0 text-muted small">This action will be recorded in the System Maintenance Log.</p>
                   </div>`,
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '🔥 RESET NOW',
            cancelButtonText: 'Cancel',
            focusCancel: true,
        }).then((r2) => {
            if (r2.isConfirmed) form.submit();
        });
    });
});

// ── Archive Search (AJAX) ─────────────────────────────────────────────────────
document.getElementById('btnSearchArchive')?.addEventListener('click', function() {
    const q = document.getElementById('archiveSearchInput').value.trim();
    const type = document.getElementById('archiveSearchType').value;
    const panel = document.getElementById('archiveSearchResults');
    const body = document.getElementById('archiveSearchBody');

    fetch(`{{ route('root_admin.backups.search_archive') }}?type=${encodeURIComponent(type)}&query=${encodeURIComponent(q)}`)
        .then(res => res.json())
        .then(data => {
            body.innerHTML = '';
            if (!data.results || data.results.length === 0) {
                body.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3 small">No archived records found for this search.</td></tr>`;
            } else {
                data.results.forEach(row => {
                    // Build a human-readable detail string from the row object
                    const details = Object.entries(row)
                        .filter(([k]) => !['id','is_archived','archived_at','created_at','updated_at'].includes(k))
                        .slice(0,3)
                        .map(([k,v]) => `<small class="text-muted">${k}: <strong>${v ?? '—'}</strong></small>`)
                        .join(' &bull; ');

                    body.innerHTML += `
                        <tr>
                            <td class="ps-3 fw-semibold">#${row.id}</td>
                            <td>${details}</td>
                            <td><small class="text-muted">${row.archived_at ?? '—'}</small></td>
                            <td class="text-end pe-3">
                                <form action="{{ route('root_admin.backups.restore_records') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="record_type" value="${type}">
                                    <input type="hidden" name="record_id" value="${row.id}">
                                    <button type="submit" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:.75rem">
                                        <i class="fa-solid fa-rotate-left"></i> Restore
                                    </button>
                                </form>
                            </td>
                        </tr>
                    `;
                });
            }
            panel.classList.remove('d-none');
        })
        .catch(() => {
            body.innerHTML = `<tr><td colspan="4" class="text-center text-danger py-2 small">Error fetching results. Please try again.</td></tr>`;
            panel.classList.remove('d-none');
        });
});

// Allow pressing Enter in search input
document.getElementById('archiveSearchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('btnSearchArchive').click();
    }
});

// ── Confirm: Rebuild Financial Data ──────────────────────────────────────────
document.getElementById('rebuildFinancialForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let form = this;
    Swal.fire({
        title: 'Rebuild Financial Data?',
        html: `This will scan all transactions, generate missing journal entries, and recalculate all account balances.<br><br>No transactions will be deleted.`,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Rebuild & Sync',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });
});
</script>
@endpush
@endsection
