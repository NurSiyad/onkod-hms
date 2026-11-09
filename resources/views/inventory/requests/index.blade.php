@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Stock Requests</h2>
        @if(auth()->user()->canShowAction('inventory_items.create'))
        <a href="{{ route('inv.requests.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New Request
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    {{-- Filter Tabs --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-transparent border-bottom">
            <ul class="nav nav-tabs card-header-tabs border-bottom-0">
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === null ? 'active fw-bold' : '' }}" href="{{ route('inv.requests.index') }}">All</a>
                </li>
                @foreach(['draft', 'submitted', 'approved', 'issued', 'rejected', 'cancelled'] as $status)
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === $status ? 'active fw-bold' : '' }}" href="{{ route('inv.requests.index', ['status' => $status]) }}">
                        {{ ucfirst($status) }}
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request #</th>
                        <th>Department</th>
                        <th>Source Warehouse</th>
                        <th>Requested By</th>
                        <th>Status</th>
                        <th class="text-center">Items Count</th>
                        <th>Requested Date</th>
                        @if(auth()->user()->canShowAnyAction('inventory_items.view', 'inventory_requests.approve', 'inventory_requests.create', 'inventory_items.delete'))
                        <th class="text-end">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                    <tr>
                        <td class="small font-monospace fw-semibold">{{ $req->request_number }}</td>
                        <td class="small">{{ $req->department->name ?? '—' }}</td>
                        <td class="small text-muted">{{ $req->warehouse->name ?? '—' }}</td>
                        <td class="small">{{ $req->requester->name }}</td>
                        <td>{!! $req->status_badge !!}</td>
                        <td class="text-center small">{{ $req->items()->count() }}</td>
                        <td class="small text-muted">{{ $req->created_at->format('d M Y H:i') }}</td>
                        @if(auth()->user()->canShowAnyAction('inventory_items.view', 'inventory_requests.approve', 'inventory_requests.create', 'inventory_items.delete'))
                        <td class="text-end">
                            <a href="{{ route('inv.requests.show', $req) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-eye me-1"></i> View Details
                            </a>
                            @if($req->status === 'draft' && auth()->user()->canShowAction('inventory_items.delete'))
                            <form method="POST" action="{{ route('inv.requests.destroy', $req) }}" class="d-inline" onsubmit="return confirm('Delete this draft request?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger ms-1"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No stock requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
        <div class="card-footer bg-transparent">
            {{ $requests->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
