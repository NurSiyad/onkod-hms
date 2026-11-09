@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-rotate-left text-danger me-2"></i>{{ $supplierReturn->return_number }}
                </h2>
                {!! $supplierReturn->status_badge !!}
                @if($supplierReturn->serial_number)
                    <span class="badge bg-light text-dark border">Serial #{{ $supplierReturn->serial_number }}</span>
                @endif
            </div>
            <small class="text-muted">Return to Supplier &bull; Recorded on {{ $supplierReturn->return_date->format('F d, Y') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('supplier-returns.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            @if($supplierReturn->status === 'draft')
                @if(auth()->user()->canShowAction('supplier_returns.edit'))
                <a href="{{ route('supplier-returns.edit', $supplierReturn) }}" class="btn btn-outline-primary">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Draft
                </a>
                @endif
                @if(auth()->user()->canShowAction('supplier_returns.complete'))
                <form method="POST" action="{{ route('supplier-returns.complete', $supplierReturn) }}" class="d-inline" onsubmit="return confirm('Complete this return now? Stock will be deducted and accounting journal posted.');">
                    @csrf
                    <button type="submit" class="btn btn-success shadow-sm">
                        <i class="fa-solid fa-circle-check me-1"></i> Complete & Post to GL
                    </button>
                </form>
                @endif
                @if(auth()->user()->canShowAction('supplier_returns.delete'))
                <form method="POST" action="{{ route('supplier-returns.destroy', $supplierReturn) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this draft return?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger shadow-sm">
                        <i class="fa-solid fa-trash me-1"></i> Delete
                    </button>
                </form>
                @endif
            @elseif($supplierReturn->status === 'completed')
                @if(auth()->user()->canShowAction('supplier_returns.edit'))
                <a href="{{ route('supplier-returns.edit', $supplierReturn) }}" class="btn btn-outline-warning shadow-sm">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit & Correct Return
                </a>
                @endif
                @if(auth()->user()->canShowAction('supplier_returns.print'))
                <a href="{{ route('supplier-returns.print', $supplierReturn) }}" target="_blank" class="btn btn-outline-dark shadow-sm">
                    <i class="fa-solid fa-print me-1"></i> Print Voucher
                </a>
                @endif
                @if(auth()->user()->canShowAction('supplier_returns.delete'))
                <form method="POST" action="{{ route('supplier-returns.destroy', $supplierReturn) }}" class="d-inline" onsubmit="return confirm('Delete this completed Supplier Return? Deleting this return will restore inventory stock to the warehouse and reverse its accounting, Accounts Payable, and Vendor Balance effects.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger shadow-sm">
                        <i class="fa-solid fa-trash me-1"></i> Delete Return
                    </button>
                </form>
                @endif
            @else
                @if(auth()->user()->canShowAction('supplier_returns.print'))
                <a href="{{ route('supplier-returns.print', $supplierReturn) }}" target="_blank" class="btn btn-danger shadow-sm">
                    <i class="fa-solid fa-print me-1"></i> Print Voucher
                </a>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-4">
        <!-- Main Details Card -->
        <div class="col-lg-8">
            <!-- Header Summary Information -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <h6 class="text-muted small mb-1">Supplier / Vendor</h6>
                            <h5 class="fw-bold text-dark mb-0">{{ $supplierReturn->vendor->name }}</h5>
                            @if($supplierReturn->vendor->company_name)
                                <div class="text-muted small">{{ $supplierReturn->vendor->company_name }}</div>
                            @endif
                            <div class="small text-muted mt-1">
                                <i class="fa-solid fa-phone me-1"></i>{{ $supplierReturn->vendor->phone ?? 'N/A' }} | 
                                <i class="fa-solid fa-envelope me-1"></i>{{ $supplierReturn->vendor->email ?? 'N/A' }}
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <h6 class="text-muted small mb-1">Total Return Value</h6>
                            <h3 class="fw-bold text-danger mb-0">${{ number_format($supplierReturn->total_value, 2) }}</h3>
                            <div class="small text-muted mt-1">
                                Type: <strong class="text-capitalize">{{ $supplierReturn->return_type }}</strong>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="row g-3 small">
                        <div class="col-sm-4">
                            <span class="text-muted d-block">Return Date:</span>
                            <span class="fw-bold">{{ $supplierReturn->return_date->format('M d, Y') }}</span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block">Original Purchase Invoice:</span>
                            @if($supplierReturn->purchaseInvoice)
                                <a href="{{ route('purchase_invoices.show', $supplierReturn->purchase_invoice_id) }}" class="fw-bold text-primary">
                                    {{ $supplierReturn->purchaseInvoice->invoice_number }}
                                </a>
                            @else
                                <span class="fw-bold text-muted">Direct / Unlinked</span>
                            @endif
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block">GRN Reference:</span>
                            @if($supplierReturn->grn)
                                <a href="{{ route('goods-receipts.show', $supplierReturn->grn_id) }}" class="fw-bold text-primary">
                                    {{ $supplierReturn->grn->grn_number }}
                                </a>
                            @else
                                <span class="fw-bold text-muted">—</span>
                            @endif
                        </div>
                        <div class="col-12">
                            <span class="text-muted d-block">Return Reason:</span>
                            <div class="p-2 bg-light rounded text-dark mt-1">{{ $supplierReturn->return_reason }}</div>
                        </div>
                        @if($supplierReturn->notes)
                        <div class="col-12">
                            <span class="text-muted d-block">Additional Notes:</span>
                            <div class="p-2 bg-light rounded text-muted mt-1">{{ $supplierReturn->notes }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Items Table or Asset Detail -->
            @if($supplierReturn->return_type === 'medicine')
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-pills text-danger me-2"></i>Returned Items</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Item Name</th>
                                    <th>Warehouse</th>
                                    <th>Batch Number</th>
                                    <th class="text-end">Return Qty</th>
                                    <th class="text-end">Unit Cost</th>
                                    <th class="text-end">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($supplierReturn->items as $idx => $item)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $item->invItem->name ?? '—' }}</div>
                                        @if($item->invItem?->item_code)
                                            <small class="text-muted">Code: {{ $item->invItem->item_code }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item->warehouse->name ?? 'Default Warehouse' }}</td>
                                    <td>
                                        @if($item->batch_number)
                                            <span class="badge bg-light text-dark border">{{ $item->batch_number }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">{{ number_format($item->quantity_returned, 2) }}</td>
                                    <td class="text-end">${{ number_format($item->unit_cost, 2) }}</td>
                                    <td class="text-end fw-bold text-danger">${{ number_format($item->total_value, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-3 text-muted">No items recorded.</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="6" class="text-end">Total Return Value:</th>
                                    <th class="text-end text-danger fw-bold fs-5">${{ number_format($supplierReturn->total_value, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            @else
            <!-- Fixed Asset Return Details -->
            @if($supplierReturn->assetReturn && $supplierReturn->assetReturn->fixedAsset)
            @php $ast = $supplierReturn->assetReturn->fixedAsset; @endphp
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-cubes text-warning me-2"></i>Returned Fixed Asset Record</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small">Asset Tag / Number:</span>
                            <h5 class="fw-bold">{{ $ast->asset_number }}</h5>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small">Asset Name:</span>
                            <h5 class="fw-bold">{{ $ast->name }}</h5>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small">Category:</span>
                            <div class="fw-semibold">{{ $ast->category->name ?? 'General' }}</div>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small">Original Purchase Cost:</span>
                            <div class="fw-semibold">${{ number_format($supplierReturn->assetReturn->purchase_cost, 2) }}</div>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small">Accumulated Depreciation:</span>
                            <div class="fw-semibold text-warning">${{ number_format($supplierReturn->assetReturn->accumulated_depreciation, 2) }}</div>
                        </div>
                        <div class="col-12 mt-2 pt-2 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-6">Net Book Value Credited to Accounts:</span>
                                <span class="fs-4 fw-bold text-danger">${{ number_format($supplierReturn->assetReturn->return_value, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
            @endif

            <!-- Accounting / Journal Entry Card -->
            @if($supplierReturn->journalEntry)
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-book-journal-whills text-success me-2"></i>General Ledger Journal Entry
                    </h5>
                    <span class="badge bg-success">Balanced</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Account Code & Name</th>
                                    <th>Description</th>
                                    <th class="text-end" style="width: 20%;">Debit ($)</th>
                                    <th class="text-end" style="width: 20%;">Credit ($)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totDr = 0; $totCr = 0; @endphp
                                @foreach($supplierReturn->journalEntry->lines as $line)
                                @php $totDr += (float)$line->debit; $totCr += (float)$line->credit; @endphp
                                <tr>
                                    <td>
                                        <span class="fw-bold">{{ $line->account->code ?? '—' }}</span> - {{ $line->account->name ?? '—' }}
                                    </td>
                                    <td>{{ $line->description }}</td>
                                    <td class="text-end fw-semibold">{{ $line->debit > 0 ? number_format($line->debit, 2) : '—' }}</td>
                                    <td class="text-end fw-semibold">{{ $line->credit > 0 ? number_format($line->credit, 2) : '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <th colspan="2" class="text-end">Totals:</th>
                                    <th class="text-end">${{ number_format($totDr, 2) }}</th>
                                    <th class="text-end">${{ number_format($totCr, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar / Audit Trail Column -->
        <div class="col-lg-4">
            <!-- Audit Trail Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Audit Trail</h5>
                </div>
                <div class="card-body small">
                    <div class="mb-3">
                        <span class="text-muted d-block">Created By:</span>
                        <div class="fw-bold">{{ $supplierReturn->creator->name ?? 'System' }}</div>
                        <div class="text-muted">{{ $supplierReturn->created_at->format('M d, Y H:i A') }}</div>
                    </div>

                    @if($supplierReturn->completed_at)
                    <div class="mb-3">
                        <span class="text-muted d-block">Completed & Posted By:</span>
                        <div class="fw-bold text-success">{{ $supplierReturn->completer->name ?? 'System' }}</div>
                        <div class="text-muted">{{ $supplierReturn->completed_at->format('M d, Y H:i A') }}</div>
                    </div>
                    @endif

                    <div class="border-top pt-3 mt-3">
                        <span class="text-muted d-block">System Verification:</span>
                        <div class="d-flex align-items-center gap-1 text-success mt-1">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Audit record secured</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fast Action Guide -->
            <div class="card border-0 shadow-sm rounded-3 bg-light">
                <div class="card-body small text-muted">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-shield-halved text-danger me-1"></i>Protection & Rules</h6>
                    <p class="mb-1">&bull; Completed returns permanently lock to protect financial ledger and inventory consistency.</p>
                    <p class="mb-1">&bull; Accounts Payable is automatically credited/debited according to the original purchase terms.</p>
                    <p class="mb-0">&bull; Inventory stock movements are permanently tracked under <code>supplier_return</code>.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
