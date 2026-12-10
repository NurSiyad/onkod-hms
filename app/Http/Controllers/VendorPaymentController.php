<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VendorPayment;
use App\Models\Vendor;
use App\Models\PurchaseInvoice;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Services\FinancialBalanceService;
use Illuminate\Support\Facades\DB;

class VendorPaymentController extends Controller
{
    public function index()
    {
        $payments = VendorPayment::with(['vendor', 'invoice', 'creator'])->latest()->get();
        $total    = $payments->sum('amount');
        return view('vendor_payments.index', compact('payments', 'total'));
    }

    public function create(Request $request)
    {
        $vendors  = Vendor::where('status', 'active')->orderBy('name')->get();
        $invoices = PurchaseInvoice::whereIn('payment_status', ['unpaid', 'partial'])
                                   ->with('vendor')->latest()->get();
        $accounts = Account::selectableActive()->get();
        $selectedVendor = $request->get('vendor_id');
        $nextSerial = VendorPayment::nextSerialNumber();
        return view('vendor_payments.create', compact('vendors', 'invoices', 'accounts', 'selectedVendor', 'nextSerial'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'serial_number'       => 'nullable|string|max:100|unique:vendor_payments,serial_number',
            'vendor_id'           => 'required|exists:vendors,id',
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'amount'              => 'required|numeric|min:0.01',
            'payment_date'        => 'required|date',
            'payment_method'      => 'required|in:cash,bank,mobile_money,cheque',
            'account_id'          => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot be used.");
                    }
                },
            ],
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Item 21: Validate sufficient funds on payment account with pessimistic row lock
                FinancialBalanceService::assertSufficientFunds((int)$request->account_id, (float)$request->amount);

                $payment = VendorPayment::create([
                    'serial_number'       => $request->serial_number ?: null,
                    'vendor_id'           => $request->vendor_id,
                    'purchase_invoice_id' => $request->purchase_invoice_id,
                    'amount'              => $request->amount,
                    'payment_date'        => $request->payment_date,
                    'payment_method'      => $request->payment_method,
                    'account_id'          => $request->account_id,
                    'reference_number'    => $request->reference_number,
                    'notes'               => $request->notes,
                    'created_by'          => auth()->id(),
                ]);

                $this->applyInvoiceAllocation($payment, (float) $request->amount, $request->purchase_invoice_id, $request->vendor_id);

                // Reduce vendor balance
                Vendor::find($request->vendor_id)->decrement('balance_due', $request->amount);

                // Deduct from account balance (manual update before posting)
                if ($request->account_id) {
                    Account::find($request->account_id)->decrement('balance', $request->amount);
                }

                // Create a legacy AccountTransaction so that recalculateBalance() sees the deduction
                if ($request->account_id) {
                    AccountTransaction::create([
                        'account_id'     => $request->account_id,
                        'type'           => 'expense',
                        'amount'         => $request->amount,
                        'reference_type' => VendorPayment::class,
                        'reference_id'   => $payment->id,
                        'description'    => 'Vendor Payment – ' . ($request->reference_number ?? 'VP-' . $payment->id),
                        'created_by'     => auth()->id(),
                    ]);
                }

                $this->postJournal($payment, $request->account_id, (float) $request->amount, $request->payment_date, $request->reference_number);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to record payment: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('vendor_payments.index')->with('success', 'Vendor payment recorded.');
    }

    public function edit(VendorPayment $vendorPayment)
    {
        $vendors  = Vendor::where('status', 'active')->orderBy('name')->get();
        // For edit, include the current invoice even if it is already 'paid'
        $invoices = PurchaseInvoice::whereIn('payment_status', ['unpaid', 'partial'])
                    ->orWhere('id', $vendorPayment->purchase_invoice_id)
                    ->with('vendor')->latest()->get()->unique('id');
        $accounts = Account::selectableActive()->get();
        return view('vendor_payments.edit', compact('vendorPayment', 'vendors', 'invoices', 'accounts'));
    }

    public function update(Request $request, VendorPayment $vendorPayment)
    {
        $request->validate([
            'vendor_id'           => 'required|exists:vendors,id',
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'amount'              => 'required|numeric|min:0.01',
            'payment_date'        => 'required|date',
            'payment_method'      => 'required|in:cash,bank,mobile_money,cheque',
            'account_id'          => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot be used.");
                    }
                },
            ],
        ]);

        try {
            DB::transaction(function () use ($request, $vendorPayment) {
                // Item 21: Validate sufficient funds on edit, accounting for reversal of old payment
                FinancialBalanceService::assertSufficientFundsForEdit(
                    newAccountId: (int)$request->account_id,
                    requiredAmount: (float)$request->amount,
                    oldAccountId: (int)$vendorPayment->account_id,
                    oldAmount: (float)$vendorPayment->amount
                );

                // ── STEP 1: Reverse old payment ───────────────────────────────────
                $this->reversePayment($vendorPayment);

                // ── STEP 2: Persist updated payment record ────────────────────────
                $vendorPayment->update([
                    'vendor_id'           => $request->vendor_id,
                    'purchase_invoice_id' => $request->purchase_invoice_id,
                    'amount'              => $request->amount,
                    'payment_date'        => $request->payment_date,
                    'payment_method'      => $request->payment_method,
                    'account_id'          => $request->account_id,
                    'reference_number'    => $request->reference_number,
                    'notes'               => $request->notes,
                    'allocated_invoices'  => null,
                ]);

                // ── STEP 3: Apply new invoice allocation ──────────────────────────
                $this->applyInvoiceAllocation($vendorPayment, (float) $request->amount, $request->purchase_invoice_id, $request->vendor_id);

                // ── STEP 4: Reduce vendor balance with new amount ─────────────────
                Vendor::find($request->vendor_id)->decrement('balance_due', $request->amount);

                // ── STEP 5: Deduct from new source account ────────────────────────
                if ($request->account_id) {
                    Account::find($request->account_id)->decrement('balance', $request->amount);
                }

                // ── STEP 6: Create AccountTransaction for the new account ─────────
                if ($request->account_id) {
                    AccountTransaction::create([
                        'account_id'     => $request->account_id,
                        'type'           => 'expense',
                        'amount'         => $request->amount,
                        'reference_type' => VendorPayment::class,
                        'reference_id'   => $vendorPayment->id,
                        'description'    => 'Vendor Payment – ' . ($request->reference_number ?? 'VP-' . $vendorPayment->id),
                        'created_by'     => auth()->id(),
                    ]);
                }

                // ── STEP 7: Post new journal entry ────────────────────────────────
                $this->postJournal($vendorPayment, $request->account_id, (float) $request->amount, $request->payment_date, $request->reference_number);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('vendor_payments.index')->with('success', 'Vendor payment updated successfully.');
    }

    public function destroy(VendorPayment $vendorPayment)
    {
        DB::transaction(function () use ($vendorPayment) {
            $this->reversePayment($vendorPayment);
            $vendorPayment->delete();
        });

        return redirect()->route('vendor_payments.index')->with('success', 'Payment deleted and balances reversed.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Apply payment amount to one invoice (manual) or FIFO across outstanding invoices.
     * Uses recalculatePaymentStatus() after each change so status is always accurate.
     */
    private function applyInvoiceAllocation(VendorPayment $payment, float $amount, ?int $invoiceId, int $vendorId): void
    {
        $allocatedInvoices = [];

        if ($invoiceId) {
            $invoice = PurchaseInvoice::find($invoiceId);
            if ($invoice) {
                $invoice->paid_amount += $amount;
                if ($invoice->paid_amount > $invoice->total) {
                    $invoice->paid_amount = $invoice->total;
                }
                $invoice->payment_status = $invoice->recalculatePaymentStatus();
                $invoice->save();
                $allocatedInvoices[] = $invoice->invoice_number;
            }
        } else {
            $remaining   = $amount;
            $outstanding = PurchaseInvoice::where('vendor_id', $vendorId)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->orderBy('invoice_date', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($outstanding as $inv) {
                if ($remaining <= 0) break;
                $due      = max(0, $inv->total - $inv->paid_amount);
                if ($due <= 0) continue;
                $allocate = min($due, $remaining);
                $inv->paid_amount += $allocate;
                $remaining -= $allocate;
                $inv->payment_status = $inv->recalculatePaymentStatus();
                $inv->save();
                $allocatedInvoices[] = $inv->invoice_number;
            }
        }

        if (!empty($allocatedInvoices)) {
            $payment->allocated_invoices = implode(', ', $allocatedInvoices);
            $payment->saveQuietly();
        }
    }

    /**
     * Reverse all side-effects of a payment: invoice paid_amount, vendor balance,
     * AccountTransaction, and ERP journal entries.
     * Used by both update() and destroy() to avoid code duplication.
     */
    private function reversePayment(VendorPayment $vendorPayment): void
    {
        // 1. Reverse invoice paid_amount and recalculate payment_status
        if ($vendorPayment->purchase_invoice_id) {
            $invoice = PurchaseInvoice::find($vendorPayment->purchase_invoice_id);
            if ($invoice) {
                $invoice->paid_amount    = max(0, $invoice->paid_amount - $vendorPayment->amount);
                $invoice->payment_status = $invoice->recalculatePaymentStatus();
                $invoice->save();
            }
        } else {
            $toReverse    = $vendorPayment->amount;
            $paidInvoices = PurchaseInvoice::where('vendor_id', $vendorPayment->vendor_id)
                ->where('paid_amount', '>', 0)
                ->orderBy('invoice_date', 'desc')
                ->orderBy('id', 'desc')
                ->get();
            foreach ($paidInvoices as $inv) {
                if ($toReverse <= 0) break;
                $deduct = min($inv->paid_amount, $toReverse);
                $inv->paid_amount -= $deduct;
                $toReverse        -= $deduct;
                $inv->payment_status = $inv->recalculatePaymentStatus();
                $inv->save();
            }
        }

        // 2. Restore vendor balance
        Vendor::find($vendorPayment->vendor_id)?->increment('balance_due', $vendorPayment->amount);

        // 3. Delete the legacy AccountTransaction so recalculateBalance() reads a clean state
        if ($vendorPayment->account_id) {
            AccountTransaction::where('reference_type', VendorPayment::class)
                ->where('reference_id', $vendorPayment->id)
                ->delete();
        }

        // 4. Reverse the ERP journal entries (each line deletion triggers recalculateBalance())
        // Item 22: First look for entries posted under the isolated 'vendor_payment' source module.
        $journalEntries = ErpJournalEntry::where('source_module', 'vendor_payment')
            ->where('source_id', $vendorPayment->id)
            ->get();

        // If no 'vendor_payment' entries exist, check for legacy entries posted under 'procurement'.
        // To prevent colliding with Purchase Invoices, Vendor Opening Balances, or Supplier Returns
        // that share the same source_id, we strictly validate that the entry unambiguously
        // belongs to this Vendor Payment:
        //  - Must match the historical description signature: starts with 'Vendor Payment'
        //  - Must NOT contain conflicting signatures ('Purchase Invoice', 'Opening Balance', 'Supplier Return')
        //  - Must match the payment amount across journal lines
        if ($journalEntries->isEmpty()) {
            $legacyEntries = ErpJournalEntry::where('source_module', 'procurement')
                ->where('source_id', $vendorPayment->id)
                ->where(function ($q) {
                    $q->where('description', 'like', 'Vendor Payment – Ref:%')
                      ->orWhere('description', 'like', 'Vendor Payment - Ref:%')
                      ->orWhere('description', 'like', 'Vendor Payment%');
                })
                ->get();

            $validatedLegacyEntries = collect();
            foreach ($legacyEntries as $candidate) {
                $desc = $candidate->description ?? '';
                if (stripos($desc, 'Purchase Invoice') !== false ||
                    stripos($desc, 'Opening Balance') !== false ||
                    stripos($desc, 'Supplier Return') !== false) {
                    continue; // Skip colliding non-payment entries
                }

                $lineTotal = (float) $candidate->lines()->sum('debit');
                if (abs($lineTotal - (float) $vendorPayment->amount) <= 0.01) {
                    $validatedLegacyEntries->push($candidate);
                } else {
                    \Illuminate\Support\Facades\Log::warning(
                        "Ambiguous legacy journal entry #{$candidate->id} for VendorPayment #{$vendorPayment->id}: amount mismatch ({$lineTotal} vs {$vendorPayment->amount}). Left untouched."
                    );
                }
            }

            $journalEntries = $validatedLegacyEntries;
        }

        foreach ($journalEntries as $entry) {
            foreach ($entry->lines as $line) {
                $line->delete();
            }
            $entry->delete();
        }


    }

    /**
     * Post a balanced Dr Accounts Payable / Cr Cash-Bank journal entry for a payment.
     */
    private function postJournal(VendorPayment $payment, int $accountId, float $amount, string $date, ?string $ref): void
    {
        $apAccount       = Account::withoutGlobalScope('payment_methods_only')->where('code', '201000')->first();
        $cashBankAccount = Account::withoutGlobalScope('payment_methods_only')->find($accountId);

        if ($apAccount && $cashBankAccount) {
            $postingEngine = new \App\Services\FinancialPostingEngine();
            $postingEngine->post(
                $date,
                'Vendor Payment – Ref: ' . ($ref ?? 'N/A'),
                'vendor_payment',  // Item 22 fix: isolated from 'procurement' (Purchase Invoice / OPB) namespace
                $payment->id,
                $ref,
                [
                    [
                        'account_id'  => $apAccount->id,
                        'debit'       => $amount,
                        'credit'      => 0.00,
                        'description' => 'Debit Accounts Payable for payment to vendor',
                    ],
                    [
                        'account_id'  => $cashBankAccount->id,
                        'debit'       => 0.00,
                        'credit'      => $amount,
                        'description' => 'Credit asset account for payment to vendor',
                    ],
                ],
                auth()->id()
            );


        }
    }
}
