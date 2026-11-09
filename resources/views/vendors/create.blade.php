@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('vendors.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Vendors
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck text-danger me-2"></i>Add New Vendor</h2>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('vendors.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Vendor Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Acme Medical Supplies">
                    </div>

                    <div class="col-md-6">
                        <label for="company_name" class="form-label fw-semibold">Company Name</label>
                        <input type="text" name="company_name" id="company_name" class="form-control" value="{{ old('company_name') }}" placeholder="e.g. Acme Corp Ltd">
                    </div>

                    <div class="col-md-6">
                        <label for="contact_person" class="form-label fw-semibold">Contact Person</label>
                        <input type="text" name="contact_person" id="contact_person" class="form-control" value="{{ old('contact_person') }}" placeholder="e.g. John Doe">
                    </div>

                    <div class="col-md-6">
                        <label for="category" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select name="category" id="category" class="form-select" required>
                            <option value="" disabled selected>Select Category</option>
                            <option value="medicines" {{ old('category') === 'medicines' ? 'selected' : '' }}>Medicines</option>
                            <option value="equipment" {{ old('category') === 'equipment' ? 'selected' : '' }}>Equipment</option>
                            <option value="services" {{ old('category') === 'services' ? 'selected' : '' }}>Services</option>
                            <option value="general" {{ old('category') === 'general' ? 'selected' : '' }}>General / Other</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="e.g. +1234567890" pattern="[0-9+\-\s\(\)]+" title="Please enter a valid telephone number without letters.">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="e.g. info@acme.com">
                    </div>

                    <div class="col-md-6">
                        <label for="tax_number" class="form-label fw-semibold">Tax / VAT Number</label>
                        <input type="text" name="tax_number" id="tax_number" class="form-control" value="{{ old('tax_number') }}" placeholder="e.g. TAX12345678">
                    </div>

                    <div class="col-md-6">
                        <label for="payment_terms" class="form-label fw-semibold">Payment Terms</label>
                        <input type="text" name="payment_terms" id="payment_terms" class="form-control" value="{{ old('payment_terms') }}" placeholder="e.g. Net 30, COD">
                    </div>

                    <div class="col-md-6">
                        <label for="opening_balance" class="form-label fw-semibold">Opening Balance ($)</label>
                        <input type="number" name="opening_balance" id="opening_balance" class="form-control" value="{{ old('opening_balance', '0.00') }}" step="0.01" min="0" placeholder="0.00" title="Existing outstanding payable balance prior to using system">
                    </div>

                    <div class="col-md-6">
                        <label for="credit_limit" class="form-label fw-semibold">Credit Limit ($)</label>
                        <input type="number" name="credit_limit" id="credit_limit" class="form-control" value="{{ old('credit_limit', '0.00') }}" step="0.01" min="0" placeholder="0.00">
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label fw-semibold">Physical Address</label>
                        <textarea name="address" id="address" class="form-control" rows="3" placeholder="e.g. 123 Health Street, Cityville">{{ old('address') }}</textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger-custom px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Vendor
                    </button>
                    <a href="{{ route('vendors.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
