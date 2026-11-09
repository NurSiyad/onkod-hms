@extends('layouts.app')

@section('title', 'Lab Test Categories')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('lab_tests.index') }}" class="btn btn-outline-secondary btn-sm" title="Back to Master Lab Tests">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-tags text-danger me-2"></i> Lab Test Categories
            </h2>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('lab_tests.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-vials me-1"></i> View Lab Tests
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.create'))
            <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fa-solid fa-plus me-1"></i> New Category
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Search & Filter Card -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        </span>
                        <input type="text" id="category-search" class="form-control border-start-0" placeholder="Search categories by name, code, or description...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="status-filter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="active">Active Only</option>
                        <option value="inactive">Inactive Only</option>
                    </select>
                </div>
                <div class="col-md-4 text-md-end text-muted small">
                    <span id="category-count" class="fw-semibold">{{ $categories->count() }}</span> category record(s) found
                </div>
            </div>
        </div>
    </div>

    <!-- Categories List Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($categories->isEmpty())
                <div class="py-5 text-center text-muted">
                    <i class="fa-solid fa-folder-open fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Categories Found</h5>
                    <p class="small mb-0">Click "New Category" to register your first lab category.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="categories-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 60px;">#</th>
                                <th style="min-width: 200px;">Category Name</th>
                                <th style="width: 120px;">Code</th>
                                <th style="width: 160px;">Assigned Tests</th>
                                <th>Description</th>
                                <th style="width: 100px; text-align: center;">Sort</th>
                                <th style="width: 120px; text-align: center;">Status</th>
                                <th class="text-end pe-4" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $cat)
                            <tr class="category-row" data-status="{{ $cat->is_active ? 'active' : 'inactive' }}">
                                <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                                <td class="fw-semibold text-dark category-name">
                                    {{ $cat->name }}
                                </td>
                                <td>
                                    @if($cat->code)
                                        <span class="badge bg-light text-dark border font-monospace">{{ $cat->code }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($cat->lab_tests_count > 0)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                            <i class="fa-solid fa-vial me-1"></i> {{ $cat->lab_tests_count }} test(s)
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-muted border border-secondary-subtle px-2 py-1">
                                            0 tests
                                        </span>
                                    @endif
                                </td>
                                <td class="text-muted small category-desc">
                                    {{ $cat->description ?: '—' }}
                                </td>
                                <td class="text-center font-monospace text-muted small">
                                    {{ $cat->sort_order }}
                                </td>
                                <td class="text-center">
                                    @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                    <form action="{{ route('lab_test_categories.toggle', $cat) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm p-0 border-0" title="Click to toggle status">
                                            @if($cat->is_active)
                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                            @else
                                                <span class="badge bg-secondary"><i class="fa-solid fa-xmark me-1"></i> Inactive</span>
                                            @endif
                                        </button>
                                    </form>
                                    @else
                                        @if($cat->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-1">
                                        @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                        <button type="button" class="btn btn-sm btn-light border text-success btn-edit-category"
                                            data-id="{{ $cat->id }}"
                                            data-name="{{ $cat->name }}"
                                            data-code="{{ $cat->code }}"
                                            data-description="{{ $cat->description }}"
                                            data-sort="{{ $cat->sort_order }}"
                                            data-active="{{ $cat->is_active ? '1' : '0' }}"
                                            data-update-url="{{ route('lab_test_categories.update', $cat) }}"
                                            title="Edit Category">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        @endif

                                        @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.delete'))
                                            @if($cat->lab_tests_count > 0)
                                                <button type="button" class="btn btn-sm btn-light border text-muted"
                                                    title="Cannot delete: {{ $cat->lab_tests_count }} lab test(s) are assigned to this category."
                                                    onclick="alert('Cannot delete this category because {{ $cat->lab_tests_count }} lab test(s) are assigned to it. Please reassign the tests first, or deactivate this category.');">
                                                    <i class="fa-solid fa-trash" style="opacity: 0.5;"></i>
                                                </button>
                                            @else
                                                <form action="{{ route('lab_test_categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Category">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Add Category Modal --}}
@if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.create'))
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form action="{{ route('lab_test_categories.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="addCategoryModalLabel">
                        <i class="fa-solid fa-plus-circle me-2"></i> New Lab Category
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. SEROLOGY" value="{{ old('name') }}">
                        <div class="form-text small text-muted">Category names must be unique.</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Code <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. SER" value="{{ old('code') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Display Order</label>
                            <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', 0) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional notes about this category...">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="add_is_active" value="1" checked>
                        <label class="form-check-label fw-semibold" for="add_is_active">Active (Available for Lab Tests)</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Edit Category Modal --}}
@if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form id="editCategoryForm" action="" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="editCategoryModalLabel">
                        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Lab Category
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required placeholder="e.g. SEROLOGY">
                        <div class="form-text small text-muted">Renaming automatically synchronizes all assigned laboratory tests.</div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Code <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="code" id="edit_code" class="form-control text-uppercase" placeholder="e.g. SER">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Display Order</label>
                            <input type="number" name="sort_order" id="edit_sort_order" class="form-control" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                        <label class="form-check-label fw-semibold" for="edit_is_active">Active (Available for Lab Tests)</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Client-side search and status filter
    function filterCategories() {
        let query = $('#category-search').val().toLowerCase().trim();
        let status = $('#status-filter').val();
        let visibleCount = 0;

        $('.category-row').each(function() {
            let row = $(this);
            let rowText = row.text().toLowerCase();
            let rowStatus = row.data('status');

            let matchesQuery = !query || rowText.indexOf(query) > -1;
            let matchesStatus = !status || rowStatus === status;

            if (matchesQuery && matchesStatus) {
                row.show();
                visibleCount++;
            } else {
                row.hide();
            }
        });

        $('#category-count').text(visibleCount);
    }

    $('#category-search').on('keyup', filterCategories);
    $('#status-filter').on('change', filterCategories);

    // Edit Category Modal Populate
    $('.btn-edit-category').on('click', function() {
        let btn = $(this);
        let form = $('#editCategoryForm');
        form.attr('action', btn.data('update-url'));
        $('#edit_name').val(btn.data('name'));
        $('#edit_code').val(btn.data('code'));
        $('#edit_description').val(btn.data('description'));
        $('#edit_sort_order').val(btn.data('sort'));
        $('#edit_is_active').prop('checked', btn.data('active') == 1);

        $('#editCategoryModal').modal('show');
    });
});
</script>
@endpush
