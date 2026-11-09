@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('erp.coa.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-plus-circle text-primary me-2"></i>Add Account</h2>
            <p class="text-muted small mb-0">Chart of Accounts</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-primary text-white rounded-top-3 py-3">
                    <h5 class="mb-0"><i class="fa-solid fa-sitemap me-2"></i>New Account Details</h5>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form action="{{ route('erp.coa.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Account Code <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                                    value="{{ old('code') }}" placeholder="e.g. 1001" required>
                                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Account Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name') }}" placeholder="e.g. Cash in Hand" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Group <span class="text-danger">*</span></label>
                                <select name="group_id" id="group_id" class="form-select @error('group_id') is-invalid @enderror" required>
                                    <option value="">— Select Group —</option>
                                    @foreach($groups as $group)
                                        <option value="{{ $group->id }}" data-type="{{ $group->type }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>
                                            {{ $group->name }} ({{ ucfirst($group->type) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('group_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Parent Account</label>
                                <select name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                                    <option value="">— None (Top-Level) —</option>
                                    @foreach($parentAccounts as $pa)
                                        <option value="{{ $pa->id }}" {{ old('parent_id') == $pa->id ? 'selected' : '' }}>
                                            {{ $pa->code }} — {{ $pa->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Opening Balance <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="opening_balance" step="0.01" min="0"
                                        class="form-control @error('opening_balance') is-invalid @enderror"
                                        value="{{ old('opening_balance', '0.00') }}" required>
                                </div>
                                @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="active" {{ old('status','active')==='active'?'selected':'' }}>Active</option>
                                    <option value="inactive" {{ old('status')==='inactive'?'selected':'' }}>Inactive</option>
                                    <option value="locked" {{ old('status')==='locked'?'selected':'' }}>Locked</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">COA Only? <span class="text-danger">*</span></label>
                                <select name="is_coa_only" class="form-select @error('is_coa_only') is-invalid @enderror" required>
                                    <option value="1" {{ old('is_coa_only','1')==='1'?'selected':'' }}>Yes — General Ledger account</option>
                                    <option value="0" {{ old('is_coa_only')==='0'?'selected':'' }}>No — Also a payment method</option>
                                </select>
                                <div class="form-text">COA-only accounts appear in journals but NOT in billing payment dropdowns.</div>
                                @error('is_coa_only')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Optional description...">{{ old('description') }}</textarea>
                            </div>
                        </div>
                        <hr class="my-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Account
                            </button>
                            <a href="{{ route('erp.coa.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
