<?php
/**
 * HMS — PERM-001: Discount Requests Authorization Verification Suite
 *
 * Clones `hospital_management` completely into isolated `hms_perm001_verify_db`,
 * runs the new permission migration ONLY against `hms_perm001_verify_db`,
 * exercises HTTP routes, RoleMiddleware, Level 1/2/3 enforcement, custom roles,
 * Four-Eyes, self-rejection, internal workflows, and Blade visibility,
 * proves zero mutations on `hospital_management`, and drops `hms_perm001_verify_db`.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\Account;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Services\SidebarService;
use App\Services\PermissionHierarchyService;
use App\Services\ActionControlService;
use App\Services\DiscountControlService;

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

/**
 * Execute a full HTTP request through Laravel's Http Kernel (including web + auth + role middlewares).
 */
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

echo "\n======================================================================\n";
echo "HMS PERM-001: DISCOUNT REQUESTS AUTHORIZATION — ISOLATED TEST SUITE\n";
echo "======================================================================\n\n";

$host   = config('database.connections.mysql.host', '127.0.0.1');
$port   = config('database.connections.mysql.port', '3306');
$user   = config('database.connections.mysql.username', 'root');
$pass   = config('database.connections.mysql.password', '');
$prodDb = config('database.connections.mysql.database', 'hospital_management');
$testDb = 'hms_perm001_verify_db';

$prodTablesBaseline = [];
foreach (['users', 'roles', 'permissions', 'role_permission', 'bills', 'discount_requests', 'discount_role_limits', 'erp_journal_entries', 'erp_journal_lines', 'migrations'] as $tbl) {
    $prodTablesBaseline[$tbl] = (int)DB::connection('mysql')->table($tbl)->count();
}
$prodGlBefore = DB::connection('mysql')->table('erp_journal_lines')->selectRaw('ROUND(SUM(debit),2) dr, ROUND(SUM(credit),2) cr')->first();

$rootPdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

try {
    echo "--- 1. Cloning Production DB into Isolated DB (`{$testDb}`) ---\n";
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
    assert_true($activeDb === $testDb, "Active DB switched strictly to `{$testDb}`", "Expected `{$testDb}`, got `{$activeDb}`");

    echo "\n--- 2. Running Migration Against Isolated DB & Verifying Registry ---\n";
    $migration = require __DIR__ . '/../database/migrations/2026_12_08_000001_add_discount_request_permissions.php';
    $migration->up();

    $expectedSlugs = [
        'discounts.view_requests',
        'discounts.create_request',
        'discounts.approve_request',
        'discounts.reject_request',
        'discounts.correct_approved',
        'discount.manage_limits',
    ];
    $permsBySlug = Permission::whereIn('slug', $expectedSlugs)->get()->keyBy('slug');
    assert_true($permsBySlug->count() === 6, "All 6 Discount Control permission slugs exist in isolated DB", "Found {$permsBySlug->count()} of 6 slugs");

    // Verify NO role auto-received any of the 5 new permissions
    $newSlugs = array_diff($expectedSlugs, ['discount.manage_limits']);
    $autoAssignedCount = DB::table('role_permission')
        ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
        ->whereIn('permissions.slug', $newSlugs)
        ->count();
    assert_true($autoAssignedCount === 0, "Zero roles were auto-assigned the 5 new discount permissions", "Found {$autoAssignedCount} unexpected role grants");

    // Verify SidebarService, PermissionHierarchyService & ActionControlService integration
    $sMap = SidebarService::permissionMap();
    assert_true(($sMap['discount_requests'] ?? null) === 'discounts.view_requests', "SidebarService maps discount_requests -> discounts.view_requests");
    assert_true(($sMap['discount_limits'] ?? null) === 'discount.manage_limits', "SidebarService maps discount_limits -> discount.manage_limits");

    $phsTree = PermissionHierarchyService::getTree([]);
    $financeItems = $phsTree['Finance']['items'] ?? [];
    $daSlugs = isset($financeItems['Discount Approvals']) ? $financeItems['Discount Approvals']['permissions']->pluck('slug')->sort()->values()->all() : [];
    $dlSlugs = isset($financeItems['Discount Limits']) ? $financeItems['Discount Limits']['permissions']->pluck('slug')->all() : [];
    $expectedDa = $newSlugs;
    sort($expectedDa);
    assert_true($daSlugs === $expectedDa, "PermissionHierarchyService exposes all 5 request permissions under Finance -> Discount Approvals");
    assert_true($dlSlugs === ['discount.manage_limits'], "PermissionHierarchyService exposes discount.manage_limits under Finance -> Discount Limits");

    assert_true(PermissionHierarchyService::getSidebarMenusForPermission('discounts.view_requests') === ['discount_requests'], "L1 gate for discounts.view_requests is discount_requests");
    assert_true(PermissionHierarchyService::getSidebarMenusForPermission('discounts.approve_request') === ['discount_requests'], "L1 gate for discounts.approve_request is discount_requests");
    assert_true(PermissionHierarchyService::getSidebarMenusForPermission('discount.manage_limits') === ['discount_limits'], "L1 gate for discount.manage_limits is discount_limits");

    foreach ($expectedSlugs as $s) {
        assert_true(ActionControlService::getRequiredPermission($s) === $s, "ActionControlService maps action '{$s}' -> permission '{$s}'");
    }

    // Verify existing receptionist & lab_technician canShowMenu() fix without rewriting DB rows
    $receptionist = User::where('role', 'receptionist')->first();
    $labTech = User::where('role', 'lab_technician')->first();
    assert_true($receptionist && !$receptionist->canShowMenu('discount_requests') && !$receptionist->canShowMenu('discount_limits'), "Receptionist (with legacy L1 menus) no longer sees discount_requests or discount_limits without L2 permissions");
    assert_true($labTech && !$labTech->canShowMenu('discount_requests') && !$labTech->canShowMenu('discount_limits'), "Lab Technician (with legacy L1 menus) no longer sees discount_requests or discount_limits without L2 permissions");

    echo "\n--- 3. Custom Role Setup & Test Fixtures ---\n";
    $patient = Patient::firstOrFail();
    $expenseAcctA = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', true)->whereIn('type', ['expense', 'revenue'])->orderBy('id')->firstOrFail();
    $expenseAcctB = Account::withoutGlobalScope('payment_methods_only')->where('is_coa_only', true)->whereIn('type', ['expense', 'revenue'])->where('id', '!=', $expenseAcctA->id)->orderBy('id')->firstOrFail();

    $customRole = Role::create([
        'name' => 'Custom Discount Officer',
        'slug' => 'custom_discount_officer',
        'description' => 'Test custom role for PERM-001',
        'sidebar_menus' => [], // No L1 menus initially
        'action_controls' => null,
        'is_system' => false,
        'is_active' => true,
    ]);

    $customUser = User::create([
        'name' => 'Custom Officer User',
        'email' => 'custom_officer_' . uniqid() . '@example.com',
        'password' => Hash::make('password123'),
        'role' => $customRole->slug,
        'status' => 1,
    ]);

    $requesterUser = User::create([
        'name' => 'Billing Requester',
        'email' => 'requester_' . uniqid() . '@example.com',
        'password' => Hash::make('password123'),
        'role' => $receptionist->role,
        'status' => 1,
    ]);

    $unauthUser = User::where('role', 'nurse')->firstOrFail();
    $rootAdmin = User::where('role', 'root_admin')->firstOrFail();

    $createPendingDrq = function (?User $creator = null) use ($patient, $expenseAcctA, $requesterUser): array {
        $creator = $creator ?: $requesterUser;
        $bill = Bill::create([
            'bill_number' => 'BL-PERM-' . uniqid(),
            'patient_id' => $patient->id,
            'bill_date' => now()->toDateString(),
            'amount' => 200.00,
            'discount' => 0.00,
            'tax' => 0.00,
            'total' => 200.00,
            'paid_amount' => 0.00,
            'payment_status' => 'pending_approval',
            'discount_account_id' => $expenseAcctA->id,
        ]);
        $drq = app(DiscountControlService::class)->submitDiscountRequest(
            requester: $creator,
            bill: $bill,
            sale: null,
            discountAmount: 40.00,
            discountPercent: 20.00,
            discountAccountId: $expenseAcctA->id,
            reason: 'Test request'
        );
        return [$bill, $drq];
    };

    echo "\n--- 4. HTTP Route & Middleware Authorization Matrix (All 6 Operations) ---\n";
    [$bill1, $drq1] = $createPendingDrq();

    // 4a. Unprivileged user receives 403 on EVERY endpoint
    assert_true(httpRequest($unauthUser, 'GET', '/discounts/requests')->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 on GET /discounts/requests");
    assert_true(httpRequest($unauthUser, 'POST', '/discounts/requests', ['bill_id' => $bill1->id, 'discount_amount' => 10, 'discount_account_id' => $expenseAcctA->id, 'reason' => 'unauthorized test'])->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 on POST /discounts/requests");
    assert_true(httpRequest($unauthUser, 'POST', "/discounts/requests/{$drq1->id}/approve", ['approval_reason' => 'unauthorized approve'])->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 on POST approve");
    assert_true(httpRequest($unauthUser, 'POST', "/discounts/requests/{$drq1->id}/reject", ['rejection_reason' => 'unauthorized reject'])->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 on POST reject");
    assert_true(httpRequest($unauthUser, 'POST', "/discounts/requests/{$drq1->id}/correct", ['discount_account_id' => $expenseAcctB->id, 'correction_reason' => 'unauthorized test'], true)->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 JSON on POST correct");
    assert_true(httpRequest($unauthUser, 'GET', '/discounts/limits')->getStatusCode() === 403, "Unauthorized Nurse gets HTTP 403 on GET /discounts/limits");

    // Also test Receptionist who HAS sidebar_menus=['discount_requests','discount_limits'] in DB!
    assert_true(httpRequest($receptionist, 'GET', '/discounts/requests')->getStatusCode() === 403, "Receptionist with L1 sidebar_menus but NO L2 permission gets HTTP 403 on GET /discounts/requests");
    assert_true(httpRequest($receptionist, 'POST', "/discounts/requests/{$drq1->id}/reject", ['rejection_reason' => 'should fail'])->getStatusCode() === 403, "Receptionist without discounts.reject_request gets HTTP 403 on POST reject");
    assert_true(httpRequest($receptionist, 'POST', "/discounts/requests/{$drq1->id}/approve", ['approval_reason' => 'should fail'])->getStatusCode() === 403, "Receptionist without discounts.approve_request gets HTTP 403 on POST approve");

    // 4b. Test each of the 6 operations on customRole: L2-only (no L1) -> 403; L1+L2 -> Allowed; Revoke L2 -> 403; Cross-perm isolation
    // (1) View
    $customRole->permissions()->sync([$permsBySlug['discounts.view_requests']->id]);
    assert_true(httpRequest($customUser, 'GET', '/discounts/requests')->getStatusCode() === 403, "Custom role WITH L2 discounts.view_requests but WITHOUT L1 discount_requests denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_requests']]);
    $viewResp = httpRequest($customUser, 'GET', '/discounts/requests');
    assert_true($viewResp->getStatusCode() === 200, "Custom role WITH L1 + L2 discounts.view_requests succeeds (200)");
    // View-only cross-permission isolation: must NOT allow create, approve, reject, correct, limits
    assert_true(httpRequest($customUser, 'POST', '/discounts/requests', ['bill_id' => $bill1->id, 'discount_amount' => 10, 'discount_account_id' => $expenseAcctA->id, 'reason' => 'no create perm'])->getStatusCode() === 403, "View-only role denied (403) on POST create");
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drq1->id}/approve", ['approval_reason' => 'no approve perm'])->getStatusCode() === 403, "View-only role denied (403) on POST approve");
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drq1->id}/reject", ['rejection_reason' => 'no reject perm'])->getStatusCode() === 403, "View-only role denied (403) on POST reject");
    assert_true(httpRequest($customUser, 'GET', '/discounts/limits')->getStatusCode() === 403, "View-only role denied (403) on GET limits");
    // Revoke
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'GET', '/discounts/requests')->getStatusCode() === 403, "Revoking discounts.view_requests revokes GET /discounts/requests (403) without changing role");

    // (2) Create standalone request
    [$billOpen, ] = $createPendingDrq();
    $billOpen->update(['payment_status' => 'unpaid']);
    $customRole->update(['sidebar_menus' => []]);
    $customRole->permissions()->sync([$permsBySlug['discounts.create_request']->id]);
    assert_true(httpRequest($customUser, 'POST', '/discounts/requests', ['bill_id' => $billOpen->id, 'discount_amount' => 15, 'discount_account_id' => $expenseAcctA->id, 'reason' => 'Missing L1'])->getStatusCode() === 403, "Custom role WITH L2 create_request but WITHOUT L1 denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_requests']]);
    $createResp = httpRequest($customUser, 'POST', '/discounts/requests', ['bill_id' => $billOpen->id, 'discount_amount' => 15, 'discount_account_id' => $expenseAcctA->id, 'reason' => 'Authorized standalone create']);
    assert_true($createResp->getStatusCode() === 302 && DiscountRequest::where('bill_id', $billOpen->id)->where('requested_by', $customUser->id)->exists(), "Custom role WITH L1 + L2 create_request creates DiscountRequest cleanly");
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drq1->id}/approve", ['approval_reason' => 'create cannot approve'])->getStatusCode() === 403, "Create-only role denied (403) on approve");
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'POST', '/discounts/requests', ['bill_id' => $billOpen->id, 'discount_amount' => 10, 'discount_account_id' => $expenseAcctA->id, 'reason' => 'Revoked'])->getStatusCode() === 403, "Revoking create_request returns 403");

    // (3) Approve
    [$billApp, $drqApp] = $createPendingDrq();
    $customRole->update(['sidebar_menus' => []]);
    $customRole->permissions()->sync([$permsBySlug['discounts.approve_request']->id]);
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/approve", ['approval_reason' => 'Missing L1'])->getStatusCode() === 403, "Custom role WITH L2 approve_request but WITHOUT L1 denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_requests']]);
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/reject", ['rejection_reason' => 'approve cannot reject'])->getStatusCode() === 403, "Approve-only role denied (403) on reject");
    $appResp = httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/approve", ['approval_reason' => 'Authorized custom approver']);
    $drqApp->refresh();
    assert_true($appResp->getStatusCode() === 302 && $drqApp->status === 'approved' && (int)$drqApp->approved_by === (int)$customUser->id, "Custom role WITH L1 + L2 approve_request approves request cleanly (no hardcoded role restriction!)");
    // Revoke approve
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drq1->id}/approve", ['approval_reason' => 'Revoked'])->getStatusCode() === 403, "Revoking approve_request returns 403");

    // (4) Reject
    [$billRej, $drqRej] = $createPendingDrq();
    $customRole->update(['sidebar_menus' => []]);
    $customRole->permissions()->sync([$permsBySlug['discounts.reject_request']->id]);
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqRej->id}/reject", ['rejection_reason' => 'Missing L1'])->getStatusCode() === 403, "Custom role WITH L2 reject_request but WITHOUT L1 denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_requests']]);
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqRej->id}/approve", ['approval_reason' => 'reject cannot approve'])->getStatusCode() === 403, "Reject-only role denied (403) on approve");
    $rejResp = httpRequest($customUser, 'POST', "/discounts/requests/{$drqRej->id}/reject", ['rejection_reason' => 'Authorized custom rejection']);
    $drqRej->refresh();
    $billRej->refresh();
    assert_true($rejResp->getStatusCode() === 302 && $drqRej->status === 'rejected' && $billRej->payment_status === 'rejected', "Custom role WITH L1 + L2 reject_request rejects pending request & bill cleanly");
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drq1->id}/reject", ['rejection_reason' => 'Revoked'])->getStatusCode() === 403, "Revoking reject_request returns 403");

    // (5) Correct Approved Discount
    $customRole->update(['sidebar_menus' => []]);
    $customRole->permissions()->sync([$permsBySlug['discounts.correct_approved']->id]);
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/correct", ['discount_account_id' => $expenseAcctB->id, 'correction_reason' => 'Missing L1'], true)->getStatusCode() === 403, "Custom role WITH L2 correct_approved but WITHOUT L1 denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_requests']]);
    $corrResp = httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/correct", ['discount_account_id' => $expenseAcctB->id, 'correction_reason' => 'Authorized custom account reclassification'], true);
    $drqApp->refresh();
    assert_true($corrResp->getStatusCode() === 200 && (int)$drqApp->discount_account_id === (int)$expenseAcctB->id, "Custom role WITH L1 + L2 correct_approved reclassifies approved discount cleanly");
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'POST', "/discounts/requests/{$drqApp->id}/correct", ['discount_account_id' => $expenseAcctA->id, 'correction_reason' => 'Revoked'], true)->getStatusCode() === 403, "Revoking correct_approved returns 403");

    // (6) Discount Limits (configurable custom role, NO hardcoded admin list!)
    $customRole->update(['sidebar_menus' => []]);
    $customRole->permissions()->sync([$permsBySlug['discount.manage_limits']->id]);
    assert_true(httpRequest($customUser, 'GET', '/discounts/limits')->getStatusCode() === 403, "Custom role WITH L2 discount.manage_limits but WITHOUT L1 discount_limits denied (403)");
    $customRole->update(['sidebar_menus' => ['discount_limits']]);
    assert_true(httpRequest($customUser, 'GET', '/discounts/limits')->getStatusCode() === 200, "Custom role WITH L1 discount_limits + L2 discount.manage_limits can view limits (200)");
    $limSaveResp = httpRequest($customUser, 'POST', '/discounts/limits', ['role_id' => $customRole->id, 'max_discount_percent' => 12.50]);
    $savedLim = DiscountRoleLimit::where('role_id', $customRole->id)->first();
    assert_true($limSaveResp->getStatusCode() === 302 && $savedLim && (float)$savedLim->max_discount_percent === 12.5, "Custom role WITH L1 + L2 discount.manage_limits can save discount limit");
    $customRole->permissions()->detach();
    assert_true(httpRequest($customUser, 'GET', '/discounts/limits')->getStatusCode() === 403, "Revoking discount.manage_limits returns 403 on GET /discounts/limits");

    echo "\n--- 5. Level 3 & Blade Action Visibility Verification ---\n";
    $customRole->update([
        'sidebar_menus' => ['discount_requests'],
        'action_controls' => ['discounts.view_requests', 'discounts.approve_request'], // Only view + approve checked in L3
    ]);
    $customRole->permissions()->sync([
        $permsBySlug['discounts.view_requests']->id,
        $permsBySlug['discounts.approve_request']->id,
        $permsBySlug['discounts.reject_request']->id,   // L2 granted, but L3 unchecked!
        $permsBySlug['discounts.correct_approved']->id, // L2 granted, but L3 unchecked!
    ]);
    $customUser->refresh();
    $viewHtml = httpRequest($customUser, 'GET', '/discounts/requests')->getContent();
    assert_true(str_contains($viewHtml, "approveModal{$drq1->id}"), "Approve modal renders when L1+L2+L3 discounts.approve_request allowed");
    assert_true(!str_contains($viewHtml, "rejectModal{$drq1->id}"), "Reject modal hidden when L3 discounts.reject_request is disabled");
    assert_true(!str_contains($viewHtml, "correctModal{$drqApp->id}"), "Correct modal hidden when L3 discounts.correct_approved is disabled");
    assert_true(!str_contains($viewHtml, 'discounts/limits'), "Limits config button hidden when L2/L3 discount.manage_limits absent");

    // Verify Four-Eyes in UI for own pending request even when L1+L2+L3 approve+reject enabled
    [$billSelf, $drqSelf] = $createPendingDrq($customUser);
    $customRole->update([
        'action_controls' => ['discounts.view_requests', 'discounts.approve_request', 'discounts.reject_request', 'discounts.correct_approved'],
    ]);
    $viewSelfHtml = httpRequest($customUser, 'GET', '/discounts/requests')->getContent();
    assert_true(!str_contains($viewSelfHtml, "approveModal{$drqSelf->id}") && !str_contains($viewSelfHtml, "rejectModal{$drqSelf->id}"), "Own pending request hides both approve and reject modals (Four-Eyes)");

    echo "\n--- 6. Service Authorization, Four-Eyes (incl Root Admin), Concurrency & Internal Workflows ---\n";
    $svc = app(DiscountControlService::class);

    // Service direct call without permission throws AuthorizationException
    $authEx1 = false;
    try { $svc->approveDiscountRequest($drq1, $unauthUser, 'hack'); } catch (AuthorizationException $e) { $authEx1 = true; }
    assert_true($authEx1, "Service approveDiscountRequest() throws AuthorizationException for unprivileged user");

    $authEx2 = false;
    try { $svc->rejectDiscountRequest($drq1, $unauthUser, 'hack reject'); } catch (AuthorizationException $e) { $authEx2 = true; }
    assert_true($authEx2, "Service rejectDiscountRequest() throws AuthorizationException for unprivileged user");

    $authEx3 = false;
    try { $svc->submitStandaloneDiscountRequest($unauthUser, $billOpen, null, 5.00, 2.5, $expenseAcctA->id, 'hack'); } catch (AuthorizationException $e) { $authEx3 = true; }
    assert_true($authEx3, "Service submitStandaloneDiscountRequest() throws AuthorizationException for unprivileged user");

    // Four-Eyes: Root Admin cannot approve OR reject their own request!
    [$billRoot, $drqRoot] = $createPendingDrq($rootAdmin);
    $rootSelfApproveBlocked = false;
    try { $svc->approveDiscountRequest($drqRoot, $rootAdmin, 'self'); } catch (ValidationException $e) { $rootSelfApproveBlocked = true; }
    assert_true($rootSelfApproveBlocked, "Four-Eyes blocks Root Admin self-approval");

    $rootSelfRejectBlocked = false;
    try { $svc->rejectDiscountRequest($drqRoot, $rootAdmin, 'self reject'); } catch (ValidationException $e) { $rootSelfRejectBlocked = true; }
    assert_true($rootSelfRejectBlocked, "Four-Eyes blocks Root Admin self-rejection");

    // Repeated approval / rejection blocked
    $repeatApproveBlocked = false;
    try { $svc->approveDiscountRequest($drqApp, $rootAdmin, 'twice'); } catch (ValidationException $e) { $repeatApproveBlocked = true; }
    assert_true($repeatApproveBlocked, "Repeated approval on already-approved request is blocked");

    $repeatRejectBlocked = false;
    try { $svc->rejectDiscountRequest($drqRej, $rootAdmin, 'twice'); } catch (ValidationException $e) { $repeatRejectBlocked = true; }
    assert_true($repeatRejectBlocked, "Repeated rejection on already-rejected request is blocked");

    // Trusted internal workflow: receptionist without `discounts.create_request` triggers submitDiscountRequest() inside internal Billing flow cleanly!
    assert_true(!$receptionist->hasPermission('discounts.create_request'), "Verified test Receptionist does NOT have discounts.create_request");
    $internalDrq = $svc->submitDiscountRequest($receptionist, $billOpen, null, 10.00, 5.00, $expenseAcctA->id, 'Internal Bill workflow escalation');
    assert_true($internalDrq->id > 0 && $internalDrq->status === 'pending', "Trusted internal submitDiscountRequest() workflow remains functional for Receptionist without discounts.create_request");

} finally {
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    Config::set('database.connections.mysql.database', $prodDb);
    DB::purge('mysql');
    DB::reconnect('mysql');
    DB::setDefaultConnection('mysql');
    echo "\n[CLEANUP] Dropped isolated database `{$testDb}`.\n";
}

echo "\n--- 7. Production Database Zero-Mutation Verification ---\n";
$prodMutated = false;
foreach ($prodTablesBaseline as $tbl => $cnt) {
    $after = (int)DB::connection('mysql')->table($tbl)->count();
    if ($after !== $cnt) {
        $prodMutated = true;
        fail("Production table `{$tbl}` count changed ({$cnt} -> {$after})");
    }
}
if (!$prodMutated) {
    pass("Production DB `{$prodDb}` counts completely unchanged across all 10 checked tables");
}
$prodGlAfter = DB::connection('mysql')->table('erp_journal_lines')->selectRaw('ROUND(SUM(debit),2) dr, ROUND(SUM(credit),2) cr')->first();
assert_true((float)$prodGlBefore->dr === (float)$prodGlAfter->dr && (float)$prodGlBefore->cr === (float)$prodGlAfter->cr && (float)$prodGlAfter->dr === (float)$prodGlAfter->cr, "Production GL unchanged & balanced (DR={$prodGlAfter->dr}, CR={$prodGlAfter->cr})");

echo "\n======================================================================\n";
echo "SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n\n";
exit($failed > 0 ? 1 : 0);
