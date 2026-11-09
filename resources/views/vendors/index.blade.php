@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck text-danger me-2"></i>Vendors / Suppliers</h2>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('vendors.create'))
            <button type="button" class="btn btn-outline-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                <i class="fa-solid fa-file-import me-1"></i> Bulk Import
            </button>
            <a href="{{ route('vendors.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Vendor
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-truck fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Vendors</p><h5 class="fw-bold mb-0">{{ $stats['total'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Active</p><h5 class="fw-bold mb-0">{{ $stats['active'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-ban fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Inactive</p><h5 class="fw-bold mb-0">{{ $stats['inactive'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-money-bill-wave fs-5"></i></div>
                    <div><p class="mb-0 text-muted small">Total Balance Due</p><h5 class="fw-bold mb-0">${{ number_format($stats['balance'], 2) }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="mb-3">
        <div class="btn-group" role="group">
            <a href="{{ route('vendors.index', ['status' => 'all']) }}" class="btn btn-sm {{ $status === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">All</a>
            <a href="{{ route('vendors.index', ['status' => 'active']) }}" class="btn btn-sm {{ $status === 'active' ? 'btn-success' : 'btn-outline-secondary' }}">Active</a>
            <a href="{{ route('vendors.index', ['status' => 'inactive']) }}" class="btn btn-sm {{ $status === 'inactive' ? 'btn-secondary' : 'btn-outline-secondary' }}">Inactive</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="vendorsTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Code</th>
                            <th>Name / Company</th>
                            <th>Category</th>
                            <th>Contact</th>
                            <th>Balance Due</th>
                            <th>POs</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('vendors.view', 'vendors.edit', 'vendors.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vendors as $vendor)
                        <tr>
                            <td class="ps-4"><span class="badge bg-secondary">{{ $vendor->vendor_code }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $vendor->name }}</div>
                                @if($vendor->company_name)<small class="text-muted">{{ $vendor->company_name }}</small>@endif
                            </td>
                            <td><span class="badge bg-info text-dark text-capitalize">{{ $vendor->category }}</span></td>
                            <td>
                                @if($vendor->phone)<div><i class="fa-solid fa-phone fa-xs me-1 text-muted"></i>{{ $vendor->phone }}</div>@endif
                                @if($vendor->email)<div><i class="fa-solid fa-envelope fa-xs me-1 text-muted"></i>{{ $vendor->email }}</div>@endif
                            </td>
                            <td>
                                @if($vendor->balance_due > 0)
                                    <span class="text-danger fw-semibold">${{ number_format($vendor->balance_due, 2) }}</span>
                                @else
                                    <span class="text-success">Nil</span>
                                @endif
                            </td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $vendor->purchase_orders_count }}</span></td>
                            <td>
                                @if($vendor->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('vendors.view', 'vendors.edit', 'vendors.delete'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('vendors.view'))
                                <a href="{{ route('vendors.show', $vendor) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('vendors.edit'))
                                <a href="{{ route('vendors.edit', $vendor) }}" class="btn btn-sm btn-light border text-warning" title="Edit"><i class="fa-solid fa-edit"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('vendors.delete'))
                                <form action="{{ route('vendors.destroy', $vendor) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this vendor?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr><td colspan="{{ auth()->user()->canShowAnyAction('vendors.view', 'vendors.edit', 'vendors.delete') ? 8 : 7 }}" class="text-center py-5 text-muted"><i class="fa-solid fa-truck fa-2x mb-2 d-block text-light"></i>No vendors found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Import Modal -->
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-labelledby="bulkImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="bulkImportModalLabel">
                    <i class="fa-solid fa-file-import me-2"></i> Bulk Import Vendors
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('vendors.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    @if($errors->any() && session('error') === 'Bulk import failed due to validation errors.')
                        <div class="alert alert-danger mb-3">
                            <h6 class="fw-bold mb-2 small"><i class="fa-solid fa-triangle-exclamation me-1"></i> Import Errors:</h6>
                            <ul class="mb-0 small" style="max-height: 150px; overflow-y: auto;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-bold">Upload CSV Template File <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" class="form-control" required accept=".csv,.txt">
                        <div class="form-text small">Only standard CSV (.csv) files are supported. Maximum file size: 2MB.</div>
                    </div>

                    <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                        <i class="fa-solid fa-download fs-5 text-muted"></i>
                        <div class="w-100">
                            <span class="small d-block text-muted">Download template structure:</span>
                            <a href="{{ route('vendors.import_template') }}" class="fw-bold text-danger small"><i class="fa-solid fa-file-csv me-1"></i>Download Template File</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom">
                        <i class="fa-solid fa-check me-1"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
$(document).ready(function() {
    $('#vendorsTable').DataTable({ responsive: true, pageLength: 25, order: [[0, 'desc']] });
    @if($errors->any() && session('error') === 'Bulk import failed due to validation errors.')
        $('#bulkImportModal').modal('show');
    @endif
});
</script>
@endpush
