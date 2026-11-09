@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-folder-tree text-danger me-2"></i> Categories & Asset Types</h2>
                <p class="text-muted mb-0">Configure fixed asset categories, chart of accounts mapping, and custom asset classifications.</p>
            </div>
            @if(auth()->user()->canShowAction('assets.create'))
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                    <i class="fa-solid fa-plus me-1"></i> Add Category
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#createTypeModal">
                    <i class="fa-solid fa-tags me-1"></i> Add Asset Type
                </button>
            </div>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm mb-4">{{ session('error') }}</div>
    @endif

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs border-bottom-0 mb-3" id="assetCategoryTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'categories' ? 'active fw-bold text-danger' : 'text-dark' }}" 
                    id="categories-tab" 
                    data-bs-toggle="tab" 
                    data-bs-target="#categories-pane" 
                    type="button" 
                    role="tab">
                <i class="fa-solid fa-folder me-1"></i> Asset Categories ({{ $categories->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'types' ? 'active fw-bold text-danger' : 'text-dark' }}" 
                    id="types-tab" 
                    data-bs-toggle="tab" 
                    data-bs-target="#types-pane" 
                    type="button" 
                    role="tab">
                <i class="fa-solid fa-layer-group me-1"></i> Asset Types ({{ $types->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="assetCategoryTabContent">
        <!-- ================= TAB 1: ASSET CATEGORIES ================= -->
        <div class="tab-pane fade {{ $activeTab === 'categories' ? 'show active' : '' }}" id="categories-pane" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Category Name</th>
                                    <th>Description</th>
                                    <th>Asset Cost Account (Debit)</th>
                                    <th>Accum. Depreciation</th>
                                    <th>Deprec. Expense</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAction('assets.edit') || auth()->user()->canShowAction('assets.delete'))
                                    <th class="text-end pe-3">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $category->name }}</td>
                                    <td>{{ $category->description ?? 'No description' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ optional($category->assetAccount)->code }} – {{ optional($category->assetAccount)->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ optional($category->accumDepreciationAccount)->code }} – {{ optional($category->accumDepreciationAccount)->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ optional($category->depreciationExpenseAccount)->code }} – {{ optional($category->depreciationExpenseAccount)->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $category->status === 'active' ? 'success' : 'secondary' }} text-capitalize">
                                            {{ $category->status }}
                                        </span>
                                    </td>
                                    @if(auth()->user()->canShowAction('assets.edit') || auth()->user()->canShowAction('assets.delete'))
                                    <td class="text-end pe-3">
                                        @if(auth()->user()->canShowAction('assets.edit'))
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editCategoryModal{{ $category->id }}">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        @endif

                                        @if(auth()->user()->canShowAction('assets.delete'))
                                        <form action="{{ route('assets.categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No asset categories configured.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= TAB 2: ASSET TYPES ================= -->
        <div class="tab-pane fade {{ $activeTab === 'types' ? 'show active' : '' }}" id="types-pane" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Asset Type Name</th>
                                    <th>Code / Identifier</th>
                                    <th>Description</th>
                                    <th class="text-center">Assigned Assets</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAction('assets.edit') || auth()->user()->canShowAction('assets.delete'))
                                    <th class="text-end pe-3">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($types as $type)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">{{ $type->name }}</td>
                                    <td><code class="badge bg-light text-dark border fw-normal">{{ $type->code ?? \Illuminate\Support\Str::slug($type->name) }}</code></td>
                                    <td>{{ $type->description ?? 'No description' }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-info text-dark rounded-pill">{{ $type->assets_count }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $type->status === 'active' ? 'success' : 'secondary' }} text-capitalize">
                                            {{ $type->status }}
                                        </span>
                                    </td>
                                    @if(auth()->user()->canShowAction('assets.edit') || auth()->user()->canShowAction('assets.delete'))
                                    <td class="text-end pe-3">
                                        @if(auth()->user()->canShowAction('assets.edit'))
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editTypeModal{{ $type->id }}">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        @endif

                                        @if(auth()->user()->canShowAction('assets.delete'))
                                        <form action="{{ route('assets.types.destroy', $type) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this asset type?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No asset types configured.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS: EDIT CATEGORY ================= -->
@if(auth()->user()->canShowAction('assets.edit'))
@foreach($categories as $category)
<div class="modal fade" id="editCategoryModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('assets.categories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Category: {{ $category->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $category->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ $category->description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asset Cost Account (Debit) <span class="text-danger">*</span></label>
                        <select name="asset_account_id" class="form-select select2-modal" required>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $category->asset_account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->code }} – {{ $acc->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Accumulated Depreciation Account <span class="text-danger">*</span></label>
                        <select name="accum_depreciation_account_id" class="form-select select2-modal" required>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $category->accum_depreciation_account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->code }} – {{ $acc->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Depreciation Expense Account <span class="text-danger">*</span></label>
                        <select name="depreciation_expense_account_id" class="form-select select2-modal" required>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $category->depreciation_expense_account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->code }} – {{ $acc->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ $category->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $category->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

@foreach($types as $type)
<div class="modal fade" id="editTypeModal{{ $type->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('assets.types.update', $type) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Asset Type: {{ $type->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asset Type Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $type->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Code / Identifier</label>
                        <input type="text" name="code" class="form-control" value="{{ $type->code }}" placeholder="e.g. land, vehicle, medical">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ $type->description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ $type->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $type->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach
@endif

<!-- ================= MODAL: CREATE CATEGORY ================= -->
@if(auth()->user()->canShowAction('assets.create'))
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('assets.categories.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus me-1 text-danger"></i> Add Asset Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Surgical Equipment" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief notes..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asset Cost Account (Debit) <span class="text-danger">*</span></label>
                        <select name="asset_account_id" class="form-select select2-modal" required>
                            <option value="">-- Choose Account --</option>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Accumulated Depreciation Account <span class="text-danger">*</span></label>
                        <select name="accum_depreciation_account_id" class="form-select select2-modal" required>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Depreciation Expense Account <span class="text-danger">*</span></label>
                        <select name="depreciation_expense_account_id" class="form-select select2-modal" required>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Create Category</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL: CREATE ASSET TYPE ================= -->
<div class="modal fade" id="createTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('assets.types.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus me-1 text-danger"></i> Add Asset Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asset Type Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Land, Buildings, Vehicles, Medical Equipment" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Code / Identifier (Optional)</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. land, buildings, vehicle, medical">
                        <small class="text-muted">Unique key used internally. Left blank, it will auto-generate from name.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Description of this asset type classification..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Create Asset Type</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
$(function() {
    $('.select2-modal').each(function() {
        var modal = $(this).closest('.modal');
        $(this).select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: modal.length ? modal : $(document.body)
        });
    });
});
</script>
@endpush
@endsection
