@extends('layouts.app')

@section('title', 'Create Budget')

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
                <i class="fas fa-plus-circle me-2" style="color:#3b82f6;"></i>New Budget
            </h4>
            <small class="text-muted">Create a new budget with line items</small>
        </div>
        <a href="{{ route('finance.budgets.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>Back to Budgets
        </a>
    </div>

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

    <form action="{{ route('finance.budgets.store') }}" method="POST" id="budgetForm">
        @csrf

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
                            <input type="text" name="name" value="{{ old('name') }}"
                                   class="form-control bg-light @error('name') is-invalid @enderror"
                                   placeholder="e.g. FY2025 Annual Budget" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Budget Type --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Budget Type <span class="text-danger">*</span></label>
                            <select name="budget_type" class="form-select bg-light @error('budget_type') is-invalid @enderror" required>
                                <option value="">— Select Type —</option>
                                @foreach(['annual'=>'Annual','quarterly'=>'Quarterly','monthly'=>'Monthly','project'=>'Project','department'=>'Department'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('budget_type') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('budget_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Period --}}
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date') }}"
                                       class="form-control bg-light @error('start_date') is-invalid @enderror" required>
                                @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date') }}"
                                       class="form-control bg-light @error('end_date') is-invalid @enderror" required>
                                @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- Fiscal Year --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Fiscal Year</label>
                            <select name="fiscal_year_id" class="form-select bg-light @error('fiscal_year_id') is-invalid @enderror">
                                <option value="">— None —</option>
                                @foreach($fiscalYears as $fy)
                                    <option value="{{ $fy->id }}" {{ old('fiscal_year_id') == $fy->id ? 'selected' : '' }}>
                                        {{ $fy->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fiscal_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Cost Center --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Cost Center</label>
                            <select name="cost_center_id" class="form-select bg-light @error('cost_center_id') is-invalid @enderror">
                                <option value="">— None —</option>
                                @foreach($costCenters as $cc)
                                    <option value="{{ $cc->id }}" {{ old('cost_center_id') == $cc->id ? 'selected' : '' }}>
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
                                      placeholder="Optional notes or description…">{{ old('notes') }}</textarea>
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
                        <button type="button" id="addLineBtn" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus me-1"></i>Add Line
                        </button>
                    </div>
                    <div class="card-body">

                        {{-- Lines Header --}}
                        <div class="row g-2 mb-2 px-1">
                            <div class="col-5"><small class="fw-semibold text-muted">Account</small></div>
                            <div class="col-4"><small class="fw-semibold text-muted">Description</small></div>
                            <div class="col-2 text-end"><small class="fw-semibold text-muted">Amount</small></div>
                            <div class="col-1"></div>
                        </div>

                        <div id="linesContainer">
                            {{-- Lines injected by JS --}}
                        </div>

                        <hr class="my-3">

                        {{-- Running Total --}}
                        <div class="d-flex justify-content-between align-items-center px-1">
                            <span class="fw-semibold text-muted">Total Budget Amount</span>
                            <span id="total-display">0.00</span>
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('finance.budgets.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">
                        <i class="fas fa-save me-1"></i>Save Budget
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const accounts = {!! json_encode($accounts->map(fn($a) => ['id' => $a->id, 'label' => $a->code . ' – ' . $a->name])) !!};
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
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 align-items-center line-row p-1 rounded-2';
        row.dataset.idx = idx;
        row.innerHTML = `
            <div class="col-5">
                <select name="lines[${idx}][account_id]" class="form-select form-select-sm bg-light account-select" required>
                    ${buildAccountOptions(data.account_id || null)}
                </select>
            </div>
            <div class="col-4">
                <input type="text" name="lines[${idx}][description]" value="${data.description || ''}"
                       class="form-control form-control-sm bg-light" placeholder="Description">
            </div>
            <div class="col-2">
                <input type="number" name="lines[${idx}][budgeted_amount]" value="${data.amount || ''}"
                       class="form-control form-control-sm bg-light amount-input text-end"
                       placeholder="0.00" min="0" step="0.01" required>
            </div>
            <div class="col-1 text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn" title="Remove">
                    <i class="fas fa-times"></i>
                </button>
            </div>`;
        document.getElementById('linesContainer').appendChild(row);
        row.querySelector('.remove-line-btn').addEventListener('click', function () {
            row.remove();
            recalcTotal();
        });
        row.querySelector('.amount-input').addEventListener('input', recalcTotal);
    }

    function recalcTotal() {
        const inputs = document.querySelectorAll('.amount-input');
        let total = 0;
        inputs.forEach(i => { total += parseFloat(i.value) || 0; });
        document.getElementById('total-display').textContent = total.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    document.getElementById('addLineBtn').addEventListener('click', () => addLine());

    // Restore old input lines on validation failure
    @if(old('lines'))
        @foreach(old('lines') as $li => $line)
            addLine({ account_id: {{ $line['account_id'] ?? 'null' }}, description: '{{ addslashes($line['description'] ?? '') }}', amount: '{{ $line['budgeted_amount'] ?? '' }}' });
        @endforeach
    @else
        addLine();
        addLine();
    @endif

    recalcTotal();
})();
</script>
@endpush
