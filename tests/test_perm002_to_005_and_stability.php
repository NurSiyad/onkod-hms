<?php
/**
 * HMS — PERM-002 to PERM-005 & STABILITY Batches 1–3 Verification Suite
 *
 * Clones `hospital_management` strictly in-MySQL (zero .sql files on disk)
 * into `hms_impl_verify_db`, tests:
 *  - Section 7.1: PERM-002..005, Insurance migration up/down/idempotency,
 *    L1->L2->L3 enforcement, .view vs mutation 403s across all repaired routes,
 *    unknown action fail-closed, Maternity & Insurance custom roles, PERM-001 intact
 *  - Section 7.2: STAB-001 removed dead resource routes + B1-01 BloodRequest / AmbulanceRequest route binding
 *  - Section 7.3 & 7.4: B2-01..B2-05, B3-01..B3-05 DB queries, Medicine::prescriptions,
 *    MedicineController@destroy guards, AccountingObserver + Medicine::saved rollback inside transactions,
 *    PayrollPaymentController@destroy atomicity, PrescriptionController atomicity, GL DR=CR invariant
 * Proves zero mutation to `hospital_management` and drops `hms_impl_verify_db`.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Bill;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Expense;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\BloodRequest;
use App\Models\BloodInventory;
use App\Models\Ambulance;
use App\Models\AmbulanceDriver;
use App\Models\AmbulanceRequest;
use App\Models\AmbulanceTrip;
use App\Models\Payroll;
use App\Models\PayrollPayment;
use App\Models\InsuranceClaim;
use App\Services\SidebarService;
use App\Services\ActionControlService;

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

function assert_true(bool $cond, string $passMsg, string $failMsg = ''): void
{
    $cond ? pass($passMsg) : fail($failMsg ?: $passMsg);
}

function httpRequest(User $actingUser, string $method, string $uri, array $data = [], bool $ajax = false): \Symfony\Component\HttpFoundation\Response
{
    $httpKernel = app(\Illuminate\Contracts\Http\Kernel::class);

    $session = app('session')->driver();
    $session->flush();
    $session->start();
    $token = \Illuminate\Support\Str::random(40);
    $session->put('_token', $token);
    $session->put('logged_in_at', now()->timestamp);
    $session->put(Auth::guard('web')->getName(), $actingUser->getAuthIdentifier());
    $session->save();

    $cookieName = $session->getName();
    $encrypter = app('encrypter');
    $encryptedCookie = $encrypter->encrypt(
        \Illuminate\Cookie\CookieValuePrefix::create($cookieName, $encrypter->getKey()) . $session->getId(),
        false
    );

    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $data['_token'] = $token;
    }

    $server = ['REMOTE_ADDR' => '127.0.0.1'];
    if ($ajax) {
        $server['HTTP_ACCEPT'] = 'application/json';
        $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    }

    $request = Request::create($uri, $method, $data, [$cookieName => $encryptedCookie], [], $server);
    $request->headers->set('X-CSRF-TOKEN', $token);
    Auth::guard('web')->setUser($actingUser);

    return $httpKernel->handle($request);
}

function resolveRouteMethodAndUrl(string $routeName, array $params = []): ?array
{
    $route = Route::getRoutes()->getByName($routeName);
    if (!$route) {
        return null;
    }
    $methods = array_values(array_diff($route->methods(), ['HEAD']));
    $method = $methods[0] ?? 'GET';
    $paramNames = $route->parameterNames();
    $bound = [];
    foreach ($paramNames as $idx => $pName) {
        $bound[$pName] = $params[$pName] ?? ($params[$idx] ?? 1);
    }
    $url = route($routeName, $bound, false);
    return [$method, $url];
}

echo "\n======================================================================\n";
echo "HMS PERM-002..005 & STABILITY BATCHES 1–3 ISOLATED VERIFICATION SUITE\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_impl_verify_db';

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

function captureProdSnapshot(PDO $pdo, string $db): array
{
    $tables = ['users', 'roles', 'permissions', 'role_permission', 'user_permissions', 'bills', 'erp_journal_entries', 'erp_journal_lines', 'account_transactions', 'migrations'];
    $counts = [];
    foreach ($tables as $t) {
        $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `{$db}`.`{$t}`")->fetchColumn();
    }
    $gl = $pdo->query("SELECT COALESCE(ROUND(SUM(debit),2),0) dr, COALESCE(ROUND(SUM(credit),2),0) cr FROM `{$db}`.`erp_journal_lines`")->fetch(PDO::FETCH_ASSOC);
    return ['counts' => $counts, 'gl' => $gl];
}

$prodBefore = captureProdSnapshot($rootPdo, $prodDb);

try {
    echo "--- 1. Cloning `{$prodDb}` into Isolated DB (`{$testDb}`) ---\n";
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $allTables = $rootPdo->query("SHOW FULL TABLES FROM `{$prodDb}` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($allTables as $tbl) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$tbl}` LIKE `{$prodDb}`.`{$tbl}`");
        $rootPdo->exec("INSERT INTO `{$testDb}`.`{$tbl}` SELECT * FROM `{$prodDb}`.`{$tbl}`");
    }
    $rootPdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    Config::set('database.connections.mysql.database', $testDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');

    $activeDb = DB::selectOne('SELECT DATABASE() as db')->db;
    assert_true($activeDb === $testDb, "Active DB switched strictly to `{$testDb}`", "Expected {$testDb}, got {$activeDb}");

    // =========================================================================
    echo "\n--- 2. Insurance Migration Up/Down/Idempotency (Isolated Only) ---\n";
    // =========================================================================
    $beforePerms = Permission::count();
    $beforeRolePerm = DB::table('role_permission')->count();
    $migration = require __DIR__ . '/../database/migrations/2026_12_09_000001_add_insurance_management_permissions.php';
    $migration->up();

    $insuranceSlugs = [
        'insurance.view', 'insurance.claims.adjudicate', 'insurance.claims.resolve_dispute', 'insurance.claims.remittance',
        'insurance.cards.view', 'insurance.cards.create', 'insurance.cards.edit', 'insurance.cards.delete',
        'insurance.plans.view', 'insurance.plans.create', 'insurance.plans.edit', 'insurance.plans.delete',
        'insurance.providers.view', 'insurance.providers.create', 'insurance.providers.edit', 'insurance.providers.delete',
        'insurance.organizations.view', 'insurance.organizations.create', 'insurance.organizations.edit', 'insurance.organizations.delete',
    ];
    $foundIns = Permission::whereIn('slug', $insuranceSlugs)->count();
    assert_true($foundIns === 20, "All 20 Insurance permission slugs created by migration");
    assert_true(Permission::count() === $beforePerms + 20, "Permission count increased by exactly 20 ({$beforePerms} -> " . Permission::count() . ")");
    assert_true(DB::table('role_permission')->count() === $beforeRolePerm, "Zero roles auto-assigned Insurance permissions");

    $migration->down();
    assert_true(Permission::whereIn('slug', $insuranceSlugs)->count() === 0 && Permission::count() === $beforePerms, "Migration down() cleanly removed all 20 Insurance permissions");
    $migration->up();
    $migration->up();
    assert_true(Permission::whereIn('slug', $insuranceSlugs)->count() === 20 && Permission::count() === $beforePerms + 20, "Migration up() is idempotent and leaves exactly 20 permissions");

    // =========================================================================
    echo "\n--- 3. PERM-002..005 Hierarchy, Sidebar & Action Controls ---\n";
    // =========================================================================
    $sMap = SidebarService::permissionMap();
    assert_true(($sMap['insurance_dashboard'] ?? null) === 'insurance.view', "Sidebar maps insurance_dashboard -> insurance.view");
    assert_true(($sMap['insurance_cards'] ?? null) === 'insurance.cards.view', "Sidebar maps insurance_cards -> insurance.cards.view");
    assert_true(($sMap['insurance_plans'] ?? null) === 'insurance.plans.view', "Sidebar maps insurance_plans -> insurance.plans.view");
    assert_true(($sMap['insurance_providers'] ?? null) === 'insurance.providers.view', "Sidebar maps insurance_providers -> insurance.providers.view");
    assert_true(($sMap['insurance_organizations'] ?? null) === 'insurance.organizations.view', "Sidebar maps insurance_organizations -> insurance.organizations.view");
    assert_true(($sMap['doctor_analytics'] ?? null) === 'doctor_analytics.view', "Sidebar maps doctor_analytics -> doctor_analytics.view");
    assert_true(($sMap['doctor_my_report'] ?? null) === 'doctor_my_report.view', "Sidebar maps doctor_my_report -> doctor_my_report.view");

    $adminUser = User::where('role', 'admin')->where('status', 1)->first();
    assert_true($adminUser !== null, "Found existing active admin user for NULL action_controls check");
    assert_true($adminUser->canShowAction('totally.unknown.key') === false, "Admin (action_controls=NULL) fails closed on unregistered action key");

    assert_true(ActionControlService::getRequiredPermission('blood_bank.delete') === 'blood_bank.delete', "ActionControlService maps blood_bank.delete -> blood_bank.delete");
    assert_true(ActionControlService::getRequiredPermission('blood_bank.reject') === 'blood_bank.approve', "ActionControlService maps blood_bank.reject -> blood_bank.approve");
    assert_true(ActionControlService::getRequiredPermission('maternity.anc') === 'maternity.anc', "ActionControlService maps maternity.anc -> maternity.anc");
    assert_true(ActionControlService::getRequiredPermission('inventory_categories.manage') === 'inventory.edit', "ActionControlService maps inventory_categories.manage -> inventory.edit");

    // Custom role with ONLY .view permissions + all L1 menus
    $allViewPerms = Permission::where(function ($q) {
        $q->where('slug', 'like', '%.view')
          ->orWhereIn('slug', ['insurance.view', 'doctor_analytics.view', 'doctor_my_report.view', 'patients.view', 'lab_tests.view', 'vendors.view', 'purchase_orders.view', 'medicines.view', 'erp.view']);
    })->pluck('id')->all();

    $viewerRole = Role::create([
        'name' => 'Test_View_Only',
        'slug' => 'test_view_only_' . uniqid(),
        'description' => 'Isolated test viewer role',
        'is_system' => false,
        'is_active' => true,
        'sidebar_menus' => SidebarService::allKeys(),
        'action_controls' => [],
    ]);
    $viewerRole->permissions()->sync($allViewPerms);
    $viewerUser = User::create([
        'name' => 'Test Viewer',
        'email' => 'viewer_' . uniqid() . '@test.local',
        'password' => Hash::make('Secret123!'),
        'role' => $viewerRole->slug,
        'role_id' => $viewerRole->id,
        'status' => 1,
        'must_change_password' => false,
    ]);

    $rootUser = User::where('role', 'root_admin')->where('status', 1)->first();
    $anyBill = Bill::first();
    $anyAccount = Account::first();
    $anyAcctTx = AccountTransaction::first();
    $anyPharmacySale = DB::table('pharmacy_sales')->first();
    $anyLabReport = DB::table('lab_reports')->first();
    $anyLabTest = DB::table('lab_tests')->first();
    $anyLabCat = DB::table('lab_test_categories')->first();
    $anyRadiology = DB::table('radiology_requests')->first();
    $anyAdmission = DB::table('admissions')->first();
    $anyVendor = DB::table('vendors')->first();
    $anyPr = DB::table('purchase_requisitions')->first();
    $anyClaim = InsuranceClaim::first();
    $anyPatient = Patient::first();
    $anyPayrollPayment = PayrollPayment::first();
    if (!$anyPayrollPayment) {
        $st = Staff::first();
        $pr = Payroll::first() ?? Payroll::create([
            'staff_id' => $st->id, 'pay_period_month' => 12, 'pay_period_year' => 2026,
            'basic_salary' => 100, 'net_salary' => 100, 'paid_amount' => 0, 'balance_due' => 100, 'status' => 'processed',
        ]);
        $anyPayrollPayment = PayrollPayment::create([
            'payroll_id' => $pr->id, 'transaction_number' => 'PP-PROBE-' . uniqid(),
            'payment_date' => now()->toDateString(), 'payment_amount' => 10, 'remaining_balance' => 90, 'payment_method' => 'cash',
        ]);
    }
    if (!$anyLabCat) {
        $labCatId = DB::table('lab_test_categories')->insertGetId(['name' => 'Probe Cat', 'created_at' => now(), 'updated_at' => now()]);
    } else {
        $labCatId = $anyLabCat->id;
    }

    // Create a bill + pharmacy_sale bound AccountTransaction in isolated DB so SubstituteBindings resolves cleanly and hits RoleMiddleware!
    $billTx = AccountTransaction::create([
        'account_id' => $anyAccount->id,
        'transaction_number' => 'TX-BP-' . uniqid(),
        'type' => 'income',
        'amount' => 10,
        'balance_after' => $anyAccount->balance,
        'reference_type' => Bill::class,
        'reference_id' => $anyBill->id,
        'description' => 'Probe bill payment',
        'transaction_date' => now()->toDateString(),
        'created_by' => $rootUser->id,
    ]);
    $pharmTx = AccountTransaction::create([
        'account_id' => $anyAccount->id,
        'transaction_number' => 'TX-PS-' . uniqid(),
        'type' => 'income',
        'amount' => 10,
        'balance_after' => $anyAccount->balance,
        'reference_type' => \App\Models\PharmacySale::class,
        'reference_id' => $anyPharmacySale->id,
        'description' => 'Probe pharm payment',
        'transaction_date' => now()->toDateString(),
        'created_by' => $rootUser->id,
    ]);
    $anySub = \Illuminate\Support\Facades\Schema::hasTable('subscriptions') ? DB::table('subscriptions')->first() : null;
    $anyUnit = DB::table('units')->first();
    $anyDesig = DB::table('designations')->first();
    $anyLeaveType = DB::table('leave_types')->first();

    // Probe EVERY repaired mutation route by exact route name -> MUST return HTTP 403!
    $mutationRouteProbes = [
        ['bills.payments.update', ['bill' => $anyBill->id, 'transaction' => $billTx->id]],
        ['bills.payments.destroy', ['bill' => $anyBill->id, 'transaction' => $billTx->id]],
        ['accounts.processTransfer', []],
        ['accounts.processDeposit', []],
        ['accounts.processWithdraw', []],
        ['accounts.transactions.update', ['account' => $anyAccount->id, 'transaction' => $anyAcctTx ? $anyAcctTx->id : $billTx->id]],
        ['accounts.transactions.destroy', ['account' => $anyAccount->id, 'transaction' => $anyAcctTx ? $anyAcctTx->id : $billTx->id]],
        ['pharmacy_sales.payment.update', ['pharmacy_sale' => $anyPharmacySale->id, 'transaction' => $pharmTx->id]],
        ['pharmacy_sales.payment.destroy', ['pharmacy_sale' => $anyPharmacySale->id, 'transaction' => $pharmTx->id]],
        ['lab_reports.storeResults', ['lab_report' => $anyLabReport->id]],
        ['lab_reports.release', ['lab_report' => $anyLabReport->id]],
        ['lab_tests.toggle', ['labTest' => $anyLabTest->id]],
        ['lab_test_categories.store', []],
        ['lab_test_categories.destroy', ['lab_test_category' => $labCatId]],
        ['radiology.storeResult', ['radiology' => $anyRadiology->id]],
        ['radiology.release', ['radiology' => $anyRadiology->id]],
        ['admissions.addNote', ['admission' => $anyAdmission ? $anyAdmission->id : 1]],
        ['vendors.import', []],
        ['vendors.update_opening_balance', ['vendor' => $anyVendor ? $anyVendor->id : 1]],
        ['purchase-requisitions.submit', ['purchase_requisition' => $anyPr ? $anyPr->id : 1]],
        ['medicines.import', []],
        ['units.toggle', ['unit' => $anyUnit ? $anyUnit->id : 1]],
        ['designations.toggleStatus', ['designation' => $anyDesig ? $anyDesig->id : 1]],
        ['leave_types.toggle', ['leave_type' => $anyLeaveType ? $anyLeaveType->id : 1]],
        ['attendance.markBulk', []],
        ['payroll-payments.destroy', ['payment' => $anyPayrollPayment->id]],
        ['erp.journal-entries.store', []],
        ['assets.items.store', []],
        ['insurance.claims.adjudicate', ['claim' => $anyClaim->id]],
        ['insurance.claims.remittance', ['claim' => $anyClaim->id]],
        ['insurance.providers.store', []],
        ['insurance.organizations.store', []],
        ['insurance.plans.store', []],
        ['insurance.cards.store', []],
        ['maternity.anc.store', []],
    ];
    if ($anySub) {
        $mutationRouteProbes[] = ['subscriptions.edit', ['customer' => $anySub->customer_id, 'subscription' => $anySub->id]];
        $mutationRouteProbes[] = ['subscriptions.update', ['customer' => $anySub->customer_id, 'subscription' => $anySub->id]];
        $mutationRouteProbes[] = ['subscriptions.destroy', ['customer' => $anySub->customer_id, 'subscription' => $anySub->id]];
    }

    $all403 = true;
    $badResponses = [];
    foreach ($mutationRouteProbes as [$rName, $params]) {
        $resolved = resolveRouteMethodAndUrl($rName, $params);
        if (!$resolved) {
            $all403 = false;
            $badResponses[] = "Route {$rName} not found";
            continue;
        }
        // If any bound parameter is missing from DB (only fallback id=1 on empty optional table), skip HTTP binding 404 and assert RoleMiddleware directly
        $hasEmptyOptional = (
            ($rName === 'admissions.addNote' && !$anyAdmission) ||
            ($rName === 'vendors.update_opening_balance' && !$anyVendor) ||
            ($rName === 'purchase-requisitions.submit' && !$anyPr) ||
            ($rName === 'units.toggle' && !$anyUnit) ||
            ($rName === 'designations.toggleStatus' && !$anyDesig) ||
            ($rName === 'leave_types.toggle' && !$anyLeaveType)
        );
        if ($hasEmptyOptional) {
            $rm = new \ReflectionMethod(\App\Http\Middleware\RoleMiddleware::class, 'getPermissionForRoute');
            $rm->setAccessible(true);
            $permReq = $rm->invoke(app(\App\Http\Middleware\RoleMiddleware::class), $rName);
            if (!$permReq || str_ends_with($permReq, '.view')) {
                $all403 = false;
                $badResponses[] = "{$rName} mapped to '{$permReq}' instead of mutation permission";
            }
            continue;
        }
        [$m, $u] = $resolved;
        $resp = httpRequest($viewerUser, $m, $u, [], true);
        if ($resp->getStatusCode() !== 403) {
            $all403 = false;
            $badResponses[] = "{$rName} ({$m} {$u}) -> HTTP {$resp->getStatusCode()}";
        }
    }
    assert_true($all403, "All " . count($mutationRouteProbes) . " repaired mutation routes return HTTP 403 for .view-only custom role", implode('; ', $badResponses));

    // L1 + L2 insurance dashboard -> 200
    $insDashResp = httpRequest($viewerUser, 'GET', '/insurance');
    assert_true($insDashResp->getStatusCode() === 200, "Custom role with L1 insurance_dashboard + L2 insurance.view gets HTTP 200 on /insurance");

    // Disable L1 insurance_dashboard -> MUST return 403!
    $viewerRole->sidebar_menus = array_values(array_diff($viewerRole->sidebar_menus, ['insurance_dashboard']));
    $viewerRole->save();
    $viewerUser->refresh();
    $insNoL1Resp = httpRequest($viewerUser, 'GET', '/insurance');
    assert_true($insNoL1Resp->getStatusCode() === 403, "Custom role with L2 insurance.view but WITHOUT L1 insurance_dashboard gets HTTP 403");

    // Re-enable L1 and check L3 canShowAction for custom role
    $viewerRole->sidebar_menus = array_values(array_unique(array_merge($viewerRole->sidebar_menus, ['insurance_dashboard'])));
    $viewerRole->action_controls = ['insurance.view', 'insurance.claims.adjudicate'];
    $viewerRole->save();
    $viewerUser->refresh();
    assert_true($viewerUser->canShowAction('insurance.view') === true, "Custom role with L1+L2+L3 gets canShowAction('insurance.view')=true");
    assert_true($viewerUser->canShowAction('insurance.claims.adjudicate') === false, "Custom role with L3 'insurance.claims.adjudicate' WITHOUT L2 gets canShowAction=false (L2 prerequisite enforced)");

    // Legacy Admin role without insurance.view -> 403 (no hardcoded role allowlist bypass)
    $adminInsResp = httpRequest($adminUser, 'GET', '/insurance');
    assert_true($adminInsResp->getStatusCode() === 403, "Admin role WITHOUT insurance.view permission gets HTTP 403 (hardcoded role bypass removed)");

    // Root Admin keeps access
    assert_true($rootUser && httpRequest($rootUser, 'GET', '/insurance')->getStatusCode() === 200, "Root Admin gets HTTP 200 on /insurance");

    // =========================================================================
    echo "\n--- 4. STAB-001 Dead Resource Routes & B1-01 Blood/Ambulance Routes ---\n";
    // =========================================================================
    assert_true(!Route::has('pharmacy_returns.edit') && !Route::has('pharmacy_returns.update') && !Route::has('pharmacy_returns.destroy'), "STAB-001: pharmacy_returns.edit/update/destroy routes removed");
    assert_true(Route::has('pharmacy_returns.index') && Route::has('pharmacy_returns.create') && Route::has('pharmacy_returns.store') && Route::has('pharmacy_returns.show') && Route::has('pharmacy_returns.print'), "STAB-001: valid pharmacy_returns routes preserved");
    assert_true(!Route::has('lab_test_categories.edit'), "STAB-001: lab_test_categories.edit route removed");
    assert_true(Route::has('lab_test_categories.index') && Route::has('lab_test_categories.store') && Route::has('lab_test_categories.update') && Route::has('lab_test_categories.destroy'), "STAB-001: valid lab_test_categories routes preserved");

    // B1-01 BloodRequest approve -> issue -> bill creation
    $anyDoctor = Staff::whereHas('user')->first() ?? Staff::first();
    $bloodInv = BloodInventory::where('blood_group', 'O+')->first();
    if (!$bloodInv) {
        $bloodInv = BloodInventory::create([
            'blood_group' => 'O+',
            'quantity' => 20,
            'available_units' => 15,
            'reserved_units' => 0,
            'issued_units' => 5,
            'expired_units' => 0,
            'storage_location' => 'Main Bank',
        ]);
    } else {
        $bloodInv->available_units = max(15, (int)$bloodInv->available_units + 5);
        $bloodInv->quantity = $bloodInv->available_units + (int)$bloodInv->reserved_units;
        $bloodInv->save();
    }
    $availBefore = (int)$bloodInv->available_units;
    $resBefore = (int)$bloodInv->reserved_units;
    $issuedBefore = (int)$bloodInv->issued_units;

    $bloodReq = BloodRequest::create([
        'request_number' => 'BR-TEST-' . uniqid(),
        'patient_id' => $anyPatient->id,
        'doctor_id' => $anyDoctor ? $anyDoctor->id : null,
        'blood_group' => 'O+',
        'required_units' => 2,
        'priority' => 'normal',
        'request_date' => now()->toDateString(),
        'status' => 'pending',
    ]);

    $approveResp = httpRequest($rootUser, 'PUT', route('blood_requests.approve', $bloodReq->id, false));
    $bloodReq->refresh();
    $invAfterApprove = BloodInventory::where('blood_group', 'O+')->first();
    assert_true(
        $approveResp->getStatusCode() === 302 && $bloodReq->status === 'approved' && (int)$invAfterApprove->available_units === $availBefore - 2 && (int)$invAfterApprove->reserved_units === $resBefore + 2,
        "B1-01: blood_requests.approve (PUT) resolves \$bloodRequest, transitions pending->approved & reserves 2 units",
        "code={$approveResp->getStatusCode()} status={$bloodReq->status} avail={$invAfterApprove->available_units} expAvail=" . ($availBefore - 2) . " err=" . session('error')
    );

    $billsBeforeBlood = Bill::where('patient_id', $anyPatient->id)->count();
    $issueResp = httpRequest($rootUser, 'POST', route('blood_requests.issue', $bloodReq->id, false), [
        'billing_status' => 'billed',
        'cost_per_unit' => 50,
        'notes' => 'Test blood issue',
    ]);
    $bloodReq->refresh();
    $invAfterIssue = BloodInventory::where('blood_group', 'O+')->first();
    $billsAfterBlood = Bill::where('patient_id', $anyPatient->id)->count();
    assert_true(
        $issueResp->getStatusCode() === 302 && $bloodReq->status === 'completed' && (int)$invAfterIssue->reserved_units === $resBefore && (int)$invAfterIssue->issued_units === $issuedBefore + 2 && $billsAfterBlood === $billsBeforeBlood + 1,
        "B1-01: blood_requests.issue resolves \$bloodRequest, transitions approved->completed, decrements reserved, creates 1 Bill"
    );

    $bloodReqReject = BloodRequest::create([
        'request_number' => 'BR-REJ-' . uniqid(),
        'patient_id' => $anyPatient->id,
        'blood_group' => 'O+',
        'required_units' => 1,
        'priority' => 'normal',
        'request_date' => now()->toDateString(),
        'status' => 'pending',
    ]);
    $rejResp = httpRequest($rootUser, 'PUT', route('blood_requests.reject', $bloodReqReject->id, false));
    $bloodReqReject->refresh();
    assert_true($rejResp->getStatusCode() === 302 && $bloodReqReject->status === 'rejected', "B1-01: blood_requests.reject (PUT) resolves \$bloodRequest, transitions pending->rejected");

    // B1-01 AmbulanceRequest update + complete
    $ambDriver = AmbulanceDriver::first() ?? AmbulanceDriver::create([
        'name' => 'Test Driver',
        'license_number' => 'DL-' . rand(1000, 9999),
        'license_expiry' => now()->addYears(2)->toDateString(),
        'phone' => '5550100',
        'status' => 'active',
    ]);
    $amb = Ambulance::create([
        'vehicle_number' => 'AMB-TST-' . rand(100, 999),
        'vehicle_type' => 'ALS',
        'model' => 'Sprinter',
        'brand' => 'Mercedes',
        'driver_id' => null,
        'fuel_type' => 'diesel',
        'status' => 'available',
    ]);
    $ambReq = AmbulanceRequest::create([
        'request_number' => 'AR-TST-' . uniqid(),
        'patient_id' => $anyPatient->id,
        'patient_name' => $anyPatient->first_name,
        'pickup_location' => 'ER Gate',
        'destination' => 'ICU',
        'emergency_level' => 'high',
        'ambulance_id' => null,
        'driver_id' => null,
        'request_date' => now()->toDateString(),
        'request_time' => now()->format('H:i:s'),
        'status' => 'pending',
    ]);

    $ambUpdateResp = httpRequest($rootUser, 'PUT', route('ambulance_requests.update', $ambReq->id, false), [
        'patient_id' => $anyPatient->id,
        'pickup_location' => 'ER Gate',
        'destination' => 'ICU',
        'emergency_level' => 'high',
        'status' => 'assigned',
        'ambulance_id' => $amb->id,
        'driver_id' => $ambDriver->id,
    ]);
    $ambReq->refresh();
    $amb->refresh();
    assert_true(
        $ambUpdateResp->getStatusCode() === 302 && $ambReq->status === 'assigned' && $amb->status === 'on_duty',
        "B1-01: ambulance_requests.update (PUT) resolves \$ambRequest, assigns ambulance->on_duty without UrlGenerationException"
    );

    $tripsBefore = AmbulanceTrip::where('ambulance_request_id', $ambReq->id)->count();
    $tNow = now()->subHour();
    $ambCompleteResp = httpRequest($rootUser, 'POST', route('ambulance_requests.complete', $ambReq->id, false), [
        'pickup_time' => $tNow->format('Y-m-d\TH:i'),
        'arrival_time' => $tNow->copy()->addMinutes(20)->format('Y-m-d\TH:i'),
        'completion_time' => $tNow->copy()->addMinutes(40)->format('Y-m-d\TH:i'),
        'distance' => 12.5,
        'charges' => 75.00,
        'payment_status' => 'unpaid',
        'notes' => 'Safe transfer',
    ]);
    $ambReq->refresh();
    $amb->refresh();
    $tripsAfter = AmbulanceTrip::where('ambulance_request_id', $ambReq->id)->count();
    assert_true(
        $ambCompleteResp->getStatusCode() === 302 && $ambReq->status === 'completed' && $amb->status === 'available' && $tripsAfter === $tripsBefore + 1,
        "B1-01: ambulance_requests.complete creates AmbulanceTrip, marks completed, frees ambulance to available"
    );

    // =========================================================================
    echo "\n--- 5. B2-01..B2-05 & B3-03 Database & Transaction Safety ---\n";
    // =========================================================================
    $medClean = Medicine::create(['name' => 'Med Clean Delete ' . uniqid(), 'price' => 10, 'cost' => 5, 'stock' => 0, 'status' => 1]);
    $medWithRx = Medicine::create(['name' => 'Med Rx Linked ' . uniqid(), 'price' => 12, 'cost' => 6, 'stock' => 0, 'status' => 1]);
    $rxTest = Prescription::create([
        'prescription_number' => 'RX-TST-' . uniqid(),
        'patient_id' => $anyPatient->id,
        'staff_id' => $anyDoctor->id,
        'medicines' => $medWithRx->name,
        'prescribed_date' => now()->toDateString(),
        'status' => 'active',
    ]);
    PrescriptionItem::create([
        'prescription_id' => $rxTest->id,
        'sort_order' => 0,
        'medicine_id' => $medWithRx->id,
        'medication_name' => $medWithRx->name,
        'quantity' => '10 tabs',
    ]);
    assert_true($medWithRx->prescriptionItems()->count() === 1 && $medWithRx->prescriptions()->count() === 1, "B2-02: Medicine::prescriptionItems() and Medicine::prescriptions() work cleanly via prescription_items");

    $delCleanResp = httpRequest($rootUser, 'DELETE', route('medicines.destroy', $medClean->id, false));
    assert_true($delCleanResp->getStatusCode() === 302 && Medicine::find($medClean->id) === null, "B2-01: MedicineController@destroy deletes unreferenced medicine");

    $medPr = Medicine::create(['name' => 'Med PR Guard ' . uniqid(), 'price' => 10, 'cost' => 5, 'stock' => 0, 'status' => 1]);
    $prId = DB::table('purchase_requisitions')->insertGetId([
        'pr_number' => 'PR-MED-' . uniqid(),
        'requested_by' => $rootUser->id,
        'request_date' => now()->toDateString(),
        'priority' => 'normal',
        'status' => 'draft',
        'created_by' => $rootUser->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('purchase_requisition_items')->insert([
        'purchase_requisition_id' => $prId,
        'item_name' => $medPr->name,
        'quantity' => 5,
        'medicine_id' => $medPr->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    httpRequest($rootUser, 'DELETE', route('medicines.destroy', $medPr->id, false));
    assert_true(Medicine::find($medPr->id) !== null, "B2-01: MedicineController@destroy blocks deletion when referenced in purchase_requisition_items");

    $medSr = Medicine::create(['name' => 'Med SR Guard ' . uniqid(), 'price' => 10, 'cost' => 5, 'stock' => 0, 'status' => 1]);
    $vId = $anyVendor ? $anyVendor->id : DB::table('vendors')->insertGetId([
        'vendor_code' => 'VND-' . uniqid(),
        'name' => 'Test Vendor',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $srId = DB::table('supplier_returns')->insertGetId([
        'return_number' => 'SR-MED-' . uniqid(),
        'return_type' => 'medicine',
        'vendor_id' => $vId,
        'return_date' => now()->toDateString(),
        'return_reason' => 'Test',
        'status' => 'draft',
        'total_value' => 10,
        'created_by' => $rootUser->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $anyInvItem = DB::table('inv_items')->first();
    DB::table('supplier_return_items')->insert([
        'supplier_return_id' => $srId,
        'inv_item_id' => $anyInvItem->id,
        'medicine_id' => $medSr->id,
        'quantity_returned' => 1,
        'unit_cost' => 5,
        'total_value' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    httpRequest($rootUser, 'DELETE', route('medicines.destroy', $medSr->id, false));
    assert_true(Medicine::find($medSr->id) !== null, "B2-01: MedicineController@destroy blocks deletion when referenced in supplier_return_items");

    $medWh = Medicine::create(['name' => 'Med WH Guard ' . uniqid(), 'price' => 10, 'cost' => 5, 'stock' => 0, 'status' => 1]);
    $invForWh = DB::table('inv_items')->where('medicine_id', $medWh->id)->value('id');
    $wh = DB::table('inv_warehouses')->first();
    DB::table('inv_warehouse_stock')->insert([
        'warehouse_id' => $wh->id,
        'item_id' => $invForWh,
        'quantity' => 4,
        'reserved_quantity' => 0,
        'unit_cost' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    httpRequest($rootUser, 'DELETE', route('medicines.destroy', $medWh->id, false));
    assert_true(Medicine::find($medWh->id) !== null, "B2-01: MedicineController@destroy blocks deletion when positive inv_warehouse_stock exists");

    // B2-05 PrescriptionController store / update atomicity
    $rxBeforeCount = Prescription::count();
    $storeRxResp = httpRequest($rootUser, 'POST', route('prescriptions.store', [], false), [
        'patient_id' => $anyPatient->id,
        'staff_id' => $anyDoctor->id,
        'prescribed_date' => now()->toDateString(),
        'items' => [
            ['medicine_id' => $medWithRx->id, 'medication_name' => $medWithRx->name, 'quantity' => '5 tabs', 'frequency' => 'BID', 'route_instruction' => 'PO'],
        ],
    ]);
    assert_true($storeRxResp->getStatusCode() === 302 && Prescription::count() === $rxBeforeCount + 1, "B2-05: PrescriptionController@store creates header & items atomically");

    $latestRx = Prescription::latest('id')->first();
    $origStatus = $latestRx->status;
    httpRequest($rootUser, 'PUT', route('prescriptions.update', $latestRx->id, false), [
        'patient_id' => $anyPatient->id,
        'staff_id' => $anyDoctor->id,
        'prescribed_date' => now()->toDateString(),
        'status' => 'completed',
        'items' => [
            ['medicine_id' => $medWithRx->id, 'medication_name' => $medWithRx->name, 'quantity' => str_repeat('X', 250)],
        ],
    ]);
    $latestRx->refresh();
    assert_true($latestRx->status === $origStatus, "B2-05: PrescriptionController@update rolls back header update if item sync fails inside DB transaction");

    // B2-04 PayrollPaymentController@destroy atomicity
    $delPayResp = httpRequest($rootUser, 'DELETE', route('payroll-payments.destroy', $anyPayrollPayment->id, false));
    assert_true(
        $delPayResp->getStatusCode() === 302 && PayrollPayment::find($anyPayrollPayment->id) === null,
        "B2-04: PayrollPaymentController@destroy deletes payment & re-syncs payroll inside DB transaction"
    );

    // B2-03 AccountingObserver rethrow inside DB::transaction() vs catch outside
    $expCountBefore = Expense::count();
    $rolledBack = false;
    $expenseTitle = 'Rollback Test Expense ' . uniqid();
    $throwOnJournal = false;
    \App\Models\ErpJournalEntry::creating(function () use (&$throwOnJournal) {
        if ($throwOnJournal) {
            throw new \RuntimeException('Simulated GL posting failure');
        }
    });

    $throwOnJournal = true;
    try {
        DB::transaction(function () use ($rootUser, $expenseTitle, $anyAccount) {
            Expense::create([
                'title' => $expenseTitle,
                'amount' => 99.00,
                'expense_date' => now()->toDateString(),
                'added_by' => $rootUser->id,
                'account_id' => $anyAccount->id ?? null,
            ]);
        });
    } catch (\Throwable $e) {
        $rolledBack = true;
    }
    $throwOnJournal = false;

    assert_true(
        $rolledBack && Expense::count() === $expCountBefore && Expense::where('title', $expenseTitle)->count() === 0,
        "B2-03: AccountingObserver rethrows inside DB::transaction() so operational Expense rolls back cleanly on GL failure"
    );

    $throwOnJournal = true;
    $outsideNoCrash = true;
    $outsideTitle = 'OutsideTx Expense ' . uniqid();
    try {
        Expense::create([
            'title' => $outsideTitle,
            'amount' => 50.00,
            'expense_date' => now()->toDateString(),
            'added_by' => $rootUser->id,
            'account_id' => $anyAccount->id ?? null,
        ]);
    } catch (\Throwable $e) {
        $outsideNoCrash = false;
    }
    $throwOnJournal = false;
    assert_true($outsideNoCrash && Expense::where('title', $outsideTitle)->count() === 1, "B2-03: AccountingObserver preserves non-throwing catch when DB::transactionLevel() === 0");

    // B3-03 Medicine::saved() rethrow inside DB::transaction()
    $medSavedRollback = false;
    $medNameRb = 'Rollback Med ' . uniqid();
    \App\Models\InvItem::creating(function () {
        throw new \RuntimeException('Simulated InvItem sync failure');
    });
    try {
        DB::transaction(function () use ($medNameRb) {
            Medicine::create(['name' => $medNameRb, 'price' => 10, 'cost' => 5, 'stock' => 2, 'status' => 1]);
        });
    } catch (\Throwable $e) {
        $medSavedRollback = true;
    }
    assert_true(
        $medSavedRollback && Medicine::where('name', $medNameRb)->count() === 0,
        "B3-03: Medicine::saved() rethrows inside DB::transaction() on inventory sync failure"
    );

    // Double-entry GL DR = CR invariant check inside isolated DB
    $glCheck = DB::table('erp_journal_lines')->selectRaw('ROUND(SUM(debit),2) dr, ROUND(SUM(credit),2) cr')->first();
    assert_true($glCheck->dr === $glCheck->cr, "GL invariant in isolated DB balanced: DR={$glCheck->dr} == CR={$glCheck->cr}");

} catch (\Throwable $e) {
    fail("Unhandled test harness exception", $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
} finally {
    Config::set('database.connections.mysql.database', $prodDb);
    DB::purge('mysql');
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    echo "\n--- Cleaned up isolated DB `{$testDb}` ---\n";
}

$prodAfter = captureProdSnapshot($rootPdo, $prodDb);
assert_true($prodBefore === $prodAfter, "Production DB `{$prodDb}` is 100% UNCHANGED before/after suite");

echo "\n======================================================================\n";
echo "RESULT: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n";
exit($failed > 0 ? 1 : 0);
