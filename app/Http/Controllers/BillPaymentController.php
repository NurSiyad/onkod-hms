<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Models\TransactionLog;
use App\Services\FinancialBalanceService;
use Illuminate\Support\Facades\DB;

class BillPaymentController extends Controller
{
    /**
     * Show edit form for an individual payment transaction.
     */
    public function edit(Bill $bill, AccountTransaction $transaction)
    {
        if (in_array($bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
            return redirect()->route('bills.show', $bill)->with('error', "Payments for {$bill->payment_status} bills cannot be modified.");
        }

        if ($transaction->reference_type !== Bill::class || (int)$transaction->reference_id !== (int)$bill->id) {
            abort(404, 'Payment transaction does not belong to this bill.');
        }

        $otherPayments = AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->where('id', '!=', $transaction->id)
            ->sum('amount');

        $capTotal   = $bill->is_insured ? (float)$bill->patient_copay : (float)$bill->total;
        $maxAllowed = max(0.00, round($capTotal - (float)$otherPayments, 2));
        $accounts   = Account::selectableActive()->orderBy('name')->get();

        // Extract any notes in parentheses from the description
        $notes = '';
        if (preg_match('/\((.+)\)$/', $transaction->description, $matches)) {
            $notes = $matches[1];
        }

        return view('bills.payment_edit', compact('bill', 'transaction', 'accounts', 'maxAllowed', 'notes'));
    }

    /**
     * Update an individual payment transaction and synchronize accounting.
     */
    public function update(Request $request, Bill $bill, AccountTransaction $transaction)
    {
        if (in_array($bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
            return redirect()->route('bills.show', $bill)->with('error', "Payments for {$bill->payment_status} bills cannot be modified.");
        }

        if ($transaction->reference_type !== Bill::class || (int)$transaction->reference_id !== (int)$bill->id) {
            abort(404, 'Payment transaction does not belong to this bill.');
        }

        $otherPayments = (float) AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->where('id', '!=', $transaction->id)
            ->sum('amount');

        $capTotal          = $bill->is_insured ? (float)$bill->patient_copay : (float)$bill->total;
        $remainingCapacity = round($capTotal - $otherPayments, 2);

        if ($remainingCapacity <= 0) {
            $capLabel = $bill->is_insured ? 'allocated patient copay ($' . number_format((float)$bill->patient_copay, 2) . ')' : 'bill total ($' . number_format((float)$bill->total, 2) . ')';
            return back()->withInput()->with('error', 'Cannot update payment: Other recorded payments already fully cover the ' . $capLabel . '. Please delete this transaction instead.');
        }

        $maxMsg = $bill->is_insured
            ? 'Payment amount cannot exceed the remaining patient responsibility for this bill ($' . number_format($remainingCapacity, 2) . '). The remaining balance belongs to the insurer.'
            : 'Payment amount cannot exceed the remaining capacity for this bill ($' . number_format($remainingCapacity, 2) . ').';

        $request->validate([
            'rv_number'      => 'required|string|max:100|unique:account_transactions,rv_number,' . $transaction->id,
            'amount'         => 'required|numeric|min:0.01|max:' . number_format($remainingCapacity, 2, '.', ''),
            'account_id'     => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected destination account is {$acc->status} and cannot accept payments.");
                    }
                },
            ],
            'payment_date'   => 'required|date',
            'notes'          => 'nullable|string',
        ], [
            'rv_number.required' => 'RV Number is mandatory.',
            'rv_number.unique'   => 'The RV Number "' . $request->rv_number . '" is already in use by another payment record.',
            'amount.max'         => $maxMsg,
        ]);

        try {
            DB::transaction(function () use ($request, $bill, $transaction) {
                // Item 14 Concurrency Safeguard: Lock bill and revalidate maximum allowable payment
                $lockedBill = Bill::with('insuranceClaim')->where('id', $bill->id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedBill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'payment' => "Payments for {$lockedBill->payment_status} bills cannot be modified.",
                    ]);
                }

                $oldTxValue   = $transaction->toArray();
                $oldBillValue = $lockedBill->toArray();

                $oldAmount    = (float) $transaction->amount;
                $oldAccountId = (int) $transaction->account_id;
                $newAmount    = (float) $request->amount;
                $newAccountId = (int) $request->account_id;

                $otherPayments = (float) AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->where('id', '!=', $transaction->id)
                    ->sum('amount');

                $lockedCapTotal   = $lockedBill->is_insured ? (float)$lockedBill->patient_copay : (float)$lockedBill->total;
                $authoritativeMax = round($lockedCapTotal - $otherPayments, 2);

                if ($authoritativeMax <= 0 || $newAmount > ($authoritativeMax + 0.005)) {
                    $exceedMsg = $lockedBill->is_insured
                        ? "Payment amount (\$" . number_format($newAmount, 2) . ") exceeds the remaining patient responsibility (\$" . number_format(max(0, $authoritativeMax), 2) . "). The remaining balance belongs to the insurer."
                        : "Payment amount (\$" . number_format($newAmount, 2) . ") exceeds the maximum allowable payment for this bill (\$" . number_format(max(0, $authoritativeMax), 2) . "). The bill charges may have been modified concurrently.";
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => $authoritativeMax <= 0
                            ? "Cannot update payment: Other recorded payments already fully cover the allowed patient responsibility. Please delete this transaction instead."
                            : $exceedMsg,
                    ]);
                }

                // Item 21: If reducing receipt or switching accounts, assert old account won't be overdrafted
                if ($oldAccountId === $newAccountId) {
                    $diff = $newAmount - $oldAmount;
                    if ($diff < 0) {
                        FinancialBalanceService::assertSufficientFunds($newAccountId, abs($diff));
                    }
                } else {
                    FinancialBalanceService::assertSufficientFunds($oldAccountId, $oldAmount);
                }

                // 1. Synchronize account balances
                if ($oldAccountId === $newAccountId) {
                    $diff = $newAmount - $oldAmount;
                    if ($diff != 0) {
                        $acc = Account::find($newAccountId);
                        if ($acc) {
                            $acc->increment('balance', $diff);
                        }
                    }
                } else {
                    $oldAcc = Account::find($oldAccountId);
                    if ($oldAcc) {
                        $oldAcc->decrement('balance', $oldAmount);
                    }
                    $newAcc = Account::find($newAccountId);
                    if ($newAcc) {
                        $newAcc->increment('balance', $newAmount);
                    }
                }

                // 2. Update the AccountTransaction record
                $paymentDate = \Carbon\Carbon::parse($request->payment_date);
                if ($transaction->created_at) {
                    $paymentDate->setTime($transaction->created_at->hour, $transaction->created_at->minute, $transaction->created_at->second);
                }

                $transaction->account_id  = $newAccountId;
                $transaction->amount      = $newAmount;
                $transaction->rv_number   = trim($request->rv_number);
                $transaction->description = 'Payment Received for Bill: ' . $lockedBill->bill_number . ($request->notes ? ' (' . $request->notes . ')' : '');
                $transaction->created_at  = $paymentDate;
                $transaction->save();

                // 3. Recalculate bill total paid and status
                $newBillPaid = (float) AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->sum('amount');

                $newStatus = $lockedBill->resolveSettlementStatus($newBillPaid);

                $lockedBill->update([
                    'paid_amount'    => $newBillPaid,
                    'payment_status' => $newStatus,
                    'account_id'     => $newAccountId,
                ]);

                // 4. Audit Log
                TransactionLog::create([
                    'model_type' => AccountTransaction::class,
                    'model_id'   => $transaction->id,
                    'old_value'  => $oldTxValue,
                    'new_value'  => $transaction->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);

                TransactionLog::create([
                    'model_type' => Bill::class,
                    'model_id'   => $lockedBill->id,
                    'old_value'  => $oldBillValue,
                    'new_value'  => $lockedBill->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('bills.show', $bill)->with('success', 'Payment transaction updated successfully.');
    }

    /**
     * Delete an individual payment transaction and safely reverse accounting.
     */
    public function destroy(Bill $bill, AccountTransaction $transaction)
    {
        if (in_array($bill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
            return redirect()->route('bills.show', $bill)->with('error', "Payments for {$bill->payment_status} bills cannot be deleted.");
        }

        if ($transaction->reference_type !== Bill::class || (int)$transaction->reference_id !== (int)$bill->id) {
            abort(404, 'Payment transaction does not belong to this bill.');
        }

        try {
            DB::transaction(function () use ($bill, $transaction) {
                // Item 14 Concurrency Safeguard: Lock bill row first to preserve canonical lock ordering
                $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedBill->payment_status, ['pending_approval', 'cancelled', 'rejected'])) {
                    throw new \RuntimeException("Payments for {$lockedBill->payment_status} bills cannot be deleted.");
                }

                // Lock the payment transaction being deleted
                $lockedTx = AccountTransaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();
                if ($lockedTx->reference_type !== Bill::class || (int)$lockedTx->reference_id !== (int)$lockedBill->id) {
                    throw new \RuntimeException('Payment transaction ownership mismatch during lock acquisition.');
                }

                // Item 21: Check that reversing this receipt does not overdraft the account
                FinancialBalanceService::assertSufficientFunds((int)$lockedTx->account_id, (float)$lockedTx->amount);

                // Lock physical account
                $account = Account::where('id', $lockedTx->account_id)->lockForUpdate()->firstOrFail();

                // 1. Resolve exact matching General Ledger journal entry (with strict fail-closed validation)
                $journalEntry = $this->resolveJournalEntryForDeletion($lockedBill, $lockedTx);
                $deletedJournalId = null;

                if ($journalEntry) {
                    $deletedJournalId = $journalEntry->id;
                    // Delete cascading lines then journal header
                    $journalEntry->lines()->delete();
                    $journalEntry->delete();
                }

                $oldTxValue   = $lockedTx->toArray();
                $oldBillValue = $lockedBill->toArray();
                $deletedTxId  = $lockedTx->id;
                $deletedRv    = $lockedTx->rv_number;
                $deletedAmt   = (float)$lockedTx->amount;

                // 2. Decrement physical treasury balance
                $account->decrement('balance', $deletedAmt);

                // 3. Hard-delete the specific transaction row
                $lockedTx->delete();

                // 4. Recalculate bill paid amount and status from remaining transactions
                $newBillPaid = (float) AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->sum('amount');

                $lockedBill->load('insuranceClaim');
                $newStatus = $lockedBill->resolveSettlementStatus($newBillPaid);

                $lastRemainingTx = AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $lockedBill->id)
                    ->latest()
                    ->first();

                // 5. Update Bill quietly to suppress AccountingObserver from generating an unwanted reversal journal entry
                $lockedBill->paid_amount    = $newBillPaid;
                $lockedBill->payment_status = $newStatus;
                $lockedBill->account_id     = $lastRemainingTx ? $lastRemainingTx->account_id : null;
                $lockedBill->payment_method = $lastRemainingTx ? $lockedBill->payment_method : null;
                $lockedBill->saveQuietly();

                // 6. Audit Log
                TransactionLog::create([
                    'model_type' => AccountTransaction::class,
                    'model_id'   => $deletedTxId,
                    'old_value'  => array_merge($oldTxValue, [
                        'deleted_journal_entry_id' => $deletedJournalId,
                        'rv_number'                => $deletedRv,
                        'amount'                   => $deletedAmt,
                        'bill_id'                  => $lockedBill->id,
                        'bill_number'              => $lockedBill->bill_number,
                    ]),
                    'new_value'  => null,
                    'edited_by'  => auth()->id(),
                ]);

                TransactionLog::create([
                    'model_type' => Bill::class,
                    'model_id'   => $lockedBill->id,
                    'old_value'  => $oldBillValue,
                    'new_value'  => $lockedBill->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('bills.show', $bill)->with('success', 'Payment transaction deleted and balances updated successfully.');
    }

    /**
     * Resolves the exact ErpJournalEntry for a payment transaction under strict bijection / fail-closed rules.
     *
     * @param Bill $bill
     * @param AccountTransaction $transaction
     * @return ErpJournalEntry|null
     * @throws \RuntimeException
     */
    private function resolveJournalEntryForDeletion(Bill $bill, AccountTransaction $transaction): ?ErpJournalEntry
    {
        // Path 1: Direct modern foreign key association
        if (!empty($transaction->journal_entry_id)) {
            $entry = ErpJournalEntry::where('id', $transaction->journal_entry_id)->lockForUpdate()->first();
            if ($entry) {
                return $entry;
            }
            // If the foreign key pointed to an entry that no longer exists in the GL:
            // The journal voucher was already deleted or purged. Return null so the transaction can be cleanly deleted.
            return null;
        }

        // Path 2: Legacy record handling (journal_entry_id is NULL)
        // Retrieve all billing_payment journal entries associated with this bill
        $allBillJournals = ErpJournalEntry::where('source_module', 'billing_payment')
            ->where('source_id', $bill->id)
            ->with('lines')
            ->lockForUpdate()
            ->get();

        // If no billing_payment journal entries exist on this bill at all,
        // it is conclusively proven to be a pre-ERP legacy record (created before financial GL posting).
        if ($allBillJournals->isEmpty()) {
            return null;
        }

        // Filter out journal entries that are already explicitly linked to other active payment transactions
        $claimedJournalIds = AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->where('id', '!=', $transaction->id)
            ->whereNotNull('journal_entry_id')
            ->pluck('journal_entry_id')
            ->filter()
            ->all();

        $availableJournals = $allBillJournals->reject(function ($j) use ($claimedJournalIds) {
            return in_array($j->id, $claimedJournalIds);
        });

        // Match candidates by exact amount and cash/bank account in debit line
        $matchingCandidates = $availableJournals->filter(function ($j) use ($transaction) {
            $hasMatchingDebit = false;
            foreach ($j->lines as $line) {
                if ((int)$line->account_id === (int)$transaction->account_id
                    && abs((float)$line->debit - (float)$transaction->amount) < 0.005) {
                    $hasMatchingDebit = true;
                    break;
                }
            }
            return $hasMatchingDebit;
        });

        // Retrieve all payments on this bill that share the exact same amount and account
        $identicalPayments = AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->where('account_id', $transaction->account_id)
            ->whereRaw('ABS(amount - ?) < 0.005', [$transaction->amount])
            ->get();

        // Fail-closed rule 1: Multiple matching journal entries found
        if ($matchingCandidates->count() > 1) {
            throw new \RuntimeException(
                "Ambiguous GL Journal Entry: Found {$matchingCandidates->count()} matching journal vouchers for payment " .
                ($transaction->rv_number ? "RV#{$transaction->rv_number}" : "#{$transaction->id}") .
                " (\${$transaction->amount}) on Bill {$bill->bill_number}. Deletion aborted to protect General Ledger integrity. Please contact Finance for manual reconciliation."
            );
        }

        // Fail-closed rule 2: Exactly 1 journal matches, but multiple identical transactions exist on this bill
        if ($matchingCandidates->count() === 1 && $identicalPayments->count() > 1) {
            throw new \RuntimeException(
                "Ambiguous Association: Found {$identicalPayments->count()} identical payment transactions of \${$transaction->amount} on Bill {$bill->bill_number}, but only 1 matching GL journal entry. Deletion aborted to prevent ledger discrepancies. Please contact Finance."
            );
        }

        // Fail-closed rule 3: Journal entries exist for this bill, but 0 match this payment's amount and account
        if ($matchingCandidates->count() === 0) {
            throw new \RuntimeException(
                "Accounting Inconsistency: Billing payment journal entries exist for Bill {$bill->bill_number}, but none match payment " .
                ($transaction->rv_number ? "RV#{$transaction->rv_number}" : "#{$transaction->id}") .
                " (\${$transaction->amount}, Account #{$transaction->account_id}). Deletion aborted to prevent ledger discrepancy. Please consult Finance."
            );
        }

        // Exact 1-to-1 provably unique match
        return $matchingCandidates->first();
    }
}
