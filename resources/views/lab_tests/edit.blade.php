@extends('layouts.app')

@section('title', 'Edit Lab Test')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-flask-vial text-danger me-2"></i> Edit Lab Test</h2>
        <a href="{{ route('lab_tests.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div id="quick-category-alert" class="alert alert-success alert-dismissible fade show shadow-sm" style="display:none;" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> <span id="quick-category-alert-msg"></span>
        <button type="button" class="btn-close" onclick="$('#quick-category-alert').hide();"></button>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('lab_tests.update', $labTest) }}" method="POST" id="editLabTestForm">
                @csrf
                @method('PUT')
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Test Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $labTest->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Category</label>
                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.create'))
                            <button type="button" class="btn btn-sm btn-link p-0 text-danger text-decoration-none fw-semibold" id="btnOpenQuickAddCat" data-bs-toggle="modal" data-bs-target="#quickAddCategoryModal">
                                <i class="fa-solid fa-plus-circle me-1"></i> Add Category
                            </button>
                            @endif
                        </div>
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string)old('category_id', $labTest->category_id ?? '') === (string)$cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Cost ($)</label>
                        <input type="number" name="cost" class="form-control @error('cost') is-invalid @enderror" value="{{ old('cost', $labTest->cost) }}" step="0.01" min="0" placeholder="0.00">
                        @error('cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $labTest->description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold d-block">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="status" id="status" value="1" {{ old('status', $labTest->status) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-muted" for="status">Active (Available for Lab Reports and Billing)</label>
                        </div>
                    </div>
                </div>
                <hr class="my-4">
                <div class="text-end">
                    <a href="{{ route('lab_tests.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Quick Add Category Modal --}}
@if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.create'))
<div class="modal fade" id="quickAddCategoryModal" tabindex="-1" aria-labelledby="quickAddCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="quickAddCategoryModalLabel">
                    <i class="fa-solid fa-folder-plus me-2"></i> Quick Add Category
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="quick-cat-error" class="alert alert-danger" style="display:none;"></div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" id="quick_cat_name" class="form-control" placeholder="e.g. SEROLOGY" required>
                    <div class="form-text small text-muted">Category names must be unique.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Description <span class="text-muted fw-normal">(Optional)</span></label>
                    <textarea id="quick_cat_desc" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger-custom px-4" id="btnSubmitQuickCat">
                    <span id="quick_cat_spinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                    <i class="fa-solid fa-check me-1" id="quick_cat_icon"></i> Add & Select
                </button>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#btnSubmitQuickCat').on('click', function() {
        let name = $('#quick_cat_name').val().trim();
        let desc = $('#quick_cat_desc').val().trim();
        let errorBox = $('#quick-cat-error');
        let btn = $(this);
        let spinner = $('#quick_cat_spinner');
        let icon = $('#quick_cat_icon');

        if (!name) {
            errorBox.text('Category name is required.').show();
            return;
        }

        errorBox.hide().text('');
        btn.prop('disabled', true);
        spinner.removeClass('d-none');
        icon.addClass('d-none');

        $.ajax({
            url: "{{ route('lab_test_categories.storeAjax') }}",
            type: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                name: name,
                description: desc
            },
            success: function(res) {
                btn.prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                if (res.success && res.category) {
                    // Append and select the new category in the dropdown
                    let newOption = new Option(res.category.name, res.category.id, true, true);
                    $('#category_id').append(newOption).trigger('change');

                    // Reset modal inputs and close
                    $('#quick_cat_name').val('');
                    $('#quick_cat_desc').val('');
                    $('#quickAddCategoryModal').modal('hide');

                    // Show success feedback above the form
                    $('#quick-category-alert-msg').text(`Category "${res.category.name}" created and selected.`);
                    $('#quick-category-alert').show();
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                let msg = 'Failed to create category.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.name) {
                    msg = xhr.responseJSON.errors.name[0];
                }
                errorBox.text(msg).show();
            }
        });
    });
});
</script>
@endpush
