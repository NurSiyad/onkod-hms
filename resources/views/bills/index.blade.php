@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Billing &amp; Invoices</h2>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('billing.create'))
        <a href="{{ route('bills.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Generate Bill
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

    <!-- Date Range Filter (#16) -->
    <form method="GET" action="{{ route('bills.index') }}" class="mb-4">
        <div class="card border-0 shadow-sm rounded-3 bg-white">
            <div class="card-body py-3 px-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1">From Date</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small mb-1">To Date</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo ?? '' }}">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-danger-custom">
                            <i class="fa-solid fa-filter me-1"></i> Filter
                        </button>
                        @if($dateFrom || $dateTo)
                        <a href="{{ route('bills.index', ['clear' => 1]) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-xmark me-1"></i> Clear
                        </a>
                        @endif
                    </div>
                </div>
                @if($dateFrom || $dateTo)
                <div class="mt-2 small text-muted">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Showing bills
                    @if($dateFrom) from <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }}</strong> @endif
                    @if($dateTo) to <strong>{{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</strong> @endif
                    — summary cards reflect this range.
                </div>
                @endif
            </div>
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Paid Bills</p>
                        <h5 class="fw-bold mb-0">{{ $stats['paid_count'] }}</h5>
                        <div class="text-success fw-semibold" style="font-size:0.75rem;">${{ number_format($stats['paid_total'] ?? 0, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-chart-pie fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Partial Bills</p>
                        <h5 class="fw-bold mb-0">{{ $stats['partial_count'] }}</h5>
                        <div class="text-info fw-semibold" style="font-size:0.75rem;">${{ number_format($stats['partial_total'] ?? 0, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-hourglass-half fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Unpaid Bills</p>
                        <h5 class="fw-bold mb-0 text-danger">{{ $stats['unpaid_count'] ?? $stats['pending_count'] }}</h5>
                        <div class="text-danger fw-semibold" style="font-size:0.75rem;">${{ number_format($stats['unpaid_total'] ?? $stats['pending_total'] ?? 0, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-wallet fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Total Revenue</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['total_revenue'], 2) }}</h5>
                        <div class="text-muted" style="font-size:0.75rem;">Collected Revenue</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid fa-triangle-exclamation fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Outstanding</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['outstanding'], 2) }}</h5>
                        <div class="text-muted" style="font-size:0.75rem;">Uncollected Receivables</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@php
    $unpaidBills = $bills->filter(function($b) {
        return in_array($b->payment_status, ['unpaid', 'pending', 'pending_approval', 'partial']);
    });
    $paidBills = $bills->filter(function($b) {
        return $b->payment_status === 'paid';
    });
    $rejectedBills = $bills->filter(function($b) {
        return $b->payment_status === 'rejected';
    });
    $allBills = $bills;

    $billTabs = [
        [
            'id' => 'unpaid-bills',
            'tab_id' => 'unpaid-bills-tab',
            'label' => 'Unpaid',
            'icon' => 'fa-clock text-danger',
            'badge_class' => 'bg-danger bg-opacity-10 text-danger',
            'bills' => $unpaidBills,
            'active' => true,
            'empty_message' => 'No unpaid or pending bills found.'
        ],
        [
            'id' => 'paid-bills',
            'tab_id' => 'paid-bills-tab',
            'label' => 'Paid',
            'icon' => 'fa-check text-success',
            'badge_class' => 'bg-success bg-opacity-10 text-success',
            'bills' => $paidBills,
            'active' => false,
            'empty_message' => 'No fully paid bills found.'
        ],
        [
            'id' => 'rejected-bills',
            'tab_id' => 'rejected-bills-tab',
            'label' => 'Rejected',
            'icon' => 'fa-ban text-secondary',
            'badge_class' => 'bg-secondary bg-opacity-10 text-secondary',
            'bills' => $rejectedBills,
            'active' => false,
            'empty_message' => 'No rejected bills found.'
        ],
        [
            'id' => 'all-bills',
            'tab_id' => 'all-bills-tab',
            'label' => 'All Bills',
            'icon' => 'fa-list text-primary',
            'badge_class' => 'bg-primary bg-opacity-10 text-primary',
            'bills' => $allBills,
            'active' => false,
            'empty_message' => 'No bills found.'
        ],
    ];
@endphp

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header border-bottom pt-3 pb-0 bg-white">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0" id="billsTabs" role="tablist">
                @foreach($billTabs as $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $tab['active'] ? 'active' : '' }} fw-semibold" id="{{ $tab['tab_id'] }}" data-bs-toggle="tab" data-bs-target="#{{ $tab['id'] }}" type="button" role="tab" aria-controls="{{ $tab['id'] }}" aria-selected="{{ $tab['active'] ? 'true' : 'false' }}">
                        <i class="fa-solid {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }} <span class="badge {{ $tab['badge_class'] }} ms-1">{{ $tab['bills']->count() }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <style>
            /* ── Billing & Invoices Tab Layout Consistency Fix ────────────────────────── */
            #billsTabsContent .tab-pane { width: 100% !important; }
            #billsTabsContent .tab-pane .table-responsive { width: 100% !important; }
            #billsTabsContent .tab-pane .dataTables_wrapper { width: 100% !important; }
            #billsTabsContent .tab-pane table.dataTable { width: 100% !important; }
        </style>
        <div class="card-body p-0">
            <div class="tab-content" id="billsTabsContent">
                @foreach($billTabs as $tab)
                <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel" aria-labelledby="{{ $tab['tab_id'] }}">
                    @if($tab['bills']->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-file-invoice-dollar fs-1 text-muted mb-3 d-block opacity-50"></i>
                            <h6 class="fw-semibold text-dark">{{ $tab['empty_message'] }}</h6>
                        </div>
                    @else
                        <div class="table-responsive w-100">
                            <table class="table table-hover align-middle mb-0 w-100 datatable" data-ordering="false" id="dt-{{ $tab['id'] }}">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Bill No.</th>
                                        <th>Bill Date</th>
                                        <th>Patient</th>
                                        <th>Amount</th>
                                        <th>Discount</th>
                                        <th>Tax</th>
                                        <th>Total</th>
                                        <th>Paid</th>
                                        <th>Rest</th>
                                        <th>Account</th>
                                        <th>Status</th>
                                        @if(auth()->user()->canShowAnyAction('billing.view', 'billing.edit', 'billing.record_payment', 'billing.delete'))
                                        <th class="text-end pe-4">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tab['bills'] as $bill)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-primary">
                                            {{ $bill->bill_number }}
                                            @if($bill->admission_id)
                                                <span class="badge bg-purple text-white ms-1" style="background-color: #6f42c1; font-size: 0.68rem;" title="Linked to IPD Admission {{ $bill->admission?->admission_number }}">IPD</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="text-muted small">
                                                {{ $bill->bill_date ? \Carbon\Carbon::parse($bill->bill_date)->format('M d, Y') : ($bill->created_at ? $bill->created_at->format('M d, Y') : '—') }}
                                            </span>
                                        </td>
                                        <td>{{ $bill->patient->first_name }} {{ $bill->patient->last_name ?? '' }}</td>
                                        <td>${{ number_format($bill->amount, 2) }}</td>
                                        <td class="text-success">-${{ number_format($bill->discount, 2) }}</td>
                                        <td>${{ number_format($bill->tax, 2) }}</td>
                                        <td class="fw-bold">${{ number_format($bill->total, 2) }}</td>
                                        <td class="text-success fw-semibold">${{ number_format($bill->paid_amount, 2) }}</td>
                                        <td class="text-danger fw-semibold">
                                            ${{ number_format($bill->outstanding_balance, 2) }}
                                            @if($bill->is_insured)
                                                <div class="small text-muted fw-normal" style="font-size: 0.72rem;">
                                                    Pt: ${{ number_format($bill->patient_balance, 2) }} | Ins: ${{ number_format($bill->insurer_balance, 2) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($bill->account)
                                                <span class="badge bg-outline-secondary text-dark border"><i class="fa-solid fa-building-columns text-muted me-1"></i>{{ $bill->account->name }}</span>
                                            @else
                                                <span class="text-muted small">None</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($bill->payment_status === 'paid')
                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Paid</span>
                                            @elseif($bill->payment_status === 'partial')
                                                <span class="badge bg-info text-dark">Partial</span>
                                            @elseif($bill->payment_status === 'pending_approval')
                                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending Approval</span>
                                            @elseif($bill->payment_status === 'rejected')
                                                <span class="badge bg-secondary"><i class="fa-solid fa-ban me-1"></i>Rejected</span>
                                            @elseif($bill->payment_status === 'cancelled')
                                                <span class="badge bg-secondary"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                                            @else
                                                <span class="badge bg-danger"><i class="fa-solid fa-clock me-1"></i>Unpaid</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('billing.view', 'billing.edit', 'billing.record_payment', 'billing.delete'))
                                        <td class="text-end pe-4">
                                            @if(auth()->user()->canShowAction('billing.view'))
                                            <a href="{{ route('bills.show', $bill) }}" class="btn btn-sm btn-light border text-primary" title="View Invoice"><i class="fa-solid fa-eye"></i></a>
                                            @endif
                                            @if(auth()->user()->canShowAction('billing.edit'))
                                                @if(!in_array($bill->payment_status, ['cancelled', 'rejected']) && ($bill->payment_status !== 'pending_approval' || $bill->isProtectedAppointmentDiscountBill()))
                                                <a href="{{ route('bills.edit', $bill) }}" class="btn btn-sm btn-light border text-secondary" title="Edit Bill"><i class="fa-solid fa-pen"></i></a>
                                                @endif
                                            @endif
                                            @if(!in_array($bill->payment_status, ['paid', 'rejected', 'cancelled', 'pending_approval']) && auth()->user()->canShowAction('billing.record_payment'))
                                                @if($bill->patient_balance > 0)
                                                <button type="button" class="btn btn-sm btn-light border text-success collect-payment-btn" 
                                                         data-id="{{ $bill->id }}" 
                                                         data-number="{{ $bill->bill_number }}"
                                                         data-total="{{ number_format($bill->total, 2) }}"
                                                         data-outstanding="{{ $bill->patient_balance }}"
                                                         data-is-insured="{{ $bill->is_insured ? '1' : '0' }}"
                                                         data-insurer-balance="{{ number_format($bill->insurer_balance, 2, '.', '') }}"
                                                         data-url="{{ route('bills.pay', $bill) }}"
                                                         title="Collect Patient Payment">
                                                     <i class="fa-solid fa-circle-check"></i>
                                                 </button>
                                                 @elseif($bill->is_insured && $bill->insurer_balance > 0)
                                                 <button type="button" class="btn btn-sm btn-light border text-primary" disabled
                                                         title="Patient share settled ($0.00 due). Remaining balance (${{ number_format($bill->insurer_balance, 2) }}) belongs to the insurer.">
                                                     <i class="fa-solid fa-shield-halved"></i>
                                                 </button>
                                                 @endif
                                             @endif
                                             @if(auth()->user()->canShowAction('billing.delete'))
                                             <form action="{{ route('bills.destroy', $bill) }}" method="POST" class="d-inline delete-form">
                                                 @csrf
                                                 @method('DELETE')
                                                 <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Bill"><i class="fa-solid fa-trash"></i></button>
                                             </form>
                                             @endif
                                         </td>
                                         @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // ── Billing tabs: fix DataTable column widths on tab switch ────────────────
    $(document).on('shown.bs.tab', '#billsTabs button[data-bs-toggle="tab"]', function (e) {
        if (typeof $.fn.dataTable !== 'undefined') {
            var targetPaneId = $(e.target).data('bs-target');
            var $table = $(targetPaneId).find('table.dataTable');
            if ($table.length && $.fn.DataTable.isDataTable($table)) {
                var dt = $table.DataTable();
                dt.columns.adjust().responsive.recalc();
                setTimeout(function() {
                    dt.columns.adjust().responsive.recalc();
                }, 50);
            } else {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
            }
        }
    });

    $(document).on('click', '.collect-payment-btn', function(e) {
        e.preventDefault();
        const url = $(this).data('url');
        const number = $(this).data('number');
        const total = $(this).data('total');
        const outstanding = parseFloat($(this).data('outstanding')) || 0;
        const isInsured = String($(this).data('is-insured')) === '1';
        const insurerBalance = parseFloat($(this).data('insurer-balance')) || 0;
        const balanceLabel = isInsured ? 'Remaining Patient Responsibility' : 'Outstanding Balance';
        const insurerHint = isInsured
            ? `<div class="small text-primary mt-1"><i class="fa-solid fa-shield-halved me-1"></i>Insurer Responsibility Remaining: <strong>$${insurerBalance.toFixed(2)}</strong> (settled separately via Insurance Claims)</div>`
            : '';
        
        Swal.fire({
            title: isInsured ? 'Collect Patient Copay Payment' : 'Collect Bill Payment',
            html: `
                <p class="text-muted mb-3">Bill: <strong class="text-dark">${number}</strong> | Total: <strong class="text-dark">$${total}</strong></p>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">${balanceLabel}: <strong class="text-danger">$${outstanding.toFixed(2)}</strong></label>
                    ${insurerHint}
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">RV Number <span class="text-danger">*</span></label>
                    <input type="text" id="swal_rv_number" class="form-control" placeholder="e.g. RV-001 or 10025">
                    <small class="text-muted">Manually enter a unique Receipt Voucher (RV) number.</small>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Amount to Pay ($) <span class="text-danger">*</span></label>
                    <input type="number" id="swal_pay_amount" class="form-control" step="0.01" min="0.01" max="${outstanding}" value="${outstanding.toFixed(2)}">
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Select Account <span class="text-danger">*</span></label>
                    <select id="swal_account_id" class="form-select">
                        <option value="">Choose Account...</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} (Bal: ${{ number_format($acc->balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Payment Method <span class="text-danger">*</span></label>
                    <select id="swal_payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="insurance">Insurance</option>
                        <option value="bank_transfer">Bank Transfer</option>
                    </select>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label fw-bold">Notes</label>
                    <input type="text" id="swal_payment_notes" class="form-control" placeholder="Optional notes...">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Submit Payment',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const rvNumber = document.getElementById('swal_rv_number').value.trim();
                const payAmount = parseFloat(document.getElementById('swal_pay_amount').value);
                const accountId = document.getElementById('swal_account_id').value;
                const paymentMethod = document.getElementById('swal_payment_method').value;
                const notes = document.getElementById('swal_payment_notes').value;

                if (!rvNumber) {
                    Swal.showValidationMessage('Please enter a unique RV Number');
                    return false;
                }
                if (isNaN(payAmount) || payAmount <= 0) {
                    Swal.showValidationMessage('Please enter a valid amount greater than 0');
                    return false;
                }
                if (payAmount > outstanding) {
                    Swal.showValidationMessage(isInsured
                        ? `Amount cannot exceed the patient's allocated responsibility ($${outstanding.toFixed(2)}). The remaining amount belongs to the insurer.`
                        : `Amount cannot exceed the outstanding balance ($${outstanding.toFixed(2)})`);
                    return false;
                }
                if (!accountId) {
                    Swal.showValidationMessage('Please select a destination account');
                    return false;
                }
                if (!paymentMethod) {
                    Swal.showValidationMessage('Please select a payment method');
                    return false;
                }
                return { rvNumber: rvNumber, payAmount: payAmount, accountId: accountId, paymentMethod: paymentMethod, notes: notes };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = url;

                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = '{{ csrf_token() }}';
                form.appendChild(csrfInput);

                const rvInput = document.createElement('input');
                rvInput.type = 'hidden';
                rvInput.name = 'rv_number';
                rvInput.value = result.value.rvNumber;
                form.appendChild(rvInput);

                const amountInput = document.createElement('input');
                amountInput.type = 'hidden';
                amountInput.name = 'amount';
                amountInput.value = result.value.payAmount;
                form.appendChild(amountInput);

                const accountInput = document.createElement('input');
                accountInput.type = 'hidden';
                accountInput.name = 'account_id';
                accountInput.value = result.value.accountId;
                form.appendChild(accountInput);

                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = 'payment_method';
                methodInput.value = result.value.paymentMethod;
                form.appendChild(methodInput);

                const notesInput = document.createElement('input');
                notesInput.type = 'hidden';
                notesInput.name = 'notes';
                notesInput.value = result.value.notes;
                form.appendChild(notesInput);

                document.body.appendChild(form);
                form.submit();
            }
        });
    });
});
</script>
@endpush
