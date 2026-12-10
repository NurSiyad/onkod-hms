<?php
/**
 * HMS — Phase 4 Targeted Corrections Verification
 *
 * Verifies against an isolated database (`hms_phase4_verify_db`):
 * 1. Bill-linked approved discount GL reclassification posts ONLY ONE balanced
 *    `discount_adjustment` (DR New, CR Old) without re-posting `billing` journal.
 * 2. Sequential double correction (A -> B -> C) leaves A=0, B=0, C=discountAmount.
 * 3. Rollback atomicity when GL posting fails inside transaction.
 * 4. PharmacySale-linked approved discount correction regression check.
 * 5. Ordinary BillController::update() still triggers AccountingObserver::billUpdated().
 * 6. BillController::edit() passes accurate $userDiscountLimitPercent and bills.edit renders
 *    data-discount-limit, confirm_discount_approval hidden input, and SweetAlert2 confirmation JS.
 * 7. BillController::update() preserves server-side HTML redirect vs JSON 422 confirmation & workflow.
 * 8. #approveModal in discounts.requests_index uses $drq->display_number while keeping raw request_number in DB.
 * 9. Working database (`hospital_management`) has zero mutations before/after test run.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Patient;
use App\Models\Account;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Services\FinancialPostingEngine;
use App\Http\Controllers\DiscountControlController;
use App\Http\Controllers\BillController;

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

echo "\n======================================================================\n";
echo "HMS PHASE 4 TARGETED CORRECTIONS — ISOLATED VERIFICATION\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_phase4_verify_db';

// Snapshot production table counts to prove zero mutation
$prodBaseline = [
    'bills'               => DB::connection('mysql')->table('bills')->count(),
    'discount_requests'   => DB::connection('mysql')->table('discount_requests')->count(),
    'erp_journal_entries' => DB::connection('mysql')->table('erp_journal_entries')->count(),
    'erp_journal_lines'   => DB::connection('mysql')->table('erp_journal_lines')->count(),
    'radiology_requests'  => DB::connection('mysql')->table('radiology_requests')->count(),
    'rad_seq'             => DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->value('current_number'),
];

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    echo "--- 1. Creating Isolated Clone Database ({$testDb}) ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $tablesStmt = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'");
    $allTables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
    }

    // Seed only master/reference tables from prodDb so ERP COA, users, roles, permissions match prod
    $seedTables = [
        'accounts',
        'users',
        'roles',
        'permissions',
        'role_has_permissions',
        'model_has_roles',
        'model_has_permissions',
        'fiscal_years',
        'fiscal_periods',
        'patients',
    ];
    foreach ($seedTables as $tbl) {
        if (in_array($tbl, $allTables, true)) {
            $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
        }
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    pass("Isolated DB `{$testDb}` initialized with " . count($allTables) . " tables & reference data");

    // Rebind Laravel default connection to isolated DB
    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    // Locate root/admin user and patient
    $rootAdmin = User::where('role', 'root_admin')->orWhere('role', 'super_admin')->first();
    if (!$rootAdmin) {
        $rootAdmin = User::first();
    }
    $patient = Patient::first();
    assert_true((bool)$rootAdmin && (bool)$patient, 'Master user & patient loaded in isolated DB', 'Missing user or patient in isolated DB');

    // Ensure 3 distinct COA expense discount accounts exist in isolated DB
    $accA = Account::withoutGlobalScope('payment_methods_only')->where('code', '506100')->first();
    if (!$accA) {
        $accA = Account::withoutGlobalScope('payment_methods_only')->create([
            'name' => 'Charity Care & Patient Discounts',
            'code' => '506100',
            'type' => 'expense',
            'is_coa_only' => true,
            'is_active' => true,
        ]);
    }
    $accB = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506200'],
        ['name' => 'Staff & Employee Discounts', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );
    $accC = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506300'],
        ['name' => 'Executive Courtesy Waivers', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );

    Auth::login($rootAdmin);

    // ── TASK 1 TESTS ─────────────────────────────────────────────────────────
    echo "\n--- 2. Task 1: Bill-Linked Approved Discount GL Reclassification ---\n";

    $bill = Bill::create([
        'patient_id'          => $patient->id,
        'bill_number'         => 'BILL-TEST-0001',
        'bill_date'           => now()->toDateString(),
        'amount'              => 100.00,
        'tax'                 => 0.00,
        'discount'            => 10.00,
        'discount_account_id' => $accA->id,
        'total'               => 90.00,
        'paid_amount'         => 0.00,
        'payment_status'      => 'pending',
        'notes'               => json_encode(['discount_account_id' => $accA->id]),
        'created_by'          => $rootAdmin->id,
    ]);

    $billingEntriesBefore = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $bill->id)->with('lines')->get();
    assert_true($billingEntriesBefore->count() === 1, 'Initial Bill created exactly 1 billing journal entry', 'Expected 1 billing journal entry, got ' . $billingEntriesBefore->count());
    $originalBillingEntryId = $billingEntriesBefore->first()->id;

    $initLines = $billingEntriesBefore->first()->lines;
    $initArLine = $initLines->first(fn($l) => (float)$l->debit > 0 && (int)$l->account_id !== (int)$accA->id);
    $initRevLine = $initLines->first(fn($l) => (float)$l->credit > 0);
    $arAcc = $initArLine ? Account::withoutGlobalScope('payment_methods_only')->find($initArLine->account_id) : null;
    $revAcc = $initRevLine ? Account::withoutGlobalScope('payment_methods_only')->find($initRevLine->account_id) : null;
    assert_true((bool)$arAcc && (bool)$revAcc, 'Resolved AR and Revenue accounts from initial billing journal lines', 'Could not resolve AR/Revenue account from initial billing lines');

    $balA_before   = $accA->recalculateBalance();
    $balB_before   = $accB->recalculateBalance();
    $balC_before   = $accC->recalculateBalance();
    $balAR_before  = $arAcc ? $arAcc->recalculateBalance() : 0.0;
    $balRev_before = $revAcc ? $revAcc->recalculateBalance() : 0.0;

    assert_true(abs($balA_before - 10.00) < 0.001, "Before correction: Account A balance = {$balA_before}", "Expected Account A balance 10.00, got {$balA_before}");
    assert_true(abs($balB_before - 0.00) < 0.001, "Before correction: Account B balance = {$balB_before}", "Expected Account B balance 0.00, got {$balB_before}");

    // Create an approved DiscountRequest linked to $bill
    $drq = DiscountRequest::create([
        'request_number'      => DiscountRequest::generateRequestNumber(),
        'patient_id'          => $patient->id,
        'bill_id'             => $bill->id,
        'original_amount'     => 100.00,
        'discount_percent'    => 10.00,
        'discount_amount'     => 10.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Approved patient discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'approved_at'         => now(),
    ]);

    // Step 1: Correct A -> B via DiscountControlController::correctApprovedDiscount
    $ctrl = app(DiscountControlController::class);
    $req1 = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
        'discount_account_id' => $accB->id,
        'correction_reason'   => 'Reclassify to staff discount expense',
    ]);
    $req1->headers->set('Accept', 'application/json');
    $req1->headers->set('X-Requested-With', 'XMLHttpRequest');
    $resp1 = $ctrl->correctApprovedDiscount($req1, $drq);

    assert_true($resp1->getStatusCode() === 200, 'correctApprovedDiscount (A -> B) returned HTTP 200 JSON', 'Expected 200, got ' . $resp1->getStatusCode(), $resp1->getContent());

    $drq->refresh();
    $bill->refresh();

    assert_true((int)$drq->discount_account_id === (int)$accB->id, 'DiscountRequest discount_account_id updated to Account B', 'Account not updated on DiscountRequest');
    assert_true((int)$bill->discount_account_id === (int)$accB->id, 'Bill discount_account_id updated to Account B', 'Account not updated on Bill');

    $billNotes = json_decode($bill->notes, true);
    assert_true(
        isset($billNotes['discount_account_id'], $billNotes['last_account_correction'])
        && (int)$billNotes['discount_account_id'] === (int)$accB->id
        && (int)$billNotes['last_account_correction']['from_account'] === (int)$accA->id
        && (int)$billNotes['last_account_correction']['to_account'] === (int)$accB->id,
        'Bill notes JSON updated cleanly with last_account_correction audit payload',
        'Bill notes audit metadata mismatch'
    );

    $billingEntriesAfter = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $bill->id)->get();
    assert_true(
        $billingEntriesAfter->count() === 1 && (int)$billingEntriesAfter->first()->id === (int)$originalBillingEntryId,
        'Original billing ErpJournalEntry preserved intact (not deleted/recreated)',
        'Original billing journal entry was modified or duplicated'
    );

    $adjEntries = ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drq->id)->with('lines')->get();
    assert_true($adjEntries->count() === 1, 'Exactly ONE discount_adjustment ErpJournalEntry created', 'Expected 1 discount_adjustment entry, got ' . $adjEntries->count());

    $adjLines = $adjEntries->first() ? $adjEntries->first()->lines : collect();
    $drLine = $adjLines->firstWhere('account_id', $accB->id);
    $crLine = $adjLines->firstWhere('account_id', $accA->id);
    assert_true(
        $drLine && $crLine && abs((float)$drLine->debit - 10.00) < 0.001 && abs((float)$crLine->credit - 10.00) < 0.001,
        'discount_adjustment lines balanced: DR Account B $10.00, CR Account A $10.00',
        'discount_adjustment lines incorrect'
    );

    $balA_after1   = $accA->recalculateBalance();
    $balB_after1   = $accB->recalculateBalance();
    $balAR_after1  = $arAcc ? $arAcc->recalculateBalance() : 0.0;
    $balRev_after1 = $revAcc ? $revAcc->recalculateBalance() : 0.0;

    assert_true(abs($balA_after1 - 0.00) < 0.001, "After A->B: Account A net balance = {$balA_after1} (no negative residue)", "Expected Account A = 0.00, got {$balA_after1}");
    assert_true(abs($balB_after1 - 10.00) < 0.001, "After A->B: Account B net balance = {$balB_after1} (no double charge!)", "Expected Account B = 10.00, got {$balB_after1}");
    assert_true(abs($balAR_after1 - $balAR_before) < 0.001 && abs($balRev_after1 - $balRev_before) < 0.001, 'AR and Revenue account balances completely untouched', 'AR or Revenue balance changed');

    // Step 2: Second sequential correction B -> C
    $req2 = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
        'discount_account_id' => $accC->id,
        'correction_reason'   => 'Second reclassification B -> C',
    ]);
    $req2->headers->set('Accept', 'application/json');
    $req2->headers->set('X-Requested-With', 'XMLHttpRequest');
    $resp2 = $ctrl->correctApprovedDiscount($req2, $drq);
    assert_true($resp2->getStatusCode() === 200, 'Second sequential correction (B -> C) returned HTTP 200 JSON', 'Expected 200 on second correction');

    $balA_after2 = $accA->recalculateBalance();
    $balB_after2 = $accB->recalculateBalance();
    $balC_after2 = $accC->recalculateBalance();
    assert_true(
        abs($balA_after2) < 0.001 && abs($balB_after2) < 0.001 && abs($balC_after2 - 10.00) < 0.001,
        "After B->C: A={$balA_after2}, B={$balB_after2}, C={$balC_after2}",
        "Sequential correction balances wrong: A={$balA_after2}, B={$balB_after2}, C={$balC_after2}"
    );

    // Step 3: Rollback / transaction atomicity check when FinancialPostingEngine throws
    $origEngine = app(FinancialPostingEngine::class);
    app()->instance(FinancialPostingEngine::class, new class extends FinancialPostingEngine {
        public function post(
            string $date,
            string $description,
            string $sourceModule,
            ?int $sourceId,
            ?string $referenceNumber,
            array $lines,
            ?int $createdBy = null
        ): ErpJournalEntry {
            throw new \RuntimeException('Simulated GL posting failure');
        }
    });
    $reqFail = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
        'discount_account_id' => $accA->id,
        'correction_reason'   => 'Should roll back on GL failure',
    ]);
    $reqFail->headers->set('Accept', 'application/json');
    $reqFail->headers->set('X-Requested-With', 'XMLHttpRequest');
    $threw = false;
    try {
        $ctrl->correctApprovedDiscount($reqFail, $drq);
    } catch (\RuntimeException $e) {
        $threw = str_contains($e->getMessage(), 'Simulated GL posting failure');
    }
    app()->instance(FinancialPostingEngine::class, $origEngine);

    $drq->refresh();
    $bill->refresh();
    assert_true(
        $threw
        && (int)$drq->discount_account_id === (int)$accC->id
        && (int)$bill->discount_account_id === (int)$accC->id,
        'Rollback atomicity verified: DiscountRequest and Bill rolled back to Account C on posting exception',
        'Rollback failed to restore Account C'
    );

    // Step 4: PharmacySale-linked correction check
    $sale = PharmacySale::create([
        'serial_number'       => 'PHARM-TEST-0001',
        'invoice_number'      => 'INV-PHARM-TEST-0001',
        'patient_id'          => $patient->id,
        'sale_date'           => now()->toDateString(),
        'discount_amount'     => 5.00,
        'discount_account_id' => $accA->id,
        'tax_amount'          => 0.00,
        'total_amount'        => 45.00,
        'paid_amount'         => 0.00,
        'status'              => 'completed',
    ]);
    $saleDrq = DiscountRequest::create([
        'request_number'      => DiscountRequest::generateRequestNumber(),
        'patient_id'          => $patient->id,
        'pharmacy_sale_id'    => $sale->id,
        'original_amount'     => 50.00,
        'discount_percent'    => 10.00,
        'discount_amount'     => 5.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Approved pharmacy discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'approved_at'         => now(),
    ]);
    $reqSale = Request::create("/discounts/requests/{$saleDrq->id}/correct", 'POST', [
        'discount_account_id' => $accB->id,
        'correction_reason'   => 'Pharmacy discount reclass',
    ]);
    $reqSale->headers->set('Accept', 'application/json');
    $reqSale->headers->set('X-Requested-With', 'XMLHttpRequest');
    $respSale = $ctrl->correctApprovedDiscount($reqSale, $saleDrq);
    $sale->refresh();
    $saleAdjCount = ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $saleDrq->id)->count();
    assert_true(
        $respSale->getStatusCode() === 200 && (int)$sale->discount_account_id === (int)$accB->id && $saleAdjCount === 1,
        'PharmacySale-linked discount correction updated sale & posted 1 discount_adjustment entry',
        'PharmacySale correction failed'
    );

    // Step 5: Ordinary BillController::update() still triggers AccountingObserver::billUpdated()
    $ordinaryBill = Bill::create([
        'patient_id'          => $patient->id,
        'bill_number'         => 'BILL-TEST-0002',
        'bill_date'           => now()->toDateString(),
        'amount'              => 200.00,
        'tax'                 => 0.00,
        'discount'            => 0.00,
        'total'               => 200.00,
        'paid_amount'         => 0.00,
        'payment_status'      => 'pending',
        'created_by'          => $rootAdmin->id,
    ]);
    $ordEntryBefore = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $ordinaryBill->id)->first();

    $billCtrl = app(BillController::class);
    $ordUpdateReq = Request::create("/bills/{$ordinaryBill->id}", 'PUT', [
        'patient_id'     => $patient->id,
        'bill_date'      => now()->toDateString(),
        'amount'         => 250.00,
        'discount'       => 0,
        'tax'            => 0,
        'paid_amount'    => 0,
        'payment_status' => 'pending',
    ]);
    $billCtrl->update($ordUpdateReq, $ordinaryBill);
    $ordEntryAfter = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $ordinaryBill->id)->with('lines')->first();
    $ordArLine = $ordEntryAfter ? $ordEntryAfter->lines->firstWhere('account_id', $arAcc->id) : null;
    assert_true(
        $ordEntryAfter && (int)$ordEntryAfter->id !== (int)$ordEntryBefore->id && $ordArLine && abs((float)$ordArLine->debit - 250.00) < 0.001,
        'Ordinary BillController::update() still triggers AccountingObserver::billUpdated() ($200 -> $250)',
        'Ordinary BillController::update() did not repost updated GL'
    );

    // Step 6: Immutable field tampering rejection
    $tamperReq = Request::create("/discounts/requests/{$drq->id}/correct", 'POST', [
        'discount_account_id' => $accA->id,
        'discount_amount'     => 99.00, // tampered!
    ]);
    $tamperReq->headers->set('Accept', 'application/json');
    $tamperReq->headers->set('X-Requested-With', 'XMLHttpRequest');
    $tamperResp = $ctrl->correctApprovedDiscount($tamperReq, $drq);
    assert_true($tamperResp->getStatusCode() === 422, 'Immutable field tampering still rejected with 422 JSON', 'Expected 422 for tampered discount_amount, got ' . $tamperResp->getStatusCode());

    // ── TASK 2 TESTS ─────────────────────────────────────────────────────────
    echo "\n--- 3. Task 2: Bill Edit Over-Limit Approval UX & Controller ---\n";

    // Create a restricted user with 10% discount limit & another unconfigured non-admin user
    $restrictedUser = User::create([
        'name'      => 'Cashier Test',
        'email'     => 'cashier_p4_' . uniqid() . '@test.local',
        'password'  => bcrypt('secret'),
        'role'      => 'receptionist',
        'is_active' => true,
    ]);
    DiscountRoleLimit::create([
        'user_id'              => $restrictedUser->id,
        'max_discount_percent' => 10.00,
        'is_active'            => true,
    ]);

    $unconfiguredUser = User::create([
        'name'      => 'Unconfigured Staff',
        'email'     => 'staff_p4_' . uniqid() . '@test.local',
        'password'  => bcrypt('secret'),
        'role'      => 'receptionist',
        'is_active' => true,
    ]);

    // Check BillController::edit() view data for restrictedUser (limit = 10.0)
    Auth::login($restrictedUser);
    $editView1 = $billCtrl->edit($ordinaryBill);
    $editData1 = $editView1->getData();
    assert_true(
        array_key_exists('userDiscountLimitPercent', $editData1) && $editData1['userDiscountLimitPercent'] === 10.0,
        'BillController::edit() passes userDiscountLimitPercent = 10.0 for configured user',
        'Expected 10.0, got ' . var_export($editData1['userDiscountLimitPercent'] ?? null, true)
    );

    // Check rendered HTML contains data-discount-limit="10", confirm_discount_approval input, and SweetAlert interceptor
    \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
    $renderedEdit = $editView1->render();
    assert_true(
        str_contains($renderedEdit, 'id="billForm"') && str_contains($renderedEdit, 'data-discount-limit="10"'),
        'Rendered bills.edit contains #billForm with data-discount-limit="10"',
        'Missing data-discount-limit on #billForm'
    );
    assert_true(
        str_contains($renderedEdit, 'name="confirm_discount_approval"') && str_contains($renderedEdit, 'id="bill_confirm_discount_approval"'),
        'Rendered bills.edit contains hidden confirm_discount_approval input',
        'Missing hidden confirm_discount_approval input'
    );
    assert_true(
        str_contains($renderedEdit, 'Discount Requires Approval') && str_contains($renderedEdit, 'Submit for Approval') && str_contains($renderedEdit, 'e.defaultPrevented'),
        'Rendered bills.edit contains SweetAlert2 confirmation interceptor with Cancel/e.defaultPrevented protection',
        'Missing SweetAlert2 confirmation JS in rendered bills.edit'
    );

    // Check BillController::edit() for unconfigured non-admin user -> 0.0
    Auth::login($unconfiguredUser);
    $editData2 = $billCtrl->edit($ordinaryBill)->getData();
    assert_true(
        $editData2['userDiscountLimitPercent'] === 0.0,
        'BillController::edit() passes userDiscountLimitPercent = 0.0 for unconfigured non-admin user',
        'Expected 0.0, got ' . var_export($editData2['userDiscountLimitPercent'] ?? null, true)
    );

    // Check BillController::edit() for root/super_admin without limit -> null
    DiscountRoleLimit::where('user_id', $rootAdmin->id)->delete();
    Auth::login($rootAdmin);
    $editData3 = $billCtrl->edit($ordinaryBill)->getData();
    assert_true(
        $editData3['userDiscountLimitPercent'] === null,
        'BillController::edit() passes userDiscountLimitPercent = null for unlimited root/super_admin',
        'Expected null, got ' . var_export($editData3['userDiscountLimitPercent'] ?? 'unset', true)
    );

    // Verify BillController::update() server-side handling for HTML vs AJAX without confirm_discount_approval=1
    Auth::login($restrictedUser);
    $overLimitHtmlReq = Request::create("/bills/{$ordinaryBill->id}", 'PUT', [
        'patient_id'          => $patient->id,
        'bill_date'           => now()->toDateString(),
        'amount'              => 250.00,
        'discount'            => 50.00, // 20% > 10% limit
        'discount_account_id' => $accA->id,
        'tax'                 => 0,
        'paid_amount'         => 0,
        'payment_status'      => 'pending',
    ]);
    $htmlResp = $billCtrl->update($overLimitHtmlReq, $ordinaryBill);
    assert_true(
        $htmlResp->getStatusCode() === 302,
        'Non-AJAX over-limit BillController::update() without confirm returns 302 redirect (no raw JSON)',
        'Expected 302 redirect, got ' . $htmlResp->getStatusCode()
    );

    $overLimitAjaxReq = Request::create("/bills/{$ordinaryBill->id}", 'PUT', [
        'patient_id'          => $patient->id,
        'bill_date'           => now()->toDateString(),
        'amount'              => 250.00,
        'discount'            => 50.00,
        'discount_account_id' => $accA->id,
        'tax'                 => 0,
        'paid_amount'         => 0,
        'payment_status'      => 'pending',
    ]);
    $overLimitAjaxReq->headers->set('Accept', 'application/json');
    $overLimitAjaxReq->headers->set('X-Requested-With', 'XMLHttpRequest');
    $ajaxResp = $billCtrl->update($overLimitAjaxReq, $ordinaryBill);
    assert_true(
        $ajaxResp->getStatusCode() === 422 && (json_decode($ajaxResp->getContent(), true)['requires_approval_confirmation'] ?? false) === true,
        'AJAX over-limit BillController::update() without confirm returns 422 requires_approval_confirmation=true',
        'Expected 422 JSON requires_approval_confirmation=true, got ' . $ajaxResp->getStatusCode() . ': ' . $ajaxResp->getContent()
    );

    // Submit with confirm_discount_approval = 1
    $confirmedReq = Request::create("/bills/{$ordinaryBill->id}", 'PUT', [
        'patient_id'                => $patient->id,
        'bill_date'                 => now()->toDateString(),
        'amount'                    => 250.00,
        'discount'                  => 50.00,
        'discount_account_id'       => $accA->id,
        'tax'                       => 0,
        'paid_amount'               => 0,
        'payment_status'            => 'pending',
        'confirm_discount_approval' => '1',
    ]);
    $confirmedResp = $billCtrl->update($confirmedReq, $ordinaryBill);
    $ordinaryBill->refresh();
    $pendingDrq = DiscountRequest::where('bill_id', $ordinaryBill->id)->where('status', 'pending')->first();
    assert_true(
        $confirmedResp->getStatusCode() === 302 && (bool)$pendingDrq && abs((float)$ordinaryBill->discount) < 0.001,
        'Confirmed over-limit BillController::update() queued pending DiscountRequest and held Bill discount at 0.00',
        'Confirmed over-limit submit failed to queue DiscountRequest'
    );

    // ── TASK 3 TESTS ─────────────────────────────────────────────────────────
    echo "\n--- 4. Task 3: #approveModal Display Number Consistency ---\n";
    Auth::login($rootAdmin);
    $rawReqNum = $pendingDrq->request_number;
    assert_true(str_starts_with($rawReqNum, 'DRQ-'), "DB stores raw request_number '{$rawReqNum}'", 'Unexpected raw request_number');

    $indexResp = $ctrl->index(new Request());
    $indexHtml = $indexResp->render();
    $expectedDisplay = $pendingDrq->display_number;

    // Extract #approveModal block to verify it specifically renders display_number instead of raw DRQ-...
    $modalStart = strpos($indexHtml, 'id="approveModal' . $pendingDrq->id . '"');
    $modalSlice = $modalStart !== false ? substr($indexHtml, $modalStart, 2000) : '';
    assert_true(
        $modalSlice !== '' && str_contains($modalSlice, '<strong>Request:</strong> ' . $expectedDisplay),
        "#approveModal renders display_number ('{$expectedDisplay}')",
        "#approveModal did not contain expected display_number '{$expectedDisplay}'"
    );
    assert_true(
        !str_contains($modalSlice, '<strong>Request:</strong> ' . $rawReqNum),
        "#approveModal no longer displays raw '{$rawReqNum}'",
        '#approveModal still contains raw request_number'
    );

} finally {
    // Restore default connection to prod & drop isolated DB
    Config::set('database.connections.mysql.database', $prodDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');
    try {
        $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
        echo "\n[CLEANUP] Dropped isolated database `{$testDb}`.\n";
    } catch (\Throwable $e) {
        echo "\n[WARN] Cleanup failed: " . $e->getMessage() . "\n";
    }
}

// Verify working DB (`hospital_management`) is 100% untouched
echo "\n--- 5. Working Database Integrity Check (`{$prodDb}`) ---\n";
$prodAfter = [
    'bills'               => DB::connection('mysql')->table('bills')->count(),
    'discount_requests'   => DB::connection('mysql')->table('discount_requests')->count(),
    'erp_journal_entries' => DB::connection('mysql')->table('erp_journal_entries')->count(),
    'erp_journal_lines'   => DB::connection('mysql')->table('erp_journal_lines')->count(),
    'radiology_requests'  => DB::connection('mysql')->table('radiology_requests')->count(),
    'rad_seq'             => DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->value('current_number'),
];
assert_true(
    $prodBaseline === $prodAfter,
    'Working DB counts completely unchanged (bills=' . $prodAfter['bills'] . ', discount_requests=' . $prodAfter['discount_requests'] . ', rad_seq=' . $prodAfter['rad_seq'] . ')',
    'Working DB baseline changed!',
    json_encode(['before' => $prodBaseline, 'after' => $prodAfter])
);

echo "\n======================================================================\n";
echo "SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n";
exit($failed > 0 ? 1 : 0);
