@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-sitemap text-primary me-2"></i>Chart of Accounts</h2>
            <p class="text-muted small mb-0">Manage your full accounting structure</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.view_inactive'))
            <a href="{{ route('erp.coa.inactive') }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-box-archive me-1"></i> View Inactive Accounts
                @if(($inactiveCount ?? 0) > 0)
                    <span class="badge bg-secondary ms-1">{{ $inactiveCount }}</span>
                @endif
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.create'))
            <a href="{{ route('erp.coa.create') }}" class="btn btn-primary shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Add Account
            </a>
            @endif
        </div>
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

    {{-- Summary Cards --}}
    @php
        $typeGroups = $accounts->groupBy('type');
        $typeCounts = ['asset'=>0,'liability'=>0,'equity'=>0,'revenue'=>0,'expense'=>0];
        foreach ($typeGroups as $t => $accs) { $typeCounts[strtolower($t)] = $accs->count(); }
    @endphp
    <div class="row g-3 mb-4">
        @foreach([
            ['label'=>'Assets',      'type'=>'asset',     'icon'=>'fa-building-columns', 'color'=>'primary'],
            ['label'=>'Liabilities', 'type'=>'liability',  'icon'=>'fa-scale-unbalanced', 'color'=>'danger'],
            ['label'=>'Equity',      'type'=>'equity',     'icon'=>'fa-chart-pie',        'color'=>'success'],
            ['label'=>'Revenue',     'type'=>'revenue',    'icon'=>'fa-arrow-trend-up',   'color'=>'info'],
            ['label'=>'Expenses',    'type'=>'expense',    'icon'=>'fa-arrow-trend-down',  'color'=>'warning'],
        ] as $card)
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="bg-{{ $card['color'] }} bg-opacity-10 text-{{ $card['color'] }} rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0">
                        <i class="fa-solid {{ $card['icon'] }} fs-6"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">{{ $card['label'] }}</p>
                        <h5 class="fw-bold mb-0">{{ $typeCounts[$card['type']] ?? 0 }}</h5>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- COA Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
            <h5 class="fw-semibold mb-0">All Accounts</h5>
            <div class="d-flex gap-2">
                <input type="text" id="coaSearch" class="form-control form-control-sm" placeholder="Search accounts..." style="max-width:220px;width:100%;">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="coaTable">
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
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('erp_coa.view', 'erp_coa.edit', 'erp_coa.delete'))
                            <th class="text-center">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $account)
                        @php
                            $isSystem = $account->isSystemProtected();
                            $blockReason = $deletionBlocks[$account->id] ?? $account->deletionBlockReason();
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
                            <td>
                                @if($account->status === 'active')
                                    <span class="badge bg-success bg-opacity-10 text-success"><i class="fa-solid fa-circle-dot me-1"></i>Active</span>
                                @elseif($account->status === 'locked')
                                    <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-lock me-1"></i>Locked</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($account->is_coa_only)
                                    <i class="fa-solid fa-check-circle text-success"></i>
                                @else
                                    <i class="fa-solid fa-minus text-muted"></i>
                                @endif
                            </td>
                            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAnyAction('erp_coa.view', 'erp_coa.edit', 'erp_coa.delete'))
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
                                @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.delete'))
                                    @if($blockReason)
                                    <button type="button" class="btn btn-sm btn-outline-secondary opacity-50" disabled title="{{ $blockReason }}" style="cursor: not-allowed;">
                                        <i class="fa-solid {{ $isSystem ? 'fa-lock' : 'fa-trash' }}"></i>
                                    </button>
                                    @else
                                    <form action="{{ route('erp.coa.destroy', $account->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this account?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-3 d-block mb-2"></i>
                                No accounts found. <a href="{{ route('erp.coa.create') }}">Add your first account</a>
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
document.getElementById('coaSearch').addEventListener('input', function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll('#coaTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
    });
});
</script>
@endsection
