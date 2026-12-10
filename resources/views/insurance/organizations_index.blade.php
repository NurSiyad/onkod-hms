@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Employer Organizations</h4>
            <p class="text-muted small mb-0">Corporate & Employer Sponsorship Profiles</p>
        </div>
        <div>
            @if(auth()->user()->canShowMenu('insurance_dashboard'))
            <a href="{{ route('insurance.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Claims
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        @if(auth()->user()->canShowAction('insurance.organizations.create'))
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Register Employer Organization</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('insurance.organizations.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Organization Code</label>
                            <input type="text" name="code" class="form-control" required placeholder="e.g. CORP-SAFARICOM">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Organization Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Safaricom PLC">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-info text-white">
                                <i class="fas fa-plus me-1"></i> Add Organization
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ auth()->user()->canShowAction('insurance.organizations.create') ? 'col-md-8' : 'col-md-12' }}">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Registered Corporate Employers</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Organization Name</th>
                                    <th>Contact</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAnyAction('insurance.organizations.edit', 'insurance.organizations.delete'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($organizations as $org)
                                    <tr>
                                        <td class="fw-bold">{{ $org->code }}</td>
                                        <td>{{ $org->name }}</td>
                                        <td>{{ $org->contact_person ?? 'N/A' }}</td>
                                        <td>{{ $org->phone ?? 'N/A' }}</td>
                                        <td>{{ $org->email ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge {{ $org->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $org->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('insurance.organizations.edit', 'insurance.organizations.delete'))
                                        <td class="text-end">
                                            @if(auth()->user()->canShowAction('insurance.organizations.edit'))
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editOrgModal{{ $org->id }}" title="Edit Organization">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            @endif
                                            @if(auth()->user()->canShowAction('insurance.organizations.delete'))
                                            <form action="{{ route('insurance.organizations.destroy', $org) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete employer organization \'{{ addslashes($org->name) }}\'? This will fail if active plans reference it.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Organization">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->canShowAnyAction('insurance.organizations.edit', 'insurance.organizations.delete') ? 7 : 6 }}" class="text-center py-4 text-muted">
                                            No employer organizations registered yet.
                                        </td>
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

{{-- Edit Organization Modals (rendered outside table structure) --}}
@foreach($organizations as $org)
    <div class="modal fade text-start" id="editOrgModal{{ $org->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('insurance.organizations.update', $org) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Employer Organization</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Organization Code</label>
                            <input type="text" name="code" class="form-control" value="{{ $org->code }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Organization Name</label>
                            <input type="text" name="name" class="form-control" value="{{ $org->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" value="{{ $org->contact_person }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ $org->phone }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ $org->email }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2">{{ $org->address }}</textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $org->id }}" {{ $org->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="activeSwitch{{ $org->id }}">Active Status</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
