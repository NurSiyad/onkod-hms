@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-building text-danger me-2"></i> Hospital Departments</h2>
        @if(auth()->user()->canShowAction('departments.create'))
            <a href="{{ route('departments.create') }}" class="btn btn-danger-custom shadow-sm"><i class="fa-solid fa-plus me-1"></i> Add Department</a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Department Name</th>
                            <th>Description</th>
                            <th>Doctors Count</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('departments.view', 'departments.edit', 'departments.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $department)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $department->name }}</td>
                            <td class="text-muted">{{ Str::limit($department->description, 50) ?: 'N/A' }}</td>
                            <td><span class="badge bg-primary rounded-pill">{{ $department->doctors_count }}</span></td>
                            <td>
                                @if($department->status)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('departments.view', 'departments.edit', 'departments.delete'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('departments.edit'))
                                <a href="{{ route('departments.edit', $department->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                @endif
                                @if(auth()->user()->canShowAction('departments.delete'))
                                <form action="{{ route('departments.destroy', $department->id) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('departments.view', 'departments.edit', 'departments.delete') ? 5 : 4 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-building-circle-xmark fs-1 text-light mb-3 d-block"></i>
                                No departments found. Click "Add Department" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
