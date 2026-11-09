@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('vendors.index') }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck text-danger me-2"></i>{{ $vendor->name }}</h2>
            <span class="badge bg-secondary">{{ $vendor->vendor_code }}</span>
            @if($vendor->status === 'active')<span class="badge bg-success ms-1">Active</span>@else<span class="badge bg-secondary ms-1">Inactive</span>@endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('vendors.edit', $vendor) }}" class="btn btn-warning"><i class="fa-solid fa-edit me-1"></i>Edit</a>
            <a href="{{ route('purchase_orders.create') }}" class="btn btn-danger-custom"><i class="fa-solid fa-cart-plus me-1"></i>New PO</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-file-invoice fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Invoiced</p><h5 class="fw-bold mb-0">${{ number_format($totalInvoiced, 2) }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Paid</p><h5 class="fw-bold mb-0">${{ number_format($totalPaid, 2) }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-triangle-exclamation fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Outstanding</p><h5 class="fw-bold mb-0 text-danger">${{ number_format($outstanding, 2) }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Vendor Info -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-address-card text-danger me-2"></i>Vendor Details</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm">
                        <tr><th class="text-muted fw-normal">Company</th><td>{{ $vendor->company_name ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Category</th><td><span class="badge bg-info text-dark text-capitalize">{{ $vendor->category }}</span></td></tr>
                        <tr><th class="text-muted fw-normal">Contact</th><td>{{ $vendor->contact_person ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Phone</th><td>{{ $vendor->phone ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Email</th><td>{{ $vendor->email ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Tax No.</th><td>{{ $vendor->tax_number ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Payment Terms</th><td>{{ $vendor->payment_terms ? str_replace('_', ' ', $vendor->payment_terms) : 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Opening Balance</th><td class="fw-semibold text-primary">${{ number_format($vendor->opening_balance, 2) }}</td></tr>
                        <tr><th class="text-muted fw-normal">Address</th><td>{{ $vendor->address ?? 'N/A' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <!-- Purchase Orders -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-cart-shopping text-primary me-2"></i>Purchase Orders ({{ $vendor->purchaseOrders->count() }})</h6>
                    <a href="{{ route('purchase_orders.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">PO #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($vendor->purchaseOrders->take(5) as $po)
                                <tr>
                                    <td class="ps-3"><span class="badge bg-secondary">{{ $po->po_number }}</span></td>
                                    <td>{{ $po->order_date }}</td>
                                    <td>${{ number_format($po->total, 2) }}</td>
                                    <td>
                                        @php $sColor = ['draft'=>'secondary','sent'=>'primary','received'=>'success','partial'=>'warning text-dark','cancelled'=>'danger'][$po->status] ?? 'secondary' @endphp
                                        <span class="badge bg-{{ $sColor }} text-capitalize">{{ $po->status }}</span>
                                    </td>
                                    <td><a href="{{ route('purchase_orders.show', $po) }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-eye"></i></a></td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No purchase orders.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Invoices -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-file-invoice-dollar text-warning me-2"></i>Purchase Invoices ({{ $vendor->purchaseInvoices->count() }})</h6>
                    <a href="{{ route('purchase_invoices.create') }}" class="btn btn-sm btn-outline-warning">+ Invoice</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Invoice #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($vendor->purchaseInvoices->take(10) as $inv)
                                @php
                                    $isOpeningBalance = str_starts_with($inv->invoice_number, 'OPB-VND-');
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <span class="badge bg-light text-dark border">{{ $inv->invoice_number }}</span>
                                        @if($isOpeningBalance)
                                            <span class="badge bg-info text-dark ms-1" style="font-size:.65rem">Opening Balance</span>
                                        @endif
                                    </td>
                                    <td>{{ $inv->invoice_date }}</td>
                                    <td>${{ number_format($inv->total, 2) }}</td>
                                    <td>${{ number_format($inv->paid_amount, 2) }}</td>
                                    <td>
                                        @php $iColor = ['unpaid'=>'danger','partial'=>'warning text-dark','paid'=>'success'][$inv->payment_status] ?? 'secondary' @endphp
                                        <span class="badge bg-{{ $iColor }} text-capitalize">{{ $inv->payment_status }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            {{-- View always available --}}
                                            <a href="{{ route('purchase_invoices.show', $inv) }}" class="btn btn-sm btn-light border text-primary" title="View Invoice">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            @if($isOpeningBalance)
                                                {{-- Edit Opening Balance — opens modal --}}
                                                <button type="button"
                                                    class="btn btn-sm btn-light border text-warning"
                                                    title="Edit Opening Balance"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editObModal"
                                                    data-amount="{{ $inv->total }}"
                                                    data-date="{{ $inv->invoice_date->format('Y-m-d') }}"
                                                    data-notes="{{ $inv->notes }}"
                                                    data-action="{{ route('vendors.update_opening_balance', $vendor) }}">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No invoices.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Opening Balance Edit Modal ─────────────────────────────────────────── --}}
<div class="modal fade" id="editObModal" tabindex="-1" aria-labelledby="editObModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content shadow">
            <div class="modal-header bg-warning bg-opacity-10 border-bottom">
                <h6 class="modal-title fw-bold" id="editObModalLabel">
                    <i class="fa-solid fa-scale-balanced text-warning me-2"></i>Edit Opening Balance
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editObForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Editing the opening balance will reverse the existing accounting journal and post a new one.
                        All related records (AP, COA, GL) will be updated automatically.
                    </div>
                    <div class="mb-3">
                        <label for="ob_amount" class="form-label fw-semibold small">Opening Balance Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" id="ob_amount" name="opening_balance" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="ob_date" class="form-label fw-semibold small">Opening Balance Date <span class="text-danger">*</span></label>
                        <input type="date" id="ob_date" name="invoice_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="ob_notes" class="form-label fw-semibold small">Notes / Reference</label>
                        <input type="text" id="ob_notes" name="notes" class="form-control" maxlength="500" placeholder="Optional reference or note">
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Update Opening Balance
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Populate modal fields from the clicked Edit button's data attributes
document.getElementById('editObModal').addEventListener('show.bs.modal', function(event) {
    const btn    = event.relatedTarget;
    const amount = btn.getAttribute('data-amount');
    const date   = btn.getAttribute('data-date');
    const notes  = btn.getAttribute('data-notes');
    const action = btn.getAttribute('data-action');

    document.getElementById('ob_amount').value = amount;
    document.getElementById('ob_date').value   = date;
    document.getElementById('ob_notes').value  = notes !== 'null' ? notes : '';
    document.getElementById('editObForm').action = action;
});
</script>
@endpush
@endsection
