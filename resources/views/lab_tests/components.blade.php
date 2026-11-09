@extends('layouts.app')

@section('title', 'Configure Components: ' . $labTest->name)

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb & Navigation -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('lab_tests.index') }}" class="btn btn-outline-secondary btn-sm" title="Back to Master Lab Tests">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <div class="text-muted small">Master Lab Tests &raquo; Parameter Builder</div>
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-sliders text-danger me-2"></i> {{ $labTest->name }}
                </h2>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <a href="{{ route('lab_tests.edit', $labTest) }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-pen me-1"></i> Edit Master Test
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit') || auth()->user()->hasPermission('lab_tests.create'))
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                <i class="fa-solid fa-layer-group me-1"></i> Add Sub-Test Section
            </button>
            <button type="button" class="btn btn-danger-custom shadow-sm" data-bs-toggle="modal" data-bs-target="#addComponentModal">
                <i class="fa-solid fa-plus me-1"></i> Add Parameter / Component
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

    <!-- Test Meta Info Card -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body py-3">
            <div class="row align-items-center g-3">
                <div class="col-md-3">
                    <span class="text-muted small d-block">Department / Category</span>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fs-6">
                        <i class="fa-solid fa-tag me-1"></i>{{ $labTest->categoryName }}
                    </span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small d-block">Base Price</span>
                    <span class="fw-bold text-success fs-5">
                        ${{ number_format($labTest->cost, 2) }}
                    </span>
                    <span class="text-muted small ms-1">(Fixed test fee)</span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small d-block">Test Status</span>
                    @if($labTest->status)
                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                    @else
                        <span class="badge bg-secondary"><i class="fa-solid fa-xmark me-1"></i> Inactive</span>
                    @endif
                </div>
                <div class="col-md-3 text-md-end">
                    <span class="text-muted small d-block">Configured Parameters</span>
                    <span class="fw-bold text-dark fs-5" id="component-count">{{ $components->count() }}</span> component(s)
                    <span class="text-muted small ms-1">/ {{ $sections->count() }} section(s)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Hierarchy Display Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            @if($components->isEmpty() && $sections->isEmpty())
                <div class="py-5 text-center text-muted">
                    <i class="fa-solid fa-layer-group fs-1 text-danger mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Components Configured</h5>
                    <p class="small mb-3">This test currently operates as a single-result diagnostic test.<br>Start by creating a Sub-Test Section, then add Parameters under it.</p>
                    @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit') || auth()->user()->hasPermission('lab_tests.create'))
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                            <i class="fa-solid fa-layer-group me-1"></i> Add First Section
                        </button>
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#addComponentModal">
                            <i class="fa-solid fa-plus me-1"></i> Add First Component
                        </button>
                    </div>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="components-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 70px;">Sort</th>
                                <th style="min-width: 230px;">Section / Parameter</th>
                                <th style="width: 100px;">Code</th>
                                <th style="width: 150px;">Field Type</th>
                                <th style="width: 120px;">Unit</th>
                                <th style="min-width: 180px;">Reference / Normal Range</th>
                                <th style="width: 100px; text-align: center;">Required?</th>
                                <th style="width: 120px; text-align: center;">Status</th>
                                <th class="text-end pe-4" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>

                            {{-- ── Sectioned groups (ordered by section sort_order ASC, id ASC) ── --}}
                            @foreach($sectionedGroups as $secName => $group)
                                @php
                                    $isSecActive = isset($group['section']->is_active) ? (bool)$group['section']->is_active : true;
                                    $paramCount = $group['parameters']->count();
                                @endphp
                                {{-- Section Heading Row --}}
                                <tr class="ltc-section-heading-row {{ !$isSecActive ? 'ltc-section-inactive-row' : '' }}">
                                    <td class="ps-4">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" title="Section Sort Order">
                                            {{ $group['section']->sort_order }}
                                        </span>
                                    </td>
                                    <td colspan="7">
                                        <span class="ltc-section-label">
                                            <i class="fa-solid fa-layer-group me-2 text-primary"></i>
                                            <strong>{{ $group['section']->name }}</strong>
                                        </span>
                                        <span class="badge bg-light text-muted border ms-2 small">Sub-Test Section</span>
                                        @if($isSecActive)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-2">
                                                <i class="fa-solid fa-check me-1"></i> Active
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-2">
                                                <i class="fa-solid fa-eye-slash me-1"></i> Inactive (Hidden)
                                            </span>
                                            <span class="text-muted small ms-2 fst-italic">(Hidden from new Result Entry)</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <span class="text-muted small me-1">{{ $paramCount }} param(s)</span>
                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                                @if(isset($group['section']->id) && $group['section']->id > 0)
                                                <button type="button" class="btn btn-sm btn-light border text-primary btn-edit-section"
                                                    data-id="{{ $group['section']->id }}"
                                                    data-name="{{ $group['section']->name }}"
                                                    data-sort-order="{{ $group['section']->sort_order }}"
                                                    data-is-active="{{ $isSecActive ? '1' : '0' }}"
                                                    data-update-url="{{ route('lab_tests.sections.update', [$labTest, $group['section']->id]) }}"
                                                    title="Edit Sub-Test Section">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                                @endif
                                            @endif
                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.delete') || auth()->user()->hasPermission('lab_tests.edit'))
                                                @if(isset($group['section']->id) && $group['section']->id > 0)
                                                    @if($paramCount > 0)
                                                        <button type="button" class="btn btn-sm btn-light border text-muted"
                                                            title="Cannot delete: {{ $paramCount }} parameter(s) assigned. Reassign or delete parameters first, or set section to Inactive."
                                                            onclick="alert('Cannot delete Sub-Test Section \'{{ addslashes($group['section']->name) }}\' because {{ $paramCount }} parameter(s) are currently assigned to it.\n\nPlease reassign or delete the child parameters first, or set this section to Inactive to hide it.');">
                                                            <i class="fa-solid fa-trash" style="opacity: 0.5;"></i>
                                                        </button>
                                                    @else
                                                        <form action="{{ route('lab_tests.sections.destroy', [$labTest, $group['section']->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete empty Sub-Test Section \'{{ addslashes($group['section']->name) }}\'?\n\nThis action cannot be undone.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Empty Section">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                {{-- Parameters within this section --}}
                                @forelse($group['parameters'] as $comp)
                                <tr class="ltc-param-row">
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark border font-monospace">{{ $comp->sort_order }}</span>
                                    </td>
                                    <td class="ltc-param-name-cell">
                                        <div class="fw-semibold text-dark">
                                            <i class="fa-solid fa-grip-lines text-muted me-1 small"></i>
                                            {{ $comp->name }}
                                        </div>
                                        @if(!empty($comp->options))
                                            <div class="mt-1 d-flex flex-wrap gap-1">
                                                @foreach($comp->options as $opt)
                                                    <span class="badge bg-light text-secondary border small py-0 px-1">{{ $opt }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($comp->code)
                                            <span class="badge bg-light text-dark border font-monospace">{{ $comp->code }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @include('lab_tests._field_type_badge', ['fieldType' => $comp->field_type])
                                    </td>
                                    <td>
                                        @if($comp->unit)
                                            <span class="fw-semibold font-monospace text-dark">{{ $comp->unit }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($comp->normal_range)
                                            <span class="text-dark small">{{ $comp->normal_range }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($comp->is_required)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Required</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Optional</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                        <form action="{{ route('lab_tests.components.toggle', [$labTest, $comp]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm p-0 border-0" title="Click to toggle status">
                                                @if($comp->is_active)
                                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                                @else
                                                    <span class="badge bg-secondary"><i class="fa-solid fa-xmark me-1"></i> Inactive</span>
                                                @endif
                                            </button>
                                        </form>
                                        @else
                                            <span class="badge bg-{{ $comp->is_active ? 'success' : 'secondary' }}">{{ $comp->is_active ? 'Active' : 'Inactive' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-1">
                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                            <button type="button" class="btn btn-sm btn-light border text-success btn-edit-component"
                                                data-id="{{ $comp->id }}"
                                                data-name="{{ $comp->name }}"
                                                data-section="{{ $comp->section }}"
                                                data-code="{{ $comp->code }}"
                                                data-field-type="{{ $comp->field_type }}"
                                                data-unit="{{ $comp->unit }}"
                                                data-normal-range="{{ $comp->normal_range }}"
                                                data-min-value="{{ $comp->min_value }}"
                                                data-max-value="{{ $comp->max_value }}"
                                                data-options="{{ !empty($comp->options) ? implode("\n", $comp->options) : '' }}"
                                                data-is-required="{{ $comp->is_required ? '1' : '0' }}"
                                                data-sort-order="{{ $comp->sort_order }}"
                                                data-is-active="{{ $comp->is_active ? '1' : '0' }}"
                                                data-update-url="{{ route('lab_tests.components.update', [$labTest, $comp]) }}"
                                                title="Edit Component">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            @endif

                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.delete') || auth()->user()->hasPermission('lab_tests.edit'))
                                                @if(($comp->patient_results_count ?? 0) > 0)
                                                    <button type="button" class="btn btn-sm btn-light border text-muted"
                                                        title="Cannot delete: recorded in {{ $comp->patient_results_count }} patient report(s). Please deactivate instead."
                                                        onclick="alert('Cannot delete this component because patient lab reports have recorded results for it. Please toggle the status to Inactive instead.');">
                                                        <i class="fa-solid fa-trash" style="opacity: 0.5;"></i>
                                                    </button>
                                                @else
                                                    <form action="{{ route('lab_tests.components.destroy', [$labTest, $comp]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete component \'{{ $comp->name }}\'?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Component">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted small py-2 fst-italic ps-5">
                                        <i class="fa-solid fa-info-circle me-1"></i> No parameters in this section yet.
                                    </td>
                                </tr>
                                @endforelse
                            @endforeach

                            {{-- ── Unsectioned (flat / legacy) parameters ── --}}
                            @if($unsectionedParams->isNotEmpty())
                                <tr class="ltc-section-heading-row ltc-unsectioned-row">
                                    <td class="ps-4">
                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace" title="No section">—</span>
                                    </td>
                                    <td colspan="7">
                                        <span class="ltc-section-label text-secondary">
                                            <i class="fa-solid fa-list me-2"></i>
                                            <strong>Unsectioned Parameters</strong>
                                        </span>
                                        <span class="badge bg-light text-muted border ms-2 small">Flat / Legacy</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <span class="text-muted small">{{ $unsectionedParams->count() }} param(s)</span>
                                    </td>
                                </tr>

                                @foreach($unsectionedParams as $comp)
                                <tr class="ltc-param-row">
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark border font-monospace">{{ $comp->sort_order }}</span>
                                    </td>
                                    <td class="ltc-param-name-cell">
                                        <div class="fw-semibold text-dark">
                                            <i class="fa-solid fa-grip-lines text-muted me-1 small"></i>
                                            {{ $comp->name }}
                                        </div>
                                        @if(!empty($comp->options))
                                            <div class="mt-1 d-flex flex-wrap gap-1">
                                                @foreach($comp->options as $opt)
                                                    <span class="badge bg-light text-secondary border small py-0 px-1">{{ $opt }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($comp->code)
                                            <span class="badge bg-light text-dark border font-monospace">{{ $comp->code }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @include('lab_tests._field_type_badge', ['fieldType' => $comp->field_type])
                                    </td>
                                    <td>
                                        @if($comp->unit)
                                            <span class="fw-semibold font-monospace text-dark">{{ $comp->unit }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($comp->normal_range)
                                            <span class="text-dark small">{{ $comp->normal_range }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($comp->is_required)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Required</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Optional</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                        <form action="{{ route('lab_tests.components.toggle', [$labTest, $comp]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm p-0 border-0" title="Click to toggle status">
                                                @if($comp->is_active)
                                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                                @else
                                                    <span class="badge bg-secondary"><i class="fa-solid fa-xmark me-1"></i> Inactive</span>
                                                @endif
                                            </button>
                                        </form>
                                        @else
                                            <span class="badge bg-{{ $comp->is_active ? 'success' : 'secondary' }}">{{ $comp->is_active ? 'Active' : 'Inactive' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-1">
                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit'))
                                            <button type="button" class="btn btn-sm btn-light border text-success btn-edit-component"
                                                data-id="{{ $comp->id }}"
                                                data-name="{{ $comp->name }}"
                                                data-section=""
                                                data-code="{{ $comp->code }}"
                                                data-field-type="{{ $comp->field_type }}"
                                                data-unit="{{ $comp->unit }}"
                                                data-normal-range="{{ $comp->normal_range }}"
                                                data-min-value="{{ $comp->min_value }}"
                                                data-max-value="{{ $comp->max_value }}"
                                                data-options="{{ !empty($comp->options) ? implode("\n", $comp->options) : '' }}"
                                                data-is-required="{{ $comp->is_required ? '1' : '0' }}"
                                                data-sort-order="{{ $comp->sort_order }}"
                                                data-is-active="{{ $comp->is_active ? '1' : '0' }}"
                                                data-update-url="{{ route('lab_tests.components.update', [$labTest, $comp]) }}"
                                                title="Edit Component">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            @endif

                                            @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.delete') || auth()->user()->hasPermission('lab_tests.edit'))
                                                @if(($comp->patient_results_count ?? 0) > 0)
                                                    <button type="button" class="btn btn-sm btn-light border text-muted"
                                                        title="Cannot delete: recorded in {{ $comp->patient_results_count }} patient report(s)."
                                                        onclick="alert('Cannot delete this component because patient lab reports have recorded results for it. Please toggle the status to Inactive instead.');">
                                                        <i class="fa-solid fa-trash" style="opacity: 0.5;"></i>
                                                    </button>
                                                @else
                                                    <form action="{{ route('lab_tests.components.destroy', [$labTest, $comp]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete component \'{{ $comp->name }}\'?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Component">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            @endif

                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════
     Add Sub-Test Section Modal
══════════════════════════════════════════════════════════════════════════ --}}
@if(auth()->user()->isAdmin() || auth()->user()->hasPermission('lab_tests.edit') || auth()->user()->hasPermission('lab_tests.create'))
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-labelledby="addSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form action="{{ route('lab_tests.sections.store', $labTest) }}" method="POST" id="addSectionForm">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addSectionModalLabel">
                        <i class="fa-solid fa-layer-group me-2"></i> Add Sub-Test Section
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Section Name <span class="text-danger">*</span></label>
                            <input type="text" name="section_name" class="form-control" required maxlength="100"
                                placeholder="e.g. Physical Examination, Chemical Examination, Microscopic Examination"
                                value="{{ old('section_name') }}">
                            <div class="form-text small text-muted">Must be unique within this test. Exact name is used to group Parameters.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Display Sort Order <span class="text-danger">*</span></label>
                            <input type="number" name="section_sort_order" class="form-control" required min="0"
                                placeholder="e.g. 100, 200, 300"
                                value="{{ old('section_sort_order') }}">
                            <div class="form-text small text-muted">Lower numbers appear first. Sections and Parameters are ordered independently.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold d-block">Initial Status</label>
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" name="is_active" id="add_section_is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="add_section_is_active">
                                    <span class="fw-semibold text-dark">Active (Visible)</span> — <span class="text-muted small">Parameters in this section will appear in Result Entry</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════
     Edit Sub-Test Section Modal
══════════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="editSectionModal" tabindex="-1" aria-labelledby="editSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form action="" method="POST" id="editSectionForm">
                @csrf
                @method('PUT')
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="editSectionModalLabel">
                        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Sub-Test Section
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Section Name <span class="text-danger">*</span></label>
                            <input type="text" name="section_name" id="edit_section_name" class="form-control" required maxlength="100">
                            <div class="form-text small text-muted">Renaming this section will automatically update all currently configured child parameters.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Display Sort Order <span class="text-danger">*</span></label>
                            <input type="number" name="section_sort_order" id="edit_section_sort_order" class="form-control" required min="0">
                            <div class="form-text small text-muted">Lower numbers appear first. Sections and Parameters are ordered independently.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold d-block">Current Status</label>
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" name="is_active" id="edit_section_is_active" value="1">
                                <label class="form-check-label" for="edit_section_is_active">
                                    <span class="fw-semibold text-dark">Active (Visible)</span> — <span class="text-muted small">Parameters in this section will appear in Result Entry</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════
     Add Component Modal
══════════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="addComponentModal" tabindex="-1" aria-labelledby="addComponentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form action="{{ route('lab_tests.components.store', $labTest) }}" method="POST" id="addComponentForm">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="addComponentModalLabel">
                        <i class="fa-solid fa-sliders me-2"></i> Add Test Parameter / Component
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Sub-Test Section <span class="text-muted fw-normal">(Optional)</span></label>
                            <select name="section" id="add_section" class="form-select">
                                <option value="">— No Section (Flat / Legacy Test) —</option>
                                @foreach($sections->where('is_active', true) as $sec)
                                    <option value="{{ $sec->name }}" {{ old('section') === $sec->name ? 'selected' : '' }}>
                                        {{ $sec->name }} &nbsp;·&nbsp; Sort: {{ $sec->sort_order }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Select an existing Section or leave blank for flat/single-result tests. Create sections first using "Add Sub-Test Section".</div>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-bold">Parameter Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Hemoglobin, Urine Protein, Fasting Blood Sugar" value="{{ old('name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Parameter Code <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="code" class="form-control" placeholder="e.g. HGB, PRO, FBS" value="{{ old('code') }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Result Field Type <span class="text-danger">*</span></label>
                            <select name="field_type" id="add_field_type" class="form-select" required>
                                <option value="numeric" {{ old('field_type') === 'numeric' ? 'selected' : '' }}>Numeric (e.g. 14.5, 95)</option>
                                <option value="text" {{ old('field_type') === 'text' ? 'selected' : '' }}>Single-line Text (e.g. Clear, Amber)</option>
                                <option value="textarea" {{ old('field_type') === 'textarea' ? 'selected' : '' }}>Multiline Text / Notes</option>
                                <option value="select" {{ old('field_type') === 'select' ? 'selected' : '' }}>Dropdown List (Custom Options)</option>
                                <option value="boolean_pos_neg" {{ old('field_type') === 'boolean_pos_neg' ? 'selected' : '' }}>Positive / Negative</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Unit of Measurement <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="unit" class="form-control" placeholder="e.g. g/dL, mg/dL, %, cells/mcL" value="{{ old('unit') }}">
                        </div>

                        <div class="col-12" id="add_options_wrapper" style="display:none;">
                            <label class="form-label fw-bold">Dropdown Options <span class="text-danger">*</span></label>
                            <textarea name="options" id="add_options" class="form-control" rows="3" placeholder="Enter each option on a new line, e.g.:&#10;Clear&#10;Cloudy&#10;Turbid">{{ old('options') }}</textarea>
                            <div class="form-text small text-muted">For Positive/Negative, leave blank to use default (Negative, Positive, Equivocal) or enter custom choices.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Reference / Normal Range <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="normal_range" class="form-control" placeholder="e.g. 13.5 - 17.5 g/dL, Negative, &lt; 100 mg/dL" value="{{ old('normal_range') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Display Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', ($components->count() + 1) * 10) }}" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold d-block">Required in Report?</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_required" id="add_is_required" value="1" {{ old('is_required') ? 'checked' : '' }}>
                                <label class="form-check-label text-muted" for="add_is_required">Mandatory field</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold d-block">Initial Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="add_is_active" value="1" {{ old('is_active', 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-muted" for="add_is_active">Active (Visible)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Save Component
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════════
     Edit Component Modal
══════════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="editComponentModal" tabindex="-1" aria-labelledby="editComponentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <form action="" method="POST" id="editComponentForm">
                @csrf
                @method('PUT')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="editComponentModalLabel">
                        <i class="fa-solid fa-pen-to-square me-2"></i> Edit Parameter / Component
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Sub-Test Section <span class="text-muted fw-normal">(Optional)</span></label>
                            <select name="section" id="edit_section" class="form-select">
                                <option value="">— No Section (Flat / Legacy Test) —</option>
                                @foreach($sections as $sec)
                                    <option value="{{ $sec->name }}">
                                        {{ $sec->name }} &nbsp;·&nbsp; Sort: {{ $sec->sort_order }}{{ !$sec->is_active ? ' · (Inactive)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">Only sections registered for this test are shown.</div>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-bold">Parameter Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Parameter Code</label>
                            <input type="text" name="code" id="edit_code" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Result Field Type <span class="text-danger">*</span></label>
                            <select name="field_type" id="edit_field_type" class="form-select" required>
                                <option value="numeric">Numeric</option>
                                <option value="text">Single-line Text</option>
                                <option value="textarea">Multiline Text / Notes</option>
                                <option value="select">Dropdown List (Custom Options)</option>
                                <option value="boolean_pos_neg">Positive / Negative</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Unit of Measurement</label>
                            <input type="text" name="unit" id="edit_unit" class="form-control">
                        </div>

                        <div class="col-12" id="edit_options_wrapper" style="display:none;">
                            <label class="form-label fw-bold">Dropdown Options</label>
                            <textarea name="options" id="edit_options" class="form-control" rows="3"></textarea>
                            <div class="form-text small text-muted">Enter options separated by newline or comma.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Reference / Normal Range</label>
                            <input type="text" name="normal_range" id="edit_normal_range" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Display Sort Order</label>
                            <input type="number" name="sort_order" id="edit_sort_order" class="form-control" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold d-block">Required in Report?</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_required" id="edit_is_required" value="1">
                                <label class="form-check-label text-muted" for="edit_is_required">Mandatory field</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold d-block">Active Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                                <label class="form-check-label text-muted" for="edit_is_active">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-secondary btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-save me-1"></i> Update Component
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
    function toggleOptionsField(selectElem, wrapperElem) {
        let val = $(selectElem).val();
        if (val === 'select' || val === 'boolean_pos_neg') {
            $(wrapperElem).slideDown(150);
        } else {
            $(wrapperElem).slideUp(150);
        }
    }

    // Add modal field type change
    $('#add_field_type').on('change', function() {
        toggleOptionsField(this, '#add_options_wrapper');
    });
    toggleOptionsField('#add_field_type', '#add_options_wrapper');

    // Edit modal field type change
    $('#edit_field_type').on('change', function() {
        toggleOptionsField(this, '#edit_options_wrapper');
    });

    // Populate edit section modal
    $('.btn-edit-section').on('click', function() {
        let btn = $(this);
        let form = $('#editSectionForm');
        form.attr('action', btn.data('update-url'));
        $('#edit_section_name').val(btn.data('name'));
        $('#edit_section_sort_order').val(btn.data('sort-order'));
        $('#edit_section_is_active').prop('checked', btn.data('is-active') == '1');
        $('#editSectionModal').modal('show');
    });

    // Populate edit modal — section uses select, so find matching option
    $('.btn-edit-component').on('click', function() {
        let btn = $(this);
        let form = $('#editComponentForm');
        let sectionVal = btn.data('section') || '';

        form.attr('action', btn.data('update-url'));
        $('#edit_name').val(btn.data('name'));
        // Select the matching section option; fall back to empty (no section)
        $('#edit_section').val(sectionVal).trigger('change');
        $('#edit_code').val(btn.data('code'));
        $('#edit_field_type').val(btn.data('field-type'));
        $('#edit_unit').val(btn.data('unit'));
        $('#edit_normal_range').val(btn.data('normal-range'));
        $('#edit_options').val(btn.data('options'));
        $('#edit_sort_order').val(btn.data('sort-order'));
        $('#edit_is_required').prop('checked', btn.data('is-required') == '1');
        $('#edit_is_active').prop('checked', btn.data('is-active') == '1');

        toggleOptionsField('#edit_field_type', '#edit_options_wrapper');
        $('#editComponentModal').modal('show');
    });
});
</script>
@endpush

@push('styles')
<style>
/* ── Hierarchy Table Styling ───────────────────────────────────────────── */
.ltc-section-heading-row {
    background-color: #f0f4ff;
    border-top: 2px solid #c7d4f0;
    border-bottom: 1px solid #c7d4f0;
}
.ltc-section-heading-row td {
    padding-top: 10px;
    padding-bottom: 10px;
}
.ltc-section-inactive-row {
    background-color: #f8fafc !important;
    border-top: 2px dashed #cbd5e1 !important;
    border-bottom: 1px dashed #cbd5e1 !important;
}
.ltc-section-inactive-row td {
    opacity: 0.9;
}
.ltc-unsectioned-row {
    background-color: #f8fafc;
    border-top: 2px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
}
.ltc-section-label {
    font-size: 0.95rem;
    letter-spacing: 0.01em;
}
.ltc-param-row td {
    background-color: #ffffff;
}
.ltc-param-row:hover td {
    background-color: #f8fafc;
}
.ltc-param-name-cell {
    padding-left: 2.5rem !important;
}
</style>
@endpush
