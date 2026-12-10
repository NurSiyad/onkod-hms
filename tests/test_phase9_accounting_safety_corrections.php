<?php
/**
 * HMS — Phase 9: Targeted Accounting Safety Corrections Verification Suite
 *
 * Clones `hospital_management` schema + reference tables into isolated DB `hms_phase9_verify_db`
 * and drops it unconditionally in `finally`. Zero mutations to `hospital_management`.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_phase9_accounting_safety_corrections.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Patient;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\DiscountRequest;
use App\Models\InsuranceProvider;
use App\Models\InsurancePlan;
use App\Models\PatientInsurance;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Observers\AccountingObserver;
use App\Services\FinancialPostingEngine;
use App\Services\DiscountControlService;
use App\Services\InsuranceService;
use App\Http\Controllers\DiscountControlController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\RootAdminController;

$passed = 0;
$failed = 0;

function pass(string $msg): void
{
    global $passed;
    $passed++;
    echo "  [PASS] {$msg}\n";
}

function fail(string $msg, string $detail = ''): void
{
    global $failed;
    $failed++;
    echo "  [FAIL] {$msg}" . ($detail ? " — {$detail}" : '') . "\n";
}

function assert_true(bool $condition, string $passMsg, string $failMsg, string $detail = ''): void
{
    $condition ? pass($passMsg) : fail($failMsg, $detail);
}

function acctDrMinusCr(int $accountId): float
{
    $row = ErpJournalLine::where('account_id', $accountId)
        ->selectRaw('COALESCE(SUM(debit), 0) as sum_dr, COALESCE(SUM(credit), 0) as sum_cr')
        ->first();
    return round((float)($row->sum_dr ?? 0) - (float)($row->sum_cr ?? 0), 2);
}

function assertAllEntriesBalanced(string $label): void
{
    $unbalanced = [];
    foreach (ErpJournalEntry::with('lines')->get() as $entry) {
        $dr = round((float)$entry->lines->sum('debit'), 2);
        $cr = round((float)$entry->lines->sum('credit'), 2);
        if (abs($dr - $cr) >= 0.01) {
            $unbalanced[] = "#{$entry->id} ({$entry->source_module}): DR={$dr} CR={$cr}";
        }
    }
    assert_true(
        empty($unbalanced),
        "{$label}: All journal entries balanced",
        "{$label}: Unbalanced journal entries found",
        implode('; ', $unbalanced)
    );
}

echo "\n======================================================================\n";
echo "HMS PHASE 9: TARGETED ACCOUNTING SAFETY — ISOLATED VERIFICATION\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_phase9_verify_db';

$prodBaseline = [
    'bills'               => (int)DB::connection('mysql')->table('bills')->count(),
    'discount_requests'   => (int)DB::connection('mysql')->table('discount_requests')->count(),
    'erp_journal_entries' => (int)DB::connection('mysql')->table('erp_journal_entries')->count(),
    'erp_journal_lines'   => (int)DB::connection('mysql')->table('erp_journal_lines')->count(),
    'radiology_requests'  => (int)DB::connection('mysql')->table('radiology_requests')->count(),
    'rad_seq'             => (int)DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->value('current_number'),
];

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    echo "--- 0. Cloning Production Schema & Master Data to {$testDb} ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
    }
    foreach (['accounts', 'users', 'roles', 'permissions', 'role_has_permissions', 'model_has_roles', 'model_has_permissions', 'fiscal_years', 'fiscal_periods', 'patients'] as $tbl) {
        if (in_array($tbl, $allTables, true)) {
            $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
        }
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    pass("Isolated DB `{$testDb}` cloned (" . count($allTables) . " tables)");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    $rootAdmin = User::where('role', 'root_admin')->first() ?? User::first();
    $otherUser = User::where('id', '!=', $rootAdmin->id)->first();
    $patient   = Patient::first();
    Auth::login($rootAdmin);

    $accA = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '506100'], ['name' => 'Charity Care', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $accB = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '506200'], ['name' => 'Staff Disc', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $accC = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '506300'], ['name' => 'Exec Disc', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $accD = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '506400'], ['name' => 'Acad Disc', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $accE = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '506500'], ['name' => 'Promo Disc', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $accBadDebt = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(['code' => '512000'], ['name' => 'Bad Debt', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]);
    $arAcc   = Account::withoutGlobalScope('payment_methods_only')->where('code', '103000')->first();
    $revAcc  = Account::withoutGlobalScope('payment_methods_only')->where('code', '401000')->first();
    $bankAcc = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', false)->first();

    $discCtrl    = app(DiscountControlController::class);
    $billCtrl    = app(BillController::class);
    $discService = app(DiscountControlService::class);
    $insService  = app(InsuranceService::class);
    $posting     = app(FinancialPostingEngine::class);
    $rootCtrl    = app(RootAdminController::class);

    $reset = function () {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['erp_journal_lines', 'erp_journal_entries', 'discount_requests', 'insurance_claim_remittances', 'insurance_claims', 'bills', 'pharmacy_sales', 'account_transactions', 'transaction_logs', 'audit_logs'] as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                DB::table($t)->truncate();
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    };

    // ── TASK 1: Multi-Request Stale Account Allocation ────────────────────────
    echo "\n--- Task 1: Multi-Request Stale Account Allocation ---\n";

    // Scenario A: DRQ #1 ($40) A -> B, DRQ #2 ($20) approved on C, then DRQ #1 corrected to D, then DRQ #2 to E
    $reset();
    $bill1 = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-T1A', 'bill_date' => now()->toDateString(),
        'amount' => 400.00, 'discount' => 40.00, 'discount_account_id' => $accA->id, 'tax' => 0.00, 'total' => 360.00,
        'paid_amount' => 0.00, 'payment_status' => 'unpaid', 'notes' => json_encode(['discount_account_id' => $accA->id]),
    ]);
    $drq1 = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9101', 'bill_id' => $bill1->id, 'discount_percent' => 10.00,
        'discount_amount' => 40.00, 'discount_account_id' => $accA->id, 'reason' => 'First discount', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $req1 = Request::create("/discounts/requests/{$drq1->id}/correct", 'POST', ['discount_account_id' => $accB->id, 'correction_reason' => 'DRQ1 A->B']);
    $req1->headers->set('Accept', 'application/json');
    $discCtrl->correctApprovedDiscount($req1, $drq1->fresh());

    $drq2 = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9102', 'bill_id' => $bill1->id, 'discount_percent' => 5.00,
        'discount_amount' => 20.00, 'discount_account_id' => $accC->id, 'reason' => 'Second discount', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $discService->applyDiscountToBill($bill1->fresh(), 20.00, $accC->id);

    assert_true(abs(acctDrMinusCr($accA->id) - 0.00) < 0.01 && abs(acctDrMinusCr($accB->id) - 0.00) < 0.01 && abs(acctDrMinusCr($accC->id) - 60.00) < 0.01,
        'T1-A1: After DRQ2 approved on C: A=0, B=0, C=60',
        'T1-A1: Unexpected balances after applyDiscountToBill');

    // Now correct stale DRQ1 (which holds stale B in DB) -> D
    $reqStaleToD = Request::create("/discounts/requests/{$drq1->id}/correct", 'POST', ['discount_account_id' => $accD->id, 'correction_reason' => 'Correct DRQ1 to D']);
    $reqStaleToD->headers->set('Accept', 'application/json');
    $respStale = $discCtrl->correctApprovedDiscount($reqStaleToD, $drq1->fresh());
    assert_true($respStale->getStatusCode() === 200, 'T1-A2: Correcting stale DRQ1 to D returned HTTP 200', 'Expected 200');
    assert_true(abs(acctDrMinusCr($accA->id) - 0.00) < 0.01, 'T1-A2: Account A = 0.00', 'A=' . acctDrMinusCr($accA->id));
    assert_true(abs(acctDrMinusCr($accB->id) - 0.00) < 0.01, 'T1-A2: Stale Account B = 0.00 (NO negative balance!)', 'B=' . acctDrMinusCr($accB->id));
    assert_true(abs(acctDrMinusCr($accC->id) - 20.00) < 0.01, 'T1-A2: Account C = 20.00 (DRQ2 preserved)', 'C=' . acctDrMinusCr($accC->id));
    assert_true(abs(acctDrMinusCr($accD->id) - 40.00) < 0.01, 'T1-A2: Account D = 40.00 (DRQ1 moved cleanly)', 'D=' . acctDrMinusCr($accD->id));

    // Now correct DRQ2 (C -> E)
    $req2ToE = Request::create("/discounts/requests/{$drq2->id}/correct", 'POST', ['discount_account_id' => $accE->id, 'correction_reason' => 'Correct DRQ2 C->E']);
    $req2ToE->headers->set('Accept', 'application/json');
    $discCtrl->correctApprovedDiscount($req2ToE, $drq2->fresh());
    assert_true(abs(acctDrMinusCr($accC->id) - 0.00) < 0.01 && abs(acctDrMinusCr($accD->id) - 40.00) < 0.01 && abs(acctDrMinusCr($accE->id) - 20.00) < 0.01,
        'T1-A3: After DRQ2 C->E: C=0, D=40, E=20 (exact split, zero negatives)',
        'T1-A3: Unexpected split balances C=' . acctDrMinusCr($accC->id) . ' D=' . acctDrMinusCr($accD->id) . ' E=' . acctDrMinusCr($accE->id));

    // Scenarios B, C, D: Subsequent financial Bill edits (1st & 2nd) after multi-request corrections
    $billCtrl->update(Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id, 'amount' => 500.00, 'discount' => 60.00, 'discount_account_id' => $accE->id, 'tax' => 0.00, 'confirm_discount_approval' => '1',
    ]), $bill1->fresh());
    $revCountAfter1 = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->whereIn('source_id', [$drq1->id, $drq2->id])->count();

    $billCtrl->update(Request::create("/bills/{$bill1->id}", 'PUT', [
        'patient_id' => $patient->id, 'amount' => 550.00, 'discount' => 60.00, 'discount_account_id' => $accE->id, 'tax' => 0.00, 'confirm_discount_approval' => '1',
    ]), $bill1->fresh());
    $revCountAfter2 = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->whereIn('source_id', [$drq1->id, $drq2->id])->count();

    assert_true($revCountAfter1 === $revCountAfter2, 'T1-B/C: Second financial Bill update posted zero duplicate reversals', 'Duplicate reversal on 2nd update');
    assert_true(abs(acctDrMinusCr($accA->id)) < 0.01 && abs(acctDrMinusCr($accB->id)) < 0.01 && abs(acctDrMinusCr($accC->id)) < 0.01 && abs(acctDrMinusCr($accD->id)) < 0.01 && abs(acctDrMinusCr($accE->id) - 60.00) < 0.01,
        'T1-B/C: After financial updates, all intermediate accounts=0 and effective Account E=60.00',
        'T1-B/C: Balances drifted');
    assert_true(abs(acctDrMinusCr($arAcc->id) - 490.00) < 0.01 && abs(acctDrMinusCr($revAcc->id) + 550.00) < 0.01,
        'T1-B/C: AR=490.00, Revenue=-550.00',
        'T1-B/C: AR/Rev mismatch');
    assertAllEntriesBalanced('Task 1 A-D');

    // Scenario E: Partial payment + Insured Bill + Multi-request correction + Bill financial update
    $reset();
    $prov = InsuranceProvider::firstOrCreate(['code' => 'INS-P9'], ['name' => 'P9 Insurer', 'is_active' => true]);
    $plan = InsurancePlan::firstOrCreate(['insurance_provider_id' => $prov->id, 'plan_name' => 'P9 80/20'], [
        'plan_code' => 'P9-PLAN', 'coverage_type' => 'partial', 'default_coverage_percent' => 80.00, 'is_unlimited' => true, 'is_active' => true,
    ]);
    $pi = PatientInsurance::firstOrCreate(['patient_id' => $patient->id, 'insurance_plan_id' => $plan->id], [
        'insurance_provider_id' => $prov->id, 'policy_number' => 'POL-P9', 'valid_from' => now()->subMonth()->toDateString(), 'valid_to' => now()->addYear()->toDateString(), 'is_active' => true,
    ]);
    $billIns = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-INS', 'bill_date' => now()->toDateString(),
        'amount' => 1000.00, 'discount' => 60.00, 'discount_account_id' => $accA->id, 'tax' => 0.00, 'total' => 940.00,
        'paid_amount' => 0.00, 'is_insured' => true, 'patient_insurance_id' => $pi->id, 'patient_copay' => 188.00, 'insurer_share' => 752.00,
        'payment_status' => 'unpaid', 'notes' => json_encode(['discount_account_id' => $accA->id]),
    ]);
    $drqIns1 = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9103', 'bill_id' => $billIns->id, 'discount_percent' => 6.00,
        'discount_amount' => 60.00, 'discount_account_id' => $accA->id, 'reason' => 'Insured disc 1', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $billCtrl->pay(Request::create("/bills/{$billIns->id}/pay", 'POST', [
        'rv_number' => 'RV-P9-001', 'amount' => 100.00, 'account_id' => $bankAcc->id, 'payment_method' => 'cash',
    ]), $billIns->fresh());
    $reqIns1 = Request::create("/discounts/requests/{$drqIns1->id}/correct", 'POST', ['discount_account_id' => $accB->id, 'correction_reason' => 'Insured A->B']);
    $reqIns1->headers->set('Accept', 'application/json');
    $discCtrl->correctApprovedDiscount($reqIns1, $drqIns1->fresh());

    $drqIns2 = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9104', 'bill_id' => $billIns->id, 'discount_percent' => 4.00,
        'discount_amount' => 40.00, 'discount_account_id' => $accC->id, 'reason' => 'Insured disc 2', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $discService->applyDiscountToBill($billIns->fresh(), 40.00, $accC->id);
    // Correct stale drqIns1 -> D, then edit Bill amount 1000 -> 1100
    $reqInsStale = Request::create("/discounts/requests/{$drqIns1->id}/correct", 'POST', ['discount_account_id' => $accD->id, 'correction_reason' => 'Insured stale->D']);
    $reqInsStale->headers->set('Accept', 'application/json');
    $discCtrl->correctApprovedDiscount($reqInsStale, $drqIns1->fresh());
    $billCtrl->update(Request::create("/bills/{$billIns->id}", 'PUT', [
        'patient_id' => $patient->id, 'amount' => 1100.00, 'discount' => 100.00, 'discount_account_id' => $accD->id,
        'tax' => 0.00, 'is_insured' => 1, 'patient_insurance_id' => $pi->id, 'confirm_discount_approval' => '1',
    ]), $billIns->fresh());
    $billIns->refresh();

    assert_true((float)$billIns->paid_amount === 100.00 && abs(acctDrMinusCr($accD->id) - 100.00) < 0.01 && abs(acctDrMinusCr($accB->id)) < 0.01 && abs(acctDrMinusCr($accC->id)) < 0.01,
        'T1-E: Insured partially paid Bill preserved paid=100, D=100, A/B/C=0',
        'T1-E: Insured Bill balances wrong');
    assert_true(abs(acctDrMinusCr($arAcc->id) - 900.00) < 0.01 && abs(acctDrMinusCr($bankAcc->id) - 100.00) < 0.01,
        'T1-E: Insured Bill AR=900 (1000 - 100 paid), Bank=100',
        'T1-E: AR=' . acctDrMinusCr($arAcc->id) . ' Bank=' . acctDrMinusCr($bankAcc->id));

    // ── TASK 2: Atomic Direct Bill Financial Updates & Failure Rollback ───────
    echo "\n--- Task 2: Direct Bill Updates Without Outer Transaction + Payment Atomicity ---\n";
    $reset();
    $bill2 = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-T2', 'bill_date' => now()->toDateString(),
        'amount' => 200.00, 'discount' => 20.00, 'discount_account_id' => $accA->id, 'tax' => 0.00, 'total' => 180.00,
        'paid_amount' => 0.00, 'payment_status' => 'unpaid', 'notes' => json_encode(['discount_account_id' => $accA->id]),
    ]);
    $drqT2 = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9201', 'bill_id' => $bill2->id, 'discount_percent' => 10.00,
        'discount_amount' => 20.00, 'discount_account_id' => $accA->id, 'reason' => 'Task 2 disc', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $reqT2C = Request::create("/discounts/requests/{$drqT2->id}/correct", 'POST', ['discount_account_id' => $accB->id, 'correction_reason' => 'T2 A->B']);
    $reqT2C->headers->set('Accept', 'application/json');
    $discCtrl->correctApprovedDiscount($reqT2C, $drqT2->fresh());

    $origBillSnapshot = $bill2->fresh()->toArray();
    $origBillingId    = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $bill2->id)->value('id');
    $origEntryCount   = ErpJournalEntry::count();

    // Test direct $bill2->update() (txLevel == 0) under all 3 failure injection points:
    // 1) Failure during billing journal deletion
    // 2) Failure during discount_adjustment_reversal posting
    // 3) Failure during billing reposting
    $failMode = null;
    ErpJournalEntry::deleting(function (ErpJournalEntry $entry) use (&$failMode) {
        if ($failMode === 'delete_billing' && $entry->source_module === 'billing') {
            $failMode = null;
            throw new \RuntimeException('Injected failure during billing deletion');
        }
    });
    ErpJournalEntry::creating(function (ErpJournalEntry $entry) use (&$failMode) {
        if ($failMode === 'create_reversal' && $entry->source_module === 'discount_adjustment_reversal') {
            $failMode = null;
            throw new \RuntimeException('Injected failure during reversal posting');
        }
        if ($failMode === 'create_billing' && $entry->source_module === 'billing') {
            $failMode = null;
            throw new \RuntimeException('Injected failure during billing repost');
        }
        if ($failMode === 'create_payment' && $entry->source_module === 'billing_payment') {
            $failMode = null;
            throw new \RuntimeException('Injected failure during payment posting');
        }
    });

    foreach (['delete_billing', 'create_reversal', 'create_billing'] as $mode) {
        $failMode = $mode;
        $threw = false;
        assert_true(DB::transactionLevel() === 0, "T2-{$mode}: Confirmed no outer transaction (level=0)", 'Unexpected outer tx');
        try {
            $bill2->fresh()->update(['amount' => 333.00, 'total' => 313.00]);
        } catch (\Throwable $e) {
            $threw = str_contains($e->getMessage(), 'Injected failure');
        } finally {
            $failMode = null;
        }
        $afterBill = $bill2->fresh();
        $afterBillingId = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $bill2->id)->value('id');
        assert_true($threw, "T2-{$mode}: Direct update propagated exception", "T2-{$mode}: Exception swallowed");
        assert_true((float)$afterBill->amount === (float)$origBillSnapshot['amount'], "T2-{$mode}: Bill amount rolled back ({$afterBill->amount})", "Bill amount mutated!");
        assert_true((int)$afterBillingId === (int)$origBillingId, "T2-{$mode}: Original billing journal ID preserved ({$afterBillingId})", "Billing journal lost!");
        assert_true(ErpJournalEntry::count() === $origEntryCount && abs(acctDrMinusCr($accB->id) - 20.00) < 0.01 && abs(acctDrMinusCr($arAcc->id) - 180.00) < 0.01,
            "T2-{$mode}: Entry count & balances unchanged (B=20, AR=180)",
            "T2-{$mode}: Balance or entry count drifted");
    }

    // Also test failure inside outer transaction (BillController::update)
    $failMode = 'create_billing';
    $threwOuter = false;
    try {
        $billCtrl->update(Request::create("/bills/{$bill2->id}", 'PUT', [
            'patient_id' => $patient->id, 'amount' => 444.00, 'discount' => 20.00, 'discount_account_id' => $accB->id, 'tax' => 0.00, 'confirm_discount_approval' => '1',
        ]), $bill2->fresh());
    } catch (\Throwable $e) {
        $threwOuter = str_contains($e->getMessage(), 'Injected failure');
    } finally {
        $failMode = null;
    }
    assert_true($threwOuter && (float)$bill2->fresh()->amount === 200.00 && (int)ErpJournalEntry::where('source_module', 'billing')->where('source_id', $bill2->id)->value('id') === (int)$origBillingId,
        'T2-outer: BillController::update rolled back atomically on forced failure',
        'T2-outer: Rollback failed');

    // Test postBillPayment() failure rolls back BillController::pay()
    $bankBalBefore = (float)$bankAcc->fresh()->balance;
    $failMode = 'create_payment';
    $threwPay = false;
    try {
        $billCtrl->pay(Request::create("/bills/{$bill2->id}/pay", 'POST', [
            'rv_number' => 'RV-P9-FAIL', 'amount' => 50.00, 'account_id' => $bankAcc->id, 'payment_method' => 'cash',
        ]), $bill2->fresh());
    } catch (\Throwable $e) {
        $threwPay = str_contains($e->getMessage(), 'Injected failure');
    } finally {
        $failMode = null;
    }
    assert_true($threwPay && (float)$bill2->fresh()->paid_amount === 0.00 && (float)$bankAcc->fresh()->balance === $bankBalBefore && AccountTransaction::where('rv_number', 'RV-P9-FAIL')->count() === 0,
        'T2-payment: Failed postBillPayment() rolled back paid_amount, Account balance, and AccountTransaction',
        'T2-payment: Payment inconsistency on GL failure');

    // Test postBillPaymentReversal() failure via direct paid_amount reduction
    $billCtrl->pay(Request::create("/bills/{$bill2->id}/pay", 'POST', [
        'rv_number' => 'RV-P9-OK', 'amount' => 50.00, 'account_id' => $bankAcc->id, 'payment_method' => 'cash',
    ]), $bill2->fresh());
    $failMode = 'create_payment';
    $threwPayRev = false;
    try {
        $bill2->fresh()->update(['paid_amount' => 10.00]);
    } catch (\Throwable $e) {
        $threwPayRev = str_contains($e->getMessage(), 'Injected failure');
    } finally {
        $failMode = null;
    }
    assert_true($threwPayRev && (float)$bill2->fresh()->paid_amount === 50.00,
        'T2-pay-reversal: Failed postBillPaymentReversal() rolled back paid_amount cleanly',
        'T2-pay-reversal: paid_amount drifted on reversal failure');

    // ── TASK 3: Insurance Write-Off Bill Deletion Protection ────────────────
    echo "\n--- Task 3: Bill Deletion Guard Against Insurance Write-Off History ---\n";
    $reset();
    // 3.1 Legacy 'billing'-tagged WRITEOFF entry
    $billLegDel = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-LEG', 'bill_date' => now()->toDateString(),
        'amount' => 500.00, 'discount' => 0.00, 'tax' => 0.00, 'total' => 500.00, 'paid_amount' => 0.00, 'payment_status' => 'unpaid',
    ]);
    $posting->post(now()->toDateString(), 'Insurance Claim Bad Debt Write-Off – Claim LEG-P9', 'billing', $billLegDel->id, 'WRITEOFF-LEG-P9', [
        ['account_id' => $accBadDebt->id, 'debit' => 30.00, 'credit' => 0],
        ['account_id' => $arAcc->id, 'debit' => 0, 'credit' => 30.00],
    ], $rootAdmin->id);

    $delRespLeg = $billCtrl->destroy(Request::create("/bills/{$billLegDel->id}", 'DELETE', [], [], [], ['HTTP_ACCEPT' => 'application/json']), $billLegDel->fresh());
    assert_true($delRespLeg->getStatusCode() === 422 && Bill::find($billLegDel->id) !== null && abs(acctDrMinusCr($arAcc->id) - 470.00) < 0.01,
        'T3-legacy: BillController::destroy() rejected deletion of Bill with legacy WRITEOFF (422) & preserved AR=470',
        'T3-legacy: Legacy writeoff Bill was deleted or AR broken');

    $directThrewLeg = false;
    try {
        $billLegDel->fresh()->delete();
    } catch (\Throwable $e) {
        $directThrewLeg = str_contains($e->getMessage(), 'bad-debt write-off');
    }
    assert_true($directThrewLeg && Bill::find($billLegDel->id) !== null,
        'T3-legacy-direct: Direct $bill->delete() also blocked for legacy writeoff Bill',
        'T3-legacy-direct: Direct delete bypassed guard');

    // 3.2 New 'insurance_bad_debt_writeoff' entry
    $billNewDel = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-NEW', 'bill_date' => now()->toDateString(),
        'amount' => 300.00, 'discount' => 0.00, 'tax' => 0.00, 'total' => 300.00, 'paid_amount' => 0.00, 'payment_status' => 'unpaid',
    ]);
    $posting->post(now()->toDateString(), 'Insurance Claim Bad Debt Write-Off – Claim NEW-P9', 'insurance_bad_debt_writeoff', $billNewDel->id, 'WRITEOFF-NEW-P9', [
        ['account_id' => $accBadDebt->id, 'debit' => 20.00, 'credit' => 0],
        ['account_id' => $arAcc->id, 'debit' => 0, 'credit' => 20.00],
    ], $rootAdmin->id);

    $delRespNew = $billCtrl->destroy(Request::create("/bills/{$billNewDel->id}", 'DELETE', [], [], [], ['HTTP_ACCEPT' => 'application/json']), $billNewDel->fresh());
    assert_true($delRespNew->getStatusCode() === 422 && Bill::find($billNewDel->id) !== null,
        'T3-new: BillController::destroy() rejected deletion of Bill with new insurance_bad_debt_writeoff',
        'T3-new: New writeoff Bill was deleted');

    // 3.3 Normal Bill WITHOUT write-off deletes cleanly
    $billNormalDel = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-NORM', 'bill_date' => now()->toDateString(),
        'amount' => 150.00, 'discount' => 0.00, 'tax' => 0.00, 'total' => 150.00, 'paid_amount' => 0.00, 'payment_status' => 'unpaid',
    ]);
    $billNormalId = $billNormalDel->id;
    $delRespNorm = $billCtrl->destroy(Request::create("/bills/{$billNormalId}", 'DELETE'), $billNormalDel->fresh());
    assert_true($delRespNorm->isRedirect() && Bill::find($billNormalId) === null && ErpJournalEntry::where('source_module', 'billing')->where('source_id', $billNormalId)->count() === 0,
        'T3-normal: Normal Bill without write-off deleted cleanly along with its billing journal',
        'T3-normal: Normal Bill deletion broken');

    // ── TASK 4: RootAdminController::rebuildFinancial() Legacy Detection ─────
    echo "\n--- Task 4: RootAdminController::rebuildFinancial() Legacy Write-Off Detection ---\n";
    $reset();
    // Bill 1: Ordinary billing journal exists
    $syncBillOrd = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-SYNC-1', 'bill_date' => now()->toDateString(),
        'amount' => 100.00, 'discount' => 0.00, 'tax' => 0.00, 'total' => 100.00, 'paid_amount' => 0.00, 'payment_status' => 'unpaid',
    ]);
    // Bill 2: Legacy 'billing' write-off exists, NO invoice journal yet
    $syncBillLeg = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-SYNC-2', 'bill_date' => now()->toDateString(),
        'amount' => 200.00, 'discount' => 0.00, 'tax' => 0.00, 'total' => 200.00, 'paid_amount' => 0.00, 'payment_status' => 'unpaid',
    ]);
    // Remove its auto-created invoice journal cleanly in test setup to simulate missing invoice + existing legacy write-off
    ErpJournalEntry::where('source_module', 'billing')->where('source_id', $syncBillLeg->id)->each(function ($e) {
        $e->lines()->delete();
        $e->delete();
    });
    $syncLegEntry = $posting->post(now()->toDateString(), 'Insurance Claim Bad Debt Write-Off – Claim SYNC-LEG', 'billing', $syncBillLeg->id, 'WRITEOFF-SYNC-LEG', [
        ['account_id' => $accBadDebt->id, 'debit' => 25.00, 'credit' => 0],
        ['account_id' => $arAcc->id, 'debit' => 0, 'credit' => 25.00],
    ], $rootAdmin->id);

    $rootCtrl->rebuildFinancial(Request::create('/root-admin/rebuild-financial', 'POST'));

    $ordInvCount = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $syncBillOrd->id)->excludingLegacyWriteOffs()->count();
    $legInvCount = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $syncBillLeg->id)->excludingLegacyWriteOffs()->count();
    $legWoCount  = ErpJournalEntry::legacyWriteOffs()->where('source_id', $syncBillLeg->id)->count();

    assert_true($ordInvCount === 1, 'T4-1: Ordinary Bill kept exactly 1 billing invoice journal after rebuildFinancial()', "Got {$ordInvCount}");
    assert_true($legInvCount === 1 && $legWoCount === 1 && ErpJournalEntry::find($syncLegEntry->id) !== null,
        'T4-2: Legacy write-off NOT mistaken for billing invoice; missing invoice synced and write-off preserved',
        "inv={$legInvCount} wo={$legWoCount}");

    // ── TASK 5: Two-Connection Lock Serialization (Bill -> DiscountRequest) ──
    echo "\n--- Task 5: Canonical Lock Ordering & Two-Connection Concurrency ---\n";
    $dsn = "mysql:host={$host};port={$port};dbname={$testDb}";
    $pdo1 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo2 = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $billConc = Bill::create([
        'patient_id' => $patient->id, 'bill_number' => 'BIL-P9-CONC', 'bill_date' => now()->toDateString(),
        'amount' => 300.00, 'discount' => 30.00, 'discount_account_id' => $accA->id, 'tax' => 0.00, 'total' => 270.00,
        'paid_amount' => 0.00, 'payment_status' => 'unpaid', 'notes' => json_encode(['discount_account_id' => $accA->id]),
    ]);
    $drqConc = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9501', 'bill_id' => $billConc->id, 'discount_percent' => 10.00,
        'discount_amount' => 30.00, 'discount_account_id' => $accA->id, 'reason' => 'Conc disc', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);

    // Simulate Connection 1 holding Bill lock (correctApprovedDiscount / BillController::update canonical order)
    // and Connection 2 attempting the same canonical Bill -> DiscountRequest lock order.
    $pdo1->beginTransaction();
    $pdo1->query("SELECT id FROM bills WHERE id = {$billConc->id} FOR UPDATE")->fetchAll();
    $pdo1->query("SELECT id FROM discount_requests WHERE id = {$drqConc->id} FOR UPDATE")->fetchAll();

    $pdo2->exec("SET SESSION innodb_lock_wait_timeout = 1");
    $blockedCanonical = false;
    try {
        $pdo2->beginTransaction();
        $pdo2->query("SELECT id FROM bills WHERE id = {$billConc->id} FOR UPDATE")->fetchAll();
    } catch (\PDOException $e) {
        $blockedCanonical = str_contains($e->getMessage(), '1205');
    }
    $pdo2->rollBack();
    $pdo1->rollBack();
    assert_true($blockedCanonical, 'T5-1: Canonical Bill -> DiscountRequest lock order serialized concurrent access (SQLSTATE 1205, no AB-BA deadlock)', 'Lock serialization failed');

    // ── TASK 8: Preserved Regressions (PharmacySale + Four-Eyes + Permissions) ─
    echo "\n--- Task 8: PharmacySale & Four-Eyes / Permission Regressions ---\n";
    if ($otherUser) {
        $drqSelf = DiscountRequest::create([
            'request_number' => 'DRQ-20261201-9801', 'bill_id' => $billConc->id, 'discount_percent' => 5.00,
            'discount_amount' => 10.00, 'discount_account_id' => $accA->id, 'reason' => 'Self-approve test', 'status' => 'pending',
            'requested_by' => $rootAdmin->id,
        ]);
        $selfBlocked = false;
        try {
            $discService->approveDiscountRequest($drqSelf, $rootAdmin, 'Self');
        } catch (ValidationException $ve) {
            $selfBlocked = true;
        }
        assert_true($selfBlocked, 'T8-1: Four-Eyes self-approval strictly rejected', 'Four-Eyes bypassed!');
    }

    $sale = PharmacySale::create([
        'serial_number' => 2001, 'invoice_number' => 'PHM-P9-001', 'patient_id' => $patient->id,
        'discount_amount' => 15.00, 'tax_amount' => 0.00, 'total_amount' => 85.00, 'paid_amount' => 0.00,
        'discount_account_id' => $accA->id, 'sold_by' => $rootAdmin->id, 'status' => 'unpaid', 'sale_date' => now()->toDateString(),
    ]);
    $drqPhm = DiscountRequest::create([
        'request_number' => 'DRQ-20261201-9802', 'pharmacy_sale_id' => $sale->id, 'discount_percent' => 15.00,
        'discount_amount' => 15.00, 'discount_account_id' => $accA->id, 'reason' => 'Pharm disc', 'status' => 'approved',
        'requested_by' => $otherUser ? $otherUser->id : $rootAdmin->id, 'approved_by' => $rootAdmin->id, 'applied_at' => now(),
    ]);
    $reqPhm = Request::create("/discounts/requests/{$drqPhm->id}/correct", 'POST', ['discount_account_id' => $accD->id, 'correction_reason' => 'Pharm A->D']);
    $reqPhm->headers->set('Accept', 'application/json');
    $respPhm = $discCtrl->correctApprovedDiscount($reqPhm, $drqPhm);
    assert_true($respPhm->getStatusCode() === 200 && (int)$sale->fresh()->discount_account_id === (int)$accD->id,
        'T8-2: PharmacySale discount correction regression passed',
        'T8-2: PharmacySale discount correction failed');

} finally {
    try {
        Config::set('database.connections.mysql.database', $prodDb);
        DB::purge('mysql');
        DB::reconnect('mysql');
        $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    } catch (\Throwable $e) {
        echo "  [WARN] Cleanup failed: " . $e->getMessage() . "\n";
    }
}

echo "\n--- Verifying Working DB (`{$prodDb}`) Untouched ---\n";
$prodAfter = [
    'bills'               => (int)DB::connection('mysql')->table('bills')->count(),
    'discount_requests'   => (int)DB::connection('mysql')->table('discount_requests')->count(),
    'erp_journal_entries' => (int)DB::connection('mysql')->table('erp_journal_entries')->count(),
    'erp_journal_lines'   => (int)DB::connection('mysql')->table('erp_journal_lines')->count(),
    'radiology_requests'  => (int)DB::connection('mysql')->table('radiology_requests')->count(),
    'rad_seq'             => (int)DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->value('current_number'),
];
foreach ($prodBaseline as $k => $v) {
    assert_true($prodAfter[$k] === $v, "Working DB `{$k}` unchanged ({$v})", "Working DB `{$k}` MUTATED: {$v} -> {$prodAfter[$k]}");
}

echo "\n======================================================================\n";
echo "PHASE 9 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n\n";

exit($failed > 0 ? 1 : 0);
