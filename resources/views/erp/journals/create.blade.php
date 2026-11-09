@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('erp.journal-entries.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-plus-circle me-2" style="color:#7c3aed"></i>New Journal Entry</h2>
            <p class="text-muted small mb-0">Double-entry manual journal voucher</p>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($openPeriods->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            <strong>No open accounting periods available.</strong> Please create and open a fiscal year first before posting journal entries.
            <a href="{{ route('erp.fiscal-years.index') }}" class="alert-link ms-1">Manage Fiscal Years →</a>
        </div>
    @endif

    <form action="{{ route('erp.journal-entries.store') }}" method="POST" id="journalForm">
        @csrf
        <div class="row g-4">
            {{-- Header --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header py-3" style="background:rgba(124,58,237,0.08)">
                        <h5 class="mb-0 fw-semibold" style="color:#7c3aed"><i class="fa-solid fa-file-invoice me-2"></i>Entry Header</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Entry Date <span class="text-danger">*</span></label>
                                <input type="date" name="entry_date" class="form-control @error('entry_date') is-invalid @enderror"
                                    value="{{ old('entry_date', date('Y-m-d')) }}" required>
                                @error('entry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Reference # <span class="text-muted small">(optional)</span></label>
                                <input type="text" name="reference_number" class="form-control"
                                    value="{{ old('reference_number') }}" placeholder="e.g. INV-2026-001">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Description / Narration <span class="text-danger">*</span></label>
                                <input type="text" name="description" class="form-control @error('description') is-invalid @enderror"
                                    value="{{ old('description') }}" placeholder="Brief description of this entry..." required>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lines --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header d-flex justify-content-between align-items-center py-3" style="background:rgba(124,58,237,0.08)">
                        <h5 class="mb-0 fw-semibold" style="color:#7c3aed"><i class="fa-solid fa-list me-2"></i>Journal Lines</h5>
                        <button type="button" class="btn btn-sm" style="background:#7c3aed;color:#fff" id="addLineBtn">
                            <i class="fa-solid fa-plus me-1"></i> Add Line
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="linesTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:35%">Account</th>
                                        <th>Description</th>
                                        <th class="text-end" style="width:130px">Debit</th>
                                        <th class="text-end" style="width:130px">Credit</th>
                                        <th style="width:50px"></th>
                                    </tr>
                                </thead>
                                <tbody id="linesBody">
                                    @if(old('lines'))
                                        @foreach(old('lines') as $i => $line)
                                        <tr class="line-row">
                                            <td>
                                                <select name="lines[{{ $i }}][account_id]" class="form-select form-select-sm account-select" required>
                                                    <option value="">— Select Account —</option>
                                                    @foreach($accounts as $acc)
                                                        <option value="{{ $acc->id }}" {{ $line['account_id'] == $acc->id ? 'selected' : '' }}>
                                                            {{ $acc->code }} — {{ $acc->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td><input type="text" name="lines[{{ $i }}][description]" class="form-control form-control-sm" value="{{ $line['description'] ?? '' }}"></td>
                                            <td><input type="number" name="lines[{{ $i }}][debit]" class="form-control form-control-sm text-end debit-input" step="0.01" min="0" value="{{ $line['debit'] ?? '0.00' }}" oninput="recalcTotals()"></td>
                                            <td><input type="number" name="lines[{{ $i }}][credit]" class="form-control form-control-sm text-end credit-input" step="0.01" min="0" value="{{ $line['credit'] ?? '0.00' }}" oninput="recalcTotals()"></td>
                                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="fa-solid fa-times"></i></button></td>
                                        </tr>
                                        @endforeach
                                    @else
                                        <tr class="line-row">
                                            <td><select name="lines[0][account_id]" class="form-select form-select-sm account-select" required><option value="">— Select Account —</option>@foreach($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>@endforeach</select></td>
                                            <td><input type="text" name="lines[0][description]" class="form-control form-control-sm" placeholder="Line narration..."></td>
                                            <td><input type="number" name="lines[0][debit]" class="form-control form-control-sm text-end debit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
                                            <td><input type="number" name="lines[0][credit]" class="form-control form-control-sm text-end credit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
                                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="fa-solid fa-times"></i></button></td>
                                        </tr>
                                        <tr class="line-row">
                                            <td><select name="lines[1][account_id]" class="form-select form-select-sm account-select" required><option value="">— Select Account —</option>@foreach($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>@endforeach</select></td>
                                            <td><input type="text" name="lines[1][description]" class="form-control form-control-sm" placeholder="Line narration..."></td>
                                            <td><input type="number" name="lines[1][debit]" class="form-control form-control-sm text-end debit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
                                            <td><input type="number" name="lines[1][credit]" class="form-control form-control-sm text-end credit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
                                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="fa-solid fa-times"></i></button></td>
                                        </tr>
                                    @endif
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="2" class="text-end pe-3">Totals:</td>
                                        <td class="text-end"><span id="totalDebit">0.00</span></td>
                                        <td class="text-end"><span id="totalCredit">0.00</span></td>
                                        <td></td>
                                    </tr>
                                    <tr id="balanceRow">
                                        <td colspan="5" class="text-center" id="balanceMsg"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-lg px-5" style="background:#7c3aed;color:#fff" id="submitBtn">
                        <i class="fa-solid fa-book me-2"></i> Post Journal Entry
                    </button>
                    <a href="{{ route('erp.journal-entries.index') }}" class="btn btn-lg btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
let lineIndex = {{ old('lines') ? count(old('lines')) : 2 }};

const accountOptions = `@foreach($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->code }} — {{ addslashes($acc->name) }}</option>@endforeach`;

// Custom Select2 matcher: search by account code OR account name (contains)
function accountMatcher(params, data) {
    if ($.trim(params.term) === '') { return data; }
    var term = params.term.toLowerCase();
    if (data.text.toLowerCase().indexOf(term) !== -1) { return data; }
    return null;
}

$(document).ready(function () {
    // Initialize Select2 on existing fields
    $('.account-select').select2({
        theme: 'bootstrap-5',
        width: '100%',
        matcher: accountMatcher,
        minimumResultsForSearch: 0
    });

    document.getElementById('addLineBtn').addEventListener('click', function() {
        const tbody = document.getElementById('linesBody');
        const row = document.createElement('tr');
        row.className = 'line-row';
        row.innerHTML = `
            <td><select name="lines[\${lineIndex}][account_id]" class="form-select form-select-sm account-select" required>
                <option value="">— Select Account —</option>\${accountOptions}
            </select></td>
            <td><input type="text" name="lines[\${lineIndex}][description]" class="form-control form-control-sm" placeholder="Line narration..."></td>
            <td><input type="number" name="lines[\${lineIndex}][debit]" class="form-control form-control-sm text-end debit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
            <td><input type="number" name="lines[\${lineIndex}][credit]" class="form-control form-control-sm text-end credit-input" step="0.01" min="0" value="0.00" oninput="recalcTotals()"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="fa-solid fa-times"></i></button></td>
        `;
        tbody.appendChild(row);

        // Initialize Select2 on the newly added row
        $(row).find('.account-select').select2({
            theme: 'bootstrap-5',
            width: '100%',
            matcher: accountMatcher,
            minimumResultsForSearch: 0
        });

        lineIndex++;
        recalcTotals();
    });

    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-line')) {
            const rows = document.querySelectorAll('.line-row');
            if (rows.length <= 2) { alert('A journal entry requires at least 2 lines.'); return; }
            e.target.closest('tr').remove();
            recalcTotals();
        }
    });

    recalcTotals();
});

function recalcTotals() {
    let debit = 0, credit = 0;
    document.querySelectorAll('.debit-input').forEach(i => debit += parseFloat(i.value) || 0);
    document.querySelectorAll('.credit-input').forEach(i => credit += parseFloat(i.value) || 0);
    document.getElementById('totalDebit').textContent = debit.toFixed(2);
    document.getElementById('totalCredit').textContent = credit.toFixed(2);
    const diff = Math.abs(debit - credit);
    const msgEl = document.getElementById('balanceMsg');
    const submitBtn = document.getElementById('submitBtn');
    if (diff < 0.01 && debit > 0) {
        msgEl.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Balanced ✓</span>';
        submitBtn.disabled = false;
    } else {
        msgEl.innerHTML = `<span class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>Out of balance by \${diff.toFixed(2)}</span>`;
        submitBtn.disabled = true;
    }
}
</script>
@endpush
@endsection
