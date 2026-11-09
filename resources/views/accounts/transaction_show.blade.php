@extends('layouts.app')

@section('title', 'View Transaction')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('accounts.show', $account) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to {{ $account->name }}
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-3" style="max-width:600px;">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-receipt text-primary me-2"></i> Transaction Details</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless align-middle mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width:40%;">Account</td>
                            <td class="fw-semibold">{{ $account->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Date</td>
                            <td>{{ $transaction->created_at->format('M d, Y h:i A') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Description</td>
                            <td class="fw-semibold">{{ $transaction->description }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Type</td>
                            <td>
                                @if($transaction->type === 'income')
                                    <span class="badge bg-success bg-opacity-10 text-success"><i class="fa-solid fa-circle-arrow-down me-1"></i> Debit (Inflow)</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-circle-arrow-up me-1"></i> Credit (Outflow)</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Amount</td>
                            <td class="fw-bold text-{{ $transaction->type === 'income' ? 'success' : 'danger' }} fs-5">
                                {{ $transaction->type === 'income' ? '+' : '-' }}${{ number_format($transaction->amount, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Category</td>
                            <td class="text-capitalize">{{ $transaction->category ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Reference</td>
                            <td>
                                @if($transaction->reference_type)
                                    <span class="badge bg-light text-dark border">{{ class_basename($transaction->reference_type) }} #{{ $transaction->reference_id }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Recorded By</td>
                            <td>{{ $transaction->creator->name ?? 'System' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-top d-flex gap-2">
            <a href="{{ route('accounts.transactions.edit', [$account, $transaction]) }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
            </a>
            <form action="{{ route('accounts.transactions.destroy', [$account, $transaction]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this transaction?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i> Delete</button>
            </form>
        </div>
    </div>
</div>
@endsection
