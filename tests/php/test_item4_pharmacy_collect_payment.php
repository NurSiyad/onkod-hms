<?php

/**
 * Test Suite: HMS Phase 2A — Item 4: Pharmacy POS Collect Payment
 *
 * Comprehensive Test Coverage:
 *  T01  Route pharmacy_sales.collect_payment is registered as POST.
 *  T02  ActionControlService registers pharmacy_sales.collect_payment.
 *  T03  RoleMiddleware actionMap maps collect_payment -> collect_payment.
 *  T04  Validation rejects missing / zero / negative amount.
 *  T05  Validation rejects overpayment.
 *  T06  Validation rejects COA-only account server-side.
 *  T07  Validation rejects inactive account server-side.
 *  T08  Validation rejects duplicate RV number.
 *  T09  Partial payment sets paid_amount correctly, status = 'partial'.
 *  T10  Final settlement sets paid_amount = total, status = 'completed'.
 *  T11  AccountTransaction created with rv_number, reference, type = income.
 *  T12  Account balance incremented exactly once per receipt.
 *  T13  Balanced GL journal (Dr Cash/Bank, Cr AR 103000, source_module = pharmacy_payment).
 *  T14  All changes rolled back when GL posting fails (AR account hidden).
 *  T15  destroy() blocked when multiple payment receipts exist (Deletion Case D).
 *  T16  Return workflow: paid_amount increase reflected in refundable calc.
 *  T17  Stale-balance guard: collecting against a fully-paid sale is rejected.
 *  T18  RBAC: Permission registered in permissions table and assigned to roles.
 *  T19  RBAC: Pharmacist user has permission, sees action button, collects payment.
 *  T20  RBAC: Unauthorized user rejected with 403 Forbidden, cannot see action.
 *  T21  RBAC: Root admin bypasses permission checks unconditionally.
 *  T22  Deletion Case A: Zero-receipt deletion decrements zero and deletes sale.
 *  T23  Deletion Case B: Single-receipt matching account decrements correctly.
 *  T24  Deletion Case C: Single-receipt differing account decrements actual receipt account, leaving sale.account_id intact (Remediation Fix).
 *  T25  Deletion Case E: Sale with return records is blocked from deletion.
 *  T26  Cancelled sale guard: Collecting payment on cancelled sale is rejected.
 *
 * All database writes are wrapped in DB::beginTransaction() + DB::rollBack()
 * so they leave NO persistent changes in the live database.
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\PharmacyReturn;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Models\User;
use App\Models\Permission;
use App\Services\ActionControlService;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Controllers\PharmacySaleController;
use Illuminate\Http\Request as LaravelRequest;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Item4PharmacyCollectPaymentTest
{
    private int    $passed   = 0;
    private int    $failed   = 0;
    private array  $failures = [];

    private ?Account    $cashAccount       = null;
    private ?Account    $secondCashAccount = null;
    private ?Account    $arAccount         = null;
    private ?Patient    $patient           = null;
    private ?Medicine   $medicine          = null;
    private ?User       $rootUser          = null;
    private ?User       $pharmacistUser    = null;
    private ?User       $unauthorizedUser  = null;

    // ─── Assertion helpers ────────────────────────────────────────────────────

    private function assert(bool $condition, string $testName, string $detail = ''): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$testName}\n";
        } else {
            $this->failed++;
            $msg = "  [FAIL] {$testName}" . ($detail ? " — {$detail}" : '');
            $this->failures[] = $msg;
            echo "{$msg}\n";
        }
    }

    private function ok(bool $condition, string $testName, string $detail = ''): void
    {
        $this->assert($condition, $testName, $detail);
    }

    // ─── Seed data loader ─────────────────────────────────────────────────────

    private function loadSeedData(): bool
    {
        $this->cashAccount = Account::where('is_coa_only', false)
            ->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); })
            ->orderBy('id')
            ->first();

        $this->secondCashAccount = Account::where('is_coa_only', false)
            ->where('id', '!=', $this->cashAccount?->id)
            ->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); })
            ->orderBy('id')
            ->first();

        $this->arAccount = Account::withoutGlobalScopes()->where('code', '103000')->first();
        $this->patient   = Patient::orderBy('id')->first();
        $this->medicine  = Medicine::where('stock', '>', 5)->orderBy('id')->first();

        $this->rootUser         = User::where('role', 'root_admin')->first();
        $this->pharmacistUser   = User::where('role', 'pharmacist')->first();
        $this->unauthorizedUser = User::whereIn('role', ['receptionist', 'doctor', 'nurse', 'accountant'])->first();

        echo "\n--- Seed Data ---\n";
        echo "Primary Cash Account   : " . ($this->cashAccount ? $this->cashAccount->name . " (id={$this->cashAccount->id})" : "NONE") . "\n";
        echo "Secondary Cash Account : " . ($this->secondCashAccount ? $this->secondCashAccount->name . " (id={$this->secondCashAccount->id})" : "NONE") . "\n";
        echo "AR Account             : " . ($this->arAccount ? "103000 (id={$this->arAccount->id})" : "NONE") . "\n";
        echo "Patient                : " . ($this->patient ? $this->patient->first_name . " {$this->patient->last_name}" : "NONE") . "\n";
        echo "Medicine               : " . ($this->medicine ? $this->medicine->name . " stock={$this->medicine->stock}" : "NONE") . "\n";
        echo "Root User              : " . ($this->rootUser ? $this->rootUser->name : "NONE") . "\n";
        echo "Pharmacist User        : " . ($this->pharmacistUser ? $this->pharmacistUser->name : "NONE") . "\n";
        echo "Unauthorized User      : " . ($this->unauthorizedUser ? $this->unauthorizedUser->name . " ({$this->unauthorizedUser->role})" : "NONE") . "\n";

        return $this->cashAccount && $this->secondCashAccount && $this->arAccount && $this->patient
            && $this->medicine && $this->rootUser && $this->pharmacistUser && $this->unauthorizedUser;
    }

    // ─── Test helpers ─────────────────────────────────────────────────────────

    private function createTestSale(float $total, float $paidAmount, ?int $accountId = null): PharmacySale
    {
        $sale = PharmacySale::create([
            'invoice_number'  => 'TST-' . uniqid(),
            'patient_id'      => $this->patient->id,
            'sale_date'       => now()->toDateString(),
            'total_amount'    => $total,
            'tax_amount'      => 0,
            'discount_amount' => 0,
            'paid_amount'     => $paidAmount,
            'tax_percent'     => 0,
            'account_id'      => $accountId ?? ($paidAmount > 0 ? $this->cashAccount->id : null),
            'sold_by'         => $this->rootUser->id,
            'status'          => $paidAmount >= $total
                ? 'completed'
                : ($paidAmount > 0 ? 'partial' : 'pending'),
        ]);

        PharmacySaleItem::create([
            'pharmacy_sale_id' => $sale->id,
            'medicine_id'      => $this->medicine->id,
            'quantity'         => 1,
            'unit_price'       => $total,
            'subtotal'         => $total,
        ]);

        return $sale;
    }

    private function callCollectPayment(PharmacySale $sale, array $data): \Illuminate\Http\RedirectResponse
    {
        $session = app('session.store');
        $session->flush();
        $controller = app(PharmacySaleController::class);
        $request    = LaravelRequest::create(
            route('pharmacy_sales.collect_payment', $sale),
            'POST',
            $data
        );
        $request->setLaravelSession($session);
        return $controller->collectPayment($request, $sale);
    }

    // ─── Static / non-DB tests ────────────────────────────────────────────────

    public function testRouteRegistration(): void
    {
        echo "\n[T01] Route Registration\n";
        $routes = Route::getRoutes();
        $route  = $routes->getByName('pharmacy_sales.collect_payment');
        $this->ok($route !== null, 'Route pharmacy_sales.collect_payment exists');
        if ($route) {
            $this->ok(in_array('POST', $route->methods()), 'Route uses POST method');
            $this->ok(
                str_contains($route->getActionName(), 'collectPayment'),
                'Route maps to collectPayment'
            );
        }
    }

    public function testActionControlService(): void
    {
        echo "\n[T02] ActionControlService Registration\n";
        $src = file_get_contents(app_path('Services/ActionControlService.php'));
        $this->ok(
            str_contains($src, 'pharmacy_sales.collect_payment'),
            'pharmacy_sales.collect_payment registered in ActionControlService'
        );
    }

    public function testRoleMiddlewareActionMap(): void
    {
        echo "\n[T03] RoleMiddleware actionMap\n";
        $src = file_get_contents(app_path('Http/Middleware/RoleMiddleware.php'));
        $this->ok(
            str_contains($src, "'collect_payment'"),
            "collect_payment entry found in RoleMiddleware actionMap"
        );
    }

    // ─── DB-transactional tests ───────────────────────────────────────────────

    public function testValidationMissingZeroAmount(): void
    {
        echo "\n[T04] Validation — missing / zero / negative amount\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);

            // Missing amount
            $threw = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T04A-' . uniqid(),
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (ValidationException $e) {
                $threw = isset($e->errors()['amount']);
            }
            $this->ok($threw, 'Rejects missing amount');

            // Zero amount
            $threw = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T04B-' . uniqid(),
                    'amount'         => 0,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (ValidationException $e) {
                $threw = isset($e->errors()['amount']);
            }
            $this->ok($threw, 'Rejects zero amount');

            // Negative amount
            $threw = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T04C-' . uniqid(),
                    'amount'         => -10,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (ValidationException $e) {
                $threw = isset($e->errors()['amount']);
            }
            $this->ok($threw, 'Rejects negative amount');
        } finally {
            DB::rollBack();
        }
    }

    public function testValidationOverpayment(): void
    {
        echo "\n[T05] Validation — overpayment\n";
        DB::beginTransaction();
        try {
            $sale  = $this->createTestSale(100, 0);
            $threw = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T05-' . uniqid(),
                    'amount'         => 200,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (ValidationException $e) {
                $threw = isset($e->errors()['amount']);
            }
            $this->ok($threw, 'Rejects amount > outstanding balance');
        } finally {
            DB::rollBack();
        }
    }

    public function testValidationCoaOnlyAccount(): void
    {
        echo "\n[T06] Validation — COA-only account rejected\n";
        DB::beginTransaction();
        try {
            $sale     = $this->createTestSale(100, 0);
            $response = $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T06-' . uniqid(),
                'amount'         => 50,
                'account_id'     => $this->arAccount->id,  // is_coa_only = true
                'payment_method' => 'cash',
            ]);
            $sessionErrors = $response->getSession()->get('errors');
            $this->ok(
                $sessionErrors !== null && $sessionErrors->has('account_id'),
                'Rejects COA-only account with account_id error'
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testValidationInactiveAccount(): void
    {
        echo "\n[T07] Validation — inactive account rejected\n";
        DB::beginTransaction();
        try {
            $inactive = Account::create([
                'name'        => 'TEST_INACTIVE_' . uniqid(),
                'type'        => 'cash',
                'is_coa_only' => false,
                'is_active'   => false,
                'balance'     => 0,
            ]);

            $sale     = $this->createTestSale(100, 0);
            $response = $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T07-' . uniqid(),
                'amount'         => 50,
                'account_id'     => $inactive->id,
                'payment_method' => 'cash',
            ]);
            $sessionErrors = $response->getSession()->get('errors');
            $this->ok(
                $sessionErrors !== null && $sessionErrors->has('account_id'),
                'Rejects inactive account with account_id error'
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testValidationDuplicateRvNumber(): void
    {
        echo "\n[T08] Validation — duplicate RV number\n";
        DB::beginTransaction();
        try {
            $existingRv = 'RV-DUPE-' . uniqid();
            AccountTransaction::create([
                'account_id'  => $this->cashAccount->id,
                'type'        => 'income',
                'amount'      => 1,
                'rv_number'   => $existingRv,
                'description' => 'Seed for T08',
                'created_by'  => $this->rootUser->id,
            ]);

            $sale  = $this->createTestSale(100, 0);
            $threw = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => $existingRv,
                    'amount'         => 50,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (ValidationException $e) {
                $threw = isset($e->errors()['rv_number']);
            }
            $this->ok($threw, 'Rejects duplicate rv_number with validation error');
        } finally {
            DB::rollBack();
        }
    }

    public function testPartialPayment(): void
    {
        echo "\n[T09] Partial payment — state transition\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);
            $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T09-' . uniqid(),
                'amount'         => 40,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);
            $sale->refresh();
            $this->ok(
                abs((float)$sale->paid_amount - 40.00) < 0.01,
                "paid_amount = 40.00 after partial payment",
                "got {$sale->paid_amount}"
            );
            $this->ok(
                $sale->status === 'partial',
                "status = 'partial'",
                "got {$sale->status}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testFinalSettlement(): void
    {
        echo "\n[T10] Final settlement — status = completed\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 40);
            $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T10-' . uniqid(),
                'amount'         => 60,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'bank_transfer',
            ]);
            $sale->refresh();
            $this->ok(
                abs((float)$sale->paid_amount - 100.00) < 0.01,
                "paid_amount = 100.00 after final payment",
                "got {$sale->paid_amount}"
            );
            $this->ok(
                $sale->status === 'completed',
                "status = 'completed'",
                "got {$sale->status}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testAccountTransactionRecord(): void
    {
        echo "\n[T11] AccountTransaction created correctly\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);
            $rv   = 'RV-T11-' . uniqid();
            $this->callCollectPayment($sale, [
                'rv_number'      => $rv,
                'amount'         => 55,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'card',
                'notes'          => 'Test T11',
            ]);

            $tx = AccountTransaction::where('reference_type', PharmacySale::class)
                ->where('reference_id', $sale->id)
                ->where('rv_number', $rv)
                ->first();

            $this->ok($tx !== null, 'AccountTransaction found with rv_number');
            if ($tx) {
                $this->ok($tx->type === 'income',           "type = 'income'",           "got {$tx->type}");
                $this->ok(abs((float)$tx->amount - 55) < 0.01, "amount = 55.00",         "got {$tx->amount}");
                $this->ok($tx->account_id === $this->cashAccount->id, 'account_id correct');
                $this->ok(str_contains($tx->description ?? '', $sale->invoice_number), 'description contains invoice_number');
            }
        } finally {
            DB::rollBack();
        }
    }

    public function testAccountBalanceIncrementedOnce(): void
    {
        echo "\n[T12] Account balance incremented exactly once\n";
        DB::beginTransaction();
        try {
            $rawBefore = (float) DB::table('accounts')->where('id', $this->cashAccount->id)->value('balance');

            $sale = $this->createTestSale(100, 0);
            $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T12-' . uniqid(),
                'amount'         => 70,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);

            $rawAfter = (float) DB::table('accounts')->where('id', $this->cashAccount->id)->value('balance');
            $delta = round($rawAfter - $rawBefore, 2);
            $this->ok(
                abs($delta - 70.00) < 0.01,
                "Account balance increased by exactly 70.00",
                "delta was {$delta}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testBalancedGlJournalPosted(): void
    {
        echo "\n[T13] Balanced GL journal posted (Dr Cash, Cr AR 103000)\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);
            $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T13-' . uniqid(),
                'amount'         => 80,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);

            $entry = ErpJournalEntry::where('source_module', 'pharmacy_payment')
                ->where('source_id', $sale->id)
                ->orderBy('id', 'desc')
                ->first();

            $this->ok($entry !== null, 'ErpJournalEntry exists with source_module = pharmacy_payment');

            if ($entry) {
                $lines       = $entry->lines()->get();
                $totalDebit  = round((float)$lines->sum('debit'),  2);
                $totalCredit = round((float)$lines->sum('credit'), 2);

                $this->ok(abs($totalDebit - 80.00) < 0.01,  "Total debit = 80.00",  "got {$totalDebit}");
                $this->ok(abs($totalCredit - 80.00) < 0.01, "Total credit = 80.00", "got {$totalCredit}");
                $this->ok(abs($totalDebit - $totalCredit) < 0.01, 'Entry is balanced');

                $debitLine  = $lines->where('debit',  '>', 0)->first();
                $creditLine = $lines->where('credit', '>', 0)->first();

                $this->ok(
                    $debitLine && $debitLine->account_id == $this->cashAccount->id,
                    'Debit line is on Cash/Bank account'
                );
                $this->ok(
                    $creditLine && $creditLine->account_id == $this->arAccount->id,
                    'Credit line is on AR 103000'
                );
            }
        } finally {
            DB::rollBack();
        }
    }

    public function testRollbackOnGlFailure(): void
    {
        echo "\n[T14] Rollback on GL posting failure (AR account hidden)\n";
        DB::beginTransaction();
        try {
            // Hide the AR account so the posting engine throws
            DB::table('accounts')
                ->where('id', $this->arAccount->id)
                ->update(['code' => '103000_HIDDEN_T14']);

            $sale       = $this->createTestSale(100, 0);
            $paidBefore = (float)$sale->paid_amount;
            $txBefore   = AccountTransaction::where('reference_type', PharmacySale::class)
                ->where('reference_id', $sale->id)->count();

            // Call collectPayment — should fail with error session or thrown exception
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T14-' . uniqid(),
                    'amount'         => 50,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (\Exception $e) {
                // swallow — tested via side-effects below
            }

            $sale->refresh();
            $txAfter = AccountTransaction::where('reference_type', PharmacySale::class)
                ->where('reference_id', $sale->id)->count();

            $this->ok(
                abs((float)$sale->paid_amount - $paidBefore) < 0.01,
                'paid_amount unchanged after failed GL posting',
                "before={$paidBefore}, after={$sale->paid_amount}"
            );
            $this->ok(
                $txAfter === $txBefore,
                'No AccountTransaction created on GL failure',
                "before={$txBefore}, after={$txAfter}"
            );
        } finally {
            // Restore AR code before rolling back
            DB::table('accounts')
                ->where('id', $this->arAccount->id)
                ->update(['code' => '103000']);
            DB::rollBack();
        }
    }

    public function testDestroyBlockedWithMultipleReceipts(): void
    {
        echo "\n[T15] destroy() blocked when multiple payment receipts exist (Deletion Case D)\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);

            // Inject two AccountTransaction records manually
            AccountTransaction::create([
                'account_id'     => $this->cashAccount->id,
                'type'           => 'income',
                'amount'         => 40,
                'reference_type' => PharmacySale::class,
                'reference_id'   => $sale->id,
                'rv_number'      => 'RV-DEL1-' . uniqid(),
                'description'    => 'First receipt',
                'created_by'     => $this->rootUser->id,
            ]);
            AccountTransaction::create([
                'account_id'     => $this->cashAccount->id,
                'type'           => 'income',
                'amount'         => 60,
                'reference_type' => PharmacySale::class,
                'reference_id'   => $sale->id,
                'rv_number'      => 'RV-DEL2-' . uniqid(),
                'description'    => 'Second receipt',
                'created_by'     => $this->rootUser->id,
            ]);

            $controller = app(PharmacySaleController::class);
            $response   = $controller->destroy($sale);

            $saleStillExists = PharmacySale::find($sale->id) !== null;
            $this->ok($saleStillExists, 'Sale NOT deleted when multiple receipts exist');

            $sessionError = $response->getSession()->get('error', '');
            $this->ok(
                str_contains(strtolower($sessionError), 'receipt')
                || str_contains(strtolower($sessionError), 'payment'),
                'Error message references receipts/payments',
                "got: {$sessionError}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testReturnWorkflowCompatibility(): void
    {
        echo "\n[T16] Return workflow compatibility — paid_amount increase reflected\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);
            $this->ok((float)$sale->paid_amount === 0.0, 'Initial paid_amount = 0');

            // Collect $60
            $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T16-' . uniqid(),
                'amount'         => 60,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);
            $sale->refresh();
            $this->ok(
                abs((float)$sale->paid_amount - 60.00) < 0.01,
                'paid_amount = 60.00 after collect',
                "got {$sale->paid_amount}"
            );

            // Simulate PharmacyReturnController refundable calculation (full return of $100)
            $prevRefundsTotal = 0;
            $netPaid          = max(0.0, (float)$sale->paid_amount - $prevRefundsTotal);
            $returnTotal      = 100.0;
            $newReducedTotal  = max(0.0, (float)$sale->total_amount - $returnTotal);
            $excessCashPaid   = max(0.0, $netPaid - $newReducedTotal);
            $maxRefundable    = min($returnTotal, $excessCashPaid);

            $this->ok(
                abs($maxRefundable - 60.00) < 0.01,
                'maxRefundable = 60.00 (reflects collected payment)',
                "got {$maxRefundable}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testStaleSaleGuard(): void
    {
        echo "\n[T17] Stale-balance guard — collecting on fully-paid sale rejected\n";
        DB::beginTransaction();
        try {
            $sale = $this->createTestSale(100, 0);

            // Simulate a concurrent full payment already committed
            DB::table('pharmacy_sales')->where('id', $sale->id)->update([
                'paid_amount' => 100.00,
                'status'      => 'completed',
            ]);
            $sale->refresh();

            // Now try to collect $1 more — must be rejected
            $rejected = false;
            try {
                $response = $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T17-' . uniqid(),
                    'amount'         => 1,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
                $sessionErr = $response->getSession()->get('error', '');
                if ($sessionErr || $response->getSession()->get('errors')) {
                    $rejected = true;
                }
            } catch (ValidationException $e) {
                $rejected = true;
            } catch (\Exception $e) {
                $rejected = true;
            }
            $this->ok($rejected, 'Collecting on a fully-paid sale is rejected');
        } finally {
            DB::rollBack();
        }
    }

    // ─── Remediation Tests: RBAC Registration & Authorization ─────────────────

    public function testRbacPermissionRegistration(): void
    {
        echo "\n[T18] RBAC: Permission exists in permissions table and assigned to roles\n";
        $perm = Permission::where('slug', 'pharmacy_sales.collect_payment')->first();
        $this->ok($perm !== null, 'Permission pharmacy_sales.collect_payment exists in database');
        if ($perm) {
            $this->ok($perm->module === 'Pharmacy POS & Sales', "module = 'Pharmacy POS & Sales'", "got {$perm->module}");
            $this->ok($perm->action === 'Collect Payment',      "action = 'Collect Payment'",      "got {$perm->action}");

            // Verify assignment in role_permission table
            $assignedRoles = DB::table('role_permission')
                ->join('roles', 'role_permission.role_id', '=', 'roles.id')
                ->where('role_permission.permission_id', $perm->id)
                ->pluck('roles.slug')
                ->toArray();

            $this->ok(in_array('pharmacist', $assignedRoles),   'Permission assigned to pharmacist role');
            $this->ok(in_array('super_admin', $assignedRoles),  'Permission assigned to super_admin role');
        }
    }

    public function testRbacPharmacistAuthorization(): void
    {
        echo "\n[T19] RBAC: Pharmacist user authorization & action display\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->pharmacistUser);

            $hasPerm = auth()->user()->hasPermission('pharmacy_sales.collect_payment');
            $canShow = auth()->user()->canShowAction('pharmacy_sales.collect_payment');

            $this->ok($hasPerm, 'Pharmacist hasPermission(pharmacy_sales.collect_payment) is true');
            $this->ok($canShow, 'Pharmacist canShowAction(pharmacy_sales.collect_payment) is true');

            // Pharmacist should successfully execute collectPayment
            $sale = $this->createTestSale(100, 0);
            $response = $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T19-' . uniqid(),
                'amount'         => 35,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);

            $this->ok(
                $response->getStatusCode() === 302 && !$response->getSession()->has('error'),
                'Pharmacist executes collectPayment without 403 Forbidden'
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testRbacUnauthorizedUserRejected(): void
    {
        echo "\n[T20] RBAC: Unauthorized user rejected with 403 Forbidden\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->unauthorizedUser);

            $hasPerm = auth()->user()->hasPermission('pharmacy_sales.collect_payment');
            $canShow = auth()->user()->canShowAction('pharmacy_sales.collect_payment');

            $this->ok(!$hasPerm, "Unauthorized user ({$this->unauthorizedUser->role}) hasPermission is false");
            $this->ok(!$canShow, "Unauthorized user ({$this->unauthorizedUser->role}) canShowAction is false");

            // Attempting collectPayment must abort with 403
            $sale = $this->createTestSale(100, 0);
            $threw403 = false;
            try {
                $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T20-' . uniqid(),
                    'amount'         => 25,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
            } catch (HttpException $e) {
                if ($e->getStatusCode() === 403) {
                    $threw403 = true;
                }
            }

            $this->ok($threw403, 'Unauthorized user is rejected with HTTP 403 Forbidden');
        } finally {
            DB::rollBack();
        }
    }

    public function testRbacRootAdminBypass(): void
    {
        echo "\n[T21] RBAC: Root admin bypasses authorization unconditionally\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);

            $isRoot  = auth()->user()->isRootAdmin();
            $canShow = auth()->user()->canShowAction('pharmacy_sales.collect_payment');

            $this->ok($isRoot,  'User isRootAdmin() is true');
            $this->ok($canShow, 'Root admin canShowAction(pharmacy_sales.collect_payment) is true');

            $sale = $this->createTestSale(100, 0);
            $response = $this->callCollectPayment($sale, [
                'rv_number'      => 'RV-T21-' . uniqid(),
                'amount'         => 45,
                'account_id'     => $this->cashAccount->id,
                'payment_method' => 'cash',
            ]);

            $this->ok(
                $response->getStatusCode() === 302 && !$response->getSession()->has('error'),
                'Root admin executes collectPayment successfully'
            );
        } finally {
            DB::rollBack();
        }
    }

    // ─── Remediation Tests: Deletion Lifecycle Cases A, B, C, E ───────────────

    public function testDeletionCaseAZeroReceipts(): void
    {
        echo "\n[T22] Deletion Case A: Zero-receipt deletion does not alter account balances\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);
            $sale = $this->createTestSale(100, 0);

            $balBefore = (float) $this->cashAccount->fresh()->balance;

            $controller = app(PharmacySaleController::class);
            $response   = $controller->destroy($sale);

            $balAfter  = (float) $this->cashAccount->fresh()->balance;
            $saleGone  = PharmacySale::find($sale->id) === null;

            $this->ok($saleGone, 'Sale deleted successfully');
            $this->ok(abs($balAfter - $balBefore) < 0.001, 'Cash account balance completely unchanged (delta = 0)');
        } finally {
            DB::rollBack();
        }
    }

    public function testDeletionCaseBSingleReceiptMatchingAccount(): void
    {
        echo "\n[T23] Deletion Case B: Single receipt with matching account decrements correctly\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);
            $sale = $this->createTestSale(100, 50, $this->cashAccount->id);

            // Record matching AccountTransaction
            $tx = AccountTransaction::create([
                'account_id'     => $this->cashAccount->id,
                'type'           => 'income',
                'amount'         => 50,
                'reference_type' => PharmacySale::class,
                'reference_id'   => $sale->id,
                'rv_number'      => 'RV-DEL-B-' . uniqid(),
                'description'    => 'Receipt for T23',
                'created_by'     => $this->rootUser->id,
            ]);

            // Set account balance to 100 before deletion
            DB::table('accounts')->where('id', $this->cashAccount->id)->update(['balance' => 100.00]);
            $balBefore = (float) $this->cashAccount->fresh()->balance;

            $controller = app(PharmacySaleController::class);
            $response   = $controller->destroy($sale);

            $balAfter = (float) $this->cashAccount->fresh()->balance;
            $delta    = round($balAfter - $balBefore, 2);

            $this->ok(abs($delta - (-50.00)) < 0.01, 'Cash account decremented by exactly 50.00', "delta was {$delta}");
            $this->ok(AccountTransaction::find($tx->id) === null, 'AccountTransaction record deleted');
            $this->ok(PharmacySale::find($sale->id) === null, 'PharmacySale record deleted');
        } finally {
            DB::rollBack();
        }
    }

    public function testDeletionCaseCSingleReceiptDifferingAccount(): void
    {
        echo "\n[T24] Deletion Case C (Remediation Fix): Decrement actual receipt account, NOT sale.account_id\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);
            $accReceipt = $this->cashAccount;
            $accSale    = $this->secondCashAccount;

            // Sale points to Account B (accSale), but receipt was deposited into Account A (accReceipt)
            $sale = $this->createTestSale(100, 50, $accSale->id);

            $tx = AccountTransaction::create([
                'account_id'     => $accReceipt->id,
                'type'           => 'income',
                'amount'         => 50,
                'reference_type' => PharmacySale::class,
                'reference_id'   => $sale->id,
                'rv_number'      => 'RV-DEL-C-' . uniqid(),
                'description'    => 'Receipt for T24 in differing account',
                'created_by'     => $this->rootUser->id,
            ]);

            // Set known balances
            DB::table('accounts')->where('id', $accReceipt->id)->update(['balance' => 200.00]);
            DB::table('accounts')->where('id', $accSale->id)->update(['balance' => 300.00]);

            $balReceiptBefore = (float) $accReceipt->fresh()->balance;
            $balSaleBefore    = (float) $accSale->fresh()->balance;

            $controller = app(PharmacySaleController::class);
            $response   = $controller->destroy($sale);

            $balReceiptAfter = (float) $accReceipt->fresh()->balance;
            $balSaleAfter    = (float) $accSale->fresh()->balance;

            $deltaReceipt = round($balReceiptAfter - $balReceiptBefore, 2);
            $deltaSale    = round($balSaleAfter - $balSaleBefore, 2);

            $this->ok(
                abs($deltaReceipt - (-50.00)) < 0.01,
                'Receipt Account (Account A) decremented by exactly 50.00',
                "delta was {$deltaReceipt}"
            );
            $this->ok(
                abs($deltaSale - 0.00) < 0.001,
                'Sale Account (Account B) is untouched (delta = 0.00)',
                "delta was {$deltaSale}"
            );
            $this->ok(AccountTransaction::find($tx->id) === null, 'AccountTransaction record deleted');
            $this->ok(PharmacySale::find($sale->id) === null, 'PharmacySale record deleted');
        } finally {
            DB::rollBack();
        }
    }

    public function testDeletionCaseEAssociatedReturnsBlocked(): void
    {
        echo "\n[T25] Deletion Case E: Sale with return records is blocked from deletion\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);
            $sale = $this->createTestSale(100, 100);

            // Create associated return record
            PharmacyReturn::create([
                'serial_number'    => 99999,
                'return_number'    => 'RET-TST-' . uniqid(),
                'pharmacy_sale_id' => $sale->id,
                'patient_id'       => $this->patient->id,
                'return_date'      => now()->toDateString(),
                'return_reason'    => 'Test return guard',
                'status'           => 'completed',
                'subtotal'         => 20.00,
                'total_amount'     => 20.00,
                'refund_amount'    => 20.00,
                'created_by'       => $this->rootUser->id,
            ]);

            $controller = app(PharmacySaleController::class);
            $response   = $controller->destroy($sale);

            $saleStillExists = PharmacySale::find($sale->id) !== null;
            $this->ok($saleStillExists, 'Sale with associated return records is NOT deleted');

            $sessionError = $response->getSession()->get('error', '');
            $this->ok(
                str_contains(strtolower($sessionError), 'return'),
                'Session error mentions return records',
                "got: {$sessionError}"
            );
        } finally {
            DB::rollBack();
        }
    }

    public function testCancelledSaleGuard(): void
    {
        echo "\n[T26] Cancelled sale guard: Collecting payment on cancelled sale is rejected\n";
        DB::beginTransaction();
        try {
            auth()->setUser($this->rootUser);
            $sale = $this->createTestSale(100, 0);

            DB::table('pharmacy_sales')->where('id', $sale->id)->update(['status' => 'cancelled']);
            $sale->refresh();

            $rejected = false;
            try {
                $response = $this->callCollectPayment($sale, [
                    'rv_number'      => 'RV-T26-' . uniqid(),
                    'amount'         => 30,
                    'account_id'     => $this->cashAccount->id,
                    'payment_method' => 'cash',
                ]);
                $errMsg = $response->getSession()->get('error', '');
                if (str_contains(strtolower($errMsg), 'cancelled')) {
                    $rejected = true;
                }
            } catch (ValidationException $e) {
                $rejected = isset($e->errors()['amount'])
                    && str_contains($e->errors()['amount'][0], 'cancelled');
            } catch (\Exception $e) {
                $rejected = str_contains(strtolower($e->getMessage()), 'cancelled');
            }

            $this->ok($rejected, 'Rejects collecting payment on cancelled sale');
        } finally {
            DB::rollBack();
        }
    }

    // ─── Entry point ──────────────────────────────────────────────────────────

    public function runAll(): void
    {
        echo "====================================================================\n";
        echo "HMS Phase 2A — Item 4: Pharmacy POS Collect Payment — Test Suite\n";
        echo "====================================================================\n";

        // Static tests (no DB needed)
        $this->testRouteRegistration();
        $this->testActionControlService();
        $this->testRoleMiddlewareActionMap();

        // Load seed data
        $ok = $this->loadSeedData();

        if (!$ok) {
            echo "\n[SKIP] DB Tests: Missing required seed data. Cannot proceed.\n";
        } else {
            // Set default auth user
            auth()->setUser($this->rootUser);

            // DB-transactional tests
            $this->testValidationMissingZeroAmount();
            $this->testValidationOverpayment();
            $this->testValidationCoaOnlyAccount();
            $this->testValidationInactiveAccount();
            $this->testValidationDuplicateRvNumber();
            $this->testPartialPayment();
            $this->testFinalSettlement();
            $this->testAccountTransactionRecord();
            $this->testAccountBalanceIncrementedOnce();
            $this->testBalancedGlJournalPosted();
            $this->testRollbackOnGlFailure();
            $this->testDestroyBlockedWithMultipleReceipts();
            $this->testReturnWorkflowCompatibility();
            $this->testStaleSaleGuard();

            // Remediation Tests (RBAC & Deletion Cases)
            $this->testRbacPermissionRegistration();
            $this->testRbacPharmacistAuthorization();
            $this->testRbacUnauthorizedUserRejected();
            $this->testRbacRootAdminBypass();
            $this->testDeletionCaseAZeroReceipts();
            $this->testDeletionCaseBSingleReceiptMatchingAccount();
            $this->testDeletionCaseCSingleReceiptDifferingAccount();
            $this->testDeletionCaseEAssociatedReturnsBlocked();
            $this->testCancelledSaleGuard();
        }

        echo "\n====================================================================\n";
        echo " Results — Passed: {$this->passed}, Failed: {$this->failed}\n";
        if ($this->failed > 0) {
            echo "\n Failures:\n";
            foreach ($this->failures as $f) {
                echo "   {$f}\n";
            }
        }
        echo "====================================================================\n";
    }
}

(new Item4PharmacyCollectPaymentTest())->runAll();
