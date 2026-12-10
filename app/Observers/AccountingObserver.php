<?php

namespace App\Observers;

use App\Models\Bill;
use App\Models\DiscountRequest;
use App\Models\PharmacySale;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\FixedAsset;
use App\Models\InvStockMovement;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Appointment;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Models\User;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountingObserver
{
    protected FinancialPostingEngine $postingEngine;

    public function __construct()
    {
        $this->postingEngine = new FinancialPostingEngine();
    }

    private function getValidUserId(): ?int
    {
        return auth()->id() ?? User::value('id');
    }

    /**
     * Helper to retrieve account ID by code with defensive fallbacks.
     */
    private function getAccountIdByCode(string $code, string $fallbackType = 'asset'): int
    {
        $account = Account::withoutGlobalScope('payment_methods_only')
            ->where('code', $code)
            ->first();

        if ($account) {
            return $account->id;
        }

        $fallback = Account::withoutGlobalScope('payment_methods_only')
            ->where('type', $fallbackType)
            ->first();

        return $fallback ? $fallback->id : 1;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 1. BILL OBSERVER (Patient Billing & Payment)
    // ═══════════════════════════════════════════════════════════════════════
    public function billCreated(Bill $bill): void
    {
        try {
            // Do not post accounting journal while awaiting discount authorization approval or if rejected/cancelled
            if (in_array($bill->payment_status, ['pending_approval', 'rejected', 'cancelled'])) {
                return;
            }

            // 1. Check if invoice entry already exists (exclude legacy billing-tagged insurance write-offs)
            $exists = ErpJournalEntry::where('source_module', 'billing')
                ->where('source_id', $bill->id)
                ->excludingLegacyWriteOffs()
                ->exists();

            if ($exists) return;

            $total = (float) $bill->total;
            $amount = (float) $bill->amount;
            $discount = (float) $bill->discount;
            $tax = (float) $bill->tax;

            if ($total <= 0) return;

            $arAccount = $this->getAccountIdByCode('103000', 'asset'); // Accounts Receivable

            // Support user-selected discount expense account if provided on model, notes, or standard 508000
            $customDiscountAccId = $bill->discount_account_id;
            if (!$customDiscountAccId && $bill->notes) {
                $decodedNotes = json_decode($bill->notes, true);
                if (is_array($decodedNotes) && !empty($decodedNotes['discount_account_id'])) {
                    $customDiscountAccId = (int)$decodedNotes['discount_account_id'];
                }
            }

            $discountAccount = null;
            if ($customDiscountAccId) {
                $foundAcc = Account::withoutGlobalScope('payment_methods_only')
                    ->where('id', $customDiscountAccId)
                    ->where('is_coa_only', true)
                    ->first();
                if ($foundAcc) {
                    $discountAccount = $foundAcc->id;
                }
            }

            // Check standard 508000 / 420000 if not explicitly selected
            if (!$discountAccount) {
                $stdAcc = Account::withoutGlobalScope('payment_methods_only')
                    ->whereIn('code', ['508000', '420000'])
                    ->where('is_coa_only', true)
                    ->orderBy('code', 'desc')
                    ->first();
                if ($stdAcc) {
                    $discountAccount = $stdAcc->id;
                }
            }

            $taxAccount = $this->getAccountIdByCode('203000', 'liability'); // Tax Payable

            $lines = [];

            // Debit Accounts Receivable (net amount owed by patient)
            $lines[] = [
                'account_id' => $arAccount,
                'debit' => $total,
                'credit' => 0.00,
                'description' => "Accounts Receivable – Patient Bill {$bill->bill_number}"
            ];

            // Debit Sales Discount / Discount Allowed (if any)
            if ($discount > 0) {
                if (!$discountAccount) {
                    throw new \InvalidArgumentException("Cannot post billing journal entry: A valid discount account is required for patient bill {$bill->bill_number} when a discount of {$discount} is applied.");
                }

                $lines[] = [
                    'account_id' => $discountAccount,
                    'debit' => $discount,
                    'credit' => 0.00,
                    'description' => "Discount Allowed – Patient Bill {$bill->bill_number}"
                ];
            }

            // Credit Service Revenue Breakdown ($amount allocated across service revenue accounts)
            if ($amount > 0) {
                $revenueBreakdown = $this->resolveBillRevenueBreakdown($bill, $amount);
                foreach ($revenueBreakdown as $revLine) {
                    $lines[] = [
                        'account_id' => $revLine['account_id'],
                        'debit' => 0.00,
                        'credit' => $revLine['amount'],
                        'description' => "{$revLine['name']} – Patient Bill {$bill->bill_number}"
                    ];
                }
            }

            // Credit Tax (if any)
            if ($tax > 0) {
                $lines[] = [
                    'account_id' => $taxAccount,
                    'debit' => 0.00,
                    'credit' => $tax,
                    'description' => "Tax Payable – Patient Bill {$bill->bill_number}"
                ];
            }

            $date = $bill->created_at ? $bill->created_at->format('Y-m-d') : now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: "Patient Billing Invoice – {$bill->bill_number}",
                sourceModule: 'billing',
                sourceId: $bill->id,
                referenceNumber: $bill->bill_number,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );

            // 2. If bill is paid on creation, post the payment too
            $paid = (float) $bill->paid_amount;
            if ($paid > 0 && $bill->account_id) {
                $this->postBillPayment($bill, $paid, $bill->account_id, "Initial payment on Bill {$bill->bill_number}");
            }

        } catch (\Throwable $e) {
            Log::error("Failed to post bill journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function billUpdated(Bill $bill): void
    {
        try {
            // Do not post accounting journal while awaiting discount authorization approval or if rejected/cancelled
            if (in_array($bill->payment_status, ['pending_approval', 'rejected', 'cancelled'])) {
                return;
            }

            // 1. Re-post header invoice journal entry only if financial amounts, effective discount account,
            //    revenue classification, or approval status transitioned
            $curAmount   = (float)$bill->amount;
            $curDiscount = (float)$bill->discount;
            $curTax      = (float)$bill->tax;

            if ($this->shouldRebuildBillingInvoiceJournal($bill)) {
                // Delete previous billing invoice journal entry (never delete bad-debt write-offs)
                $this->deleteBillInvoiceJournals($bill->id);

                $date = $bill->bill_date ? $bill->bill_date->format('Y-m-d') : now()->format('Y-m-d');

                // Reconcile any prior approved discount_adjustment GL reclassifications before re-posting billing
                $this->reconcileDiscountAdjustments($bill, $date);

                // Recreate with updated values
                $total = (float)$bill->total;

                $arAccount = $this->getAccountIdByCode('103000', 'asset');
                $discountAccount = $this->resolveEffectiveDiscountAccountId($bill->discount_account_id, $bill->notes);
                $taxAccount = $this->getAccountIdByCode('203000', 'liability');

                $lines = [];
                if ($total > 0) {
                    $lines[] = [
                        'account_id' => $arAccount,
                        'debit' => $total,
                        'credit' => 0.00,
                        'description' => "Accounts Receivable (Updated) – Patient Bill {$bill->bill_number}"
                    ];
                }

                if ($curDiscount > 0) {
                    if (!$discountAccount) {
                        throw new \InvalidArgumentException("Cannot update billing journal entry: A valid discount account is required for patient bill {$bill->bill_number} when a discount of {$curDiscount} is applied.");
                    }

                    $lines[] = [
                        'account_id' => $discountAccount,
                        'debit' => $curDiscount,
                        'credit' => 0.00,
                        'description' => "Discount Allowed (Updated) – Patient Bill {$bill->bill_number}"
                    ];
                }

                if ($curAmount > 0) {
                    $revenueBreakdown = $this->resolveBillRevenueBreakdown($bill, $curAmount);
                    foreach ($revenueBreakdown as $revLine) {
                        $lines[] = [
                            'account_id' => $revLine['account_id'],
                            'debit' => 0.00,
                            'credit' => $revLine['amount'],
                            'description' => "{$revLine['name']} (Updated) – Patient Bill {$bill->bill_number}"
                        ];
                    }
                }

                if ($curTax > 0) {
                    $lines[] = [
                        'account_id' => $taxAccount,
                        'debit' => 0.00,
                        'credit' => $curTax,
                        'description' => "Tax Payable (Updated) – Patient Bill {$bill->bill_number}"
                    ];
                }

                if (!empty($lines)) {
                    $this->postingEngine->post(
                        date: $date,
                        description: "Patient Billing Invoice (Updated) – {$bill->bill_number}",
                        sourceModule: 'billing',
                        sourceId: $bill->id,
                        referenceNumber: $bill->bill_number,
                        lines: $lines,
                        createdBy: auth()->id() ?? 1
                    );
                }
            }

            // 2. Adjust payment postings
            $originalPaid = (float) $bill->getOriginal('paid_amount');
            $currentPaid = (float) $bill->paid_amount;

            // If paid amount increased, record the receipt
            if ($currentPaid > $originalPaid) {
                $diff = $currentPaid - $originalPaid;
                $accountId = $bill->account_id ?? $bill->getOriginal('account_id');
                if ($accountId) {
                    $this->postBillPayment($bill, $diff, $accountId, "Payment receipt for Bill {$bill->bill_number}");
                }
            } elseif ($currentPaid < $originalPaid) {
                // If paid amount decreased, reverse the excess payment from GL
                $diff = $originalPaid - $currentPaid;
                $accountId = $bill->getOriginal('account_id') ?? $bill->account_id;
                if ($accountId) {
                    $this->postBillPaymentReversal($bill, $diff, $accountId, "Payment reduction/adjustment for Bill {$bill->bill_number}");
                }
            }
        } catch (\Throwable $e) {
            Log::error("Failed to post bill update journal entry for Bill #{$bill->id} ({$bill->bill_number}): " . $e->getMessage(), [
                'bill_id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'transaction_level' => DB::transactionLevel(),
                'exception' => $e,
            ]);

            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    private function postBillPaymentReversal(Bill $bill, float $amount, int $accountId, string $description): void
    {
        try {
            $arAccount = $this->getAccountIdByCode('103000', 'asset'); // Accounts Receivable

            $lines = [
                [
                    'account_id' => $arAccount, // AR debited back
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => "Accounts Receivable Reversal – Patient Bill {$bill->bill_number}"
                ],
                [
                    'account_id' => $accountId, // Cash/Bank credited (reduced)
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => "Cash/Bank Reversal – Patient Bill {$bill->bill_number}"
                ]
            ];

            $date = now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: $description,
                sourceModule: 'billing_payment',
                sourceId: $bill->id,
                referenceNumber: $bill->bill_number,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );
        } catch (\Throwable $e) {
            Log::error("Failed to post bill payment reversal for Bill #{$bill->id} ({$bill->bill_number}): " . $e->getMessage(), [
                'bill_id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'transaction_level' => DB::transactionLevel(),
                'exception' => $e,
            ]);

            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function billDeleted(Bill $bill): void
    {
        try {
            // Delete associated billing invoice & payment journal entries (never delete bad-debt write-offs)
            $this->deleteBillInvoiceJournals($bill->id);
            $this->deleteJournalEntries('billing_payment', $bill->id);
        } catch (\Throwable $e) {
            Log::error("Failed to clean up bill journal entries on delete for Bill #{$bill->id} ({$bill->bill_number}): " . $e->getMessage(), [
                'bill_id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'transaction_level' => DB::transactionLevel(),
                'exception' => $e,
            ]);

            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function postBillPayment(Bill $bill, float $amount, int $accountId, string $description, ?AccountTransaction $transaction = null): ?ErpJournalEntry
    {
        try {
            $arAccount = $this->getAccountIdByCode('103000', 'asset'); // Accounts Receivable

            $lines = [
                [
                    'account_id' => $accountId, // Cash/Bank
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => "Cash/Bank Receipt – Patient Bill {$bill->bill_number}"
                ],
                [
                    'account_id' => $arAccount,
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => "Accounts Receivable Credit – Patient Bill {$bill->bill_number}"
                ]
            ];

            $date = now()->format('Y-m-d');
            $refNum = ($transaction && !empty($transaction->rv_number)) ? $transaction->rv_number : $bill->bill_number;

            $entry = $this->postingEngine->post(
                date: $date,
                description: $description,
                sourceModule: 'billing_payment',
                sourceId: $bill->id,
                referenceNumber: $refNum,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );

            if ($transaction && $entry) {
                $transaction->journal_entry_id = $entry->id;
                $transaction->saveQuietly();
            } elseif ($entry) {
                // If transaction not directly provided, check for a matching unlinked payment transaction on this bill
                $unlinkedTx = AccountTransaction::where('reference_type', Bill::class)
                    ->where('reference_id', $bill->id)
                    ->whereNull('journal_entry_id')
                    ->where('account_id', $accountId)
                    ->where('amount', $amount)
                    ->latest('id')
                    ->first();
                if ($unlinkedTx) {
                    $unlinkedTx->journal_entry_id = $entry->id;
                    $unlinkedTx->saveQuietly();
                }
            }

            return $entry;
        } catch (\Throwable $e) {
            Log::error("Failed to post bill payment for Bill #{$bill->id} ({$bill->bill_number}): " . $e->getMessage(), [
                'bill_id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'transaction_level' => DB::transactionLevel(),
                'exception' => $e,
            ]);

            if (DB::transactionLevel() > 0) {
                throw $e;
            }

            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 2. PHARMACY SALE OBSERVER
    // ═══════════════════════════════════════════════════════════════════════
    public function pharmacySaleCreated(PharmacySale $sale): void
    {
        try {
            // Do not post accounting entries while awaiting discount authorization approval
            if ($sale->status === 'pending_approval') {
                return;
            }

            // 1. Invoice entry check
            $exists = ErpJournalEntry::where('source_module', 'pharmacy')
                ->where('source_id', $sale->id)
                ->exists();

            if ($exists) return;

            $total = (float) $sale->total_amount;
            $tax = (float) $sale->tax_amount;
            $discount = (float) $sale->discount_amount;

            if ($total <= 0) return;

            $arAccount = $this->getAccountIdByCode('103000', 'asset'); // Accounts Receivable
            $pharmSalesRev = $this->getAccountIdByCode('403000', 'revenue'); // Pharmacy Sales Revenue
            $taxAccount = $this->getAccountIdByCode('203000', 'liability'); // Tax Payable

            $lines = [];

            // Debit Accounts Receivable
            $lines[] = [
                'account_id' => $arAccount,
                'debit' => $total,
                'credit' => 0.00,
                'description' => "Pharmacy Accounts Receivable – Invoice {$sale->invoice_number}"
            ];

            // Debit Discount (if any)
            if ($discount > 0) {
                $discountAccount = null;
                if ($sale->discount_account_id) {
                    $discountAccount = Account::withoutGlobalScopes()->where('id', $sale->discount_account_id)->first();
                }
                if (!$discountAccount) {
                    throw new \InvalidArgumentException("Cannot post pharmacy sale journal entry: A valid discount account is required for sale {$sale->invoice_number} when a discount of {$discount} is applied.");
                }
                $lines[] = [
                    'account_id' => $discountAccount->id,
                    'debit' => $discount,
                    'credit' => 0.00,
                    'description' => "Discount allowed – Invoice {$sale->invoice_number}"
                ];
            }

            // Credit Revenue (gross pre-tax & pre-discount)
            $grossRevenue = max($total + $discount - $tax, 0);
            if ($grossRevenue > 0) {
                $lines[] = [
                    'account_id' => $pharmSalesRev,
                    'debit' => 0.00,
                    'credit' => $grossRevenue,
                    'description' => "Pharmacy Revenue – Invoice {$sale->invoice_number}"
                ];
            }

            // Credit Tax (if any)
            if ($tax > 0) {
                $lines[] = [
                    'account_id' => $taxAccount,
                    'debit' => 0.00,
                    'credit' => $tax,
                    'description' => "Pharmacy Sales Tax – Invoice {$sale->invoice_number}"
                ];
            }

            $date = $sale->created_at ? $sale->created_at->format('Y-m-d') : now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: "Pharmacy Sale Invoice – {$sale->invoice_number}",
                sourceModule: 'pharmacy',
                sourceId: $sale->id,
                referenceNumber: $sale->invoice_number,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );

            // 2. Payment entry
            $paid = (float) $sale->paid_amount;
            if ($paid > 0 && $sale->account_id) {
                $linesPay = [
                    [
                        'account_id' => $sale->account_id, // Cash/Bank
                        'debit' => $paid,
                        'credit' => 0.00,
                        'description' => "Cash/Bank Receipt – Pharmacy Sale {$sale->invoice_number}"
                    ],
                    [
                        'account_id' => $arAccount,
                        'debit' => 0.00,
                        'credit' => $paid,
                        'description' => "Pharmacy Accounts Receivable Credit – {$sale->invoice_number}"
                    ]
                ];

                $this->postingEngine->post(
                    date: $date,
                    description: "Pharmacy Sale Receipt – {$sale->invoice_number}",
                    sourceModule: 'pharmacy_payment',
                    sourceId: $sale->id,
                    referenceNumber: $sale->invoice_number,
                    lines: $linesPay,
                    createdBy: auth()->id() ?? 1
                );
            }

            // 3. COGS and Inventory entry
            $totalCost = 0;
            $sale->load('items.medicine');
            foreach ($sale->items as $item) {
                $medicine = $item->medicine;
                $cost = 0.0;
                if ($medicine) {
                    $cost = $medicine->average_cost > 0 ? (float)$medicine->average_cost : (float)$medicine->cost;
                    if ($cost <= 0) {
                        $cost = 0.5 * (float)$item->unit_price; // Fallback estimate
                    }
                }
                $totalCost += $item->quantity * $cost;
            }

            if ($totalCost > 0) {
                $cogsAccount = $this->getAccountIdByCode('502000', 'expense'); // Pharmacy COGS
                $invAccount = $this->getAccountIdByCode('104000', 'asset'); // Inventory - Pharmacy

                $linesCogs = [
                    [
                        'account_id' => $cogsAccount,
                        'debit' => $totalCost,
                        'credit' => 0.00,
                        'description' => "Pharmacy COGS – Sale {$sale->invoice_number}"
                    ],
                    [
                        'account_id' => $invAccount,
                        'debit' => 0.00,
                        'credit' => $totalCost,
                        'description' => "Pharmacy Inventory Credit – Sale {$sale->invoice_number}"
                    ]
                ];

                $this->postingEngine->post(
                    date: $date,
                    description: "Pharmacy COGS & Inventory Sync – {$sale->invoice_number}",
                    sourceModule: 'pharmacy_cogs',
                    sourceId: $sale->id,
                    referenceNumber: $sale->invoice_number,
                    lines: $linesCogs,
                    createdBy: auth()->id() ?? 1
                );
            }

        } catch (\Throwable $e) {
            Log::error("Failed to post pharmacy sale: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function pharmacySaleDeleted(PharmacySale $sale): void
    {
        try {
            ErpJournalEntry::whereIn('source_module', ['pharmacy', 'pharmacy_payment', 'pharmacy_cogs'])
                ->where('source_id', $sale->id)
                ->each(function ($entry) {
                    $entry->lines()->delete();
                    $entry->delete();
                });
        } catch (\Throwable $e) {
            Log::error("Failed to clean up pharmacy sale entries on delete: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 3. EXPENSE OBSERVER
    // ═══════════════════════════════════════════════════════════════════════
    public function expenseCreated(Expense $expense): void
    {
        try {
            $exists = ErpJournalEntry::where('source_module', 'expense')
                ->where('source_id', $expense->id)
                ->exists();

            if ($exists) return;

            $amount = (float) $expense->amount;
            if ($amount <= 0 || !$expense->account_id) return;

            if ($expense->expense_account_id) {
                $expAccount = $expense->expense_account_id;
            } else {
                $title = strtolower($expense->title ?? '');
                $expCode = '503000'; // Default: Utility Bills Expense

                if (strpos($title, 'salary') !== false || strpos($title, 'wage') !== false || strpos($title, 'payroll') !== false || strpos($title, 'allowance') !== false) {
                    $expCode = '501000'; // Staff Salaries Expense
                } elseif (strpos($title, 'cogs') !== false || strpos($title, 'cost of goods') !== false || strpos($title, 'drug') !== false || strpos($title, 'medicine') !== false) {
                    $expCode = '502000'; // Pharmacy COGS
                } elseif (strpos($title, 'utility') !== false || strpos($title, 'water') !== false || strpos($title, 'electric') !== false || strpos($title, 'internet') !== false || strpos($title, 'rent') !== false) {
                    $expCode = '503000'; // Utility Bills Expense
                } elseif (strpos($title, 'maintenance') !== false || strpos($title, 'repair') !== false || strpos($title, 'equip') !== false) {
                    $expCode = '504000'; // Medical Equipment Maintenance
                } elseif (strpos($title, 'fuel') !== false || strpos($title, 'gas') !== false || strpos($title, 'petrol') !== false || strpos($title, 'ambulance') !== false || strpos($title, 'vehicle') !== false) {
                    $expCode = '505000'; // Ambulance Fuel & Maintenance
                }

                $expAccount = $this->getAccountIdByCode($expCode, 'expense');
            }

            $lines = [
                [
                    'account_id' => $expAccount,
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => "Expense: {$expense->title}"
                ],
                [
                    'account_id' => $expense->account_id, // Cash/Bank
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => "Payment for Expense: {$expense->title}"
                ]
            ];

            $date = $expense->expense_date ? $expense->expense_date : now()->format('Y-m-d');
            if (is_object($date)) {
                $date = $date->format('Y-m-d');
            }

            $this->postingEngine->post(
                date: $date,
                description: "Expense recorded – {$expense->title}",
                sourceModule: 'expense',
                sourceId: $expense->id,
                referenceNumber: "EXP-" . $expense->id,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );

        } catch (\Throwable $e) {
            Log::error("Failed to post expense journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function expenseUpdated(Expense $expense): void
    {
        try {
            ErpJournalEntry::deleteSourceEntries('expense', $expense->id);
            $this->expenseCreated($expense);
        } catch (\Throwable $e) {
            Log::error("Failed to update expense journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function expenseDeleted(Expense $expense): void
    {
        try {
            ErpJournalEntry::deleteSourceEntries('expense', $expense->id);
        } catch (\Throwable $e) {
            Log::error("Failed to clean up expense journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 4. PAYROLL OBSERVER
    // ═══════════════════════════════════════════════════════════════════════
    public function payrollUpdated(Payroll $payroll): void
    {
        try {
            // Always remove old journal entries first – keeps this method idempotent
            // regardless of how many times it is called for the same payroll.
            // (The comment below existed but the corresponding delete call was missing
            //  for the 'paid' branch, causing duplicate journal entries.)
            ErpJournalEntry::deleteSourceEntries('payroll', $payroll->id);

            if ((float)$payroll->paid_amount <= 0 && $payroll->status !== 'paid') {
                return;
            }

            // Re-post updated amounts for a paid payroll
            $gross      = (float) $payroll->gross_salary;
            $net        = (float) $payroll->net_salary;
            $tax        = (float) $payroll->tax_deduction;
            $nssf       = (float) $payroll->nssf_deduction;
            $nhif       = (float) $payroll->nhif_deduction;
            $advanceDed = (float) $payroll->advance_deduction;
            $lateDed    = (float) $payroll->late_deduction;
            $otherDed   = (float) $payroll->other_deductions;

            if ($gross <= 0) return;

            // 1. Expense Account (Gross Salary)
            $salaryExpAccount = $payroll->expense_account_id ?? $this->getAccountIdByCode('501000', 'expense'); // Staff Salaries Expense

            // 2. Asset, Liability, and Income Accounts
            $arAccount       = $this->getAccountIdByCode('103100', 'asset');     // Salary Advance Receivable (Asset)
            $taxPayableAcc   = $this->getAccountIdByCode('203000', 'liability'); // Tax Payable
            $nhifPayableAcc  = $this->getAccountIdByCode('204000', 'liability'); // NHIF Payable
            $nssfPayableAcc  = $this->getAccountIdByCode('204100', 'liability'); // NSSF Payable
            $accruedPayroll  = $this->getAccountIdByCode('202000', 'liability'); // Accrued Payroll
            $incomeAccount   = $this->getAccountIdByCode('408000', 'revenue');   // Payroll Recovery Income / Other Operating Income (Revenue)
            $cashBankAccount = $payroll->account_id ?? $this->getAccountIdByCode('101002', 'asset');

            $lines = [];

            // Debit Staff Salaries Expense with Gross Salary (total salary expense incurred)
            $lines[] = [
                'account_id'  => $salaryExpAccount,
                'debit'       => $gross,
                'credit'      => 0.00,
                'description' => "Staff Salaries Expense (Gross) – Month: {$payroll->pay_period_month}/{$payroll->pay_period_year}"
            ];

            // Credit Cash/Bank for the net salary actually paid out to employee
            $cashPayout = (float) $payroll->paid_amount > 0 ? (float) $payroll->paid_amount : $net;
            if ($cashPayout > 0) {
                $lines[] = [
                    'account_id'  => $cashBankAccount,
                    'debit'       => 0.00,
                    'credit'      => $cashPayout,
                    'description' => "Bank Payment – Net salary payout to employee"
                ];
            }

            // Credit Employee Salary Advance (Asset) when payroll recovers advance
            if ($advanceDed > 0) {
                $lines[] = [
                    'account_id'  => $arAccount,
                    'debit'       => 0.00,
                    'credit'      => $advanceDed,
                    'description' => "Employee Salary Advance asset recovery"
                ];
            }

            // Credit Payroll Tax Payable (Liability)
            if ($tax > 0) {
                $targetTaxAcc = ($taxPayableAcc && $taxPayableAcc != 1) ? $taxPayableAcc : $accruedPayroll;
                $lines[] = [
                    'account_id'  => $targetTaxAcc,
                    'debit'       => 0.00,
                    'credit'      => $tax,
                    'description' => "Payroll Tax Payable liability"
                ];
            }

            // Credit NSSF Payable (Liability)
            if ($nssf > 0) {
                $targetNssfAcc = ($nssfPayableAcc && $nssfPayableAcc != 1) ? $nssfPayableAcc : $accruedPayroll;
                $lines[] = [
                    'account_id'  => $targetNssfAcc,
                    'debit'       => 0.00,
                    'credit'      => $nssf,
                    'description' => "NSSF Payable statutory liability"
                ];
            }

            // Credit NHIF Payable (Liability)
            if ($nhif > 0) {
                $targetNhifAcc = ($nhifPayableAcc && $nhifPayableAcc != 1) ? $nhifPayableAcc : $accruedPayroll;
                $lines[] = [
                    'account_id'  => $targetNhifAcc,
                    'debit'       => 0.00,
                    'credit'      => $nhif,
                    'description' => "NHIF Payable statutory liability"
                ];
            }

            // Credit Other Statutory / Accrued Deductions
            if ($otherDed > 0) {
                $lines[] = [
                    'account_id'  => $accruedPayroll,
                    'debit'       => 0.00,
                    'credit'      => $otherDed,
                    'description' => "Other accrued payroll liabilities"
                ];
            }

            // Credit Payroll Recovery Income (Revenue) for Late Deductions
            if ($lateDed > 0) {
                $lines[] = [
                    'account_id'  => $incomeAccount,
                    'debit'       => 0.00,
                    'credit'      => $lateDed,
                    'description' => "Payroll Recovery Income – Late deduction"
                ];
            }

            $date = $payroll->paid_at ? $payroll->paid_at->format('Y-m-d') : now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: "Staff payroll posting – Month: {$payroll->pay_period_month}/{$payroll->pay_period_year}",
                sourceModule: 'payroll',
                sourceId: $payroll->id,
                referenceNumber: "PAY-" . $payroll->id,
                lines: $lines,
                createdBy: auth()->id() ?? (\App\Models\User::first()->id ?? null)
            );

        } catch (\Throwable $e) {
            Log::error("Failed to post payroll journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function payrollDeleted(Payroll $payroll): void
    {
        try {
            ErpJournalEntry::deleteSourceEntries('payroll', $payroll->id);
            \App\Models\AccountTransaction::where(function($q) use ($payroll) {
                $q->where('reference_type', Payroll::class)
                  ->orWhere('reference_type', 'App\\Models\\Payroll');
            })->where('reference_id', $payroll->id)->delete();
        } catch (\Throwable $e) {
            Log::error("Failed to clean up payroll journal entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 5. SALARY ADVANCE OBSERVER
    // ═══════════════════════════════════════════════════════════════════════
    public function salaryAdvanceUpdated(SalaryAdvance $advance): void
    {
        try {
            if ($advance->status !== 'approved') return;

            $amount = (float) $advance->amount;
            if ($amount <= 0) return;

            // Use the manually-selected accounts saved during approval.
            // Fall back to default account codes if the advance was approved before this feature existed.
            $arAccountId   = $advance->advance_account_id
                ?? $this->getAccountIdByCode('103100', 'asset'); // Salary Advance Receivable

            $bankAccountId = $advance->account_id
                ?? $this->getAccountIdByCode('101002', 'asset'); // Bank (default)

            // 1. Post ERP Journal Entry if not already posted
            $journalExists = ErpJournalEntry::where('source_module', 'salary_advance')
                ->where('source_id', $advance->id)
                ->exists();

            if (!$journalExists) {
                $lines = [
                    [
                        'account_id'  => $arAccountId,
                        'debit'       => $amount,
                        'credit'      => 0.00,
                        'description' => "Salary Advance Asset Debit – Staff ID: {$advance->staff_id}"
                    ],
                    [
                        'account_id'  => $bankAccountId,
                        'debit'       => 0.00,
                        'credit'      => $amount,
                        'description' => "Salary Advance Payout Credit – Staff ID: {$advance->staff_id}"
                    ]
                ];

                $date = $advance->approved_at ? $advance->approved_at->format('Y-m-d') : now()->format('Y-m-d');

                $this->postingEngine->post(
                    date: $date,
                    description: "Salary Advance Approval – Staff ID: {$advance->staff_id}",
                    sourceModule: 'salary_advance',
                    sourceId: $advance->id,
                    referenceNumber: "ADV-" . $advance->id,
                    lines: $lines,
                    createdBy: $this->getValidUserId()
                );
            }

            // 2. Create AccountTransaction for the source account (enables recalculateBalance() to read the deduction)
            $txExists = AccountTransaction::where(function($q) {
                $q->where('reference_type', SalaryAdvance::class)
                  ->orWhere('reference_type', 'App\\Models\\SalaryAdvance')
                  ->orWhere('reference_type', 'SalaryAdvance')
                  ->orWhere('reference_type', 'salary_advance');
            })
            ->where('reference_id', $advance->id)
            ->exists();

            if (!$txExists && $bankAccountId) {
                // Item 21: Guard against observer bypass if approved directly
                \App\Services\FinancialBalanceService::assertSufficientFunds($bankAccountId, $amount);

                AccountTransaction::create([
                    'account_id'     => $bankAccountId,
                    'type'           => 'expense',
                    'amount'         => $amount,
                    'reference_type' => SalaryAdvance::class,
                    'reference_id'   => $advance->id,
                    'description'    => "Salary Advance Payout – Staff ID: {$advance->staff_id}",
                    'created_by'     => $this->getValidUserId(),
                ]);
            }



        } catch (\Exception $e) {
            Log::error("Failed to post salary advance: " . $e->getMessage());
            // Re-throw InsufficientFundsException so callers can surface the user-facing error.
            if ($e instanceof \App\Exceptions\InsufficientFundsException) {
                throw $e;
            }
            // Re-throw the specific RuntimeException raised when assertSufficientFunds() is
            // invoked outside an active database transaction. Swallowing it would allow the
            // guard to be bypassed: the ERP journal entry has already been posted above and the
            // AccountTransaction would simply be skipped, leaving accounting in an inconsistent
            // state. Identifying by message is intentionally narrow — only this exact guard
            // failure is re-thrown; unrelated RuntimeExceptions from other code paths remain
            // logged and swallowed as before.
            if ($e instanceof \RuntimeException
                && str_contains($e->getMessage(), 'Balance validation must be executed within an active database transaction')
            ) {
                throw $e;
            }
        }
    }

    public function salaryAdvanceDeleted(SalaryAdvance $advance): void
    {
        try {
            ErpJournalEntry::deleteSourceEntries('salary_advance', $advance->id);

            // Delete associated AccountTransaction records
            $txs = AccountTransaction::where(function($q) {
                $q->where('reference_type', SalaryAdvance::class)
                  ->orWhere('reference_type', 'App\\Models\\SalaryAdvance')
                  ->orWhere('reference_type', 'SalaryAdvance')
                  ->orWhere('reference_type', 'salary_advance');
            })
            ->where('reference_id', $advance->id)
            ->get();

            foreach ($txs as $tx) {
                $tx->delete();
            }


        } catch (\Throwable $e) {
            Log::error("Failed to clean up salary advance journal: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 6. FIXED ASSET OBSERVER (Asset Purchase)
    // ═══════════════════════════════════════════════════════════════════════
    public function fixedAssetCreated(FixedAsset $asset): void
    {
        try {
            $exists = ErpJournalEntry::where('source_module', 'fixed_assets_purchase')
                ->where('source_id', $asset->id)
                ->exists();

            if ($exists) return;

            $cost = (float) $asset->purchase_cost;
            if ($cost <= 0) return;

            $asset->load('category');
            $assetAccount = $asset->category ? $asset->category->asset_account_id : $this->getAccountIdByCode('105000', 'asset');

            if ($asset->payment_account_id) {
                $creditAccount = $asset->payment_account_id;
            } elseif ($asset->vendor_id) {
                $creditAccount = $this->getAccountIdByCode('201000', 'liability'); // Accounts Payable
            } else {
                $creditAccount = $this->getAccountIdByCode('101002', 'asset'); // Checking account
            }

            $lines = [
                [
                    'account_id'  => $assetAccount,
                    'debit'       => $cost,
                    'credit'      => 0.00,
                    'description' => "Asset Capitalisation – {$asset->name}"
                ],
                [
                    'account_id'  => $creditAccount,
                    'debit'       => 0.00,
                    'credit'      => $cost,
                    'description' => "Asset Purchase Offset – {$asset->name}"
                ]
            ];

            $date = $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: "Asset Capitalisation – {$asset->name} ({$asset->asset_number})",
                sourceModule: 'fixed_assets_purchase',
                sourceId: $asset->id,
                referenceNumber: $asset->asset_number,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );



        } catch (\Throwable $e) {
            Log::error("Failed to post asset purchase: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function fixedAssetUpdated(FixedAsset $asset): void
    {
        try {
            $cost = (float) $asset->purchase_cost;
            if ($cost <= 0) return;

            $entry = ErpJournalEntry::where('source_module', 'fixed_assets_purchase')
                ->where('source_id', $asset->id)
                ->first();

            if (!$entry) {
                $this->fixedAssetCreated($asset);
                return;
            }

            $asset->load('category');
            $assetAccount = $asset->category ? $asset->category->asset_account_id : $this->getAccountIdByCode('105000', 'asset');

            if ($asset->payment_account_id) {
                $creditAccount = $asset->payment_account_id;
            } elseif ($asset->vendor_id) {
                $creditAccount = $this->getAccountIdByCode('201000', 'liability'); // Accounts Payable
            } else {
                $creditAccount = $this->getAccountIdByCode('101002', 'asset'); // Checking account
            }

            $date = $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : now()->format('Y-m-d');

            // Update Journal Entry Header
            $entry->update([
                'entry_date'       => $date,
                'description'      => "Asset Capitalisation – {$asset->name} ({$asset->asset_number})",
                'reference_number' => $asset->asset_number,
            ]);

            // Re-create lines cleanly to reflect updated Debit (Asset Account) and Credit (Payment Account)
            $entry->lines()->delete();

            ErpJournalLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $assetAccount,
                'debit'            => $cost,
                'credit'           => 0.00,
                'description'      => "Asset Capitalisation – {$asset->name}",
            ]);

            ErpJournalLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $creditAccount,
                'debit'            => 0.00,
                'credit'           => $cost,
                'description'      => "Asset Purchase Offset – {$asset->name}",
            ]);



        } catch (\Throwable $e) {
            Log::error("Failed to update asset purchase accounting entry: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    public function fixedAssetDeleted(FixedAsset $asset): void
    {
        // Posted accounting history must never be erased as a side effect of deleting an asset.
        // If journal entries exist, deletion of the asset is strictly blocked at the controller layer.
        // Under no circumstances should this observer silently delete posted journal entries.
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 7. INVENTORY STOCK MOVEMENT OBSERVER (Manual Adjustments)
    // ═══════════════════════════════════════════════════════════════════════
    public function stockMovementCreated(InvStockMovement $movement): void
    {
        try {
            // Skip automatic inventory_adjustment posting when the movement was generated
            // by a GRN approval, a pharmacy sale, or a purchase invoice approval.
            // For GRN and purchase invoices the correct GL entry (Dr Inventory / Cr AP) is
            // already posted by postInvoiceJournal(). For pharmacy sales the GL is posted
            // by the pharmacy sale observer. Only MANUAL adjustments should go through here.
            $skipSources = [
                'App\\Models\\PharmacySale',
                'App\\Models\\GoodsReceiptNote',
                'App\\Models\\PurchaseInvoice',
                'App\\Models\\SupplierReturn',
            ];
            if (in_array($movement->reference_type, $skipSources, true)) {
                return;
            }

            $exists = ErpJournalEntry::where('source_module', 'inventory_adjustment')
                ->where('source_id', $movement->id)
                ->exists();

            if ($exists) return;

            $val = (float) $movement->total_value;
            if ($val <= 0) return;

            $invAccount = $this->getAccountIdByCode('104000', 'asset');

            $lines = [];
            $mType = $movement->movement_type;

            if ($mType === 'stock_out' || $mType === 'write_off' || $mType === 'adjustment_out') {
                $expenseAccount = $this->getAccountIdByCode('502000', 'expense'); // Pharmacy COGS

                $lines = [
                    [
                        'account_id' => $expenseAccount,
                        'debit' => $val,
                        'credit' => 0.00,
                        'description' => "Inventory write-off / consumption – Mov: {$movement->movement_number}"
                    ],
                    [
                        'account_id' => $invAccount,
                        'debit' => 0.00,
                        'credit' => $val,
                        'description' => "Inventory credit adjustment"
                    ]
                ];
            } elseif ($mType === 'stock_in' || $mType === 'adjustment_in') {
                // Item 16 fix: when the movement was triggered by initial Medicine registration
                // (reference_type = App\Models\Medicine), credit Open Balances (303000) — not
                // OPD Consultation Revenue (401000) — so opening stock does not inflate P&L.
                // All other operational stock-in movements continue to credit 401000 as before.
                $isInitialMedicineStock = ($movement->reference_type === 'App\Models\Medicine'
                    || $movement->reference_type === \App\Models\Medicine::class);

                if ($isInitialMedicineStock) {
                    // Dr Pharmacy Inventory (104000) / Cr Open Balances (303000)
                    // Item 16: Strictly require account 303000 (Open Balances); do not silently fall back to other equity accounts.
                    $openBalancesAccount = Account::withoutGlobalScope('payment_methods_only')
                        ->where('code', '303000')
                        ->first();

                    if (!$openBalancesAccount) {
                        Log::critical("AccountingObserver: Mandatory account 'Open Balances' (code 303000) not found in Chart of Accounts during initial medicine stock registration for movement {$movement->movement_number}.");
                        throw new \RuntimeException("Chart of Accounts Error: Mandatory account 'Open Balances' (code 303000) was not found. Initial medicine stock cannot be posted without account 303000.");
                    }

                    $creditAccountId = $openBalancesAccount->id;
                } else {
                    // Routine operational stock-in: Dr Inventory / Cr General Revenue (401000)
                    $creditAccountId = $this->getAccountIdByCode('401000', 'revenue');
                }

                $lines = [
                    [
                        'account_id' => $invAccount,
                        'debit' => $val,
                        'credit' => 0.00,
                        'description' => "Inventory debit adjustment – Mov: {$movement->movement_number}"
                    ],
                    [
                        'account_id' => $creditAccountId,
                        'debit' => 0.00,
                        'credit' => $val,
                        'description' => $isInitialMedicineStock
                            ? "Opening stock registration – Mov: {$movement->movement_number}"
                            : "Inventory stock recovery income"
                    ]
                ];
            }

            if (empty($lines)) return;

            $date = $movement->created_at ? $movement->created_at->format('Y-m-d') : now()->format('Y-m-d');

            $this->postingEngine->post(
                date: $date,
                description: "Inventory Stock Adjustment – Mov: {$movement->movement_number}",
                sourceModule: 'inventory_adjustment',
                sourceId: $movement->id,
                referenceNumber: $movement->movement_number,
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );

        } catch (\Exception $e) {
            Log::error("Failed to post stock adjustment: " . $e->getMessage());
            if (!empty($isInitialMedicineStock)) {
                throw $e;
            }
        }
    }

    public function stockMovementDeleted(InvStockMovement $movement): void
    {
        try {
            ErpJournalEntry::deleteSourceEntries('inventory_adjustment', $movement->id);
        } catch (\Throwable $e) {
            Log::error("Failed to clean up stock adjustment journal: " . $e->getMessage());
            if (DB::transactionLevel() > 0) {
                throw $e;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 8. APPOINTMENT CARD / CONSULTATION FEE OBSERVER
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Post a journal entry for a card/consultation fee collected on an appointment.
     * Double-entry: Dr Cash/Bank Account | Cr OPD Consultation Revenue (401000)
     */
    public function appointmentCardFeePosted(Appointment $appointment): void
    {
        // Now handled via automatically generated Bill entries.
        return;
    }

    /**
     * Reverse the card fee journal entry when an appointment is deleted or card fee is removed.
     */
    public function appointmentCardFeeReversed(Appointment $appointment): void
    {
        // Now handled via automatically generated Bill entries.
        return;
    }

    /**
     * Delete ONLY patient billing invoice journals for a bill, protecting any legacy
     * 'billing'-tagged insurance bad-debt write-off entries.
     */
    private function deleteBillInvoiceJournals(int $billId): void
    {
        $entries = ErpJournalEntry::where('source_module', 'billing')
            ->where('source_id', $billId)
            ->excludingLegacyWriteOffs()
            ->get();

        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $line->delete();
            }
            $entry->delete();
        }
    }

    /**
     * Post balanced, idempotent `discount_adjustment_reversal` journals for any approved
     * DiscountRequest on this bill that still has non-zero net unreversed GL shifts from
     * historical `discount_adjustment` entries.
     */
    private function reconcileDiscountAdjustments(Bill $bill, string $date): void
    {
        // Canonical lock ordering: caller holds Bill lock, then lock DiscountRequest rows (by ascending ID),
        // then lock related ErpJournalEntry rows.
        $drqQuery = DiscountRequest::where('bill_id', $bill->id)
            ->where('status', 'approved')
            ->orderBy('id');
        if (DB::transactionLevel() > 0) {
            $drqQuery->lockForUpdate();
        }
        $approvedRequests = $drqQuery->get();

        foreach ($approvedRequests as $drq) {
            $entries = ErpJournalEntry::with('lines')
                ->whereIn('source_module', ['discount_adjustment', 'discount_adjustment_reversal'])
                ->where('source_id', $drq->id)
                ->lockForUpdate()
                ->get();

            if ($entries->isEmpty()) {
                continue;
            }

            $netCentsByAccount = [];
            foreach ($entries as $entry) {
                foreach ($entry->lines as $line) {
                    $accId = (int)$line->account_id;
                    $drCents = (int)round(((float)$line->debit) * 100);
                    $crCents = (int)round(((float)$line->credit) * 100);
                    $netCentsByAccount[$accId] = ($netCentsByAccount[$accId] ?? 0) + ($drCents - $crCents);
                }
            }

            $nonZero = array_filter($netCentsByAccount, fn (int $cents) => $cents !== 0);
            if (empty($nonZero)) {
                continue;
            }

            if (array_sum($nonZero) !== 0) {
                throw new \RuntimeException("Cannot reconcile discount adjustments for DiscountRequest #{$drq->id} ({$drq->request_number}): historical net adjustment cents do not sum to zero.");
            }

            $refNumber = $drq->request_number ?: $bill->bill_number;
            $accountNames = Account::withoutGlobalScope('payment_methods_only')
                ->whereIn('id', array_keys($nonZero))
                ->get()
                ->keyBy('id');

            $reversalLines = [];
            foreach ($nonZero as $accId => $netCents) {
                $acc = $accountNames->get($accId);
                $accLabel = $acc ? "{$acc->code} ({$acc->name})" : "Account #{$accId}";
                $amount = round(abs($netCents) / 100, 2);

                if ($netCents > 0) {
                    $reversalLines[] = [
                        'account_id'  => $accId,
                        'debit'       => 0.00,
                        'credit'      => $amount,
                        'description' => "Reverse prior discount reclassification from {$accLabel} – Bill {$bill->bill_number} / Ref: {$refNumber}",
                    ];
                } else {
                    $reversalLines[] = [
                        'account_id'  => $accId,
                        'debit'       => $amount,
                        'credit'      => 0.00,
                        'description' => "Restore original discount allocation on {$accLabel} – Bill {$bill->bill_number} / Ref: {$refNumber}",
                    ];
                }
            }

            $this->postingEngine->post(
                date: $date,
                description: "Discount Adjustment Reversal (Bill Update Reconciliation) – {$bill->bill_number} (Ref: {$refNumber})",
                sourceModule: 'discount_adjustment_reversal',
                sourceId: $drq->id,
                referenceNumber: $refNumber,
                lines: $reversalLines,
                createdBy: auth()->id() ?? 1
            );
        }
    }

    /**
     * Determine whether an update to a Bill alters any financial figures, discount account
     * mapping, approval posting eligibility, or service revenue breakdown.
     */
    private function shouldRebuildBillingInvoiceJournal(Bill $bill): bool
    {
        $origStatus = (string)$bill->getOriginal('payment_status');
        $curStatus  = (string)$bill->payment_status;

        if (
            in_array($origStatus, ['pending_approval', 'rejected', 'cancelled'], true) &&
            !in_array($curStatus, ['pending_approval', 'rejected', 'cancelled'], true)
        ) {
            return true;
        }

        $origAmountCents   = (int)round(((float)$bill->getOriginal('amount')) * 100);
        $curAmountCents    = (int)round(((float)$bill->amount) * 100);
        $origDiscountCents = (int)round(((float)$bill->getOriginal('discount')) * 100);
        $curDiscountCents  = (int)round(((float)$bill->discount) * 100);
        $origTaxCents      = (int)round(((float)$bill->getOriginal('tax')) * 100);
        $curTaxCents       = (int)round(((float)$bill->tax) * 100);

        if (
            $origAmountCents !== $curAmountCents ||
            $origDiscountCents !== $curDiscountCents ||
            $origTaxCents !== $curTaxCents
        ) {
            return true;
        }

        $origNotes = $bill->getOriginal('notes');
        $curNotes  = $bill->notes;

        if ($curDiscountCents > 0) {
            $origDiscAccId = $this->resolveEffectiveDiscountAccountId($bill->getOriginal('discount_account_id'), $origNotes);
            $curDiscAccId  = $this->resolveEffectiveDiscountAccountId($bill->discount_account_id, $curNotes);
            if ($origDiscAccId !== $curDiscAccId) {
                return true;
            }
        }

        $origItems = $this->extractNormalizedBillItems($origNotes);
        $curItems  = $this->extractNormalizedBillItems($curNotes);
        if ($origItems !== $curItems) {
            return true;
        }

        $origApptId = $bill->getOriginal('appointment_id') ? (int)$bill->getOriginal('appointment_id') : null;
        $curApptId  = $bill->appointment_id ? (int)$bill->appointment_id : null;
        $origAdmId  = $bill->getOriginal('admission_id') ? (int)$bill->getOriginal('admission_id') : null;
        $curAdmId   = $bill->admission_id ? (int)$bill->admission_id : null;

        if ($origApptId !== $curApptId || $origAdmId !== $curAdmId) {
            return true;
        }

        if (empty($origItems) && empty($curItems)) {
            $origFallbackCode = $this->resolveFallbackNotesRevenueCode($origNotes, $origAdmId);
            $curFallbackCode  = $this->resolveFallbackNotesRevenueCode($curNotes, $curAdmId);
            if ($origFallbackCode !== $curFallbackCode) {
                return true;
            }
        }

        return false;
    }

    private function resolveEffectiveDiscountAccountId($columnAccountId, ?string $rawNotes): ?int
    {
        $customDiscountAccId = $columnAccountId ? (int)$columnAccountId : null;
        if (!$customDiscountAccId && $rawNotes) {
            $decodedNotes = json_decode($rawNotes, true);
            if (is_array($decodedNotes) && !empty($decodedNotes['discount_account_id'])) {
                $customDiscountAccId = (int)$decodedNotes['discount_account_id'];
            }
        }

        if ($customDiscountAccId) {
            $foundAcc = Account::withoutGlobalScope('payment_methods_only')
                ->where('id', $customDiscountAccId)
                ->where('is_coa_only', true)
                ->first();
            if ($foundAcc) {
                return (int)$foundAcc->id;
            }
        }

        $stdAcc = Account::withoutGlobalScope('payment_methods_only')
            ->whereIn('code', ['508000', '420000'])
            ->where('is_coa_only', true)
            ->orderBy('code', 'desc')
            ->first();

        return $stdAcc ? (int)$stdAcc->id : null;
    }

    private function extractNormalizedBillItems(?string $rawNotes): array
    {
        if (empty($rawNotes)) {
            return [];
        }
        $decoded = is_array($rawNotes) ? $rawNotes : json_decode($rawNotes, true);
        if (!is_array($decoded) || empty($decoded['items']) || !is_array($decoded['items'])) {
            return [];
        }

        $normalized = [];
        foreach ($decoded['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $normalized[] = [
                'type'   => strtolower(trim((string)($item['type'] ?? ''))),
                'id'     => $item['id'] ?? null,
                'amount' => round((float)($item['amount'] ?? $item['cost'] ?? 0), 2),
            ];
        }

        return $normalized;
    }

    private function resolveFallbackNotesRevenueCode(?string $rawNotes, ?int $admissionId): string
    {
        if ($admissionId) {
            return '402000';
        }

        $notes = strtolower((string)($rawNotes ?? ''));
        if (strpos($notes, 'lab') !== false || strpos($notes, 'test') !== false) {
            return '404000';
        }
        if (strpos($notes, 'radio') !== false || strpos($notes, 'xray') !== false || strpos($notes, 'scan') !== false) {
            return '405000';
        }
        if (strpos($notes, 'pharmacy') !== false || strpos($notes, 'medicine') !== false) {
            return '403000';
        }
        if (strpos($notes, 'ambulance') !== false) {
            return '406000';
        }
        if (strpos($notes, 'blood') !== false) {
            return '407000';
        }

        return '401000';
    }

    /**
     * Helper to delete journal entries and their lines via model instances
     * to trigger model observers for account balance updates.
     */
    private function deleteJournalEntries(string $sourceModule, int $sourceId): void
    {
        $entries = ErpJournalEntry::where('source_module', $sourceModule)
            ->where('source_id', $sourceId)
            ->get();
            
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $line->delete();
            }
            $entry->delete();
        }
    }

    /**
     * Resolve revenue line allocations for a bill across all its component services.
     * Slices gross amount into service-specific revenue accounts (Lab -> 404000, Radiology -> 405000, etc.)
     * with OPD Consultation Revenue (401000) as the standard fallback.
     */
    private function resolveBillRevenueBreakdown(Bill $bill, float $grossAmount): array
    {
        if ($grossAmount <= 0) {
            return [];
        }

        $items = [];
        $allocations = []; // Keyed by account_id => ['account_id' => int, 'code' => string, 'amount' => float, 'name' => string]

        // 1. Check for structured items in $bill->notes
        if (!empty($bill->notes)) {
            $rawNotes = $bill->notes;
            $decoded = is_array($rawNotes) ? $rawNotes : json_decode($rawNotes, true);
            if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                $items = $decoded['items'];
            }
        }

        if (!empty($items)) {
            $allocatedSum = 0;
            foreach ($items as $item) {
                $itemAmount = (float)($item['amount'] ?? $item['cost'] ?? 0);
                if ($itemAmount <= 0) continue;

                $itemType = strtolower(trim($item['type'] ?? ''));

                $code = match ($itemType) {
                    'lab', 'laboratory', 'lab_test', 'lab_report' => '404000', // Laboratory Service Revenue
                    'radiology', 'xray', 'scan', 'mri', 'ct_scan', 'ultrasound' => '405000', // Radiology Service Revenue
                    'pharmacy', 'medicine', 'drug' => '403000', // Pharmacy Sales Revenue
                    'ambulance', 'ambulance_trip', 'ambulance_request' => '406000', // Ambulance Service Revenue
                    'blood_bank', 'blood', 'blood_issue' => '407000', // Blood Bank Revenue
                    'admission', 'ipd', 'bed', 'ward' => '402000', // IPD Admission Revenue
                    'consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee' => '401000', // OPD Consultation Revenue
                    default => '401000', // Standard OPD Consultation Revenue fallback
                };

                $accId = $this->getAccountIdByCode($code, 'revenue');
                $acc = Account::withoutGlobalScope('payment_methods_only')->find($accId);
                $accName = $acc ? $acc->name : 'Gross Service Revenue';

                if (!isset($allocations[$accId])) {
                    $allocations[$accId] = [
                        'account_id' => $accId,
                        'code'       => $code,
                        'amount'     => 0.0,
                        'name'       => $accName,
                    ];
                }
                $allocations[$accId]['amount'] += $itemAmount;
                $allocatedSum += $itemAmount;
            }

            if ($allocatedSum > 0) {
                // If items cover part of gross amount, allocate the remaining difference to fallback revenue account
                $remainder = round($grossAmount - $allocatedSum, 2);
                if ($remainder > 0) {
                    $fallbackCode = $bill->admission_id ? '402000' : '401000';
                    $fallbackAccId = $this->getAccountIdByCode($fallbackCode, 'revenue');
                    $fallbackAcc = Account::withoutGlobalScope('payment_methods_only')->find($fallbackAccId);
                    $fallbackName = $fallbackAcc ? $fallbackAcc->name : 'Gross Service Revenue';

                    if (!isset($allocations[$fallbackAccId])) {
                        $allocations[$fallbackAccId] = [
                            'account_id' => $fallbackAccId,
                            'code'       => $fallbackCode,
                            'amount'     => 0.0,
                            'name'       => $fallbackName,
                        ];
                    }
                    $allocations[$fallbackAccId]['amount'] += $remainder;
                } elseif ($remainder < 0) {
                    // Proportionally scale if item sum exceeds grossAmount (e.g. manual adjustments)
                    $scale = $grossAmount / $allocatedSum;
                    $runningTotal = 0;
                    $keys = array_keys($allocations);
                    $lastIdx = count($keys) - 1;
                    foreach ($keys as $i => $k) {
                        if ($i === $lastIdx) {
                            $allocations[$k]['amount'] = round($grossAmount - $runningTotal, 2);
                        } else {
                            $allocations[$k]['amount'] = round($allocations[$k]['amount'] * $scale, 2);
                            $runningTotal += $allocations[$k]['amount'];
                        }
                    }
                }

                // Filter out any zero amounts
                $result = array_values(array_filter($allocations, fn($a) => $a['amount'] > 0));
                if (!empty($result)) {
                    return $result;
                }
            }
        }

        // 2. Check linked relationships if items array was not present
        $relAllocations = [];
        $relSum = 0;

        // Check linked Radiology requests
        $radRequests = $bill->radiologyRequests()->get();
        if ($radRequests->isNotEmpty()) {
            $radTotal = (float)$radRequests->sum('cost');
            if ($radTotal > 0) {
                $radAccId = $this->getAccountIdByCode('405000', 'revenue');
                $radAcc = Account::withoutGlobalScope('payment_methods_only')->find($radAccId);
                $relAllocations[$radAccId] = [
                    'account_id' => $radAccId,
                    'code'       => '405000',
                    'amount'     => $radTotal,
                    'name'       => $radAcc ? $radAcc->name : 'Radiology Service Revenue',
                ];
                $relSum += $radTotal;
            }
        }

        // Check linked Lab reports
        $labReports = $bill->labReports()->with(['labTests', 'labTest'])->get();
        if ($labReports->isNotEmpty()) {
            $labTotal = 0;
            foreach ($labReports as $lr) {
                if ($lr->labTests && $lr->labTests->isNotEmpty()) {
                    $labTotal += (float)$lr->labTests->sum('cost');
                } elseif ($lr->labTest) {
                    $labTotal += (float)$lr->labTest->cost;
                }
            }
            if ($labTotal > 0) {
                $labAccId = $this->getAccountIdByCode('404000', 'revenue');
                $labAcc = Account::withoutGlobalScope('payment_methods_only')->find($labAccId);
                if (isset($relAllocations[$labAccId])) {
                    $relAllocations[$labAccId]['amount'] += $labTotal;
                } else {
                    $relAllocations[$labAccId] = [
                        'account_id' => $labAccId,
                        'code'       => '404000',
                        'amount'     => $labTotal,
                        'name'       => $labAcc ? $labAcc->name : 'Laboratory Service Revenue',
                    ];
                }
                $relSum += $labTotal;
            }
        }

        // Check linked Appointment consultation fee
        if ($bill->appointment_id) {
            $apt = $bill->appointment ?: Appointment::find($bill->appointment_id);
            if ($apt && (float)$apt->card_fee > 0) {
                $consultFee = (float)$apt->card_fee;
                $consultAccId = $this->getAccountIdByCode('401000', 'revenue');
                $consultAcc = Account::withoutGlobalScope('payment_methods_only')->find($consultAccId);
                if (isset($relAllocations[$consultAccId])) {
                    $relAllocations[$consultAccId]['amount'] += $consultFee;
                } else {
                    $relAllocations[$consultAccId] = [
                        'account_id' => $consultAccId,
                        'code'       => '401000',
                        'amount'     => $consultFee,
                        'name'       => $consultAcc ? $consultAcc->name : 'OPD Consultation Revenue',
                    ];
                }
                $relSum += $consultFee;
            }
        }

        if (!empty($relAllocations) && $relSum > 0) {
            $remainder = round($grossAmount - $relSum, 2);
            if ($remainder > 0) {
                $fallbackCode = $bill->admission_id ? '402000' : '401000';
                $fallbackAccId = $this->getAccountIdByCode($fallbackCode, 'revenue');
                $fallbackAcc = Account::withoutGlobalScope('payment_methods_only')->find($fallbackAccId);
                if (isset($relAllocations[$fallbackAccId])) {
                    $relAllocations[$fallbackAccId]['amount'] += $remainder;
                } else {
                    $relAllocations[$fallbackAccId] = [
                        'account_id' => $fallbackAccId,
                        'code'       => $fallbackCode,
                        'amount'     => $remainder,
                        'name'       => $fallbackAcc ? $fallbackAcc->name : 'Gross Service Revenue',
                    ];
                }
            } elseif ($remainder < 0) {
                $scale = $grossAmount / $relSum;
                $running = 0;
                $keys = array_keys($relAllocations);
                $lastIdx = count($keys) - 1;
                foreach ($keys as $i => $k) {
                    if ($i === $lastIdx) {
                        $relAllocations[$k]['amount'] = round($grossAmount - $running, 2);
                    } else {
                        $relAllocations[$k]['amount'] = round($relAllocations[$k]['amount'] * $scale, 2);
                        $running += $relAllocations[$k]['amount'];
                    }
                }
            }
            $result = array_values(array_filter($relAllocations, fn($a) => $a['amount'] > 0));
            if (!empty($result)) {
                return $result;
            }
        }

        // 3. Fallback: single revenue account based on notes, admission, or default
        $fallbackCode = '401000'; // Default: OPD Consultation Revenue
        if ($bill->admission_id) {
            $fallbackCode = '402000'; // IPD Admission Revenue
        } else {
            $notes = strtolower($bill->notes ?? '');
            if (strpos($notes, 'lab') !== false || strpos($notes, 'test') !== false) {
                $fallbackCode = '404000'; // Laboratory Service Revenue
            } elseif (strpos($notes, 'radio') !== false || strpos($notes, 'xray') !== false || strpos($notes, 'scan') !== false) {
                $fallbackCode = '405000'; // Radiology Service Revenue
            } elseif (strpos($notes, 'pharmacy') !== false || strpos($notes, 'medicine') !== false) {
                $fallbackCode = '403000'; // Pharmacy Sales Revenue
            } elseif (strpos($notes, 'ambulance') !== false) {
                $fallbackCode = '406000'; // Ambulance Service Revenue
            } elseif (strpos($notes, 'blood') !== false) {
                $fallbackCode = '407000'; // Blood Bank Revenue
            }
        }

        $fallbackAccId = $this->getAccountIdByCode($fallbackCode, 'revenue');
        $fallbackAcc = Account::withoutGlobalScope('payment_methods_only')->find($fallbackAccId);
        return [
            [
                'account_id' => $fallbackAccId,
                'code'       => $fallbackCode,
                'amount'     => $grossAmount,
                'name'       => $fallbackAcc ? $fallbackAcc->name : 'Gross Service Revenue',
            ]
        ];
    }
}
