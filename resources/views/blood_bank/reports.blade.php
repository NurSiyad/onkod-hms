@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-square-poll-vertical text-danger me-2"></i> Blood Bank Reports
            </h2>
            <small class="text-muted">Generate and print analytical summaries of blood bank actions</small>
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

    <!-- Navigation Tabs -->
    <div class="no-print">
        @include('blood_bank.tabs')
    </div>

    <!-- Filters Card -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('blood_bank.reports') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Report Type</label>
                    <select name="type" class="form-select">
                        <option value="donations" {{ $type === 'donations' ? 'selected' : '' }}>Blood Donations History</option>
                        <option value="inventory" {{ $type === 'inventory' ? 'selected' : '' }}>Complete Inventory Stock</option>
                        <option value="low_stock" {{ $type === 'low_stock' ? 'selected' : '' }}>Low Stock Alerts</option>
                        <option value="expired" {{ $type === 'expired' ? 'selected' : '' }}>Expired Blood Bags</option>
                        <option value="requests" {{ $type === 'requests' ? 'selected' : '' }}>Doctor Blood Requests</option>
                        <option value="issued" {{ $type === 'issued' ? 'selected' : '' }}>Blood Issued Log</option>
                        <option value="donors" {{ $type === 'donors' ? 'selected' : '' }}>Active Donors History</option>
                    </select>
                </div>
                <div class="col-md-3 date-filter">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $start_date }}">
                </div>
                <div class="col-md-3 date-filter">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $end_date }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-danger-custom w-100 shadow-sm">
                        <i class="fa-solid fa-filter me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Printable Report Container -->
    <div class="card shadow-sm border-0 rounded-3" id="printable-report">
        <div class="card-body p-4 p-md-5">
            <!-- Header branding -->
            @include('partials.print_header', [
                'title' => 'BLOOD BANK REPORT',
                'subtitle' => 'Report: ' . ucwords(str_replace('_', ' ', $type)) . 
                              ($type !== 'inventory' && $type !== 'low_stock' && $type !== 'donors' ? "\nPeriod: " . Carbon\Carbon::parse($start_date)->format('M d, Y') . ' to ' . Carbon\Carbon::parse($end_date)->format('M d, Y') : '')
            ])

            <div class="mt-4 table-responsive">
                @if($type === 'donations')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Donation #</th>
                                <th>Donor ID</th>
                                <th>Donor Name</th>
                                <th>Blood Group</th>
                                <th>Date</th>
                                <th>Quantity</th>
                                <th>Bag Number</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $don)
                            <tr>
                                <td>{{ $don->donation_number }}</td>
                                <td>{{ $don->donor->donor_id }}</td>
                                <td>{{ $don->donor->name }}</td>
                                <td><span class="badge bg-danger">{{ $don->blood_group }}</span></td>
                                <td>{{ $don->collection_date->format('M d, Y') }}</td>
                                <td>{{ $don->quantity }} Unit(s)</td>
                                <td><code>{{ $don->bag_number }}</code></td>
                                <td>{{ $don->collection_location }}</td>
                                <td>{{ ucfirst($don->status) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">No donations recorded during this period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($type === 'inventory' || $type === 'low_stock')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Blood Group</th>
                                <th>Total Received</th>
                                <th>Available (In Stock)</th>
                                <th>Reserved</th>
                                <th>Issued</th>
                                <th>Expired</th>
                                <th>Storage Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $inv)
                            <tr class="{{ $inv->available_units <= 5 ? 'table-warning' : '' }}">
                                <td><strong>{{ $inv->blood_group }}</strong></td>
                                <td>{{ $inv->quantity }} unit(s)</td>
                                <td><strong>{{ $inv->available_units }} unit(s)</strong></td>
                                <td>{{ $inv->reserved_units }} unit(s)</td>
                                <td>{{ $inv->issued_units }} unit(s)</td>
                                <td>{{ $inv->expired_units }} unit(s)</td>
                                <td>{{ $inv->storage_location }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">No inventory details found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($type === 'expired')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Bag Number</th>
                                <th>Donor</th>
                                <th>Blood Group</th>
                                <th>Collection Date</th>
                                <th>Expiry Date</th>
                                <th>Quantity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $don)
                            <tr>
                                <td><code>{{ $don->bag_number }}</code></td>
                                <td>{{ $don->donor->name }}</td>
                                <td><span class="badge bg-danger">{{ $don->blood_group }}</span></td>
                                <td>{{ $don->collection_date->format('M d, Y') }}</td>
                                <td class="text-danger fw-bold">{{ $don->expiry_date->format('M d, Y') }}</td>
                                <td>{{ $don->quantity }} Unit(s)</td>
                                <td>{{ ucfirst($don->status) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">No expired blood bags in stock.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($type === 'requests')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>Patient Name</th>
                                <th>Requesting Doctor</th>
                                <th>Blood Group</th>
                                <th>Units Required</th>
                                <th>Priority</th>
                                <th>Date Requested</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $req)
                            <tr>
                                <td>{{ $req->request_number }}</td>
                                <td>{{ $req->patient->first_name }} {{ $req->patient->last_name ?? '' }}</td>
                                <td>{{ $req->doctor ? $req->doctor->first_name . ' ' . $req->doctor->last_name : 'N/A' }}</td>
                                <td><span class="badge bg-danger">{{ $req->blood_group }}</span></td>
                                <td>{{ $req->required_units }}</td>
                                <td>{{ ucfirst($req->priority) }}</td>
                                <td>{{ $req->request_date->format('M d, Y') }}</td>
                                <td>{{ ucfirst($req->status) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">No blood requests found during this period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($type === 'issued')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Issue #</th>
                                <th>Patient Name</th>
                                <th>Request #</th>
                                <th>Blood Group</th>
                                <th>Units Issued</th>
                                <th>Issue Date</th>
                                <th>Billing Status</th>
                                <th>Invoice ID</th>
                                <th>Issued By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $iss)
                            <tr>
                                <td>{{ $iss->issue_number }}</td>
                                <td>{{ $iss->patient->first_name }} {{ $iss->patient->last_name ?? '' }}</td>
                                <td>{{ $iss->bloodRequest ? $iss->bloodRequest->request_number : 'N/A' }}</td>
                                <td><span class="badge bg-danger">{{ $iss->blood_group }}</span></td>
                                <td>{{ $iss->units_issued }} unit(s)</td>
                                <td>{{ $iss->issue_date->format('M d, Y') }}</td>
                                <td>{{ ucfirst($iss->billing_status) }}</td>
                                <td>{{ $iss->bill ? $iss->bill->bill_number : 'Free' }}</td>
                                <td>{{ $iss->issuedBy->name }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">No blood issued during this period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($type === 'donors')
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Donor ID</th>
                                <th>Name</th>
                                <th>Age/Gender</th>
                                <th>Blood Group</th>
                                <th>Phone</th>
                                <th>Eligibility Status</th>
                                <th>Last Donation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $donor)
                            <tr>
                                <td>{{ $donor->donor_id }}</td>
                                <td>{{ $donor->name }}</td>
                                <td>{{ $donor->age }} yrs / {{ ucfirst($donor->gender) }}</td>
                                <td><span class="badge bg-danger">{{ $donor->blood_group }}</span></td>
                                <td>{{ $donor->phone }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $donor->eligibility_status)) }}</td>
                                <td>{{ $donor->last_donation_date ? $donor->last_donation_date->format('M d, Y') : 'Never' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">No donors found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>

            <!-- Footer Branding -->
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
    const opt = {
        margin:       0.5,
        filename:     'blood_bank_report_{{ $type }}.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2 },
        jsPDF:        { unit: 'in', format: 'letter', orientation: 'landscape' }
    };
    html2pdf().set(opt).from(element).save();
}

document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.querySelector('select[name="type"]');
    const dateFilters = document.querySelectorAll('.date-filter');

    function checkFilters() {
        const val = typeSelect.value;
        if (val === 'inventory' || val === 'low_stock' || val === 'donors') {
            dateFilters.forEach(f => f.style.display = 'none');
        } else {
            dateFilters.forEach(f => f.style.display = 'block');
        }
    }

    typeSelect.addEventListener('change', checkFilters);
    checkFilters();
});
</script>
@endsection
