@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-user-doctor text-danger me-2"></i> Doctors Roster</h2>
        <a href="{{ route('doctors.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add New Doctor
        </a>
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
                            <th class="ps-4">Doctor Name</th>
                            <th>Department</th>
                            <th>Specialization</th>
                            <th>Experience</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('doctors.view', 'doctors.edit', 'doctors.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($doctors as $doctor)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center me-3 text-uppercase" style="width: 40px; height: 40px;">
                                        {{ substr(str_replace('Dr. ', '', $doctor->user->name), 0, 2) }}
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-semibold">{{ $doctor->user->name }}</h6>
                                        <small class="text-muted">{{ $doctor->user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-secondary bg-opacity-10 text-dark border">{{ $doctor->department->name ?? 'N/A' }}</span></td>
                            <td>{{ $doctor->specialization }}</td>
                            <td>{{ $doctor->experience_years ? $doctor->experience_years . ' Years' : 'N/A' }}</td>
                            <td>
                                @if($doctor->status)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-check-circle me-1"></i> Active</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-times-circle me-1"></i> Inactive</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('doctors.view', 'doctors.edit', 'doctors.delete'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('doctors.view'))
                                    <a href="{{ route('doctors.show', $doctor->id) }}" class="btn btn-sm btn-light border text-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                @if(auth()->user()->canShowAction('doctors.edit'))
                                    <a href="{{ route('doctors.edit', $doctor->id) }}" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                @if(auth()->user()->canShowAction('doctors.delete'))
                                    <form action="{{ route('doctors.destroy', $doctor->id) }}" method="POST" class="d-inline delete-form">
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
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-stethoscope fs-1 text-light mb-3 d-block"></i>
                                No doctors found. Click "Add New Doctor" to hire someone.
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

