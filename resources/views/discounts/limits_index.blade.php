@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 text-dark fw-bold">Staff &amp; Role Discount Limits</h4>
            <p class="text-muted small mb-0">Configure Maximum Percentage Authorization Thresholds</p>
        </div>
        @if(auth()->user()->canShowAction('discounts.view_requests'))
        <div>
            <a href="{{ route('discounts.requests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-list me-1"></i> View Discount Requests
            </a>
        </div>
        @endif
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
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Set Discount Authorization Limit</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('discounts.limits.save') }}" method="POST" id="discountLimitForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Role Threshold (Applies to all users in role)</label>
                            <select name="role_id" id="roleSelect" class="form-select">
                                <option value="">-- Select a Role --</option>
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}" data-slug="{{ $r->slug }}">{{ $r->name }} ({{ $r->slug }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">Select a role to set a role-wide ceiling or to filter individual staff members below.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Individual Staff Member Limit (Overrides Role)</label>
                            <select name="user_id" id="userSelect" class="form-select">
                                <option value="">-- Apply to Entire Role Above (Role-wide limit) --</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" 
                                            data-role-id="{{ $u->roleModel?->id }}" 
                                            data-role-slug="{{ $u->role }}"
                                            class="user-option">
                                        {{ $u->name }} ({{ $u->email }}) [{{ $u->roleModel->name ?? $u->role }}]
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1" id="userSelectHelp">Staff list is filtered by the selected role above.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Max Discount (%)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" name="max_discount_percent" class="form-control" placeholder="e.g. 15.00" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Maximum percentage discount authorized without manager approval.</small>
                        </div>

                        <div class="d-grid">
                            @if(auth()->user()->canShowAction('discount.manage_limits'))
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Limit Policy
                            </button>
                            @else
                            <span class="text-muted small text-center">Limit configuration disabled by role action controls.</span>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Active Authorization Ceilings</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Target</th>
                                    <th>Associated Role</th>
                                    <th>Type</th>
                                    <th>Max %</th>
                                    <th>Status</th>
                                    @if(auth()->user()->canShowAction('discount.manage_limits'))
                                    <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($roleLimits as $limit)
                                    <tr>
                                        <td class="fw-bold">
                                            @if($limit->user)
                                                <i class="fas fa-user text-primary me-1"></i> {{ $limit->user->name }}
                                            @elseif($limit->role)
                                                <i class="fas fa-users-cog text-secondary me-1"></i> {{ $limit->role->name }}
                                            @endif
                                        </td>
                                        <td>
                                            @if($limit->user)
                                                <span class="badge bg-light text-dark border">
                                                    {{ $limit->user->roleModel->name ?? ucfirst($limit->user->role) }}
                                                </span>
                                            @elseif($limit->role)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    {{ $limit->role->name }} (Role Threshold)
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $limit->user ? 'bg-info' : 'bg-secondary' }}">
                                                {{ $limit->user ? 'Individual' : 'Role-wide' }}
                                            </span>
                                        </td>
                                        <td class="fw-bold text-primary">
                                            {{ $limit->max_discount_percent !== null ? $limit->max_discount_percent . '%' : 'Unlimited' }}
                                        </td>
                                        <td>
                                            @if($limit->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->canShowAction('discount.manage_limits'))
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editLimitModal{{ $limit->id }}" title="Edit Limit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form action="{{ route('discounts.limits.destroy', $limit) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this discount authorization ceiling?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger" title="Delete Limit">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->canShowAction('discount.manage_limits') ? 6 : 5 }}" class="text-center py-4 text-muted">
                                            No discount limits configured yet.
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

    {{-- Edit Limit Modals (placed outside table to prevent HTML5 table parsing DOM corruption and focus lock) --}}
    @if(auth()->user()->canShowAction('discount.manage_limits'))
    @foreach($roleLimits as $limit)
        <div class="modal fade" id="editLimitModal{{ $limit->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $limit->id }}" aria-hidden="true">
            <div class="modal-dialog text-start">
                <div class="modal-content">
                    <form action="{{ route('discounts.limits.update', $limit) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title" id="editModalLabel{{ $limit->id }}">
                                Edit Limit: {{ $limit->user ? $limit->user->name : ($limit->role->name ?? 'Role') }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label text-muted small">Target Entity</label>
                                <input type="text" class="form-control" value="{{ $limit->user ? ($limit->user->name . ' (' . ($limit->user->roleModel->name ?? $limit->user->role) . ')') : ($limit->role->name ?? 'Role') }}" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Max Discount (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" max="100" name="max_discount_percent" class="form-control" value="{{ $limit->max_discount_percent }}" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $limit->id }}" {{ $limit->is_active ? 'checked' : '' }}>
                                <label class="form-check-label" for="activeSwitch{{ $limit->id }}">Policy Active</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Limit Policy</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
    @endif
</div>

@push('scripts')
<script>
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const $roleSelect = $('#roleSelect');
        const $userSelect = $('#userSelect');
        const $userSelectHelp = $('#userSelectHelp');

        if (!$roleSelect.length || !$userSelect.length) return;

        // Store all original staff options so we can filter safely without DOM loss
        const allUserOptions = [];
        $userSelect.find('option.user-option').each(function() {
            allUserOptions.push({
                value: $(this).val(),
                text: $(this).text(),
                roleId: $(this).data('role-id') ? String($(this).data('role-id')) : '',
                roleSlug: $(this).data('role-slug') ? String($(this).data('role-slug')) : ''
            });
        });

        // Initialize Select2 on both dropdowns exactly once
        $roleSelect.select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

        $userSelect.select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

        function filterStaffByRole(selectedRoleId) {
            // Clear current options and rebuild without destroying Select2
            $userSelect.empty();

            if (!selectedRoleId) {
                // If no role is selected, prompt selection and do not display unrestricted staff list
                $userSelect.append(new Option('-- Select a role above first to filter staff --', ''));
                $userSelect.prop('disabled', true);
                $userSelectHelp.text('Please select a role threshold first to view eligible staff members.');
            } else {
                $userSelect.prop('disabled', false);
                $userSelect.append(new Option('-- Apply to Entire Role Above (Role-wide limit) --', ''));

                const filtered = allUserOptions.filter(function(opt) {
                    return opt.roleId === String(selectedRoleId);
                });

                if (filtered.length === 0) {
                    $userSelectHelp.text('No active staff members found with the selected role.');
                } else {
                    filtered.forEach(function(opt) {
                        $userSelect.append(new Option(opt.text, opt.value));
                    });
                    $userSelectHelp.text('Showing ' + filtered.length + ' staff member(s) belonging to the selected role.');
                }
            }

            // Notify Select2 of option/disabled changes without re-instantiation
            $userSelect.trigger('change');
        }

        // Initial filter state based on current role selection (e.g. after validation redirect)
        filterStaffByRole($roleSelect.val());

        // Listen for role selection changes
        $roleSelect.on('change', function() {
            filterStaffByRole($(this).val());
        });
    });
})();
</script>
@endpush
@endsection
