{{-- Shared form partial for create and edit customer --}}

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3">
    {{-- Organisation Name --}}
    <div class="col-md-8">
        <label class="form-label fw-semibold">Organisation Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $customer->name ?? '') }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Status --}}
    <div class="col-md-4">
        <label class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="active"   @selected(old('status', $customer->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $customer->status ?? '') === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Contact Person --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Contact Person</label>
        <input type="text" name="contact_person" class="form-control @error('contact_person') is-invalid @enderror"
               value="{{ old('contact_person', $customer->contact_person ?? '') }}">
        @error('contact_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Registration Number --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Registration / Tax Number</label>
        <input type="text" name="registration_number" class="form-control @error('registration_number') is-invalid @enderror"
               value="{{ old('registration_number', $customer->registration_number ?? '') }}">
        @error('registration_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Email --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Email</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email', $customer->email ?? '') }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Phone --}}
    <div class="col-md-6">
        <label class="form-label fw-semibold">Phone</label>
        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
               value="{{ old('phone', $customer->phone ?? '') }}">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Address --}}
    <div class="col-12">
        <label class="form-label fw-semibold">Address</label>
        <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2">{{ old('address', $customer->address ?? '') }}</textarea>
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Linked HMS User Accounts (Multiple) --}}
    <div class="col-md-12">
        <label class="form-label fw-semibold">Linked HMS User Accounts
            <small class="text-muted fw-normal">(for "My Subscription" self-service view — you may select multiple accounts)</small>
        </label>
        @php
            $selectedUserIds = old('user_ids', isset($customer) && $customer->relationLoaded('users') ? $customer->users->pluck('id')->toArray() : (isset($customer) ? $customer->users()->pluck('users.id')->toArray() : []));
            if (empty($selectedUserIds) && isset($customer) && $customer->user_id) {
                $selectedUserIds = [(int) $customer->user_id];
            }
        @endphp
        <select name="user_ids[]" id="user_ids" class="form-select select2 @error('user_ids') is-invalid @enderror" multiple="multiple" data-placeholder="Select one or more HMS user accounts…">
            @foreach($users as $user)
                <option value="{{ $user->id }}"
                        @selected(in_array($user->id, $selectedUserIds))>
                    {{ $user->name }} ({{ $user->email }}) — {{ ucfirst(str_replace('_', ' ', $user->role)) }}
                </option>
            @endforeach
        </select>
        @error('user_ids')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @error('user_ids.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Every linked user can access the "My Subscription" page to view this organisation's subscription agreement, invoices, and payment history.</div>
    </div>

    {{-- Notes --}}
    <div class="col-12">
        <label class="form-label fw-semibold">Internal Notes</label>
        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2"
                  placeholder="Private notes visible only to administrators…">{{ old('notes', $customer->notes ?? '') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
