@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-warehouse text-primary me-2"></i>Warehouses</h2>
        @if(auth()->user()->canShowAction('inventory_items.create'))
        <a href="{{ route('inv.warehouses.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New Warehouse
        </a>
        @endif
    </div>

    @if(session('success'))<div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if(session('error'))<div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

    <div class="row g-3">
        @forelse($warehouses as $wh)
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="fw-bold mb-1">{{ $wh->name }}</h6>
                            <span class="badge bg-secondary me-1">{{ $wh->warehouse_code }}</span>
                            <span class="badge {{ $wh->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($wh->status) }}</span>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0;">
                            <i class="fa-solid fa-warehouse"></i>
                        </div>
                    </div>
                    @if($wh->location)
                    <p class="text-muted small mb-1"><i class="fa-solid fa-location-dot me-1"></i>{{ $wh->location }}</p>
                    @endif
                    @if($wh->manager)
                    <p class="text-muted small mb-1"><i class="fa-solid fa-user me-1"></i>{{ $wh->manager->name }}</p>
                    @endif
                    @if($wh->description)
                    <p class="text-muted small mb-2">{{ Str::limit($wh->description, 80) }}</p>
                    @endif
                </div>
                <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center">
                    <a href="{{ route('inv.warehouses.show', $wh) }}" class="btn btn-sm btn-outline-primary">
                        <i class="fa-solid fa-eye me-1"></i> View Stock
                    </a>
                    <div>
                        @if(auth()->user()->canShowAction('inventory_items.edit'))
                        <a href="{{ route('inv.warehouses.edit', $wh) }}" class="btn btn-sm btn-outline-secondary me-1">
                            <i class="fa-solid fa-edit"></i>
                        </a>
                        @endif
                        @if(auth()->user()->canShowAction('inventory_items.delete'))
                        <form method="POST" action="{{ route('inv.warehouses.destroy', $wh) }}" class="d-inline"
                              onsubmit="return confirm('Delete this warehouse?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm text-center py-5">
                <i class="fa-solid fa-warehouse fa-3x text-muted mb-3"></i>
                <p class="text-muted">No warehouses registered yet.</p>
                @if(auth()->user()->canShowAction('inventory_items.create'))
                <a href="{{ route('inv.warehouses.create') }}" class="btn btn-primary">Add First Warehouse</a>
                @endif
            </div>
        </div>
        @endforelse
    </div>
</div>
@endsection
