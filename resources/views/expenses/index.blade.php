@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Expense Management</h2>
        @if(auth()->user()->canShowAction('expenses.create'))
        <a href="{{ route('expenses.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Add Expense
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-wallet fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total All Time</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['total_all'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-calendar-alt fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">This Month</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['this_month'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-clock fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Today's Expenses</p>
                        <h5 class="fw-bold mb-0">${{ number_format($stats['today'], 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Account</th>
                            <th>Recorded By</th>
                            @if(auth()->user()->canShowAnyAction('expenses.edit', 'expenses.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $expense)
                        <tr>
                            <td class="ps-4 text-muted">{{ \Carbon\Carbon::parse($expense->expense_date)->format('M d, Y') }}</td>
                            <td class="fw-semibold">{{ $expense->title }}</td>
                            <td class="text-muted small text-truncate" style="max-width: 200px;">
                                {{ $expense->description ?: $expense->title }}
                                @if(!empty($expense->payee))
                                    <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>Payee: {{ $expense->payee }}</div>
                                @elseif($expense->user)
                                    <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>User: {{ $expense->user->name }}</div>
                                @endif
                            </td>
                            <td class="text-danger fw-bold">-${{ number_format($expense->amount, 2) }}</td>
                            <td>
                                @if($expense->account)
                                    <span class="badge bg-outline-secondary text-dark border"><i class="fa-solid fa-building-columns text-muted me-1"></i>{{ $expense->account->name }}</span>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>{{ $expense->user->name ?? 'Unknown' }}</td>
                            
                            @if(auth()->user()->canShowAnyAction('expenses.edit', 'expenses.delete'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('expenses.edit'))
                                <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-light border text-primary" title="Edit Expense">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                @endif
                                @if(auth()->user()->canShowAction('expenses.delete'))
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Expense">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('expenses.edit', 'expenses.delete') ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-receipt fs-1 text-light mb-3 d-block"></i>
                                No expenses recorded yet.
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

