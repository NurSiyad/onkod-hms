@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-box-archive text-secondary me-2"></i>Inactive Chart of Accounts</h2>
            <p class="text-muted small mb-0">View archived / inactive accounts and reactivate them when needed</p>
        </div>
        <a href="{{ route('erp.coa.index') }}" class="btn btn-outline-primary shadow-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Active &amp; Locked Accounts
        </a>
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
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
            <h5 class="fw-semibold mb-0">Inactive Accounts ({{ $accounts->count() }})</h5>
            <div class="d-flex gap-2">
                <input type="text" id="inactiveCoaSearch" class="form-control form-control-sm" placeholder="Search inactive accounts..." style="max-width:240px;width:100%;">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="inactiveCoaTable">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Account Name</th>
                            <th>Group</th>
                            <th>Type</th>
                            <th class="text-end">Opening Balance</th>
                            <th class="text-end">Current Balance</th>
                            <th>Status</th>
                            <th>COA Only</th>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('erp_coa.view', 'erp_coa.edit', 'erp_coa.reactivate'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $account)
                        @php
                            $isSystem = $account->isSystemProtected();
                        @endphp
                        <tr>
                            <td><code class="text-primary fw-semibold">{{ $account->code }}</code></td>
                            <td>
                                @if($account->parent_id)
                                    <span class="ms-3 text-muted"><i class="fa-solid fa-turn-up fa-rotate-90 me-1 small"></i></span>
                                @endif
                                <span class="fw-medium">{{ $account->name }}</span>
                                @if($isSystem)
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1" title="Core system-created account required by HMS accounting modules">
                                        <i class="fa-solid fa-shield-halved me-1"></i>System Account
                                    </span>
                                @endif
                            </td>
                            <td>{{ $account->group->name ?? '—' }}</td>
                            <td>
                                @php
                                    $typeColors = ['asset'=>'primary','liability'=>'danger','equity'=>'success','revenue'=>'info','expense'=>'warning'];
                                    $tc = $typeColors[strtolower($account->type)] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $tc }} bg-opacity-10 text-{{ $tc }} border border-{{ $tc }} border-opacity-25 text-capitalize">{{ $account->type }}</span>
                            </td>
                            <td class="text-end fw-medium">{{ number_format($account->opening_balance, 2) }}</td>
                            <td class="text-end fw-bold">{{ number_format($account->current_balance, 2) }}</td>
                            <td><span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span></td>
                            <td class="text-center">
                                @if($account->is_coa_only)
                                    <i class="fa-solid fa-check-circle text-success"></i>
                                @else
                                    <i class="fa-solid fa-minus text-muted"></i>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('erp_coa.view', 'erp_coa.edit', 'erp_coa.reactivate'))
                            <td class="text-center">
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.view'))
                                <a href="{{ route('erp.coa.show', $account->id) }}" class="btn btn-sm btn-outline-info me-1" title="View Details">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @endif
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.edit'))
                                <a href="{{ route('erp.coa.edit', $account->id) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                @endif
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.reactivate'))
                                <form action="{{ route('erp.coa.reactivate', $account->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Reactivate account {{ $account->code }} — {{ $account->name }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Re-activate Account">
                                        <i class="fa-solid fa-rotate-left me-1"></i>Re-activate
                                    </button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-check-circle text-success fs-3 d-block mb-2"></i>
                                No inactive accounts found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('inactiveCoaSearch').addEventListener('input', function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll('#inactiveCoaTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
    });
});
</script>
@endsection
