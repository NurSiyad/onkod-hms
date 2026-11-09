@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-rotate-left text-danger me-2"></i>Return to Supplier / Vendor
            </h2>
            <small class="text-muted">Manage returns for purchased medicines, pharmacy stock, and fixed assets</small>
        </div>
        @if(auth()->user()->canShowAction('supplier_returns.create'))
        <a href="{{ route('supplier-returns.create') }}" class="btn btn-danger shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Supplier Return
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                        <i class="fa-solid fa-rotate-left fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Total Returns</h6>
                        <h4 class="fw-bold mb-0">{{ $stats['total_returns'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                        <i class="fa-solid fa-check-double fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Completed Returns</h6>
                        <h4 class="fw-bold mb-0">{{ $stats['completed_returns'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3">
                        <i class="fa-solid fa-file-pen fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Draft Returns</h6>
                        <h4 class="fw-bold mb-0">{{ $stats['draft_returns'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger me-3">
                        <i class="fa-solid fa-coins fa-xl"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0 small">Total Value Returned</h6>
                        <h4 class="fw-bold mb-0">${{ number_format($stats['total_value'], 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('supplier-returns.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Return #, reason, vendor..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Return Type</label>
                    <select name="return_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="medicine" {{ request('return_type') === 'medicine' ? 'selected' : '' }}>Medicine / Pharmacy</option>
                        <option value="asset" {{ request('return_type') === 'asset' ? 'selected' : '' }}>Fixed Asset</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('supplier-returns.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Returns Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Return #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Vendor / Supplier</th>
                            <th>Original Purchase / Invoice</th>
                            <th>Return Value</th>
                            <th>Status</th>
                            <th>Created By</th>
                            @if(auth()->user()->canShowAnyAction('supplier_returns.view', 'supplier_returns.edit', 'supplier_returns.complete', 'supplier_returns.delete', 'supplier_returns.print'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $ret)
                        <tr>
                            <td>
                                <a href="{{ route('supplier-returns.show', $ret) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $ret->return_number }}
                                </a>
                                @if($ret->serial_number)
                                    <div class="small text-muted">SN: {{ $ret->serial_number }}</div>
                                @endif
                            </td>
                            <td>{{ $ret->return_date->format('M d, Y') }}</td>
                            <td>
                                @if($ret->return_type === 'medicine')
                                    <span class="badge bg-info text-dark"><i class="fa-solid fa-pills me-1"></i> Medicine</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-cubes me-1"></i> Fixed Asset</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $ret->vendor->name ?? '—' }}</div>
                                @if($ret->vendor?->company_name)
                                    <small class="text-muted">{{ $ret->vendor->company_name }}</small>
                                @endif
                            </td>
                            <td>
                                @if($ret->purchaseInvoice)
                                    <a href="{{ route('purchase_invoices.show', $ret->purchase_invoice_id) }}" class="text-decoration-none small">
                                        <i class="fa-solid fa-file-invoice me-1"></i>{{ $ret->purchaseInvoice->invoice_number }}
                                    </a>
                                @elseif($ret->grn)
                                    <a href="{{ route('goods-receipts.show', $ret->grn_id) }}" class="text-decoration-none small">
                                        <i class="fa-solid fa-boxes-packing me-1"></i>{{ $ret->grn->grn_number }}
                                    </a>
                                @else
                                    <span class="text-muted small">Direct Return</span>
                                @endif
                            </td>
                            <td class="fw-bold">${{ number_format($ret->total_value, 2) }}</td>
                            <td>{!! $ret->status_badge !!}</td>
                            <td>
                                <small class="text-muted">{{ $ret->creator->name ?? 'System' }}</small>
                            </td>
                            @if(auth()->user()->canShowAnyAction('supplier_returns.view', 'supplier_returns.edit', 'supplier_returns.complete', 'supplier_returns.delete', 'supplier_returns.print'))
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    @if(auth()->user()->canShowAction('supplier_returns.view'))
                                    <a href="{{ route('supplier-returns.show', $ret) }}" class="btn btn-outline-primary" title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @endif

                                    @if($ret->status === 'draft')
                                        @if(auth()->user()->canShowAction('supplier_returns.edit'))
                                        <a href="{{ route('supplier-returns.edit', $ret) }}" class="btn btn-outline-secondary" title="Edit Draft">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        @endif
                                        @if(auth()->user()->canShowAction('supplier_returns.complete'))
                                        <form method="POST" action="{{ route('supplier-returns.complete', $ret) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to complete this return? Inventory stock will be deducted and accounting journal posted.');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success" title="Complete Return">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @if(auth()->user()->canShowAction('supplier_returns.delete'))
                                        <form method="POST" action="{{ route('supplier-returns.destroy', $ret) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this draft return?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Delete Draft">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    @elseif($ret->status === 'completed')
                                        @if(auth()->user()->canShowAction('supplier_returns.edit'))
                                        <a href="{{ route('supplier-returns.edit', $ret) }}" class="btn btn-outline-warning" title="Edit Completed Return">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        @endif
                                        @if(auth()->user()->canShowAction('supplier_returns.print'))
                                        <a href="{{ route('supplier-returns.print', $ret) }}" target="_blank" class="btn btn-outline-dark" title="Print Voucher">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        @endif
                                        @if(auth()->user()->canShowAction('supplier_returns.delete'))
                                        <form method="POST" action="{{ route('supplier-returns.destroy', $ret) }}" class="d-inline" onsubmit="return confirm('Delete this completed Supplier Return? Deleting this return will restore inventory stock to the warehouse and reverse its accounting, Accounts Payable, and Vendor Balance effects.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Delete Completed Return">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    @else
                                        @if(auth()->user()->canShowAction('supplier_returns.print'))
                                        <a href="{{ route('supplier-returns.print', $ret) }}" target="_blank" class="btn btn-outline-dark" title="Print Voucher">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-rotate-left fa-2x mb-2 d-block text-secondary"></i>
                                No supplier returns found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($returns->hasPages())
                <div class="p-3 border-top">
                    {{ $returns->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
