@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('erp.coa.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Edit Account</h2>
            <p class="text-muted small mb-0">{{ $account->code }} — {{ $account->name }}</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning text-dark rounded-top-3 py-3">
                    <h5 class="mb-0"><i class="fa-solid fa-sitemap me-2"></i>Edit Account Details</h5>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    @php
                        $isSystemAccount = $account->isSystemProtected();
                    @endphp

                    @if($isSystemAccount)
                        <div class="alert alert-info d-flex align-items-center mb-3" role="alert">
                            <i class="fa-solid fa-shield-halved fs-5 me-2"></i>
                            <div class="small">
                                <strong>System Account:</strong> Core identity fields (Code, Name, Account Group, Account Type, and COA-Only setting) are locked because HMS accounting modules depend on this account. Description, Status, Parent Account, and Opening Balance remain editable.
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('erp.coa.update', $account->id) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Account Code <span class="text-danger">*</span></label>
                                @if($isSystemAccount)
                                    <input type="hidden" name="code" value="{{ $account->code }}">
                                    <input type="text" class="form-control bg-light text-muted" value="{{ $account->code }}" readonly disabled>
                                @else
                                    <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                                        value="{{ old('code', $account->code) }}" required>
                                @endif
                                @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Account Name <span class="text-danger">*</span></label>
                                @if($isSystemAccount)
                                    <input type="hidden" name="name" value="{{ $account->name }}">
                                    <input type="text" class="form-control bg-light text-muted" value="{{ $account->name }}" readonly disabled>
                                @else
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                        value="{{ old('name', $account->name) }}" required>
                                @endif
                                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Group <span class="text-danger">*</span></label>
                                @if($isSystemAccount)
                                    <input type="hidden" name="group_id" value="{{ $account->group_id }}">
                                @endif
                                <select name="group_id" class="form-select @error('group_id') is-invalid @enderror {{ $isSystemAccount ? 'bg-light text-muted' : '' }}" {{ $isSystemAccount ? 'disabled' : 'required' }}>
                                    <option value="">— Select Group —</option>
                                    @foreach($groups as $group)
                                        <option value="{{ $group->id }}" {{ ($isSystemAccount ? $account->group_id : old('group_id', $account->group_id)) == $group->id ? 'selected' : '' }}>
                                            {{ $group->name }} ({{ ucfirst($group->type) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('group_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Type</label>
                                @if($isSystemAccount)
                                    <input type="hidden" name="account_type" value="{{ $account->account_type }}">
                                @endif
                                <select name="account_type" class="form-select @error('account_type') is-invalid @enderror {{ $isSystemAccount ? 'bg-light text-muted' : '' }}" {{ $isSystemAccount ? 'disabled' : '' }}>
                                    <option value="">— Auto-Detect from Group —</option>
                                    @foreach([
                                        'expense'            => 'Expense',
                                        'income'             => 'Income / Revenue',
                                        'cash'               => 'Cash',
                                        'bank'               => 'Bank Account',
                                        'mobile_money'       => 'Mobile Money',
                                        'receivable'         => 'Accounts Receivable',
                                        'payable'            => 'Accounts Payable',
                                        'inventory'          => 'Inventory Asset',
                                        'fixed_asset'        => 'Fixed Asset',
                                        'accum_depreciation' => 'Accumulated Depreciation',
                                        'equity'             => 'Equity / Capital',
                                        'prepaid'            => 'Prepaid Expense',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ ($isSystemAccount ? $account->account_type : old('account_type', $account->account_type)) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Leave as "Auto-Detect" to keep the existing type ({{ ucfirst($account->account_type) }}).</div>
                                @error('account_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Parent Account</label>
                                <select name="parent_id" class="form-select">
                                    <option value="">— None (Top-Level) —</option>
                                    @foreach($parentAccounts as $pa)
                                        <option value="{{ $pa->id }}" {{ old('parent_id', $account->parent_id) == $pa->id ? 'selected' : '' }}>
                                            {{ $pa->code }} — {{ $pa->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Opening Balance <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="opening_balance" step="0.01" min="0"
                                        class="form-control @error('opening_balance') is-invalid @enderror"
                                        value="{{ old('opening_balance', $account->opening_balance) }}" required>
                                </div>
                                @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="active"   {{ old('status',$account->status)==='active'   ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status',$account->status)==='inactive' ? 'selected' : '' }}>Inactive</option>
                                    <option value="locked"   {{ old('status',$account->status)==='locked'   ? 'selected' : '' }}>Locked</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">COA Only?</label>
                                @if($isSystemAccount)
                                    <input type="hidden" name="is_coa_only" value="{{ $account->is_coa_only ? '1' : '0' }}">
                                @endif
                                <select name="is_coa_only" class="form-select {{ $isSystemAccount ? 'bg-light text-muted' : '' }}" {{ $isSystemAccount ? 'disabled' : 'required' }}>
                                    <option value="1" {{ ($isSystemAccount ? ($account->is_coa_only ? '1' : '0') : old('is_coa_only', $account->is_coa_only ? '1' : '0'))==='1' ? 'selected' : '' }}>Yes — General Ledger account</option>
                                    <option value="0" {{ ($isSystemAccount ? ($account->is_coa_only ? '1' : '0') : old('is_coa_only', $account->is_coa_only ? '1' : '0'))==='0' ? 'selected' : '' }}>No — Also a payment method</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="3">{{ old('description', $account->description) }}</textarea>
                            </div>
                        </div>
                        <hr class="my-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Update Account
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
