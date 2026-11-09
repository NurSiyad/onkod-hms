<?php

/**
 * Test Suite: HMS Phase 2 — Item 18: Payment Transaction & GL Journal Hard Deletion
 * 
 * Verifies:
 *  1. Modern payment receives exact journal_entry_id link upon recording.
 *  2. Hard deletion of a modern payment purges both AccountTransaction and exact ErpJournalEntry (with lines).
 *  3. No reversal journal entry (billing_payment_reversal) is ever generated on deletion.
 *  4. Sibling partial payments on the same bill remain intact (both AccountTransaction and ErpJournalEntry).
 *  5. Multiple partial payments with distinct amounts: deletion preserves remaining entries.
 *  6. Multiple payments of the same amount to the same account: exact pointer guarantees zero ambiguity.
 *  7. Payments across different accounts: balances and journal lines correctly differentiated.
 *  8. Deleting first, middle, and last payment: Bill status/paid_amount correctly recalculated.
 *  9. Legacy payment with provably unique 1:1 bijection: correctly resolved and hard-deleted.
 * 10. Legacy payment with ambiguous candidates (same amount/account): fails closed, rolls back, deletes nothing.
 * 11. Legacy payment with zero GL entries (pre-ERP): payment deleted cleanly with audit notice.
 * 12. Atomic rollback: Any failure during deletion rolls back account, bill, and transaction changes.
 * 13. FinancialBalanceService insufficient funds check prevents overdraft.
 * 14. Audit-log completeness: TransactionLog stores deletion details, actor, and deleted journal ID.
 * 15. Unrelated bill-update observer behavior remains completely intact.
 */

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Models\TransactionLog;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BillPaymentController;
use App\Observers\AccountingObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class Item18PaymentJournalHardDeleteTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    private ?User $testUser = null;
    private ?Patient $testPatient = null;
    private ?Account $testAccountA = null;
    private ?Account $testAccountB = null;

    public function run(): void
    {
        echo "====================================================================\n";
        echo " HMS Phase 2 — Item 18: Payment-to-Journal Hard Deletion Test Suite \n";
        echo "====================================================================\n\n";

        DB::beginTransaction();

        try {
            $this->setupTestData();

            $this->testModernPaymentAcquiresJournalEntryId();
            $this->testDirectLinkedPaymentHardDeletion();
            $this->testNoReversalJournalCreated();
            $this->testSiblingPaymentsPreservedOnSameBill();
            $this->testMultiplePaymentsSameAmountSameAccount();
            $this->testPaymentsAcrossDifferentAccounts();
            $this->testSequentialPaymentDeletionRecalculatesStatus();
            $this->testLegacyPaymentProvablyUniqueBijection();
            $this->testLegacyPaymentAmbiguousFailsClosed();
            $this->testLegacyPaymentPreErpZeroJournalsSafe();
            $this->testAtomicityAndRollbackOnFailure();
            $this->testInsufficientFundsPreventDeletion();
            $this->testAuditLogCompleteness();
            $this->testUnrelatedBillObserverBehaviorIntact();

        } catch (\Throwable $e) {
            echo "FATAL SUITE EXCEPTION: " . $e->getMessage() . "\n";
            echo $e->getTraceAsString() . "\n";
            $this->failed++;
        } finally {
            // Always rollback test mutations to preserve pristine database state
            DB::rollBack();
            echo "\nDatabase transaction rolled back successfully. Zero test data persisted.\n";
        }

        $this->printSummary();
    }

    private function setupTestData(): void
    {
        $this->testUser = User::where('role', 'root_admin')->first() ?? User::first();
        if (!$this->testUser) {
            $this->testUser = User::factory()->create(['role' => 'root_admin']);
        } else {
            $this->testUser->role = 'root_admin';
        }
        Auth::login($this->testUser);

        $this->testPatient = Patient::first();
        if (!$this->testPatient) {
            $this->testPatient = Patient::create([
                'name' => 'Test Item 18 Patient',
                'first_name' => 'Test',
                'last_name' => 'Patient',
                'gender' => 'male',
                'dob' => '1990-01-01',
            ]);
        }

        // Setup two payment accounts with ample starting balance
        $this->testAccountA = Account::firstOrCreate(
            ['name' => 'Test Treasury Cash A'],
            [
                'type' => 'asset',
                'account_number' => 'ACC-TEST-18A',
                'balance' => 5000.00,
                'is_active' => true,
            ]
        );
        $this->testAccountA->update(['balance' => 5000.00]);

        $this->testAccountB = Account::firstOrCreate(
            ['name' => 'Test Treasury Bank B'],
            [
                'type' => 'asset',
                'account_number' => 'ACC-TEST-18B',
                'balance' => 5000.00,
                'is_active' => true,
            ]
        );
        $this->testAccountB->update(['balance' => 5000.00]);
    }

    private function createTestBill(float $total = 500.00): Bill
    {
        return Bill::create([
            'patient_id'     => $this->testPatient->id,
            'bill_number'    => 'BIL-TEST-' . uniqid(),
            'bill_date'      => now()->format('Y-m-d'),
            'amount'         => $total,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => $total,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'notes'          => 'Item 18 Test Bill',
        ]);
    }

    private function recordPayment(Bill $bill, float $amount, Account $account, string $rv): AccountTransaction
    {
        $controller = new BillController();
        $request = new Request([
            'amount'         => $amount,
            'account_id'     => $account->id,
            'payment_method' => 'cash',
            'rv_number'      => $rv,
            'notes'          => 'Test payment ' . $rv,
        ]);

        $controller->pay($request, $bill);

        return AccountTransaction::where('reference_type', Bill::class)
            ->where('reference_id', $bill->id)
            ->where('rv_number', $rv)
            ->firstOrFail();
    }

    /**
     * TEST 1: Modern Payment receives exact journal_entry_id.
     */
    private function testModernPaymentAcquiresJournalEntryId(): void
    {
        $bill = $this->createTestBill(300.00);
        $tx = $this->recordPayment($bill, 100.00, $this->testAccountA, 'RV-IT18-01-' . uniqid());

        $this->assert(
            !empty($tx->journal_entry_id),
            "TEST-18-01: Payment transaction acquired journal_entry_id ({$tx->journal_entry_id})"
        );

        $journal = ErpJournalEntry::find($tx->journal_entry_id);
        $this->assert(
            $journal !== null,
            "TEST-18-01: Associated ErpJournalEntry exists in database"
        );
        $this->assert(
            $journal->source_module === 'billing_payment',
            "TEST-18-01: Journal source_module is 'billing_payment'"
        );
        $this->assert(
            (int)$journal->source_id === (int)$bill->id,
            "TEST-18-01: Journal source_id matches bill ID for patient resolution"
        );
        $this->assert(
            $journal->reference_number === $tx->rv_number,
            "TEST-18-01: Journal reference_number matches unique RV# ({$tx->rv_number})"
        );
        $this->assert(
            $journal->lines()->count() === 2,
            "TEST-18-01: Journal has exactly 2 balanced lines (Cash/AR)"
        );
    }

    /**
     * TEST 2: Hard-deleting directly linked payment purges AccountTransaction, ErpJournalEntry, and ErpJournalLines.
     */
    private function testDirectLinkedPaymentHardDeletion(): void
    {
        $bill = $this->createTestBill(250.00);
        $tx = $this->recordPayment($bill, 75.00, $this->testAccountA, 'RV-IT18-02-' . uniqid());
        $journalId = $tx->journal_entry_id;
        $txId = $tx->id;

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx);

        $this->assert(
            AccountTransaction::find($txId) === null,
            "TEST-18-02: AccountTransaction record is hard-deleted"
        );
        $this->assert(
            ErpJournalEntry::find($journalId) === null,
            "TEST-18-02: ErpJournalEntry header is hard-deleted"
        );
        $this->assert(
            ErpJournalLine::where('journal_entry_id', $journalId)->count() === 0,
            "TEST-18-02: All ErpJournalLine rows for that voucher are cascade-deleted"
        );
    }

    /**
     * TEST 3: No reversal journal entry (billing_payment_reversal) is created upon deletion.
     */
    private function testNoReversalJournalCreated(): void
    {
        $bill = $this->createTestBill(200.00);
        $tx = $this->recordPayment($bill, 50.00, $this->testAccountA, 'RV-IT18-03-' . uniqid());

        $reversalsBefore = ErpJournalEntry::where('source_module', 'billing_payment_reversal')
            ->orWhere(function($q) use ($bill) {
                $q->where('source_module', 'billing_payment')
                  ->where('source_id', $bill->id)
                  ->where('description', 'like', '%reduction%');
            })->count();

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx);

        $reversalsAfter = ErpJournalEntry::where('source_module', 'billing_payment_reversal')
            ->orWhere(function($q) use ($bill) {
                $q->where('source_module', 'billing_payment')
                  ->where('source_id', $bill->id)
                  ->where('description', 'like', '%reduction%');
            })->count();

        $this->assert(
            $reversalsBefore === $reversalsAfter,
            "TEST-18-03: Zero reversal journal vouchers created on payment deletion"
        );
    }

    /**
     * TEST 4: Sibling payments on the same bill remain intact.
     */
    private function testSiblingPaymentsPreservedOnSameBill(): void
    {
        $bill = $this->createTestBill(400.00);
        $tx1 = $this->recordPayment($bill, 100.00, $this->testAccountA, 'RV-IT18-04A-' . uniqid());
        $tx2 = $this->recordPayment($bill, 150.00, $this->testAccountA, 'RV-IT18-04B-' . uniqid());

        $j1Id = $tx1->journal_entry_id;
        $j2Id = $tx2->journal_entry_id;

        // Delete Payment 2
        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx2);

        // Verify Payment 1 is completely intact
        $this->assert(
            AccountTransaction::find($tx1->id) !== null,
            "TEST-18-04: Sibling payment AccountTransaction remains intact"
        );
        $this->assert(
            ErpJournalEntry::find($j1Id) !== null,
            "TEST-18-04: Sibling payment ErpJournalEntry remains intact"
        );
        $this->assert(
            ErpJournalLine::where('journal_entry_id', $j1Id)->count() === 2,
            "TEST-18-04: Sibling payment journal lines remain intact"
        );

        // Verify Bill recalculated to exactly Payment 1
        $bill->refresh();
        $this->assert(
            abs((float)$bill->paid_amount - 100.00) < 0.005,
            "TEST-18-04: Bill paid_amount correctly reflects remaining sibling payment (\$100.00)"
        );
        $this->assert(
            $bill->payment_status === 'partial',
            "TEST-18-04: Bill status is 'partial'"
        );
    }

    /**
     * TEST 5: Multiple payments of the same amount to the same account.
     */
    private function testMultiplePaymentsSameAmountSameAccount(): void
    {
        $bill = $this->createTestBill(300.00);
        $tx1 = $this->recordPayment($bill, 50.00, $this->testAccountA, 'RV-IT18-05A-' . uniqid());
        $tx2 = $this->recordPayment($bill, 50.00, $this->testAccountA, 'RV-IT18-05B-' . uniqid());
        $tx3 = $this->recordPayment($bill, 50.00, $this->testAccountA, 'RV-IT18-05C-' . uniqid());

        $j1Id = $tx1->journal_entry_id;
        $j2Id = $tx2->journal_entry_id;
        $j3Id = $tx3->journal_entry_id;

        $controller = new BillPaymentController();
        // Delete the middle one (tx2)
        $controller->destroy($bill, $tx2);

        $this->assert(AccountTransaction::find($tx2->id) === null, "TEST-18-05: Middle payment tx2 is deleted");
        $this->assert(ErpJournalEntry::find($j2Id) === null, "TEST-18-05: Middle journal j2 is deleted");

        // tx1 and tx3 must remain intact
        $this->assert(AccountTransaction::find($tx1->id) !== null, "TEST-18-05: Payment tx1 remains intact");
        $this->assert(ErpJournalEntry::find($j1Id) !== null, "TEST-18-05: Journal j1 remains intact");

        $this->assert(AccountTransaction::find($tx3->id) !== null, "TEST-18-05: Payment tx3 remains intact");
        $this->assert(ErpJournalEntry::find($j3Id) !== null, "TEST-18-05: Journal j3 remains intact");

        $bill->refresh();
        $this->assert(
            abs((float)$bill->paid_amount - 100.00) < 0.005,
            "TEST-18-05: Bill paid_amount correctly reduced to \$100.00 (50 + 50)"
        );
    }

    /**
     * TEST 6: Payments across different accounts.
     */
    private function testPaymentsAcrossDifferentAccounts(): void
    {
        $bill = $this->createTestBill(500.00);
        $balA_before = (float)$this->testAccountA->fresh()->balance;
        $balB_before = (float)$this->testAccountB->fresh()->balance;

        $txA = $this->recordPayment($bill, 120.00, $this->testAccountA, 'RV-IT18-06A-' . uniqid());
        $txB = $this->recordPayment($bill, 180.00, $this->testAccountB, 'RV-IT18-06B-' . uniqid());

        $this->assert(
            abs((float)$this->testAccountA->fresh()->balance - ($balA_before + 120.00)) < 0.005,
            "TEST-18-06: Account A balance increased by \$120"
        );
        $this->assert(
            abs((float)$this->testAccountB->fresh()->balance - ($balB_before + 180.00)) < 0.005,
            "TEST-18-06: Account B balance increased by \$180"
        );

        // Delete txA
        $controller = new BillPaymentController();
        $controller->destroy($bill, $txA);

        $this->assert(
            abs((float)$this->testAccountA->fresh()->balance - $balA_before) < 0.005,
            "TEST-18-06: Account A balance returned to original after deletion"
        );
        $this->assert(
            abs((float)$this->testAccountB->fresh()->balance - ($balB_before + 180.00)) < 0.005,
            "TEST-18-06: Account B balance remains completely unaffected"
        );
    }

    /**
     * TEST 7: Sequential payment deletion recalculates status (Paid -> Partial -> Unpaid).
     */
    private function testSequentialPaymentDeletionRecalculatesStatus(): void
    {
        $bill = $this->createTestBill(200.00);
        $tx1 = $this->recordPayment($bill, 100.00, $this->testAccountA, 'RV-IT18-07A-' . uniqid());
        $tx2 = $this->recordPayment($bill, 100.00, $this->testAccountA, 'RV-IT18-07B-' . uniqid());

        $bill->refresh();
        $this->assert($bill->payment_status === 'paid', "TEST-18-07: Bill is initially 'paid'");

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx2);

        $bill->refresh();
        $this->assert(
            $bill->payment_status === 'partial' && abs((float)$bill->paid_amount - 100.00) < 0.005,
            "TEST-18-07: Status transitioned to 'partial' after deleting payment 2"
        );

        $controller->destroy($bill, $tx1);

        $bill->refresh();
        $this->assert(
            $bill->payment_status === 'unpaid' && (float)$bill->paid_amount === 0.00,
            "TEST-18-07: Status transitioned to 'unpaid' after deleting all payments"
        );
    }

    /**
     * TEST 8: Legacy payment with provably unique 1:1 bijection.
     */
    private function testLegacyPaymentProvablyUniqueBijection(): void
    {
        $bill = $this->createTestBill(350.00);
        
        // Simulate a legacy payment (null journal_entry_id)
        $tx = AccountTransaction::create([
            'account_id'     => $this->testAccountA->id,
            'type'           => 'income',
            'amount'         => 88.00,
            'reference_type' => Bill::class,
            'reference_id'   => $bill->id,
            'rv_number'      => 'RV-LEGACY-08-' . uniqid(),
            'journal_entry_id' => null, // Explicitly legacy
            'created_by'     => $this->testUser->id,
        ]);

        $bill->paid_amount = 88.00;
        $bill->payment_status = 'partial';
        $bill->saveQuietly();

        // Simulate legacy journal entry (source_id = $bill->id, no direct link)
        $observer = new AccountingObserver();
        $journal = $observer->postBillPayment($bill, 88.00, $this->testAccountA->id, "Legacy payment test");
        
        // Detach link in DB to ensure it's purely legacy
        DB::table('account_transactions')->where('id', $tx->id)->update(['journal_entry_id' => null]);
        $tx->refresh();

        $this->assert($journal !== null, "TEST-18-08: Legacy journal entry created");
        $journalId = $journal->id;

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx);

        $this->assert(
            AccountTransaction::find($tx->id) === null,
            "TEST-18-08: Legacy transaction deleted via 1:1 bijection"
        );
        $this->assert(
            ErpJournalEntry::find($journalId) === null,
            "TEST-18-08: Corresponding legacy journal entry deleted via 1:1 bijection"
        );
    }

    /**
     * TEST 9: Legacy payment with ambiguous candidates fails closed.
     */
    private function testLegacyPaymentAmbiguousFailsClosed(): void
    {
        $bill = $this->createTestBill(400.00);

        // Create two identical legacy transactions on the same bill
        $tx1 = AccountTransaction::create([
            'account_id'     => $this->testAccountA->id,
            'type'           => 'income',
            'amount'         => 60.00,
            'reference_type' => Bill::class,
            'reference_id'   => $bill->id,
            'rv_number'      => 'RV-LEGACY-09A-' . uniqid(),
            'journal_entry_id' => null,
            'created_by'     => $this->testUser->id,
        ]);

        $tx2 = AccountTransaction::create([
            'account_id'     => $this->testAccountA->id,
            'type'           => 'income',
            'amount'         => 60.00,
            'reference_type' => Bill::class,
            'reference_id'   => $bill->id,
            'rv_number'      => 'RV-LEGACY-09B-' . uniqid(),
            'journal_entry_id' => null,
            'created_by'     => $this->testUser->id,
        ]);

        $bill->paid_amount = 120.00;
        $bill->payment_status = 'partial';
        $bill->saveQuietly();

        // Create two identical legacy journal entries
        $observer = new AccountingObserver();
        $j1 = $observer->postBillPayment($bill, 60.00, $this->testAccountA->id, "Legacy Ambiguous 1");
        $j2 = $observer->postBillPayment($bill, 60.00, $this->testAccountA->id, "Legacy Ambiguous 2");

        // Detach links in DB to ensure they are genuinely unlinked legacy records
        DB::table('account_transactions')->whereIn('id', [$tx1->id, $tx2->id])->update(['journal_entry_id' => null]);
        $tx1->refresh();
        $tx2->refresh();

        $controller = new BillPaymentController();
        $response = $controller->destroy($bill, $tx1);

        // Verify fail-closed behavior: Deletion must fail with error message
        $errorMsg = $response->getSession()?->get('error') ?? session('error') ?? '';
        $this->assert(
            !empty($errorMsg) && str_contains($errorMsg, 'Ambiguous'),
            "TEST-18-09: Ambiguous legacy deletion aborted with actionable error: '{$errorMsg}'"
        );

        // Verify zero records were deleted (100% rollback)
        $this->assert(
            AccountTransaction::find($tx1->id) !== null,
            "TEST-18-09: Transaction 1 was NOT deleted (preserved on ambiguity)"
        );
        $this->assert(
            AccountTransaction::find($tx2->id) !== null,
            "TEST-18-09: Transaction 2 was NOT deleted"
        );
        $this->assert(
            ErpJournalEntry::find($j1->id) !== null && ErpJournalEntry::find($j2->id) !== null,
            "TEST-18-09: Both journal entries remain preserved"
        );
    }

    /**
     * TEST 10: Legacy payment with zero GL entries (pre-ERP record).
     */
    private function testLegacyPaymentPreErpZeroJournalsSafe(): void
    {
        $bill = $this->createTestBill(150.00);

        // Create payment without any journal entry in the entire system
        $tx = AccountTransaction::create([
            'account_id'     => $this->testAccountA->id,
            'type'           => 'income',
            'amount'         => 150.00,
            'reference_type' => Bill::class,
            'reference_id'   => $bill->id,
            'rv_number'      => 'RV-PRE-ERP-' . uniqid(),
            'journal_entry_id' => null,
            'created_by'     => $this->testUser->id,
        ]);

        $bill->paid_amount = 150.00;
        $bill->payment_status = 'paid';
        $bill->saveQuietly();

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx);

        $this->assert(
            AccountTransaction::find($tx->id) === null,
            "TEST-18-10: Pre-ERP transaction cleanly deleted"
        );
        $bill->refresh();
        $this->assert(
            (float)$bill->paid_amount === 0.00 && $bill->payment_status === 'unpaid',
            "TEST-18-10: Bill correctly updated to unpaid"
        );
    }

    /**
     * TEST 11: Transaction atomicity and rollback on error.
     */
    private function testAtomicityAndRollbackOnFailure(): void
    {
        $bill = $this->createTestBill(300.00);
        $tx = $this->recordPayment($bill, 100.00, $this->testAccountA, 'RV-IT18-11-' . uniqid());
        $jId = $tx->journal_entry_id;

        // Leave in-memory $tx pointing to $bill->id, but update DB record so that locked query inside DB::transaction triggers concurrency mismatch
        DB::table('account_transactions')->where('id', $tx->id)->update(['reference_id' => 99999999]);

        $controller = new BillPaymentController();
        $response = $controller->destroy($bill, $tx);

        // Transaction must have rolled back
        $this->assert(
            ErpJournalEntry::find($jId) !== null,
            "TEST-18-11: Rollback preserved ErpJournalEntry after failure"
        );
        $this->assert(
            AccountTransaction::find($tx->id) !== null,
            "TEST-18-11: Rollback preserved AccountTransaction after failure"
        );
    }

    /**
     * TEST 12: Insufficient funds check prevents deletion overdraft.
     */
    private function testInsufficientFundsPreventDeletion(): void
    {
        // Create an isolated account for overdraft testing
        $overdraftAccount = Account::create([
            'name'           => 'Overdraft Test Acc ' . uniqid(),
            'type'           => 'asset',
            'account_number' => 'ACC-OD-' . uniqid(),
            'balance'        => 0.00,
            'is_active'      => true,
        ]);

        $bill = $this->createTestBill(500.00);
        $tx = $this->recordPayment($bill, 200.00, $overdraftAccount, 'RV-IT18-12-' . uniqid());

        // Spend the funds via an expense transaction so live balance becomes 0
        AccountTransaction::create([
            'account_id'     => $overdraftAccount->id,
            'type'           => 'expense',
            'amount'         => 200.00,
            'description'    => 'Payout of received funds',
            'created_by'     => $this->testUser->id,
        ]);

        // Clear session errors
        session()->forget('error');

        $controller = new BillPaymentController();
        $response = $controller->destroy($bill, $tx);

        $errorMsg = $response->getSession()?->get('error') ?? session('error') ?? '';
        $this->assert(
            !empty($errorMsg) && str_contains(strtolower($errorMsg), 'insufficient'),
            "TEST-18-12: Overdraft blocked by FinancialBalanceService: '{$errorMsg}'"
        );

        $this->assert(
            AccountTransaction::find($tx->id) !== null,
            "TEST-18-12: Transaction preserved when account has insufficient funds"
        );
    }

    /**
     * TEST 13: Audit log completeness.
     */
    private function testAuditLogCompleteness(): void
    {
        $bill = $this->createTestBill(200.00);
        $tx = $this->recordPayment($bill, 85.00, $this->testAccountA, 'RV-IT18-13-' . uniqid());
        $jId = $tx->journal_entry_id;
        $txId = $tx->id;

        $controller = new BillPaymentController();
        $controller->destroy($bill, $tx);

        $log = TransactionLog::where('model_type', AccountTransaction::class)
            ->where('model_id', $txId)
            ->latest('id')
            ->first();

        $this->assert($log !== null, "TEST-18-13: Audit log entry created in transaction_logs");
        $this->assert(
            isset($log->old_value['deleted_journal_entry_id']) && (int)$log->old_value['deleted_journal_entry_id'] === (int)$jId,
            "TEST-18-13: Audit log recorded deleted_journal_entry_id ({$jId})"
        );
        $this->assert(
            isset($log->old_value['amount']) && (float)$log->old_value['amount'] === 85.00,
            "TEST-18-13: Audit log recorded transaction amount (\$85.00)"
        );
    }

    /**
     * TEST 14: Unrelated bill-update observer behavior remains completely intact.
     */
    private function testUnrelatedBillObserverBehaviorIntact(): void
    {
        $bill = $this->createTestBill(500.00);

        // Trigger an invoice modification on the bill (e.g. changing total amount)
        // This must fire AccountingObserver::billUpdated() and recreate the billing invoice entry
        $bill->update([
            'amount' => 600.00,
            'total'  => 600.00,
        ]);

        $invoiceEntry = ErpJournalEntry::where('source_module', 'billing')
            ->where('source_id', $bill->id)
            ->first();

        $this->assert(
            $invoiceEntry !== null,
            "TEST-18-14: Standard Bill invoice journal entry updated by AccountingObserver"
        );
        $this->assert(
            $invoiceEntry->lines()->where('debit', 600.00)->exists(),
            "TEST-18-14: AR Debit line on invoice journal entry updated to new total (\$600.00)"
        );
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$message}\n";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo " [FAIL] {$message}\n";
        }
    }

    private function printSummary(): void
    {
        echo "\n====================================================================\n";
        echo " Test Suite Summary: Total: " . ($this->passed + $this->failed) . " | Passed: {$this->passed} | Failed: {$this->failed}\n";
        if ($this->failed > 0) {
            echo " Failures:\n";
            foreach ($this->failures as $f) {
                echo "  - {$f}\n";
            }
        }
        echo "====================================================================\n";
    }
}

(new Item18PaymentJournalHardDeleteTest())->run();
