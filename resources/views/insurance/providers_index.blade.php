@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Insurance Providers & Companies</h4>
            <p class="text-muted small mb-0">Manage Insurance Payers & Subledger Accounts</p>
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
        @if(auth()->user()->canShowAction('insurance.providers.create'))
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Register Insurance Provider</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('insurance.providers.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Provider Code</label>
                            <input type="text" name="code" class="form-control" required placeholder="e.g. JUBILEE-01">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Provider / Company Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Jubilee Insurance Company">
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
                            <label class="form-label">Receivable Subledger Account</label>
                            <select name="receivable_account_id" class="form-select">
                                <option value="">-- Default (GL 103000 / 103200) --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Add Provider
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ auth()->user()->canShowAction('insurance.providers.create') ? 'col-md-8' : 'col-md-12' }}">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Registered Insurance Companies</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Company Name</th>
                                    <th>Contact</th>
                                    <th>Email</th>
                                    <th>Plans</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAnyAction('insurance.providers.edit', 'insurance.providers.delete'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($providers as $provider)
                                    <tr>
                                        <td class="fw-bold">{{ $provider->code }}</td>
                                        <td>{{ $provider->name }}</td>
                                        <td>{{ $provider->contact_person ?? 'N/A' }}</td>
                                        <td>{{ $provider->email ?? 'N/A' }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $provider->plans->count() }} Plans</span></td>
                                        <td>
                                            <span class="badge {{ $provider->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $provider->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        @if(auth()->user()->canShowAnyAction('insurance.providers.edit', 'insurance.providers.delete'))
                                        <td class="text-end">
                                            @if(auth()->user()->canShowAction('insurance.providers.edit'))
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editProviderModal{{ $provider->id }}" title="Edit Provider">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            @endif
                                            @if(auth()->user()->canShowAction('insurance.providers.delete'))
                                            <form action="{{ route('insurance.providers.destroy', $provider) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete insurance provider \'{{ addslashes($provider->name) }}\'? This will fail if active plans or claims reference it.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Provider">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->canShowAnyAction('insurance.providers.edit', 'insurance.providers.delete') ? 7 : 6 }}" class="text-center py-4 text-muted">
                                            No insurance providers registered yet.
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

{{-- Edit Provider Modals (rendered outside table structure) --}}
@foreach($providers as $provider)
    <div class="modal fade text-start" id="editProviderModal{{ $provider->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('insurance.providers.update', $provider) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Insurance Provider</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Provider Code</label>
                            <input type="text" name="code" class="form-control" value="{{ $provider->code }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Provider Name</label>
                            <input type="text" name="name" class="form-control" value="{{ $provider->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" value="{{ $provider->contact_person }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ $provider->phone }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ $provider->email }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Receivable Subledger Account</label>
                            <select name="receivable_account_id" class="form-select">
                                <option value="">-- Default (GL 103000 / 103200) --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $provider->receivable_account_id == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} ({{ $acc->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeProvSwitch{{ $provider->id }}" {{ $provider->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="activeProvSwitch{{ $provider->id }}">Active Status</label>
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
