@extends('layouts.app')

@section('title', 'Edit Budget – ' . $budget->name)

@section('styles')
<style>
    .line-row { background: #fff; border-radius: 8px; }
    .line-row:hover { background: #f8fafc; }
    #total-display { font-size: 1.25rem; color: #7c3aed; font-weight: 700; }

    @media print { .no-print { display: none !important; } }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-edit me-2" style="color:#3b82f6;"></i>Edit Budget
            </h4>
            <small class="text-muted">{{ $budget->name }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('finance.budgets.show', $budget) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-eye me-1"></i>View
            </a>
            <a href="{{ route('finance.budgets.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    @if($budget->status !== 'draft')
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
            <i class="fas fa-lock me-2"></i>This budget is <strong>{{ ucfirst($budget->status) }}</strong> and cannot be edited.
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('finance.budgets.update', $budget) }}" method="POST" id="budgetForm">
        @csrf @method('PUT')

        <div class="row g-4">
            {{-- LEFT: Budget Header --}}
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-semibold text-dark">
                            <i class="fas fa-info-circle me-2" style="color:#3b82f6;"></i>Budget Details
                        </h6>
                    </div>
                    <div class="card-body">
                        {{-- Name --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Budget Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $budget->name) }}"
                                   class="form-control bg-light @error('name') is-invalid @enderror"
                                   {{ $budget->status !== 'draft' ? 'disabled' : '' }} required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Budget Type --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Budget Type <span class="text-danger">*</span></label>
                            <select name="budget_type" class="form-select bg-light @error('budget_type') is-invalid @enderror"
                                    {{ $budget->status !== 'draft' ? 'disabled' : '' }} required>
                                @foreach(['annual'=>'Annual','quarterly'=>'Quarterly','monthly'=>'Monthly','project'=>'Project','department'=>'Department'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('budget_type', $budget->budget_type) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('budget_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Period --}}
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date"
                                       value="{{ old('start_date', \Carbon\Carbon::parse($budget->start_date)->format('Y-m-d')) }}"
                                       class="form-control bg-light @error('start_date') is-invalid @enderror"
                                       {{ $budget->status !== 'draft' ? 'disabled' : '' }} required>
                                @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date"
                                       value="{{ old('end_date', \Carbon\Carbon::parse($budget->end_date)->format('Y-m-d')) }}"
                                       class="form-control bg-light @error('end_date') is-invalid @enderror"
                                       {{ $budget->status !== 'draft' ? 'disabled' : '' }} required>
                                @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- Fiscal Year --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Fiscal Year</label>
                            <select name="fiscal_year_id" class="form-select bg-light @error('fiscal_year_id') is-invalid @enderror"
                                    {{ $budget->status !== 'draft' ? 'disabled' : '' }}>
                                <option value="">— None —</option>
                                @foreach($fiscalYears as $fy)
                                    <option value="{{ $fy->id }}" {{ old('fiscal_year_id', $budget->fiscal_year_id) == $fy->id ? 'selected' : '' }}>
                                        {{ $fy->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fiscal_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Cost Center --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Cost Center</label>
                            <select name="cost_center_id" class="form-select bg-light @error('cost_center_id') is-invalid @enderror"
                                    {{ $budget->status !== 'draft' ? 'disabled' : '' }}>
                                <option value="">— None —</option>
                                @foreach($costCenters as $cc)
                                    <option value="{{ $cc->id }}" {{ old('cost_center_id', $budget->cost_center_id) == $cc->id ? 'selected' : '' }}>
                                        {{ $cc->code }} – {{ $cc->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('cost_center_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Notes --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Notes</label>
                            <textarea name="notes" rows="4"
                                      class="form-control bg-light @error('notes') is-invalid @enderror"
                                      {{ $budget->status !== 'draft' ? 'disabled' : '' }}>{{ old('notes', $budget->notes) }}</textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Budget Lines --}}
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-semibold text-dark">
                            <i class="fas fa-list-ul me-2" style="color:#7c3aed;"></i>Budget Lines
                        </h6>
                        @if($budget->status === 'draft')
                        <button type="button" id="addLineBtn" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus me-1"></i>Add Line
                        </button>
                        @endif
                    </div>
                    <div class="card-body">

                        <div class="row g-2 mb-2 px-1">
                            <div class="col-5"><small class="fw-semibold text-muted">Account</small></div>
                            <div class="col-4"><small class="fw-semibold text-muted">Description</small></div>
                            <div class="col-2 text-end"><small class="fw-semibold text-muted">Amount</small></div>
                            <div class="col-1"></div>
                        </div>

                        <div id="linesContainer"></div>

                        <hr class="my-3">
                        <div class="d-flex justify-content-between align-items-center px-1">
                            <span class="fw-semibold text-muted">Total Budget Amount</span>
                            <span id="total-display">0.00</span>
                        </div>
                    </div>
                </div>

                @if($budget->status === 'draft')
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('finance.budgets.show', $budget) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">
                        <i class="fas fa-save me-1"></i>Update Budget
                    </button>
                </div>
                @endif
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const accounts = {!! json_encode($accounts->map(fn($a) => ['id' => $a->id, 'label' => $a->code . ' – ' . $a->name])) !!};
    const isDraft = {{ $budget->status === 'draft' ? 'true' : 'false' }};
    let lineIndex = 0;

    function buildAccountOptions(selectedId = null) {
        let html = '<option value="">— Select Account —</option>';
        accounts.forEach(a => {
            const sel = (selectedId && String(a.id) === String(selectedId)) ? 'selected' : '';
            html += `<option value="${a.id}" ${sel}>${a.label}</option>`;
        });
        return html;
    }

    function addLine(data = {}) {
        const idx = lineIndex++;
        const disabled = isDraft ? '' : 'disabled';
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 align-items-center line-row p-1 rounded-2';
        row.dataset.idx = idx;
        row.innerHTML = `
            <div class="col-5">
                <select name="lines[${idx}][account_id]" class="form-select form-select-sm bg-light account-select" ${disabled} required>
                    ${buildAccountOptions(data.account_id || null)}
                </select>
            </div>
            <div class="col-4">
                <input type="text" name="lines[${idx}][description]" value="${data.description || ''}"
                       class="form-control form-control-sm bg-light" placeholder="Description" ${disabled}>
            </div>
            <div class="col-2">
                <input type="number" name="lines[${idx}][budgeted_amount]" value="${data.amount || ''}"
                       class="form-control form-control-sm bg-light amount-input text-end"
                       placeholder="0.00" min="0" step="0.01" ${disabled} required>
            </div>
            <div class="col-1 text-center">
                ${isDraft ? `<button type="button" class="btn btn-sm btn-outline-danger remove-line-btn" title="Remove">
                    <i class="fas fa-times"></i>
                </button>` : ''}
            </div>`;
        document.getElementById('linesContainer').appendChild(row);
        if (isDraft) {
            const removeBtn = row.querySelector('.remove-line-btn');
            if (removeBtn) removeBtn.addEventListener('click', function () { row.remove(); recalcTotal(); });
        }
        const amountInput = row.querySelector('.amount-input');
        if (amountInput) amountInput.addEventListener('input', recalcTotal);
    }

    function recalcTotal() {
        const inputs = document.querySelectorAll('.amount-input');
        let total = 0;
        inputs.forEach(i => { total += parseFloat(i.value) || 0; });
        document.getElementById('total-display').textContent = total.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    const addBtn = document.getElementById('addLineBtn');
    if (addBtn) addBtn.addEventListener('click', () => addLine());

    // Pre-populate existing lines
    const existingLines = {!! json_encode($budget->lines->map(fn($l) => [
        'account_id'  => $l->account_id,
        'description' => $l->description,
        'amount'      => $l->budgeted_amount,
    ])) !!};

    if (existingLines.length > 0) {
        existingLines.forEach(l => addLine(l));
    } else {
        addLine(); addLine();
    }

    recalcTotal();
})();
</script>
@endpush
