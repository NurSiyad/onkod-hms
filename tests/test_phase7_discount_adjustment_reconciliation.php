<?php
/**
 * HMS — Phase 7: Discount Adjustment Reconciliation & Write-Off Protection Verification
 *
 * Clones `hospital_management` schema + reference tables into isolated DB `hms_phase7_verify_db`
 * and drops it in `finally`. Verifies Tests A through K without touching production data.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_phase7_discount_adjustment_reconciliation.php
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

function acctNetBalance(int $accountId, bool $debitNormal = true): float
{
    $row = ErpJournalLine::where('account_id', $accountId)
        ->selectRaw('COALESCE(SUM(debit), 0) as sum_dr, COALESCE(SUM(credit), 0) as sum_cr')
        ->first();
    $dr = (float)($row->sum_dr ?? 0);
    $cr = (float)($row->sum_cr ?? 0);
    return round($debitNormal ? ($dr - $cr) : ($cr - $dr), 2);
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
        "{$label}: All journal entries are balanced (SUM(DR) == SUM(CR))",
        "{$label}: Found unbalanced journal entries",
        implode('; ', $unbalanced)
    );
}

echo "\n======================================================================\n";
echo "HMS PHASE 7: DISCOUNT ADJUSTMENT RECONCILIATION — ISOLATED VERIFICATION\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_phase7_verify_db';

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
    echo "--- 0. Cloning Schema & Master Tables to {$testDb} ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")
        ->fetchAll(PDO::FETCH_COLUMN);

    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
    }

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
    pass("Isolated DB `{$testDb}` cloned (" . count($allTables) . " tables)");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    $rootAdmin = User::where('role', 'root_admin')->orWhere('role', 'super_admin')->first() ?? User::first();
    $patient   = Patient::first();
    assert_true((bool)$rootAdmin && (bool)$patient, 'Loaded master admin user and patient', 'Missing user or patient');
    Auth::login($rootAdmin);

    $accA = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506100'],
        ['name' => 'Charity Care & Patient Discounts', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );
    $accB = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506200'],
        ['name' => 'Staff & Employee Discounts', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );
    $accC = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506300'],
        ['name' => 'Executive Courtesy Waivers', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );
    $accD = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '506400'],
        ['name' => 'Academic & Community Discounts', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );
    $accBadDebt = Account::withoutGlobalScope('payment_methods_only')->firstOrCreate(
        ['code' => '512000'],
        ['name' => 'Insurance Bad Debt Expense', 'type' => 'expense', 'is_coa_only' => true, 'is_active' => true]
    );

    $arAcc = Account::withoutGlobalScope('payment_methods_only')->where('code', '103000')->first();
    $revConsultAcc = Account::withoutGlobalScope('payment_methods_only')->where('code', '401000')->first();
    $revLabAcc     = Account::withoutGlobalScope('payment_methods_only')->where('code', '404000')->first();
    $taxAcc        = Account::withoutGlobalScope('payment_methods_only')->where('code', '203000')->first();
    assert_true((bool)$arAcc && (bool)$revConsultAcc && (bool)$revLabAcc, 'Resolved 103000 AR, 401000 Consult Rev, 404000 Lab Rev', 'Missing core GL accounts');

    $discCtrl = app(DiscountControlController::class);
    $billCtrl = app(BillController::class);

    // ── TEST A: A -> B then Bill financial edit via BillController::update() ──
    echo "\n--- Test A: A -> B Reclassification Followed by Financial Bill Edit ---\n";
    $billA = Bill::create([
        'patient_id'          => $patient->id,
        'bill_number'         => 'BIL-P7-001',
        'serial_number'       => 'SER-P7-001',
        'bill_date'           => now()->toDateString(),
        'amount'              => 200.00,
        'discount'            => 20.00,
        'discount_account_id' => $accA->id,
        'tax'                 => 0.00,
        'total'               => 180.00,
        'paid_amount'         => 0.00,
        'payment_status'      => 'unpaid',
        'notes'               => json_encode(['raw_notes' => 'Routine consultation', 'discount_account_id' => $accA->id]),
        'created_by'          => $rootAdmin->id,
    ]);

    $drqA = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0001',
        'bill_id'             => $billA->id,
        'discount_percent'    => 10.00,
        'discount_amount'     => 20.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Approved consultation discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);

    $reqCorrect1 = Request::create("/discounts/requests/{$drqA->id}/correct", 'POST', [
        'discount_account_id' => $accB->id,
        'correction_reason'   => 'Reclassify to staff discount expense',
    ]);
    $reqCorrect1->headers->set('Accept', 'application/json');
    $reqCorrect1->headers->set('X-Requested-With', 'XMLHttpRequest');
    $discCtrl->correctApprovedDiscount($reqCorrect1, $drqA);

    $adjBeforeUpdate = ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drqA->id)->get();
    assert_true($adjBeforeUpdate->count() === 1, 'Test A: 1 historical discount_adjustment posted for A -> B', 'Unexpected adjustment count');
    $adj1Id = $adjBeforeUpdate->first()->id;

    // Now update Bill amount 200 -> 250 (discount remains 20, total becomes 230)
    $reqUpdA = Request::create("/bills/{$billA->id}", 'PUT', [
        'serial_number'       => 'SER-P7-001',
        'patient_id'          => $patient->id,
        'amount'              => 250.00,
        'discount'            => 20.00,
        'discount_account_id' => $accB->id,
        'tax'                 => 0.00,
        'notes'               => 'Routine consultation updated',
        'due_date'            => now()->addDays(7)->toDateString(),
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqUpdA, $billA->fresh());
    $billA->refresh();

    $adjAfterUpdate = ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drqA->id)->get();
    $revAfterUpdate = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->where('source_id', $drqA->id)->get();
    $bilAfterUpdate = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $billA->id)->get();

    assert_true($adjAfterUpdate->count() === 1 && (int)$adjAfterUpdate->first()->id === (int)$adj1Id, 'Test A: Historical discount_adjustment preserved verbatim', 'Historical discount_adjustment altered');
    assert_true($revAfterUpdate->count() === 1, 'Test A: Posted exactly 1 discount_adjustment_reversal entry', 'Expected 1 reversal entry, got ' . $revAfterUpdate->count());
    assert_true($bilAfterUpdate->count() === 1, 'Test A: Recreated exactly 1 billing journal entry', 'Expected 1 billing entry, got ' . $bilAfterUpdate->count());

    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test A: Account A net balance = 0.00', 'Account A balance mismatch: ' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 20.00) < 0.01, 'Test A: Account B net balance = 20.00', 'Account B balance mismatch: ' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 230.00) < 0.01, 'Test A: AR 103000 net balance = 230.00', 'AR balance mismatch: ' . acctNetBalance($arAcc->id));
    assert_true(abs(acctNetBalance($revConsultAcc->id, false) - 250.00) < 0.01, 'Test A: Revenue 401000 net credit = 250.00', 'Rev balance mismatch: ' . acctNetBalance($revConsultAcc->id, false));

    // ── TEST C: Repeated subsequent Bill updates (Idempotency) ───────────────
    echo "\n--- Test C: Idempotency Across Repeated Subsequent Bill Updates ---\n";
    $reqUpdC = Request::create("/bills/{$billA->id}", 'PUT', [
        'serial_number'       => 'SER-P7-001',
        'patient_id'          => $patient->id,
        'amount'              => 300.00,
        'discount'            => 20.00,
        'discount_account_id' => $accB->id,
        'tax'                 => 0.00,
        'notes'               => 'Routine consultation updated again',
        'due_date'            => now()->addDays(10)->toDateString(),
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqUpdC, $billA->fresh());
    $revCountAfterC = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->where('source_id', $drqA->id)->count();
    assert_true($revCountAfterC === 1, 'Test C: Repeated Bill edit did NOT post duplicate reversal (count still 1)', 'Expected 1 reversal, got ' . $revCountAfterC);
    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test C: Account A remains 0.00', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 20.00) < 0.01, 'Test C: Account B remains 20.00', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 280.00) < 0.01, 'Test C: AR updated to 280.00', 'AR=' . acctNetBalance($arAcc->id));
    assert_true(abs(acctNetBalance($revConsultAcc->id, false) - 300.00) < 0.01, 'Test C: Revenue updated to 300.00', 'Rev=' . acctNetBalance($revConsultAcc->id, false));

    // ── TEST D: Post-update discount reclassification (B -> C -> D) ───────────
    echo "\n--- Test D: Post-Update Account Reclassification (B -> C) + Another Bill Edit ---\n";
    $reqCorrect2 = Request::create("/discounts/requests/{$drqA->id}/correct", 'POST', [
        'discount_account_id' => $accC->id,
        'correction_reason'   => 'Post-edit correction to Account C',
    ]);
    $reqCorrect2->headers->set('Accept', 'application/json');
    $reqCorrect2->headers->set('X-Requested-With', 'XMLHttpRequest');
    $discCtrl->correctApprovedDiscount($reqCorrect2, $drqA->fresh());

    assert_true(abs(acctNetBalance($accB->id) - 0.00) < 0.01, 'Test D: After B -> C post-update correction, Account B = 0.00', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($accC->id) - 20.00) < 0.01, 'Test D: After B -> C post-update correction, Account C = 20.00', 'C=' . acctNetBalance($accC->id));

    // Another Bill update after C reclassification (amount 300 -> 320)
    $reqUpdD = Request::create("/bills/{$billA->id}", 'PUT', [
        'serial_number'       => 'SER-P7-001',
        'patient_id'          => $patient->id,
        'amount'              => 320.00,
        'discount'            => 20.00,
        'discount_account_id' => $accC->id,
        'tax'                 => 0.00,
        'notes'               => 'Routine consultation third edit',
        'due_date'            => now()->addDays(12)->toDateString(),
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqUpdD, $billA->fresh());
    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test D: Account A = 0.00 after 3rd edit', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 0.00) < 0.01, 'Test D: Account B = 0.00 after 3rd edit', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($accC->id) - 20.00) < 0.01, 'Test D: Account C = 20.00 after 3rd edit', 'C=' . acctNetBalance($accC->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 300.00) < 0.01, 'Test D: AR = 300.00', 'AR=' . acctNetBalance($arAcc->id));

    // ── TEST E: Non-financial Bill edit skips rebuild & preserves journal IDs ─
    echo "\n--- Test E: Non-Financial Bill Edit (Due Date / Serial / Cosmetic Note) ---\n";
    $billingIdBeforeE = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $billA->id)->value('id');
    $revCountBeforeE  = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->where('source_id', $drqA->id)->count();

    $reqNonFin = Request::create("/bills/{$billA->id}", 'PUT', [
        'serial_number'       => 'SER-P7-001-RENAMED',
        'patient_id'          => $patient->id,
        'amount'              => 320.00,
        'discount'            => 20.00,
        'discount_account_id' => $accC->id,
        'tax'                 => 0.00,
        'notes'               => 'Patient requested afternoon follow-up call',
        'due_date'            => now()->addDays(30)->toDateString(),
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqNonFin, $billA->fresh());
    $billA->refresh();

    // Also test direct Eloquent non-financial update without discount_account_id
    $billA->update([
        'due_date'      => now()->addDays(45)->toDateString(),
        'serial_number' => 'SER-P7-001-DIRECT',
    ]);

    $billingIdAfterE = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $billA->id)->value('id');
    $revCountAfterE  = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->where('source_id', $drqA->id)->count();

    assert_true((int)$billingIdBeforeE === (int)$billingIdAfterE, "Test E: Non-financial edit preserved billing journal ID ({$billingIdBeforeE})", "Billing journal rebuilt unnecessarily ({$billingIdBeforeE} -> {$billingIdAfterE})");
    assert_true($revCountBeforeE === $revCountAfterE, 'Test E: Non-financial edit created zero new reversals', 'Unexpected reversal created');
    assert_true((int)$billA->discount_account_id === (int)$accC->id, 'Test E: BillController::update preserved effective discount_account_id C', 'discount_account_id lost');

    // ── TEST F: Fallback revenue-keyword note edit DOES trigger rebuild ───────
    echo "\n--- Test F: Notes Keyword Revenue Classification Change Triggers Rebuild ---\n";
    $reqKeyword = Request::create("/bills/{$billA->id}", 'PUT', [
        'serial_number' => 'SER-P7-001-RENAMED',
        'patient_id'    => $patient->id,
        'amount'        => 320.00,
        'discount'      => 20.00,
        'discount_account_id' => $accC->id,
        'tax'           => 0.00,
        'notes'         => 'Complete Lab blood chemistry panel',
        'due_date'      => now()->addDays(30)->toDateString(),
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqKeyword, $billA->fresh());
    $billingIdAfterF = ErpJournalEntry::where('source_module', 'billing')->where('source_id', $billA->id)->value('id');

    assert_true((int)$billingIdAfterF !== (int)$billingIdAfterE, 'Test F: Keyword change (consultation -> lab) triggered billing journal rebuild', 'Billing journal failed to rebuild on revenue classification change');
    assert_true(abs(acctNetBalance($revConsultAcc->id, false) - 0.00) < 0.01, 'Test F: Consultation revenue 401000 net = 0.00', '401000=' . acctNetBalance($revConsultAcc->id, false));
    assert_true(abs(acctNetBalance($revLabAcc->id, false) - 320.00) < 0.01, 'Test F: Lab revenue 404000 net = 320.00', '404000=' . acctNetBalance($revLabAcc->id, false));
    assert_true(abs(acctNetBalance($accC->id) - 20.00) < 0.01, 'Test F: Account C still exact 20.00', 'C=' . acctNetBalance($accC->id));

    assertAllEntriesBalanced('Tests A-F');

    // Reset isolated transactional tables for clean Test B (explicit A->B->C before first Bill edit), Test G, Test H, Test J
    $resetIsolated = function () {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['erp_journal_lines', 'erp_journal_entries', 'discount_requests', 'insurance_claim_remittances', 'insurance_claims', 'bills', 'pharmacy_sales', 'transaction_logs', 'audit_logs'] as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                DB::table($t)->truncate();
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    };

    // ── TEST B (Fresh): A -> B -> C chained BEFORE any Bill edit ─────────────
    echo "\n--- Test B (Fresh Isolated): A -> B -> C Chained Before Bill Edit ---\n";
    $resetIsolated();
    $billB = Bill::create([
        'patient_id'          => $patient->id,
        'bill_number'         => 'BIL-P7-002',
        'bill_date'           => now()->toDateString(),
        'amount'              => 500.00,
        'discount'            => 50.00,
        'discount_account_id' => $accA->id,
        'tax'                 => 0.00,
        'total'               => 450.00,
        'paid_amount'         => 0.00,
        'payment_status'      => 'unpaid',
        'notes'               => json_encode(['raw_notes' => 'Consultation', 'discount_account_id' => $accA->id]),
        'created_by'          => $rootAdmin->id,
    ]);
    $drqB = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0002',
        'bill_id'             => $billB->id,
        'discount_percent'    => 10.00,
        'discount_amount'     => 50.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Approved discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);
    foreach ([$accB->id, $accC->id] as $targetAcc) {
        $req = Request::create("/discounts/requests/{$drqB->id}/correct", 'POST', [
            'discount_account_id' => $targetAcc,
            'correction_reason'   => 'Chained reclassification',
        ]);
        $req->headers->set('Accept', 'application/json');
        $req->headers->set('X-Requested-With', 'XMLHttpRequest');
        $discCtrl->correctApprovedDiscount($req, $drqB->fresh());
    }
    assert_true(ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drqB->id)->count() === 2, 'Test B: 2 historical discount_adjustment entries posted', 'Count != 2');

    // Now edit Bill amount (500 -> 600) AND discount (50 -> 60) on Account C
    $reqUpdB = Request::create("/bills/{$billB->id}", 'PUT', [
        'patient_id'          => $patient->id,
        'amount'              => 600.00,
        'discount'            => 60.00,
        'discount_account_id' => $accC->id,
        'tax'                 => 0.00,
        'notes'               => 'Updated consult charges',
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqUpdB, $billB->fresh());

    assert_true(ErpJournalEntry::where('source_module', 'discount_adjustment')->where('source_id', $drqB->id)->count() === 2, 'Test B: Both historical discount_adjustment rows preserved', 'Historical adjustments mutated');
    assert_true(ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->where('source_id', $drqB->id)->count() === 1, 'Test B: Net reversal posted as 1 balanced journal', 'Expected 1 reversal');
    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test B: Account A = 0.00', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 0.00) < 0.01, 'Test B: Account B = 0.00', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($accC->id) - 60.00) < 0.01, 'Test B: Account C = 60.00', 'C=' . acctNetBalance($accC->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 540.00) < 0.01, 'Test B: AR = 540.00', 'AR=' . acctNetBalance($arAcc->id));
    assert_true(abs(acctNetBalance($revConsultAcc->id, false) - 600.00) < 0.01, 'Test B: Revenue = 600.00', 'Rev=' . acctNetBalance($revConsultAcc->id, false));
    assertAllEntriesBalanced('Test B');

    // ── TEST G: Insurance Claim + Bad-Debt Write-Off Preservation ────────────
    echo "\n--- Test G: Insurance Bad-Debt Write-Off Protection (New + Legacy Billing-Tagged) ---\n";
    $resetIsolated();

    $provider = InsuranceProvider::firstOrCreate(
        ['code' => 'INS-P7'],
        ['name' => 'Phase7 Insurer', 'is_active' => true]
    );
    $plan = InsurancePlan::firstOrCreate(
        ['insurance_provider_id' => $provider->id, 'plan_name' => 'Gold 80/20'],
        [
            'plan_code'                => 'GOLD-P7',
            'coverage_type'            => 'partial',
            'default_coverage_percent' => 80.00,
            'is_unlimited'             => true,
            'is_active'                => true,
        ]
    );
    $patIns = PatientInsurance::firstOrCreate(
        ['patient_id' => $patient->id, 'insurance_plan_id' => $plan->id],
        [
            'insurance_provider_id' => $provider->id,
            'policy_number'         => 'POL-P7-01',
            'valid_from'            => now()->subMonth()->toDateString(),
            'valid_to'              => now()->addYear()->toDateString(),
            'is_active'             => true,
        ]
    );

    $billG = Bill::create([
        'patient_id'           => $patient->id,
        'bill_number'          => 'BIL-P7-INS',
        'bill_date'            => now()->toDateString(),
        'amount'               => 1000.00,
        'discount'             => 100.00,
        'discount_account_id'  => $accA->id,
        'tax'                  => 0.00,
        'total'                => 900.00,
        'paid_amount'          => 0.00,
        'is_insured'           => true,
        'patient_insurance_id' => $patIns->id,
        'patient_copay'        => 180.00,
        'insurer_share'        => 720.00,
        'payment_status'       => 'unpaid',
        'notes'                => json_encode(['raw_notes' => 'Insured consultation', 'discount_account_id' => $accA->id]),
        'created_by'           => $rootAdmin->id,
    ]);
    $drqG = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0003',
        'bill_id'             => $billG->id,
        'discount_percent'    => 10.00,
        'discount_amount'     => 100.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Approved discount on insured bill',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);
    $reqCorrG = Request::create("/discounts/requests/{$drqG->id}/correct", 'POST', [
        'discount_account_id' => $accB->id,
        'correction_reason'   => 'Move to Account B',
    ]);
    $reqCorrG->headers->set('Accept', 'application/json');
    $reqCorrG->headers->set('X-Requested-With', 'XMLHttpRequest');
    $discCtrl->correctApprovedDiscount($reqCorrG, $drqG);

    // Submit claim -> adjudicate with dispute -> resolve dispute writing off $40 via InsuranceService
    $insService = app(InsuranceService::class);
    $claimG = $insService->submitClaim($billG->fresh(), $patIns, 720.00, 180.00, 'Claim for Phase7');
    $insService->adjudicateClaim($claimG, 650.00, 70.00, disputeDisallowed: true, notes: 'Short-paid');
    $insService->resolveDispute($claimG->fresh(), recoveredAmount: 30.00, transferToPatientAmount: 0.00, writeOffAmount: 40.00, notes: 'Write off 40');

    // ALSO insert a legacy `'billing'`-tagged write-off journal ($15) on the same bill to prove historical protection!
    $postingEngine = app(FinancialPostingEngine::class);
    $legacyWriteoffEntry = $postingEngine->post(
        date: now()->toDateString(),
        description: "Insurance Claim Bad Debt Write-Off – Claim LEGACY-CLM-1",
        sourceModule: 'billing',
        sourceId: $billG->id,
        referenceNumber: 'WRITEOFF-LEGACY-CLM-1',
        lines: [
            ['account_id' => $accBadDebt->id, 'debit' => 15.00, 'credit' => 0.00, 'description' => 'Legacy Bad Debt'],
            ['account_id' => $arAcc->id,      'debit' => 0.00,  'credit' => 15.00, 'description' => 'Legacy AR Credit'],
        ],
        createdBy: $rootAdmin->id
    );

    $newWriteoffEntry = ErpJournalEntry::where('source_module', 'insurance_bad_debt_writeoff')
        ->where('source_id', $billG->id)
        ->first();
    assert_true((bool)$newWriteoffEntry, 'Test G: InsuranceService posted bad-debt write-off under insurance_bad_debt_writeoff', 'Missing new writeoff journal');

    // Now edit the Bill amount 1000 -> 1100 via BillController::update()
    $reqUpdG = Request::create("/bills/{$billG->id}", 'PUT', [
        'patient_id'           => $patient->id,
        'amount'               => 1100.00,
        'discount'             => 100.00,
        'discount_account_id'  => $accB->id,
        'tax'                  => 0.00,
        'is_insured'           => 1,
        'patient_insurance_id' => $patIns->id,
        'notes'                => 'Insured consultation updated',
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqUpdG, $billG->fresh());

    $legacyStillExists = ErpJournalEntry::find($legacyWriteoffEntry->id);
    $newStillExists    = $newWriteoffEntry ? ErpJournalEntry::find($newWriteoffEntry->id) : null;
    assert_true((bool)$legacyStillExists, 'Test G: Legacy billing-tagged WRITEOFF journal survived Bill update intact', 'Legacy WRITEOFF journal was deleted!');
    assert_true((bool)$newStillExists, 'Test G: New insurance_bad_debt_writeoff journal survived Bill update intact', 'New WRITEOFF journal was deleted!');
    assert_true(abs(acctNetBalance($accBadDebt->id) - 55.00) < 0.01, 'Test G: Bad Debt 512000 balance = 55.00 (40 + 15)', 'BadDebt=' . acctNetBalance($accBadDebt->id));
    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test G: Account A = 0.00', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 100.00) < 0.01, 'Test G: Account B = 100.00', 'B=' . acctNetBalance($accB->id));
    // Net AR = new total 1000.00 - 40.00 - 15.00 = 945.00
    assert_true(abs(acctNetBalance($arAcc->id) - 945.00) < 0.01, 'Test G: AR net balance = 945.00 (1000 - 40 - 15)', 'AR=' . acctNetBalance($arAcc->id));
    assertAllEntriesBalanced('Test G');

    // ── TEST H: Atomic rollback when journal posting fails mid-update ────────
    echo "\n--- Test H: Atomic Rollback on Mid-Update Posting Failure ---\n";
    $billSnapshotBefore = $billG->fresh()->toArray();
    $billingJournalBeforeH = ErpJournalEntry::where('source_module', 'billing')
        ->where('source_id', $billG->id)
        ->where('reference_number', $billG->bill_number)
        ->first();
    $entryCountBeforeH = ErpJournalEntry::count();

    // Arm a deterministic mid-reconstruction failure hook AFTER deleteBillInvoiceJournals() and
    // reconcileDiscountAdjustments() have executed, failing right when the recreated 'billing' entry inserts.
    $failNextBillingInsert = true;
    ErpJournalEntry::creating(function (ErpJournalEntry $entry) use (&$failNextBillingInsert) {
        if ($failNextBillingInsert && $entry->source_module === 'billing') {
            $failNextBillingInsert = false;
            throw new \RuntimeException('Simulated GL failure during billing journal repost');
        }
    });

    $threwH = false;
    try {
        $reqFail = Request::create("/bills/{$billG->id}", 'PUT', [
            'patient_id'           => $patient->id,
            'amount'               => 1500.00,
            'discount'             => 100.00,
            'discount_account_id'  => $accB->id,
            'tax'                  => 0.00,
            'notes'                => 'Should roll back atomically',
            'confirm_discount_approval' => '1',
        ]);
        $billCtrl->update($reqFail, $billG->fresh());
    } catch (\Throwable $e) {
        $threwH = str_contains($e->getMessage(), 'Simulated GL failure');
    } finally {
        $failNextBillingInsert = false;
    }

    $billSnapshotAfter = $billG->fresh()->toArray();
    $billingJournalAfterH = ErpJournalEntry::where('source_module', 'billing')
        ->where('source_id', $billG->id)
        ->where('reference_number', $billG->bill_number)
        ->first();
    $entryCountAfterH = ErpJournalEntry::count();

    assert_true($threwH, 'Test H: Mid-reconstruction GL failure propagated out of DB::transaction', 'Simulated failure was swallowed!');
    assert_true((float)$billSnapshotAfter['amount'] === (float)$billSnapshotBefore['amount'], 'Test H: Bill amount rolled back atomically', 'Bill amount mutated despite failure!');
    assert_true($billingJournalAfterH && (int)$billingJournalAfterH->id === (int)$billingJournalBeforeH->id, 'Test H: Original billing journal rolled back cleanly with exact same ID', 'Billing journal deleted on failed update!');
    assert_true($entryCountAfterH === $entryCountBeforeH, "Test H: Total ErpJournalEntry count unchanged ({$entryCountBeforeH} == {$entryCountAfterH}) — reversal also rolled back", 'Orphan entries left after rollback!');

    // ── TEST I & J: Multiple Approved DiscountRequests + applyDiscountToBill() + PharmacySale ──
    echo "\n--- Test I & J: Multiple Approved DiscountRequests on Same Bill & PharmacySale Regression ---\n";
    $resetIsolated();
    $billJ = Bill::create([
        'patient_id'          => $patient->id,
        'bill_number'         => 'BIL-P7-MULTI',
        'bill_date'           => now()->toDateString(),
        'amount'              => 400.00,
        'discount'            => 40.00,
        'discount_account_id' => $accA->id,
        'tax'                 => 0.00,
        'total'               => 360.00,
        'paid_amount'         => 0.00,
        'payment_status'      => 'unpaid',
        'notes'               => json_encode(['raw_notes' => 'Consultation', 'discount_account_id' => $accA->id]),
        'created_by'          => $rootAdmin->id,
    ]);
    $drqJ1 = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0004',
        'bill_id'             => $billJ->id,
        'discount_percent'    => 10.00,
        'discount_amount'     => 40.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'First approved discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);
    // Reclassify DRQ-1 A -> B
    $reqJ1 = Request::create("/discounts/requests/{$drqJ1->id}/correct", 'POST', [
        'discount_account_id' => $accB->id,
        'correction_reason'   => 'Move first discount to B',
    ]);
    $reqJ1->headers->set('Accept', 'application/json');
    $reqJ1->headers->set('X-Requested-With', 'XMLHttpRequest');
    $discCtrl->correctApprovedDiscount($reqJ1, $drqJ1);

    // Apply a 2nd approved discount ($20) via DiscountControlService::applyDiscountToBill (e.g. to Account B or C)
    $drqJ2 = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0005',
        'bill_id'             => $billJ->id,
        'discount_percent'    => 5.00,
        'discount_amount'     => 20.00,
        'discount_account_id' => $accB->id,
        'reason'              => 'Second approved discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);
    app(DiscountControlService::class)->applyDiscountToBill($billJ->fresh(), 20.00, $accB->id);

    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test J: Account A = 0.00 after 2nd discount applied', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 60.00) < 0.01, 'Test J: Account B = 60.00 (40 + 20)', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 340.00) < 0.01, 'Test J: AR = 340.00', 'AR=' . acctNetBalance($arAcc->id));

    // Correct 2nd request B -> C then edit Bill amount 400 -> 450
    $reqJ2Corr = Request::create("/discounts/requests/{$drqJ2->id}/correct", 'POST', [
        'discount_account_id' => $accC->id,
        'correction_reason'   => 'Reclassify bill effective discount to C',
    ]);
    $reqJ2Corr->headers->set('Accept', 'application/json');
    $reqJ2Corr->headers->set('X-Requested-With', 'XMLHttpRequest');
    $discCtrl->correctApprovedDiscount($reqJ2Corr, $drqJ2->fresh());

    $reqJUpd = Request::create("/bills/{$billJ->id}", 'PUT', [
        'patient_id'          => $patient->id,
        'amount'              => 450.00,
        'discount'            => 60.00,
        'discount_account_id' => $accC->id,
        'tax'                 => 0.00,
        'notes'               => 'Multi-request update',
        'confirm_discount_approval' => '1',
    ]);
    $billCtrl->update($reqJUpd, $billJ->fresh());
    assert_true(abs(acctNetBalance($accA->id) - 0.00) < 0.01, 'Test J2: Account A = 0.00 after multi-request Bill update', 'A=' . acctNetBalance($accA->id));
    assert_true(abs(acctNetBalance($accB->id) - 0.00) < 0.01, 'Test J2: Account B = 0.00 after multi-request Bill update', 'B=' . acctNetBalance($accB->id));
    assert_true(abs(acctNetBalance($accC->id) - 60.00) < 0.01, 'Test J2: Account C = 60.00 after multi-request Bill update', 'C=' . acctNetBalance($accC->id));
    assert_true(abs(acctNetBalance($arAcc->id) - 390.00) < 0.01, 'Test J2: AR = 390.00', 'AR=' . acctNetBalance($arAcc->id));

    // PharmacySale correction regression (Test I)
    $sale = PharmacySale::create([
        'serial_number'       => 1001,
        'invoice_number'      => 'PHM-P7-001',
        'patient_id'          => $patient->id,
        'discount_amount'     => 10.00,
        'tax_amount'          => 0.00,
        'total_amount'        => 90.00,
        'paid_amount'         => 0.00,
        'discount_account_id' => $accA->id,
        'sold_by'             => $rootAdmin->id,
        'status'              => 'unpaid',
        'sale_date'           => now()->toDateString(),
    ]);
    $drqSale = DiscountRequest::create([
        'request_number'      => 'DRQ-20261201-0006',
        'pharmacy_sale_id'    => $sale->id,
        'discount_percent'    => 10.00,
        'discount_amount'     => 10.00,
        'discount_account_id' => $accA->id,
        'reason'              => 'Pharmacy discount',
        'status'              => 'approved',
        'requested_by'        => $rootAdmin->id,
        'approved_by'         => $rootAdmin->id,
        'applied_at'          => now(),
    ]);
    $reqSaleCorr = Request::create("/discounts/requests/{$drqSale->id}/correct", 'POST', [
        'discount_account_id' => $accD->id,
        'correction_reason'   => 'Pharmacy reclassification to D',
    ]);
    $reqSaleCorr->headers->set('Accept', 'application/json');
    $reqSaleCorr->headers->set('X-Requested-With', 'XMLHttpRequest');
    $respSale = $discCtrl->correctApprovedDiscount($reqSaleCorr, $drqSale);
    assert_true($respSale->getStatusCode() === 200, 'Test I: PharmacySale discount correction returned HTTP 200', 'Expected 200');
    assert_true(abs(acctNetBalance($accD->id) - 10.00) < 0.01, 'Test I: Pharmacy discount reclassified to Account D (10.00)', 'D=' . acctNetBalance($accD->id));
    assertAllEntriesBalanced('Tests I-J');

    // ── TEST K: Journal Viewer & HasTransactionDetails Compatibility ─────────
    echo "\n--- Test K: Journal Viewer & HasTransactionDetails Compatibility ---\n";
    $revEntry = ErpJournalEntry::where('source_module', 'discount_adjustment_reversal')->first();
    $adjEntry = ErpJournalEntry::where('source_module', 'discount_adjustment')->first();
    assert_true((bool)$revEntry && (bool)$adjEntry, 'Test K: Located discount_adjustment and discount_adjustment_reversal entries', 'Missing entries');

    if ($revEntry) {
        $fmtDesc = $revEntry->formatted_description;
        $person  = $revEntry->related_person;
        assert_true(!empty($fmtDesc), "Test K: formatted_description populated ({$fmtDesc})", 'Empty formatted_description');
        assert_true($person && str_starts_with($person, 'Patient: '), "Test K: related_person resolved for discount_adjustment_reversal ({$person})", 'Failed to resolve patient: ' . ($person ?? 'null'));

        // Verify fallback description when description is empty
        $revEntry->description = '';
        assert_true($revEntry->formatted_description === 'Discount Adjustment Reversal', 'Test K: Fallback description match works for discount_adjustment_reversal', 'Got: ' . $revEntry->formatted_description);
    }

    // Verify Blade templates compile/render cleanly for journal views
    $indexBlade = file_get_contents(__DIR__ . '/../resources/views/erp/journals/index.blade.php');
    $showBlade  = file_get_contents(__DIR__ . '/../resources/views/erp/journals/show.blade.php');
    $ledgerBlade = file_get_contents(__DIR__ . '/../resources/views/finance/reports/account_ledger.blade.php');
    assert_true(str_contains($indexBlade, 'value="discount_adjustment_reversal"') && str_contains($indexBlade, "str_replace('_', ' ', \$entry->source_module)"), 'Test K: erp/journals/index.blade.php includes discount_adjustment_reversal filter & clean badge label', 'Index blade missing updates');
    assert_true(str_contains($showBlade, "str_replace('_', ' ', \$entry->source_module)"), 'Test K: erp/journals/show.blade.php formats source_module underscores cleanly', 'Show blade missing update');
    assert_true(str_contains($ledgerBlade, "str_replace('_', ' ', \$line->entry->source_module ?? 'manual')"), 'Test K: finance/reports/account_ledger.blade.php formats source_module underscores cleanly', 'Account ledger blade missing update');

} finally {
    // Drop isolated DB cleanly regardless of test result
    try {
        Config::set('database.connections.mysql.database', $prodDb);
        DB::purge('mysql');
        DB::reconnect('mysql');
        $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    } catch (\Throwable $cleanupErr) {
        echo "  [WARN] Cleanup warning: " . $cleanupErr->getMessage() . "\n";
    }
}

// Verify production DB untouched
echo "\n--- Verifying Working DB (`{$prodDb}`) Untouched ---\n";
$prodAfter = [
    'bills'               => DB::connection('mysql')->table('bills')->count(),
    'discount_requests'   => DB::connection('mysql')->table('discount_requests')->count(),
    'erp_journal_entries' => DB::connection('mysql')->table('erp_journal_entries')->count(),
    'erp_journal_lines'   => DB::connection('mysql')->table('erp_journal_lines')->count(),
    'radiology_requests'  => DB::connection('mysql')->table('radiology_requests')->count(),
    'rad_seq'             => DB::connection('mysql')->table('radiology_sequences')->where('id', 1)->value('current_number'),
];

foreach ($prodBaseline as $k => $v) {
    assert_true($prodAfter[$k] === $v, "Working DB `{$k}` unchanged ({$v})", "Working DB `{$k}` MUTATED! {$v} -> {$prodAfter[$k]}");
}

echo "\n======================================================================\n";
echo "PHASE 7 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n\n";

exit($failed > 0 ? 1 : 0);
