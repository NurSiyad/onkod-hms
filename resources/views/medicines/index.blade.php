@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-pills text-danger me-2"></i> Medicine Inventory</h2>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                <i class="fa-solid fa-file-import me-1"></i> Bulk Import
            </button>
            @if(auth()->user()->canShowAction('medicines.create'))
            <a href="{{ route('medicines.create') }}" class="btn btn-danger-custom shadow-sm"><i class="fa-solid fa-plus me-1"></i> Add Medicine</a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Medicine Name</th>
                            <th>Batch No.</th>
                            <th>Category</th>
                            <th>Manufacturer</th>
                            <th>Unit</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Stock</th>
                            <th>Expiry</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('medicines.view', 'medicines.edit', 'medicines.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($medicines as $medicine)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $medicine->name }}</td>
                            <td class="text-primary font-monospace">{{ $medicine->batch_number ?? 'N/A' }}</td>
                            <td>{{ $medicine->category ?? 'General' }}</td>
                            <td class="text-muted">{{ $medicine->manufacturer ?? 'N/A' }}</td>
                            <td><span class="badge bg-secondary">{{ $medicine->unit_name }}</span></td>
                            <td class="text-muted fw-semibold">${{ number_format((float)($medicine->cost ?? 0), 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($medicine->price, 2) }}</td>
                            <td>
                            @php $threshold = $medicine->low_stock_threshold ?? 10; @endphp
                                @if($medicine->stock <= $threshold)
                                    <span class="badge bg-danger">{{ $medicine->stock }} <i class="fa-solid fa-arrow-down ms-1"></i></span>
                                @elseif($medicine->stock <= ($threshold * 5))
                                    <span class="badge bg-warning text-dark">{{ $medicine->stock }}</span>
                                @else
                                    <span class="badge bg-success">{{ $medicine->stock }}</span>
                                @endif
                            </td>
                            <td>
                                @if($medicine->expiry_date)
                                    @php $daysLeft = now()->diffInDays($medicine->expiry_date, false); @endphp
                                    @if($daysLeft < 0)
                                        <span class="text-danger fw-bold"><i class="fa-solid fa-circle-exclamation me-1"></i>Expired</span>
                                    @elseif($daysLeft <= 30)
                                        <span class="text-warning fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $medicine->expiry_date->format('M Y') }}</span>
                                    @else
                                        <span>{{ $medicine->expiry_date->format('M Y') }}</span>
                                    @endif
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td>
                                @if($medicine->status)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('medicines.view', 'medicines.edit', 'medicines.delete'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('medicines.edit'))
                                <a href="{{ route('medicines.edit', $medicine) }}" class="btn btn-sm btn-light border text-success" title="Edit Stock"><i class="fa-solid fa-pen"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('medicines.delete'))
                                <form action="{{ route('medicines.destroy', $medicine) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Remove">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('medicines.view', 'medicines.edit', 'medicines.delete') ? 11 : 10 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-pills fs-1 text-light mb-3 d-block"></i>
                                No medicines in inventory. Click "Add Medicine" to get started.
                            </td>
                        </tr>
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
                    <i class="fa-solid fa-file-import me-2"></i> Bulk Import Medicines
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('medicines.import') }}" method="POST" enctype="multipart/form-data">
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
                        <label class="form-label fw-bold">Upload Excel/CSV Template File <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" class="form-control" required accept=".csv,.txt">
                        <div class="form-text small">Only standard CSV (.csv) files are supported. Maximum file size: 2MB.</div>
                    </div>

                    <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                        <i class="fa-solid fa-download fs-5 text-muted"></i>
                        <div class="w-100">
                            <span class="small d-block text-muted">Download template structure:</span>
                            <a href="{{ route('medicines.import_template') }}" class="fw-bold text-danger small"><i class="fa-solid fa-file-csv me-1"></i>Download Template File</a>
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

@push('scripts')
<script>
$(document).ready(function() {
    @if($errors->any() && session('error') === 'Bulk import failed due to validation errors.')
        $('#bulkImportModal').modal('show');
    @endif
});
</script>
@endpush
@endsection

