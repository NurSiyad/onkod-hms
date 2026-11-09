@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-layer-group text-success me-2"></i>Account Groups</h2>
            <p class="text-muted small mb-0">Classify accounts by financial category</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.create'))
        <button class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#addGroupModal">
            <i class="fa-solid fa-plus me-1"></i> Add Group
        </button>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Group Name</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th class="text-center">Accounts</th>
                            <th>System</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.edit'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($groups as $i => $group)
                        <tr>
                            <td class="text-muted small">{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $group->name }}</td>
                            <td>
                                @php
                                    $typeColors = [
                                        'asset' => 'primary',
                                        'asset_cash' => 'primary',
                                        'asset_bank' => 'primary',
                                        'liability' => 'danger',
                                        'equity' => 'success',
                                        'revenue' => 'info',
                                        'expense' => 'warning'
                                    ];
                                    $typeLabels = [
                                        'asset' => 'Asset',
                                        'asset_cash' => 'Asset (Cash)',
                                        'asset_bank' => 'Asset (Bank)',
                                        'liability' => 'Liability',
                                        'equity' => 'Equity',
                                        'revenue' => 'Revenue',
                                        'expense' => 'Expense'
                                    ];
                                    $tc = $typeColors[strtolower($group->type)] ?? 'secondary';
                                    $tl = $typeLabels[strtolower($group->type)] ?? ucfirst($group->type);
                                @endphp
                                <span class="badge bg-{{ $tc }} bg-opacity-10 text-{{ $tc }} border border-{{ $tc }} border-opacity-25">{{ $tl }}</span>
                            </td>
                            <td class="text-muted small">{{ $group->description ?: '—' }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $group->accounts_count }}</span>
                            </td>
                            <td>
                                @if($group->is_system)
                                    <span class="badge bg-info bg-opacity-10 text-info"><i class="fa-solid fa-shield me-1"></i>System</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.edit'))
                            <td class="text-center">
                                @if(!$group->is_system)
                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal"
                                    data-bs-target="#editGroupModal"
                                    data-id="{{ $group->id }}"
                                    data-name="{{ $group->name }}"
                                    data-type="{{ $group->type }}"
                                    data-description="{{ $group->description }}">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.delete'))
                                <form action="{{ route('erp.groups.destroy', $group->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this group?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                                @else
                                    <span class="text-muted small">Protected</span>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-3 d-block mb-2"></i>
                                No account groups found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Group Modal --}}
<div class="modal fade" id="addGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fa-solid fa-plus me-2"></i>Add Account Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('erp.groups.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Current Assets">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="">— Select Type —</option>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Group Modal --}}
<div class="modal fade" id="editGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Account Group</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editGroupForm" action="" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editGroupName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                        <select name="type" id="editGroupType" class="form-select" required>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" id="editGroupDesc" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="fa-solid fa-floppy-disk me-1"></i> Update Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var editGroupUrlTemplate = '{{ route("erp.groups.update", ["group" => "__ID__"]) }}';

    var editModal = document.getElementById('editGroupModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            var id   = btn.getAttribute('data-id');
            var name = btn.getAttribute('data-name');
            var type = btn.getAttribute('data-type');
            var desc = btn.getAttribute('data-description');
            document.getElementById('editGroupForm').action = editGroupUrlTemplate.replace('__ID__', id);
            document.getElementById('editGroupName').value  = name;
            document.getElementById('editGroupType').value  = type;
            document.getElementById('editGroupDesc').value  = desc || '';
        });
    }
});
</script>
@endsection
