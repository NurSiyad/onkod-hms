@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-prescription text-danger me-2"></i> Prescriptions</h2>
        @if(auth()->user()->canShowAction('prescriptions.create'))
        <a href="{{ route('prescriptions.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Prescription
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

@php
    $pendingPrescriptions    = $prescriptions->filter(fn($p) => !in_array($p->status, ['dispensed', 'completed', 'cancelled']));
    $completedPrescriptions  = $prescriptions->filter(fn($p) => in_array($p->status, ['dispensed', 'completed']));
    $allPrescriptions        = $prescriptions;

    $rxTabs = [
        [
            'id'            => 'rx-pending-list',
            'tab_id'        => 'rx-pending-tab',
            'label'         => 'Pending',
            'icon'          => 'fa-clock text-warning',
            'badge_class'   => 'bg-warning bg-opacity-10 text-warning',
            'prescriptions' => $pendingPrescriptions,
            'active'        => true,
            'empty_message' => 'No pending prescriptions found.',
        ],
        [
            'id'            => 'rx-completed-list',
            'tab_id'        => 'rx-completed-tab',
            'label'         => 'Completed',
            'icon'          => 'fa-circle-check text-success',
            'badge_class'   => 'bg-success bg-opacity-10 text-success',
            'prescriptions' => $completedPrescriptions,
            'active'        => false,
            'empty_message' => 'No completed prescriptions found.',
        ],
        [
            'id'            => 'rx-all-list',
            'tab_id'        => 'rx-all-tab',
            'label'         => 'All',
            'icon'          => 'fa-list text-primary',
            'badge_class'   => 'bg-primary bg-opacity-10 text-primary',
            'prescriptions' => $allPrescriptions,
            'active'        => false,
            'empty_message' => 'No prescriptions found.',
        ],
    ];
@endphp
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header border-bottom pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0" id="prescriptionTabs" role="tablist">
                @foreach($rxTabs as $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $tab['active'] ? 'active' : '' }} fw-semibold"
                        id="{{ $tab['tab_id'] }}" data-bs-toggle="tab"
                        data-bs-target="#{{ $tab['id'] }}" type="button" role="tab">
                        <i class="fa-solid {{ $tab['icon'] }} me-1"></i>
                        {{ $tab['label'] }}
                        <span class="badge {{ $tab['badge_class'] }} ms-1">{{ $tab['prescriptions']->count() }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="prescriptionTabsContent">
                @foreach($rxTabs as $tab)
                <div class="tab-pane fade {{ $tab['active'] ? 'show active' : '' }}"
                    id="{{ $tab['id'] }}" role="tabpanel">
                    @if($tab['prescriptions']->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fa-solid fa-prescription fs-1 text-light mb-3 d-block"></i>
                            <h5 class="fw-semibold text-dark">{{ $tab['label'] }} Empty</h5>
                            <p class="small mb-0">{{ $tab['empty_message'] }}</p>
                        </div>
                    @else
                        <div class="table-responsive w-100">
                            <table class="table table-hover align-middle mb-0 w-100 datatable" data-order='[[2,"desc"]]' id="dt-{{ $tab['id'] }}">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Medicines</th>
                                        <th>Status</th>
                                        @if(auth()->user()->canShowAnyAction('prescriptions.view', 'prescriptions.edit', 'prescriptions.delete', 'pharmacy_sales.create'))
                                        <th class="text-end pe-4">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tab['prescriptions'] as $prescription)
                                    <tr>
                                        <td class="ps-4">
                                            <h6 class="mb-0 fw-semibold">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name ?? '' }}</h6>
                                            <small class="text-muted">PT-{{ str_pad($prescription->patient->id, 5, '0', STR_PAD_LEFT) }}</small>
                                        </td>
                                        <td>{{ $prescription->staff->first_name ?? '' }} {{ $prescription->staff->last_name ?? '' }}</td>
                                        <td data-order="{{ $prescription->created_at->timestamp }}">{{ $prescription->prescribed_date->format('M d, Y') }}</td>
                                        <td>
                                            <span class="text-muted small" style="max-width:200px;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                                                {{ $prescription->medicines }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($prescription->status === 'active')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-check me-1"></i>Active</span>
                                            @elseif($prescription->status === 'dispensed')
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary"><i class="fa-solid fa-capsules me-1"></i>Dispensed</span>
                                            @elseif($prescription->status === 'partially_dispensed')
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-circle-half-stroke me-1"></i>Partially Dispensed</span>
                                            @else
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i>Cancelled</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('prescriptions.view', 'prescriptions.edit', 'prescriptions.delete', 'pharmacy_sales.create'))
                                        <td class="text-end pe-4">
                                            @if(auth()->user()->canShowAction('prescriptions.view'))
                                    <a href="{{ route('prescriptions.show', $prescription) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                            @if($prescription->status === 'active')
                                                @if(auth()->user()->canShowAction('prescriptions.edit'))
                                    <a href="{{ route('prescriptions.edit', $prescription) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                            @endif
                                            @if($prescription->status === 'cancelled')
                                                @if(auth()->user()->canShowAction('prescriptions.delete'))
                                                <form action="{{ route('prescriptions.destroy', $prescription) }}" method="POST" class="d-inline delete-form">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                                @endif
                                            @endif
                                            @if(auth()->user()->canShowAction('pharmacy_sales.create'))
                                                <div class="dropdown d-inline-block position-static">
                                                    <button class="btn btn-sm btn-light border dropdown-toggle no-caret" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" id="prescriptionActionMenu{{ $prescription->id }}">
                                                        <i class="fa-solid fa-ellipsis"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="prescriptionActionMenu{{ $prescription->id }}" style="z-index: 1050;">
                                                        <li>
                                                            <button type="button" class="dropdown-item text-success open-new-sale-btn fw-semibold"
                                                                data-prescription-id="{{ $prescription->id }}"
                                                                data-prescription-number="{{ $prescription->prescription_number }}"
                                                                data-patient-id="{{ $prescription->patient->id }}"
                                                                data-patient-name="{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name ?? '' }} (ID: PT-{{ str_pad($prescription->patient->id, 5, '0', STR_PAD_LEFT) }})"
                                                                data-medicines="{{ $prescription->medicines }}"
                                                                data-items="{{ e(json_encode($prescription->items ?? [])) }}"
                                                                data-prescription-status="{{ $prescription->status }}">
                                                                <i class="fa-solid fa-cart-plus me-2"></i> New Pharmacy Sale
                                                            </button>
                                                        </li>
                                                    </ul>
                                                </div>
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

<!-- New Pharmacy Sale Modal -->
<div class="modal fade" id="newPharmacySaleModal" tabindex="-1" aria-labelledby="newPharmacySaleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="newPharmacySaleModalLabel">
                    <i class="fa-solid fa-cart-plus me-2"></i> New Pharmacy Sale
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pharmacy_sales.store') }}" method="POST" id="modalSaleForm" data-discount-limit="{{ $userDiscountLimitPercent ?? 'null' }}">
                @csrf
                <input type="hidden" name="patient_id" id="modal_patient_id">
                <input type="hidden" name="prescription_id" id="modal_prescription_id" value="">
                <input type="hidden" name="confirm_discount_approval" id="modal_confirm_discount_approval" value="0">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <!-- Patient Name (Read-only) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Patient</label>
                            <input type="text" id="modal_patient_name_display" class="form-control" readonly>
                        </div>
                        <!-- Sale Date -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sale Date <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="sale_date" id="modal_sale_date" class="form-control" required value="{{ date('Y-m-d\TH:i') }}">
                        </div>
                        <!-- Prescription Status -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Prescription Status</label>
                            <select name="prescription_status" id="modal_prescription_status" class="form-select">
                                <option value="">— No Change —</option>
                                <option value="active">Active</option>
                                <option value="dispensed">Dispensed</option>
                                <option value="partially_dispensed">Partially Dispensed</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                            <div class="form-text text-muted">Optionally update the prescription's status after this sale.</div>
                        </div>
                    </div>

                    <!-- Side Alert with Prescription text -->
                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-start gap-2 mb-4">
                        <i class="fa-solid fa-circle-info fs-4 mt-1 text-primary"></i>
                        <div class="w-100">
                            <h6 class="fw-bold mb-1">Prescribed Medicines Reference:</h6>
                            <pre class="mb-0 bg-white p-2 rounded border border-info border-opacity-20 text-dark small" style="white-space: pre-wrap; font-family: inherit;" id="modal_prescribed_text"></pre>
                        </div>
                    </div>

                    <!-- Medicines list row generation -->
                    <h6 class="fw-bold mb-3 text-dark border-bottom pb-2">
                        <i class="fa-solid fa-pills me-2 text-danger"></i> Add Medicines for Sale
                    </h6>
                    <div id="modal-medicine-rows" class="mb-3">
                        <!-- Rows dynamically appended here -->
                    </div>
                    <button type="button" id="modalAddMedicine" class="btn btn-sm btn-outline-secondary mb-4 shadow-sm">
                        <i class="fa-solid fa-plus me-1"></i> Add Another Medicine
                    </button>

                    <!-- Bill Summary card -->
                    <div class="card border-0 shadow-sm rounded-3 bg-light">
                        <div class="card-body p-4">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-calculator me-2 text-danger"></i>Bill Summary</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Sub Total</span>
                                    <span class="fw-bold fs-5 text-dark" id="modalSubTotalDisplay">$0.00</span>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Discount ($)</label>
                                    <input type="number" step="0.01" name="discount" id="modalDiscountInput" class="form-control form-control-sm" value="0" min="0">
                                </div>
                                <div class="col-md-4" id="modalDiscountAccountGroup" style="display:none;">
                                    <label class="form-label small fw-bold text-muted mb-1">Discount Account</label>
                                    <select name="discount_account_id" id="modalDiscountAccountId" class="form-select form-select-sm">
                                        <option value="">— Select GL Account —</option>
                                        @foreach($discountAccounts ?? [] as $dAcc)
                                            <option value="{{ $dAcc->id }}">{{ $dAcc->name }} ({{ $dAcc->code ?? 'Acc' }})</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text text-muted" style="font-size:0.72rem;">GL account charged for this discount.</div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" id="modalApplyTax" name="apply_tax" value="1">
                                        <label class="form-check-label small fw-bold text-muted" for="modalApplyTax">Apply Tax</label>
                                    </div>
                                    <div class="input-group input-group-sm" id="modalTaxPercentGroup" style="opacity: 0.5;">
                                        <input type="number" step="0.01" name="tax_percent" id="modalTaxPercentInput" class="form-control" value="5" min="0" disabled>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Tax Amount</span>
                                    <span class="fw-bold text-warning fs-5" id="modalTaxDisplay">$0.00</span>
                                </div>
                                <div class="col-md-4">
                                    <span class="text-danger small d-block fw-bold">Grand Total</span>
                                    <span class="fw-bold text-danger fs-4" id="modalGrandTotal">$0.00</span>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Amount Paid ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="amount_paid" id="modalAmountPaidInput" class="form-control form-control-sm" value="0" min="0" required>
                                </div>
                                <div class="col-md-4">
                                    <span class="text-muted small d-block fw-bold">Outstanding Balance</span>
                                    <span class="fw-bold text-danger fs-5" id="modalOutstandingBalanceDisplay">$0.00</span>
                                </div>
                                <div class="col-md-8" id="modalAccountGroup" style="display: none;">
                                    <label class="form-label small fw-bold text-muted mb-1">Destination Account <span class="text-danger">*</span></label>
                                    <select name="account_id" id="modalAccountId" class="form-select form-select-sm">
                                        <option value="">Select Account...</option>
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-check me-1"></i> Complete Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    const medicinesDbList = [
        @foreach($medicines as $med)
            { id: "{{ $med->id }}", name: {!! json_encode($med->name) !!}, price: {{ $med->price }}, stock: {{ $med->stock }} },
        @endforeach
    ];

    let modalRowIndex = 0;

    function parseItemQuantity(raw) {
        if (raw === null || raw === undefined) return 1;
        const str = String(raw).trim();
        if (!str) return 1;

        // Disallow negative numbers
        if (/^\s*-/.test(str)) return 1;

        // 1. Check leading number (e.g. '20', '20 tablets', '15 caps', '100 ml')
        const leadMatch = str.match(/^\s*(\d+)/);
        if (leadMatch) {
            const val = parseInt(leadMatch[1], 10);
            return val > 0 ? val : 1;
        }

        // 2. Check embedded quantity prefix (e.g. 'Qty: 20', 'Qty. 15', 'x 30')
        const prefixMatch = str.match(/(?:qty[:\.\s]*|x\s*)(\d+)/i);
        if (prefixMatch) {
            const val = parseInt(prefixMatch[1], 10);
            return val > 0 ? val : 1;
        }

        // 3. Fallback to any standalone integer
        const anyMatch = str.match(/\b(\d+)\b/);
        if (anyMatch) {
            const val = parseInt(anyMatch[1], 10);
            return val > 0 ? val : 1;
        }

        return 1;
    }

    function parsePrescriptionMedicines(text) {
        const items = [];
        if (!text) return items;
        const lines = text.split('\n');
        lines.forEach(line => {
            line = line.trim();
            if (!line) return;
            // Remove leading numbering like "1. ", "1) ", "1- "
            let cleanLine = line.replace(/^\d+[\s\.\)\-—]*/, '').trim();
            if (!cleanLine) return;

            // Separate medicine name from details (separated by em-dash —, spaced hyphen -, or comma)
            let name = cleanLine;
            let details = '';
            let dashMatch = cleanLine.search(/\s*[—–]\s*|\s+-\s+/);
            if (dashMatch !== -1) {
                name = cleanLine.substring(0, dashMatch).trim();
                details = cleanLine.substring(dashMatch).replace(/^[\s—–-]+/, '').trim();
            } else if (cleanLine.includes(',')) {
                let parts = cleanLine.split(',');
                name = parts[0].trim();
                details = parts.slice(1).join(', ').trim();
            }

            let quantity = 1;

            if (details) {
                // 1. Explicit total quantity prefix (e.g. "Qty: 30", "total: 20", "x 10")
                // Explicit total quantity takes absolute precedence over course calculation
                const prefixMatch = details.match(/(?:qty[:\.\s]*|total[:\.\s]*|x\s*)(\d+)/i);

                // 2. Check for duration in days or weeks
                const daysMatch = details.match(/(\d+)\s*days?/i);
                const weeksMatch = details.match(/(\d+)\s*weeks?/i);
                const totalDays = daysMatch ? parseInt(daysMatch[1], 10) : (weeksMatch ? parseInt(weeksMatch[1], 10) * 7 : 0);

                if (prefixMatch) {
                    quantity = parseInt(prefixMatch[1], 10);
                } else if (totalDays > 0) {
                    // Course calculation: Dose * Frequency * Days
                    // A. Frequency
                    let freq = 1;
                    const timesMatch = details.match(/(\d+)\s*(?:x\s*daily|times?\s*daily|times?\s*a\s*day)/i);
                    if (timesMatch) {
                        freq = parseInt(timesMatch[1], 10);
                    } else if (/\b(?:tid|tds|thrice\s*daily|three\s*times?\s*daily)\b/i.test(details)) {
                        freq = 3;
                    } else if (/\b(?:bid|bd|twice\s*daily|two\s*times?\s*daily)\b/i.test(details)) {
                        freq = 2;
                    } else if (/\b(?:qid|four\s*times?\s*daily)\b/i.test(details)) {
                        freq = 4;
                    } else if (/\b(?:od|qd|daily|once\s*daily|one\s*time\s*daily)\b/i.test(details)) {
                        freq = 1;
                    }

                    // B. Single dose per administration (e.g. "take 2 tablets", "1 cap", "10 ml")
                    let dose = 1;
                    const doseMatch = details.match(/(?:take\s+)?(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|sachets?|drops?|puffs?|units?|ml)\b/i);
                    if (doseMatch) {
                        dose = parseInt(doseMatch[1], 10);
                    }

                    quantity = dose * freq * totalDays;
                } else {
                    // No duration specified.
                    // 3. Explicit dispensing unit count (e.g. "20 tablets", "10 caps", "2 bottles")
                    // Exclude strength units (mg, mcg, g, iu) from dispensing units!
                    const dispUnitMatch = details.match(/(\d+)\s*(?:tabs?|tablets?|caps?|capsules?|pills?|bottles?|vials?|sachets?|ampoules?|tubes?|pieces?|pcs?|strips?|packs?|boxes?)\b/i);

                    if (dispUnitMatch) {
                        quantity = parseInt(dispUnitMatch[1], 10);
                    } else {
                        // 4. Direct leading number (e.g. "20, TID", "10, BD", "20")
                        // Crucial: Ensure the leading number is NOT followed by a drug strength unit (mg, mcg, ug, g, gm, iu, ui, %)
                        const leadStrengthMatch = details.match(/^\s*(\d+)\s*(?:mg|mcg|ug|g|gm|iu|ui|%)\b/i);
                        if (!leadStrengthMatch) {
                            // Check if text is single liquid dose without duration like "10 ml, BD"
                            const leadLiquidDose = details.match(/^\s*(\d+)\s*ml\s*,\s*(?:tid|tds|bid|bd|qid|od|qd|daily)/i);
                            if (!leadLiquidDose) {
                                const leadMatch = details.match(/^\s*(\d+)/);
                                if (leadMatch) {
                                    quantity = parseInt(leadMatch[1], 10);
                                }
                            }
                        }
                    }
                }
            }

            if (!quantity || quantity <= 0 || isNaN(quantity)) {
                quantity = 1;
            }

            items.push({ name, quantity });
        });
        return items;
    }

    function matchMedicineOption(name) {
        let parsedName = name.toLowerCase().replace(/[^a-z0-9]/g, '');
        if (!parsedName) return null;
        let bestMatch = null;
        let bestScore = 0;
        medicinesDbList.forEach(opt => {
            let optName = opt.name.toLowerCase().replace(/[^a-z0-9]/g, '');
            if (optName === parsedName) {
                bestMatch = opt.id;
                bestScore = 100;
            } else if (bestScore < 100) {
                if (optName.includes(parsedName) || parsedName.includes(optName)) {
                    let score = Math.min(optName.length, parsedName.length) / Math.max(optName.length, parsedName.length);
                    if (score > bestScore) {
                        bestMatch = opt.id;
                        bestScore = score;
                    }
                }
            }
        });
        return (bestScore >= 0.6) ? bestMatch : null;
    }

    function addModalMedicineRow(selectedId = '', quantity = 1, price = 0) {
        let optionsHtml = '<option value="">Select or Search Medicine...</option>';
        medicinesDbList.forEach(med => {
            let selected = med.id == selectedId ? 'selected' : '';
            optionsHtml += `<option value="${med.id}" data-price="${med.price}" data-stock="${med.stock}" ${selected}>${med.name} (Stock: ${med.stock})</option>`;
        });

        const currentSelectId = `modal_med_select_${modalRowIndex}`;

        let rowHtml = `
        <div class="row g-2 mb-2 modal-medicine-row align-items-end p-2 border rounded-2 bg-white">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Medicine <span class="text-danger">*</span></label>
                <select name="medicines[${modalRowIndex}][id]" id="${currentSelectId}" class="form-select form-select-sm modal-medicine-select select2-modal" required style="width:100%;">
                    ${optionsHtml}
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Quantity</label>
                <input type="number" name="medicines[${modalRowIndex}][quantity]" class="form-control form-control-sm modal-qty-input" placeholder="Qty" min="1" value="${quantity}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Unit Price ($)</label>
                <input type="number" step="0.01" name="medicines[${modalRowIndex}][price]" class="form-control form-control-sm modal-price-input" placeholder="0.00" min="0" value="${price.toFixed(2)}" required>
            </div>
            <div class="col-md-3 d-flex align-items-center justify-content-between">
                <div class="text-center flex-fill">
                    <label class="form-label small fw-semibold text-muted mb-1 d-block">Subtotal</label>
                    <div class="modal-row-subtotal fw-bold text-success fs-6">$0.00</div>
                </div>
                <div class="ms-2">
                    <button type="button" class="btn btn-sm btn-outline-danger modal-remove-row-btn"><i class="fa-solid fa-times"></i></button>
                </div>
            </div>
        </div>`;

        $('#modal-medicine-rows').append(rowHtml);

        // Initialize Select2 with modal parent dropdown for instant searchability
        $(`#${currentSelectId}`).select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#newPharmacySaleModal'),
            width: '100%',
            placeholder: 'Search Medicine by name...'
        });

        modalRowIndex++;
        modalRecalculate();
    }

    function modalToggleAccountDropdown() {
        const paid = parseFloat($('#modalAmountPaidInput').val()) || 0;
        if (paid > 0) {
            $('#modalAccountGroup').show();
            $('#modalAccountId').attr('required', 'true');
        } else {
            $('#modalAccountGroup').hide();
            $('#modalAccountId').removeAttr('required').val('');
        }
    }

    function modalRecalculate() {
        let subtotal = 0;
        $('.modal-medicine-row').each(function(index, element) {
            let row = $(element);
            const qty = parseFloat(row.find('.modal-qty-input').val()) || 0;
            const price = parseFloat(row.find('.modal-price-input').val()) || 0;
            const sub = qty * price;
            row.find('.modal-row-subtotal').text('$' + sub.toFixed(2));
            subtotal += sub;
        });

        const discount = parseFloat($('#modalDiscountInput').val()) || 0;
        const applyTax = $('#modalApplyTax').is(':checked');
        const taxPercent = applyTax ? (parseFloat($('#modalTaxPercentInput').val()) || 0) : 0;
        
        const afterDisc = Math.max(subtotal - discount, 0);
        const taxAmount = afterDisc * (taxPercent / 100);
        const grandTotal = afterDisc + taxAmount;

        let paid = parseFloat($('#modalAmountPaidInput').val()) || 0;
        if (paid > grandTotal) {
            paid = grandTotal;
            $('#modalAmountPaidInput').val(paid.toFixed(2));
        }
        const outstanding = grandTotal - paid;

        $('#modalSubTotalDisplay').text('$' + subtotal.toFixed(2));
        $('#modalTaxDisplay').text('$' + taxAmount.toFixed(2));
        $('#modalGrandTotal').text('$' + grandTotal.toFixed(2));
        $('#modalOutstandingBalanceDisplay').text('$' + outstanding.toFixed(2));

        // Show/hide Discount Account dropdown based on whether discount > 0
        if (discount > 0) {
            $('#modalDiscountAccountGroup').show();
            $('#modalDiscountAccountId').attr('required', 'true');
        } else {
            $('#modalDiscountAccountGroup').hide();
            $('#modalDiscountAccountId').removeAttr('required').val('');
        }

        modalToggleAccountDropdown();
    }

    let modalApprovalConfirmed = false;
    let modalAjaxInFlight = false;

    function resetModalDiscountConfirmation() {
        modalApprovalConfirmed = false;
        $('#modal_confirm_discount_approval').val('0');
    }

    // Modal Add Medicine Row click
    $('#modalAddMedicine').on('click', function() {
        resetModalDiscountConfirmation();
        addModalMedicineRow();
    });

    // Remove row click
    $(document).on('click', '.modal-remove-row-btn', function() {
        $(this).closest('.modal-medicine-row').remove();
        resetModalDiscountConfirmation();
        modalRecalculate();
    });

    // Auto-fill price when medicine is selected
    $(document).on('change', '.modal-medicine-select', function() {
        const row = $(this).closest('.modal-medicine-row');
        const selectedOpt = $(this).find('option:selected');
        const price = parseFloat(selectedOpt.data('price') || 0);
        row.find('.modal-price-input').val(price.toFixed(2));
        resetModalDiscountConfirmation();
        modalRecalculate();
    });

    $(document).on('input change keyup', '.modal-qty-input, .modal-price-input, #modalDiscountInput, #modalApplyTax, #modalTaxPercentInput, #modalAmountPaidInput', function() {
        if (!$(this).is('#modalApplyTax, #modalTaxPercentInput, #modalAmountPaidInput')) {
            resetModalDiscountConfirmation();
        }
        modalRecalculate();
    });

    // Open Modal button click
    $(document).on('click', '.open-new-sale-btn', function() {
        const pId = $(this).data('patient-id');
        const pName = $(this).data('patient-name');
        const rxMedicines = $(this).data('medicines');
        const prescriptionId = $(this).data('prescription-id');
        const prescriptionStatus = $(this).data('prescription-status') || '';
        
        let rawItems = $(this).attr('data-items') || $(this).data('items');
        let rxItems = [];
        if (typeof rawItems === 'string') {
            try {
                rxItems = JSON.parse(rawItems);
            } catch (e) {
                rxItems = [];
            }
        } else if (Array.isArray(rawItems)) {
            rxItems = rawItems;
        }

        $('#modal_patient_id').val(pId);
        $('#modal_prescription_id').val(prescriptionId);
        $('#modal_patient_name_display').val(pName);
        $('#modal_prescribed_text').text(rxMedicines || 'None');
        $('#modal-medicine-rows').empty();
        modalRowIndex = 0;

        // Reset billing fields & approval confirmation on each open
        resetModalDiscountConfirmation();
        modalAjaxInFlight = false;
        $('#modalDiscountInput').val(0);
        $('#modalDiscountAccountId').val('');
        $('#modalDiscountAccountGroup').hide();
        $('#modalAmountPaidInput').val(0);
        $('#modalApplyTax').prop('checked', false);
        modalToggleTaxInput();

        // Default to the prescription's current status when the modal opens
        $('#modal_prescription_status').val(prescriptionStatus || 'active');

        const validStructuredItems = (Array.isArray(rxItems) ? rxItems : []).filter(item => item && (item.medication_name || item.medicine_id || item.quantity));

        if (validStructuredItems.length > 0) {
            // Priority A: Structured prescription items
            validStructuredItems.forEach(item => {
                const qty = parseItemQuantity(item.quantity);
                let matchedId = null;
                let price = 0;

                if (item.medicine_id) {
                    let dbMed = medicinesDbList.find(m => m.id == item.medicine_id);
                    if (dbMed) {
                        matchedId = dbMed.id;
                        price = parseFloat(dbMed.price) || 0;
                    }
                }

                // If medicine_id is not present or not in active stock medicines,
                // do NOT fuzzy-match to an unrelated medicine.
                // Leave the select blank (value = '') with quantity pre-filled.
                addModalMedicineRow(matchedId || '', qty, price);
            });
        } else {
            // Priority B: Legacy plain-text fallback
            const parsedItems = parsePrescriptionMedicines(rxMedicines);
            if (parsedItems.length > 0) {
                parsedItems.forEach(item => {
                    let matchedId = matchMedicineOption(item.name);
                    let price = 0;
                    if (matchedId) {
                        let dbMed = medicinesDbList.find(m => m.id == matchedId);
                        price = dbMed ? (parseFloat(dbMed.price) || 0) : 0;
                        addModalMedicineRow(matchedId, item.quantity, price);
                    } else {
                        addModalMedicineRow('', item.quantity, 0);
                    }
                });
            } else {
                // Default empty row
                addModalMedicineRow();
            }
        }

        modalRecalculate();
        $('#newPharmacySaleModal').modal('show');
    });

    // Handle tax percent disabled styling
    function modalToggleTaxInput() {
        const applyTax = $('#modalApplyTax').is(':checked');
        if (applyTax) {
            $('#modalTaxPercentInput').removeAttr('disabled');
            $('#modalTaxPercentGroup').css('opacity', '1');
        } else {
            $('#modalTaxPercentInput').attr('disabled', 'true');
            $('#modalTaxPercentGroup').css('opacity', '0.5');
        }
    }
    $('#modalApplyTax').on('change', function() {
        modalToggleTaxInput();
    });
    
    // Initialize on load
    modalToggleTaxInput();

    function getModalSaleSubtotal() {
        let subtotal = 0;
        $('#modal-medicine-rows .modal-medicine-row').each(function() {
            const qty = parseFloat($(this).find('.modal-qty-input').val()) || 0;
            const price = parseFloat($(this).find('.modal-price-input').val()) || 0;
            subtotal += (qty * price);
        });
        if (subtotal <= 0) {
            $('#modal-medicine-rows .modal-row-subtotal').each(function() {
                subtotal += parseFloat($(this).text().replace(/[^0-9.]/g, '')) || 0;
            });
        }
        if (subtotal <= 0) {
            subtotal = parseFloat($('#modalSubTotalDisplay').text().replace(/[^0-9.]/g, '')) || 0;
        }
        return subtotal;
    }

    function showModalApprovalDialog(discountAmount, pct, limitText, onConfirm, onCancel) {
        const limitPhrase = (limitText !== null && limitText !== undefined && limitText !== '')
            ? ` exceeds your authorized limit of <strong>${limitText}%</strong>`
            : ' requires manager approval';

        Swal.fire({
            icon: 'warning',
            title: 'Discount Exceeds Your Authorization',
            html: `The entered discount of <strong>$${parseFloat(discountAmount).toFixed(2)} (${parseFloat(pct).toFixed(1)}%)</strong>${limitPhrase}.<br><br>Submitting will place this sale in <em>Pending Manager Approval</em> status. No stock will be deducted until a manager approves.`,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
            cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
            confirmButtonColor: '#1976d2',
            cancelButtonColor: '#6c757d',
            reverseButtons: false,
            allowOutsideClick: false,
        }).then(function(result) {
            if (result.isConfirmed) {
                $('#modal_confirm_discount_approval').val('1');
                modalApprovalConfirmed = true;
                if (typeof onConfirm === 'function') onConfirm();
            } else {
                resetModalDiscountConfirmation();
                if (typeof onCancel === 'function') onCancel();
            }
        });
    }

    function submitModalSaleAjax(form, approvalRetryDone = false) {
        if (modalAjaxInFlight) return;
        modalAjaxInFlight = true;

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            headers: {
                'Accept': 'application/json'
            },
            success: function() {
                modalAjaxInFlight = false;
                window.location.href = window.location.href;
            },
            error: function(xhr) {
                modalAjaxInFlight = false;
                const resp = xhr.responseJSON || null;

                if (xhr.status === 422 && resp && resp.requires_approval_confirmation) {
                    if (approvalRetryDone) {
                        resetModalDiscountConfirmation();
                        Swal.fire({
                            icon: 'error',
                            title: 'Approval Confirmation Failed',
                            text: resp.message || 'Unable to confirm discount approval submission.',
                            confirmButtonColor: '#d32f2f'
                        });
                        return;
                    }

                    const limitAttr = form.attr('data-discount-limit');
                    const limitText = (limitAttr !== undefined && limitAttr !== null && limitAttr !== '' && limitAttr !== 'null') ? limitAttr : '';
                    showModalApprovalDialog(
                        resp.discount_amount || 0,
                        resp.discount_percent || 0,
                        limitText,
                        function() {
                            submitModalSaleAjax(form, true);
                        }
                    );
                    return;
                }

                if (xhr.status === 422 && resp && resp.errors) {
                    const errHtml = Object.values(resp.errors).flat().join('<br>');
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        html: errHtml,
                        confirmButtonColor: '#d32f2f'
                    });
                    return;
                }

                if (resp && resp.message) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: resp.message,
                        confirmButtonColor: '#d32f2f'
                    });
                    return;
                }

                // Fallback for non-JSON error responses when confirmation is not pending
                form.off('submit').submit();
            }
        });
    }

    // Intercept sale form submission for over-limit discount confirmation & prescription status update
    $('#modalSaleForm').on('submit', function(e) {
        const form = $(this);
        const prescriptionId = $('#modal_prescription_id').val();
        const newStatus = $('#modal_prescription_status').val();

        modalRecalculate();

        const limitAttr = form.attr('data-discount-limit');
        const limitPct = (limitAttr !== undefined && limitAttr !== null && limitAttr !== '' && limitAttr !== 'null')
            ? parseFloat(limitAttr)
            : null;
        const discount = parseFloat($('#modalDiscountInput').val()) || 0;
        const subtotal = getModalSaleSubtotal();

        if (limitPct !== null && discount > 0 && subtotal > 0) {
            const pct = Math.round(((discount / subtotal) * 100) * 100) / 100;
            if (pct > limitPct) {
                if (!modalApprovalConfirmed && $('#modal_confirm_discount_approval').val() !== '1') {
                    e.preventDefault();
                    e.stopImmediatePropagation();

                    showModalApprovalDialog(
                        discount,
                        pct,
                        limitPct,
                        function() {
                            if (prescriptionId && newStatus) {
                                submitModalSaleAjax(form, false);
                            } else {
                                form[0].submit();
                            }
                        }
                    );
                    return;
                }
            } else {
                resetModalDiscountConfirmation();
            }
        } else {
            resetModalDiscountConfirmation();
        }

        // If a prescription is linked and a status was chosen, submit via AJAX and reload the prescriptions page to see status change immediately
        if (prescriptionId && newStatus) {
            e.preventDefault();
            submitModalSaleAjax(form, false);
        }
        // else: normal form submit (no prescription or no status change)
    });

    @if(session('requires_approval_confirmation'))
    Swal.fire({
        icon: 'warning',
        title: 'Discount Approval Required',
        text: @json(session('requires_approval_confirmation.message') ?? 'The entered discount requires manager approval.'),
        confirmButtonColor: '#1976d2'
    });
    @endif

    /**
     * Page-specific reusable DataTables initializer for Prescriptions.
     * Ensures an identical 5-button export toolbar on both initial page load and AJAX polling.
     */
    function initPrescriptionDataTables() {
        $('#prescriptionTabsContent .datatable').each(function() {
            let $table = $(this);

            // Safely destroy existing DataTable instance without removing the <table> element
            if ($.fn.dataTable && $.fn.dataTable.isDataTable(this)) {
                $table.DataTable().destroy(false);
            }

            let orderAttr = $table.attr('data-order');
            let orderVal = [[2, 'desc']];
            if (orderAttr !== undefined) {
                try {
                    orderVal = JSON.parse(orderAttr);
                } catch(e) {
                    orderVal = [[2, 'desc']];
                }
            }

            let dtInstance = $table.DataTable({
                responsive: true,
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                order: orderVal,
                dom: '<"row align-items-center mb-3"<"col-md-4"l><"col-md-4 text-md-center text-start mb-2 mb-md-0"B><"col-md-4 text-md-end text-start"f>><"row"<"col-12"rt>><"row mt-2"<"col-sm-5"i><"col-sm-7"p>>',
                buttons: [
                    {
                        extend: 'copy',
                        text: '<i class="fa-solid fa-copy me-1"></i> Copy',
                        className: 'btn btn-sm btn-dark me-1',
                        exportOptions: { columns: ':not(:last-child)' }
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-sm btn-success me-1',
                        exportOptions: { columns: ':not(:last-child)' },
                        title: document.title
                    },
                    {
                        extend: 'csv',
                        text: '<i class="fa-solid fa-file-csv me-1"></i> CSV',
                        className: 'btn btn-sm btn-info text-white me-1',
                        exportOptions: { columns: ':not(:last-child)' },
                        title: document.title
                    },
                    {
                        extend: 'pdf',
                        text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                        className: 'btn btn-sm btn-danger me-1',
                        exportOptions: { columns: ':not(:last-child)' },
                        title: document.title,
                        orientation: 'landscape',
                        pageSize: 'A4'
                    },
                    {
                        extend: 'print',
                        text: '<i class="fa-solid fa-print me-1"></i> Print',
                        className: 'btn btn-sm btn-secondary',
                        exportOptions: { columns: ':not(:last-child)' },
                        title: '',
                        customize: function ( win ) {
                            let headerHtml = {!! json_encode(view('partials.print_header', ['title' => 'REPORT'])->render()) !!};
                            let actualTitle = $('h2.fw-bold, h1, h2, h3').first().text().trim() || document.title;
                            headerHtml = headerHtml.replace('REPORT', actualTitle);
                            $(win.document.body).prepend(headerHtml);

                            let footerHtml = {!! json_encode(view('partials.print_footer')->render()) !!};
                            let pageNumHtml = '<span class="footer-page-num">Page 1-1</span><span class="footer-spacer">&middot;</span>';
                            footerHtml = footerHtml.replace('<div class="footer-meta">', '<div class="footer-meta">' + pageNumHtml);
                            $(win.document.body).append(footerHtml);

                            let customStyle = `
                                <style>
                                    @page { size: auto; margin: 10mm 12mm 12mm 12mm; }
                                    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important; font-size: 12px !important; color: #1a1a1a !important; background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
                                    table.dataTable { width: 100% !important; border-collapse: collapse !important; margin-top: 10px !important; margin-bottom: 15px !important; }
                                    table.dataTable th, table.dataTable td { padding: 6px 8px !important; font-size: 12px !important; border-bottom: 1px solid #e5e7eb !important; }
                                    table.dataTable thead th { background: transparent !important; color: #111827 !important; border-top: 1.5px solid #374151 !important; border-bottom: 1.5px solid #374151 !important; font-weight: 700 !important; font-size: 0.82rem !important; text-transform: uppercase !important; letter-spacing: 0.05em !important; padding: 8px 10px !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                                </style>
                            `;
                            $(win.document.head).append(customStyle);
                        }
                    }
                ],
                language: {
                    search: "<i class='fa-solid fa-magnifying-glass text-muted me-1'></i>",
                    searchPlaceholder: "Search records...",
                    lengthMenu: 'Show _MENU_ entries'
                }
            });

            // Search Highlighting Logic
            dtInstance.on('draw', function() {
                let body = $table.find('tbody');
                let searchVal = dtInstance.search();
                body.find('span.highlight').each(function() {
                    $(this).replaceWith($(this).html());
                });
                if (searchVal.trim() !== '') {
                    let cleanSearchVal = searchVal.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
                    let regex = new RegExp(cleanSearchVal, 'gi');
                    body.find('td').each(function() {
                        let td = $(this);
                        if (td.hasClass('text-end') || td.find('form').length || td.find('.dropdown').length || td.hasClass('d-none')) {
                            return;
                        }
                        td.contents().each(function() {
                            if (this.nodeType === 3) {
                                let text = this.nodeValue;
                                if (regex.test(text)) {
                                    let highlighted = text.replace(regex, function(match) {
                                        return '<span class="highlight">' + match + '</span>';
                                    });
                                    $(this).replaceWith(highlighted);
                                }
                            }
                        });
                    });
                }
            });
        });
    }

    // 1. Initial Page Load: Establish consistent 5-button DataTables immediately
    initPrescriptionDataTables();

    // 2. Adjust DataTables column & layout calculations when switching Bootstrap tabs
    $(document).on('shown.bs.tab', '#prescriptionTabs button[data-bs-toggle="tab"]', function (e) {
        if (typeof $.fn.dataTable !== 'undefined') {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
        }
    });

    // Real-time polling updates every 15 seconds (#18)
    // Skip if user is actively searching/filtering to avoid disrupting their workflow
    setInterval(function() {
        if ($('.modal.show').length > 0) { return; }

        // Skip if any DataTable search input has content or is focused
        var activeSearch = false;
        $('.dataTables_filter input').each(function() {
            if ($(this).val().length > 0 || document.activeElement === this) {
                activeSearch = true;
            }
        });
        if (activeSearch) { return; }

        $.get(window.location.href, function(html) {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newTabs = $(doc).find('#prescriptionTabs').html();
            const newContent = $(doc).find('#prescriptionTabsContent').html();
            if (newTabs && newContent) {
                const activeTabId = $('#prescriptionTabs .nav-link.active').attr('id');

                // Destroy existing DataTable instances before replacing DOM
                $('#prescriptionTabsContent .datatable').each(function() {
                    if ($.fn.dataTable && $.fn.dataTable.isDataTable(this)) {
                        $(this).DataTable().destroy(true);
                    }
                });

                $('#prescriptionTabs').html(newTabs);
                $('#prescriptionTabsContent').html(newContent);

                if (activeTabId) {
                    $('#' + activeTabId).tab('show');
                }

                // Re-initialize DataTables on the new DOM elements with export buttons (#2)
                initPrescriptionDataTables();
            }
        });
    }, 15000);
});
</script>
@endpush
@endsection
