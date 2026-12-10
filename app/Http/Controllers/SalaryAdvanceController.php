<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SalaryAdvance;
use App\Models\Staff;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Services\FinancialBalanceService;
use App\Services\FinancialPostingEngine;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class SalaryAdvanceController extends Controller
{
    public function index()
    {
        $advances = SalaryAdvance::with(['staff.department', 'approver'])->latest()->get();
        $stats = [
            'pending'      => SalaryAdvance::where('status', 'pending')->count(),
            'approved'     => SalaryAdvance::where('status', 'approved')->count(),
            'recovered'    => SalaryAdvance::where('status', 'recovered')->count(),
            'total_amount' => SalaryAdvance::where('status', 'approved')->sum('amount'),
        ];

        // All COA-Only General Ledger accounts (for Advance Asset Account selection)
        $assetAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->orderBy('code')
            ->get();

        // Cash / Bank / E-Dahab accounts (Source of funds – Credit side)
        $sourceAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where(function ($q) {
                $q->where('account_type', 'asset')
                  ->orWhere('type', 'asset');
            })
            ->selectableActive()
            ->whereIn('code', ['101001', '101002', '101003', '101004', '101005'])
            ->orderBy('code')
            ->get();

        // Fallback: if no source accounts found with specific codes, use all asset accounts
        if ($sourceAccounts->isEmpty()) {
            $sourceAccounts = $assetAccounts;
        }

        return view('hrm.advances.index', compact('advances', 'stats', 'assetAccounts', 'sourceAccounts'));
    }

    public function create()
    {
        $staffList = Staff::where('status', 1)->orderBy('first_name')->get();
        return view('hrm.advances.create', compact('staffList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'staff_id'         => 'required|exists:staff,id',
            'amount'           => 'required|numeric|min:1',
            'request_date'     => 'required|date',
            'reason'           => 'required|string|min:5',
            'repayment_months' => 'required|integer|min:1|max:24',
        ]);

        SalaryAdvance::create([
            'staff_id'         => $request->staff_id,
            'amount'           => $request->amount,
            'request_date'     => $request->request_date,
            'reason'           => $request->reason,
            'repayment_months' => $request->repayment_months,
            'status'           => 'pending',
        ]);

        return redirect()->route('advances.index')->with('success', 'Salary advance request submitted.');
    }

    public function edit(SalaryAdvance $advance)
    {
        // Pending advances: existing form, no account selectors
        if ($advance->status === 'pending') {
            $staffList = Staff::where('status', 1)->orderBy('first_name')->get();
            return view('hrm.advances.edit', compact('advance', 'staffList'));
        }

        // Approved advance with zero recovery: allow correcting accounts and amount
        if ($advance->status === 'approved' && (float) $advance->recovered_amount === 0.0) {
            if (!auth()->user()->isRootAdmin()
                && !auth()->user()->hasPermission('advances.approve')
                && !auth()->user()->hasPermission('hrm.approve')
                && !auth()->user()->hasPermission('hrm.manage')
            ) {
                abort(403, 'You do not have permission to edit approved salary advances.');
            }

            $staffList = Staff::where('status', 1)->orderBy('first_name')->get();

            // Source accounts (Cash / Bank / E-Dahab — non-COA payment accounts)
            $sourceAccounts = Account::withoutGlobalScope('payment_methods_only')
                ->where('is_coa_only', false)
                ->selectableActive()
                ->orderBy('name')
                ->get();

            // Advance asset accounts (COA-only — Debit side receivable)
            $assetAccounts = Account::withoutGlobalScope('payment_methods_only')
                ->where('is_coa_only', true)
                ->selectableActive()
                ->orderBy('code')
                ->get();

            $isApprovedEdit = true;
            return view('hrm.advances.edit', compact(
                'advance', 'staffList', 'sourceAccounts', 'assetAccounts', 'isApprovedEdit'
            ));
        }

        // All other states: descriptive block message
        $reason = match ($advance->status) {
            'approved'  => 'This advance has repayments in progress. Account and amount changes are locked once repayment starts.',
            'recovered' => 'This advance is fully recovered and cannot be edited.',
            'rejected'  => 'Rejected advances cannot be edited.',
            default     => 'This advance cannot be edited in its current state.',
        };
        return redirect()->route('advances.index')->with('error', $reason);
    }

    public function update(Request $request, SalaryAdvance $advance)
    {
        // ── PENDING PATH (existing behavior — unchanged) ──────────────────────────
        if ($advance->status === 'pending') {
            $request->validate([
                'staff_id'         => 'required|exists:staff,id',
                'amount'           => 'required|numeric|min:1',
                'request_date'     => 'required|date',
                'reason'           => 'required|string|min:5',
                'repayment_months' => 'required|integer|min:1|max:24',
            ]);

            $advance->update([
                'staff_id'         => $request->staff_id,
                'amount'           => $request->amount,
                'request_date'     => $request->request_date,
                'reason'           => $request->reason,
                'repayment_months' => $request->repayment_months,
            ]);

            return redirect()->route('advances.index')->with('success', 'Salary advance request updated successfully.');
        }

        // ── APPROVED PATH — Item 25: correct accounts and amount before repayment ──
        if ($advance->status === 'approved' && (float) $advance->recovered_amount === 0.0) {
            if (!auth()->user()->isRootAdmin()
                && !auth()->user()->hasPermission('advances.approve')
                && !auth()->user()->hasPermission('hrm.approve')
                && !auth()->user()->hasPermission('hrm.manage')
            ) {
                abort(403, 'You do not have permission to edit approved salary advances.');
            }

            $request->validate([
                'account_id'         => [
                    'required',
                    'exists:accounts,id',
                    function ($attribute, $value, $fail) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected source account is {$acc->status} and cannot be used.");
                        }
                    },
                ],
                'advance_account_id' => [
                    'required',
                    'exists:accounts,id',
                    function ($attribute, $value, $fail) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected advance asset account is {$acc->status} and cannot be used.");
                        }
                    },
                ],
            ]);

            try {
                DB::transaction(function () use ($request, $advance) {
                    // ── 1. Re-read with exclusive lock; re-verify eligibility atomically ──
                    $locked = SalaryAdvance::where('id', $advance->id)->lockForUpdate()->first();
                    if (!$locked
                        || $locked->status !== 'approved'
                        || (float) $locked->recovered_amount > 0.0
                    ) {
                        throw new \InvalidArgumentException(
                            'This advance is no longer eligible for editing. Repayment may have started or its status changed concurrently.'
                        );
                    }

                    // ── Item 7: Lock amount and repayment_months to original approved values ──
                    // The UI sends these as hidden fields but we always use the locked DB values
                    // to prevent any tampering with approved financial amounts.
                    $newAmount          = (float) $locked->amount;
                    $newAccountId       = (int) $request->account_id;
                    $newAdvAccountId    = (int) $request->advance_account_id;
                    $oldAccountId       = $locked->account_id ? (int) $locked->account_id : null;
                    $oldAmount          = (float) $locked->amount;

                    // ── 2. Audit existing AccountTransaction records ───────────────────
                    $existingTxs = AccountTransaction::where(function ($q) {
                        $q->where('reference_type', SalaryAdvance::class)
                          ->orWhere('reference_type', 'App\\Models\\SalaryAdvance')
                          ->orWhere('reference_type', 'SalaryAdvance')
                          ->orWhere('reference_type', 'salary_advance');
                    })->where('reference_id', $locked->id)->get();

                    if ($existingTxs->count() > 1) {
                        throw new \RuntimeException(
                            'Ambiguous accounting state: ' . $existingTxs->count() . ' AccountTransaction records exist for this advance. '
                            . 'Manual reconciliation is required before editing.'
                        );
                    }

                    // ── 3. Audit existing ERP journal entries ────────────────────────
                    $existingJournals = ErpJournalEntry::where('source_module', 'salary_advance')
                        ->where('source_id', $locked->id)
                        ->get();

                    if ($existingJournals->count() > 1) {
                        throw new \RuntimeException(
                            'Ambiguous accounting state: ' . $existingJournals->count() . ' journal entries exist for this advance. '
                            . 'Manual reconciliation is required before editing.'
                        );
                    }

                    // ── 4. Determine the effective old account for the balance check ──
                    // Prefer the account from the existing AccountTransaction (authoritative);
                    // fall back to the account recorded on the advance itself.
                    $effectiveOldAccountId = $existingTxs->count() === 1
                        ? (int) $existingTxs->first()->account_id
                        : $oldAccountId;
                    $effectiveOldAmount = $existingTxs->count() === 1
                        ? (float) $existingTxs->first()->amount
                        : $oldAmount;

                    // ── 5. Capture pre-edit state in AuditLog BEFORE any write ──────
                    //    This log is INSIDE the transaction: it rolls back if anything
                    //    below fails, keeping the audit trail and financial records
                    //    consistent.  Middleware logging happens POST-response and
                    //    cannot roll back; this explicit entry is the authoritative record.
                    $existingJournal = $existingJournals->first(); // null when none exists
                    AuditLog::create([
                        'user_id'     => auth()->id(),
                        'event_type'  => 'update',
                        'module'      => 'Advances',
                        'description' => 'Salary advance #' . $locked->id . ' corrected after approval'
                                       . ' — amount changed from ' . $locked->amount
                                       . ' to ' . $request->amount . '.',
                        'old_values'  => [
                            'advance_id'       => $locked->id,
                            'amount'           => $locked->amount,
                            'repayment_months' => $locked->repayment_months,
                            'account_id'       => $effectiveOldAccountId,
                            'advance_account_id' => $locked->advance_account_id,
                            'journal_entry_id' => $existingJournal?->id,
                            'entry_number'     => $existingJournal?->entry_number,
                            'tx_count'         => $existingTxs->count(),
                        ],
                        'new_values'  => [
                            'advance_id'         => $locked->id,
                            'amount'             => $request->amount,
                            'repayment_months'   => $request->repayment_months,
                            'account_id'         => $newAccountId,
                            'advance_account_id' => $newAdvAccountId,
                        ],
                        'ip_address'  => request()->ip(),
                        'user_agent'  => request()->userAgent(),
                    ]);

                    // ── 6. Balance guard BEFORE any write ────────────────────────────
                    FinancialBalanceService::assertSufficientFundsForEdit(
                        newAccountId: $newAccountId,
                        newAmount:    $newAmount,
                        oldAccountId: $effectiveOldAccountId ?: null,
                        oldAmount:    $effectiveOldAmount,
                    );

                    // ── 6. Delete existing AccountTransaction (if one exists) ─────────
                    foreach ($existingTxs as $tx) {
                        $tx->delete();
                    }

                    // ── 7. Delete existing ERP journal entry and its lines (if one exists)
                    ErpJournalEntry::deleteSourceEntries('salary_advance', $locked->id);

                    // ── 8. Persist advance changes WITHOUT firing model events ─────────
                    // updateQuietly() suppresses Eloquent events so AccountingObserver
                    // cannot double-post the journal we are about to post ourselves.
                    $locked->updateQuietly([
                        'amount'             => $newAmount,
                        'repayment_months'   => (int) $request->repayment_months,
                        'account_id'         => $newAccountId,
                        'advance_account_id' => $newAdvAccountId,
                    ]);

                    // ── 9. Post replacement balanced journal entry ────────────────────
                    $date = $locked->approved_at
                        ? $locked->approved_at->format('Y-m-d')
                        : now()->format('Y-m-d');

                    $postingEngine = new FinancialPostingEngine();
                    $postingEngine->post(
                        date:            $date,
                        description:     "Salary Advance Approval (Amended) – Staff ID: {$locked->staff_id}",
                        sourceModule:    'salary_advance',
                        sourceId:        $locked->id,
                        referenceNumber: 'ADV-' . $locked->id,
                        lines: [
                            [
                                'account_id'  => $newAdvAccountId,
                                'debit'       => $newAmount,
                                'credit'      => 0.00,
                                'description' => "Salary Advance Asset Debit (Amended) – Staff ID: {$locked->staff_id}",
                            ],
                            [
                                'account_id'  => $newAccountId,
                                'debit'       => 0.00,
                                'credit'      => $newAmount,
                                'description' => "Salary Advance Payout Credit (Amended) – Staff ID: {$locked->staff_id}",
                            ],
                        ],
                        createdBy: auth()->id(),
                    );

                    // ── 10. Create replacement AccountTransaction ─────────────────────
                    AccountTransaction::create([
                        'account_id'     => $newAccountId,
                        'type'           => 'expense',
                        'amount'         => $newAmount,
                        'reference_type' => SalaryAdvance::class,
                        'reference_id'   => $locked->id,
                        'description'    => "Salary Advance Payout (Amended) – Staff ID: {$locked->staff_id}",
                        'created_by'     => auth()->id(),
                    ]);
                });
            } catch (\Exception $e) {
                return back()->withInput()->with('error', 'Failed to update salary advance: ' . $e->getMessage());
            }

            return redirect()->route('advances.index')
                ->with('success', 'Salary advance corrected and accounting records updated successfully.');
        }

        // ── ALL OTHER STATES: block ───────────────────────────────────────────────
        return redirect()->route('advances.index')
            ->with('error', 'Approved or processed salary advances cannot be edited in their current state.');
    }

    /**
     * Approve a salary advance after the user manually selects the Source Account and Advance Asset Account.
     * The selected accounts are persisted on the advance record so the AccountingObserver can use them
     * to post the correct double-entry journal entry.
     */
    public function approve(Request $request, SalaryAdvance $advance)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('advances.approve') && !auth()->user()->hasPermission('hrm.approve') && !auth()->user()->hasPermission('hrm.manage')) {
            abort(403, 'Unauthorized action. You do not have permission to approve salary advances.');
        }

        if ($advance->status !== 'pending') {
            return back()->with('error', 'Advance request already processed.');
        }

        $request->validate([
            'account_id'         => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected source account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'advance_account_id' => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected advance asset account is {$acc->status} and cannot be used.");
                    }
                },
            ],
        ], [
            'account_id.required'         => 'Please select the Source Account (Cash/Bank to pay from).',
            'advance_account_id.required' => 'Please select the Advance Asset Account (to record the receivable).',
        ]);

        try {
            DB::transaction(function () use ($request, $advance) {
                // Item 21: Validate sufficient funds on payment account with pessimistic row lock
                FinancialBalanceService::assertSufficientFunds((int)$request->account_id, (float)$advance->amount);

                $advance->update([
                    'status'             => 'approved',
                    'approved_by'        => auth()->id(),
                    'approved_at'        => now(),
                    'account_id'         => $request->account_id,
                    'advance_account_id' => $request->advance_account_id,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to approve salary advance: ' . $e->getMessage());
        }

        return redirect()->route('advances.index')->with('success', 'Salary advance approved and journal entry posted.');
    }

    public function reject(Request $request, SalaryAdvance $advance)
    {
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('advances.approve') && !auth()->user()->hasPermission('hrm.approve') && !auth()->user()->hasPermission('hrm.manage')) {
            abort(403, 'Unauthorized action. You do not have permission to reject salary advances.');
        }

        $request->validate(['notes' => 'nullable|string']);
        $advance->update([
            'status' => 'rejected',
            'notes'  => $request->notes,
        ]);
        return redirect()->route('advances.index')->with('success', 'Salary advance rejected.');
    }

    public function destroy(SalaryAdvance $advance)
    {
        if ($advance->status === 'approved') {
            return back()->with('error', 'Cannot delete an approved advance.');
        }
        $advance->delete();
        return redirect()->route('advances.index')->with('success', 'Advance request deleted.');
    }
}
