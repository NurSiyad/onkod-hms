@extends('layouts.app')

@section('title', 'Master Lab Tests')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-vials text-danger me-2"></i> Master Lab Tests</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('lab_test_categories.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-tags me-1"></i> Manage Categories
            </a>
            <a href="{{ route('lab_tests.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> New Lab Test
            </a>
        </div>
    </div>

    @if($labTests->isEmpty())
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body py-5 text-center text-muted">
                <i class="fa-solid fa-flask fs-1 text-danger mb-3 d-block"></i>
                <h5 class="fw-semibold text-dark">No Lab Tests Found</h5>
                <p class="small mb-0">Click "New Lab Test" to create one.</p>
            </div>
        </div>
    @else
        <!-- Search Field -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="input-group shadow-sm rounded-3">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" id="lab-test-search" class="form-control border-start-0 py-2" placeholder="Search lab tests by name or description...">
                </div>
            </div>
        </div>

        @php
            $grouped = $labTests->groupBy(function($item) {
                return strtoupper($item->testCategory?->name ?? $item->category ?: 'UNCATEGORIZED');
            });
        @endphp

        @foreach($grouped as $category => $tests)
            <div class="category-section mb-5">
                <h4 class="fw-bold text-dark mb-3 ps-2 border-start border-4 border-danger" style="letter-spacing: 0.5px;">
                    {{ $category }}
                </h4>
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4" style="width: 80px;">#</th>
                                        <th>Test Name</th>
                                        <th style="width: 150px;">Cost</th>
                                        <th>Description</th>
                                        <th style="width: 150px;">Status</th>
                                        @if(auth()->user()->canShowAnyAction('lab_tests.edit', 'lab_tests.delete'))
                                        <th class="text-end pe-4" style="width: 150px;">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tests as $test)
                                    <tr>
                                        <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                                        <td class="fw-semibold">
                                            {{ $test->name }}
                                            @if(($test->components_count ?? 0) > 0)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle small ms-1 font-monospace" title="{{ $test->components_count }} configured result parameters">
                                                    <i class="fa-solid fa-sliders me-1"></i>{{ $test->components_count }} param{{ $test->components_count > 1 ? 's' : '' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-success fw-bold">
                                            @if($test->cost > 0)
                                                ${{ number_format($test->cost, 2) }}
                                            @else
                                                $0.00
                                            @endif
                                        </td>
                                        <td class="text-muted small">{{ $test->description ?? 'N/A' }}</td>
                                        <td>
                                            <form action="{{ route('lab_tests.toggle', $test) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm p-0 border-0" title="Click to toggle status">
                                                    @if($test->status)
                                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                                    @else
                                                        <span class="badge bg-secondary"><i class="fa-solid fa-xmark me-1"></i> Inactive</span>
                                                    @endif
                                                </button>
                                            </form>
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('lab_tests.edit', 'lab_tests.delete'))
                                        <td class="text-end pe-4">
                                            @if(auth()->user()->canShowAction('lab_tests.edit'))
                                            <a href="{{ route('lab_tests.components.index', $test) }}" class="btn btn-sm btn-light border text-primary me-1" title="Configure Components / Parameters">
                                                <i class="fa-solid fa-sliders"></i>
                                            </a>
                                            <a href="{{ route('lab_tests.edit', $test) }}" class="btn btn-sm btn-light border text-success"><i class="fa-solid fa-pen"></i></a>
                                            @endif
                                            @if(auth()->user()->canShowAction('lab_tests.delete'))
                                            <form action="{{ route('lab_tests.destroy', $test) }}" method="POST" class="d-inline delete-form">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#lab-test-search').on('keyup', function() {
        let query = $(this).val().toLowerCase();
        $('.category-section').each(function() {
            let section = $(this);
            let hasVisibleRows = false;
            section.find('tbody tr').each(function() {
                let row = $(this);
                let text = row.text().toLowerCase();
                if (text.indexOf(query) > -1) {
                    row.show();
                    hasVisibleRows = true;
                } else {
                    row.hide();
                }
            });
            if (hasVisibleRows) {
                section.show();
            } else {
                section.hide();
            }
        });
    });
});
</script>
@endpush
