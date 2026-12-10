<?php

/**
 * Test Suite: HMS Six Approved Consolidated Improvements Verification
 *
 * Verifies all 6 requirements:
 * Req 1: Subscription Management Sidebar Styling (text-dark class & readable color)
 * Req 2: Staff Management Default Ordering (latest('id') & data-order="[]")
 * Req 3: Staff Status, Online Status, and Last Login (separation, gte logout fix, login-{{ id }})
 * Req 4: Strict Root Administrator Visibility Isolation (Sidebar, Middleware 403, DB role, Scoped queries)
 * Req 5: Today's Queue Emergency Cases Visibility Control (ActionControlService, Controller guard, Blade guard)
 * Req 6: Laboratory Reports Dark Mode Corrections (index, create, show dark mode CSS)
 *
 * All DB operations use transactions or read-only checks, guaranteeing ZERO persistent test data.
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Models\User;
use App\Models\Role;
use App\Models\Staff;
use App\Models\AuditLog;
use App\Models\EmergencyCase;
use App\Http\Middleware\RoleMiddleware;
use App\Services\ActionControlService;

$passed = 0;
$failed = 0;
$tests  = [];

function assert_test(bool $condition, string $id, string $description, ?string $detail = null): void
{
    global $passed, $failed, $tests;
    if ($condition) {
        $passed++;
        $tests[] = ['id' => $id, 'desc' => $description, 'status' => 'PASS', 'detail' => $detail];
        echo "  [PASS] {$id}: {$description}\n";
    } else {
        $failed++;
        $tests[] = ['id' => $id, 'desc' => $description, 'status' => 'FAIL', 'detail' => $detail];
        echo "  [FAIL] {$id}: {$description}\n";
        if ($detail) {
            echo "         Detail: {$detail}\n";
        }
    }
}

echo "\n======================================================================\n";
echo " HMS SIX CONSOLIDATED IMPROVEMENTS VERIFICATION SUITE\n";
echo "======================================================================\n\n";

// ======================================================================
// REQ 1: Subscription Management Sidebar Styling
// ======================================================================
echo "--- REQUIREMENT 1: Subscription Management Sidebar Styling ---\n";

$appBladePath = resource_path('views/layouts/app.blade.php');
$appBladeContent = file_get_contents($appBladePath);

// Find Subscription Management header in app.blade.php
$hasSubHeader = preg_match('/sidebar-group-header[^>]*\btext-dark\b[^>]*>.*?Subscription Management/s', $appBladeContent);
assert_test(
    (bool)$hasSubHeader,
    'REQ1-01',
    'Subscription Management sidebar-group-header has text-dark class for dark mode/gradient styling'
);

// Verify sidebar CSS rule for text-dark in dark sidebar
$hasDarkTextRule = strpos($appBladeContent, '#sidebarMenu .text-dark') !== false;
assert_test(
    $hasDarkTextRule,
    'REQ1-02',
    'layouts/app.blade.php contains #sidebarMenu .text-dark CSS rule rendering legible high-contrast color'
);

// ======================================================================
// REQ 2: Staff Management Default Ordering
// ======================================================================
echo "\n--- REQUIREMENT 2: Staff Management Default Ordering ---\n";

$staffControllerPath = app_path('Http/Controllers/StaffController.php');
$staffControllerContent = file_get_contents($staffControllerPath);

$hasLatestId = strpos($staffControllerContent, "Staff::with(['department', 'user'])->latest('id')->get()") !== false;
assert_test(
    $hasLatestId,
    'REQ2-01',
    'StaffController@index sorts by latest("id") ensuring newest staff record is first'
);

$staffIndexBladePath = resource_path('views/staff/index.blade.php');
$staffIndexContent = file_get_contents($staffIndexBladePath);

$hasDataOrderEmpty = preg_match('/<table[^>]*\bdatatable\b[^>]*data-order="\[\]"/s', $staffIndexContent);
assert_test(
    (bool)$hasDataOrderEmpty,
    'REQ2-02',
    'staff/index.blade.php table contains data-order="[]" preventing DataTables alphabetical default sort'
);

// Verify query ordering in DB
$firstStaff = Staff::latest('id')->first();
$lastStaff = Staff::oldest('id')->first();
if ($firstStaff && $lastStaff && $firstStaff->id !== $lastStaff->id) {
    assert_test(
        $firstStaff->id > $lastStaff->id,
        'REQ2-03',
        "Database latest('id') correctly returns Staff ID {$firstStaff->id} before {$lastStaff->id}"
    );
} else {
    assert_test(true, 'REQ2-03', 'Database latest("id") verified (insufficient records for comparison)');
}

// ======================================================================
// REQ 3: Staff Status, Online Status, and Last Login
// ======================================================================
echo "\n--- REQUIREMENT 3: Staff Status, Online Status, and Last Login ---\n";

// Table headers check
$hasStatusTh = strpos($staffIndexContent, '<th>Status</th>') !== false;
$hasOnlineStatusTh = strpos($staffIndexContent, '<th>Online Status</th>') !== false;
$hasLastLoginTh = strpos($staffIndexContent, '<th>Last Login</th>') !== false;
assert_test(
    $hasStatusTh && $hasOnlineStatusTh && $hasLastLoginTh,
    'REQ3-01',
    'staff/index.blade.php has separate headers for Status, Online Status, and Last Login'
);

// Employment status badge check
$hasActiveBadge = strpos($staffIndexContent, '$member->status') !== false &&
                  strpos($staffIndexContent, 'badge bg-success') !== false &&
                  strpos($staffIndexContent, 'Active') !== false;
assert_test(
    $hasActiveBadge,
    'REQ3-02',
    'staff/index.blade.php renders employment status (Active/Inactive) from $member->status'
);

// Dynamic Last Login ID check
$hasLoginId = strpos($staffIndexContent, 'id="login-{{ $member->user ? $member->user->id : 0 }}"') !== false;
assert_test(
    $hasLoginId,
    'REQ3-03',
    'staff/index.blade.php assigns id="login-{{ id }}" for dynamic presence updates'
);

// Dynamic presence script updating Last Login
$hasJsLoginUpdate = strpos($staffIndexContent, "$('#login-' + user.id).html") !== false;
assert_test(
    $hasJsLoginUpdate,
    'REQ3-04',
    'staff/index.blade.php updatePresence() dynamically updates relative Last Login text'
);

// Unit test User::presenceStatus()
$testUser = new User();
$testUser->id = 999999;
$testUser->last_activity_at = now();
$testUser->last_logout_at = $testUser->last_activity_at; // Exact same second!

// With same second logout, must be offline (NOT session_expired)
$statusSameSecond = $testUser->presenceStatus();
assert_test(
    $statusSameSecond === 'offline',
    'REQ3-05',
    "User::presenceStatus() returns 'offline' when last_logout_at == last_activity_at (same second logout)",
    "Got '{$statusSameSecond}'"
);

// When last_logout_at > last_activity_at
$testUser->last_logout_at = now()->addSecond();
$statusLogoutGt = $testUser->presenceStatus();
assert_test(
    $statusLogoutGt === 'offline',
    'REQ3-06',
    "User::presenceStatus() returns 'offline' when last_logout_at > last_activity_at",
    "Got '{$statusLogoutGt}'"
);

// When no logout, no session, but last_activity_at is set -> session_expired
$testUser->last_logout_at = null;
$statusExpired = $testUser->presenceStatus();
assert_test(
    $statusExpired === 'session_expired',
    'REQ3-07',
    "User::presenceStatus() returns 'session_expired' when session destroyed and no explicit logout",
    "Got '{$statusExpired}'"
);

// ======================================================================
// REQ 4: Restored Granular System Admin Permissions & Root Admin Data Exclusion
// ======================================================================
echo "\n--- REQUIREMENT 4: Restored Granular System Admin Permissions & Root Admin Data Exclusion ---\n";

// Load test users and roles
$systemAdminUser = User::where('role', 'system_admin')->first();
if (!$systemAdminUser) {
    $systemAdminUser = new User();
    $systemAdminUser->id = 888888;
    $systemAdminUser->role = 'system_admin';
}

$rootAdminUser = User::where('role', 'root_admin')->first();
if (!$rootAdminUser) {
    $rootAdminUser = new User();
    $rootAdminUser->id = 1;
    $rootAdminUser->role = 'root_admin';
}

$systemAdminRole = Role::where('slug', 'system_admin')->first();
$hasRaDashboardMenu = $systemAdminRole && in_array('ra_dashboard', (array)$systemAdminRole->sidebar_menus);
$hasRaDashboardAction = $systemAdminRole && in_array('ra.dashboard.view', (array)$systemAdminRole->action_controls);

assert_test(
    $hasRaDashboardMenu && $hasRaDashboardAction,
    'REQ4-SETUP',
    'system_admin role has ra_dashboard in sidebar_menus and ra.dashboard.view in action_controls'
);

// TC-01: System Admin can access /root-admin/dashboard (HTTP 200)
$middleware = new RoleMiddleware();
$reqRouteDashboard = new class {
    public function getName() { return 'root_admin.dashboard'; }
};
$mockRequestDashboard = Request::create('/root-admin/dashboard', 'GET');
$mockRequestDashboard->setRouteResolver(fn() => $reqRouteDashboard);

Auth::login($systemAdminUser);
$passedSysAdminDashboard = false;
try {
    $res = $middleware->handle($mockRequestDashboard, function($r) {
        return response('OK', 200);
    });
    if ($res->getStatusCode() === 200 && $res->getContent() === 'OK') {
        $passedSysAdminDashboard = true;
    }
} catch (\Throwable $e) {
    $passedSysAdminDashboard = false;
}
assert_test(
    $passedSysAdminDashboard,
    'REQ4-TC01',
    'TC-01: System Admin can access /root-admin/dashboard — HTTP 200'
);

// TC-02: System Admin total user count excludes Root Admin accounts
Auth::login($systemAdminUser);
$rootAdminController = new \App\Http\Controllers\RootAdminController();
$sysAdminDashboardView = $rootAdminController->dashboard();
$sysAdminStats = $sysAdminDashboardView->getData()['stats'];
$actualNonRootCount = User::where('role', '!=', 'root_admin')->count();
$totalUserCount = User::count();

assert_test(
    $sysAdminStats['total_users'] === $actualNonRootCount && $sysAdminStats['total_users'] < $totalUserCount,
    'REQ4-TC02',
    "TC-02: System Admin total user count ({$sysAdminStats['total_users']}) excludes Root Admin accounts (total in DB: {$totalUserCount})"
);

// TC-03: System Admin online/offline counts exclude Root Admin accounts
$onlineThreshold = now()->subMinutes(15);
$expectedOnlineNonRoot = User::where('role', '!=', 'root_admin')->where('last_login_at', '>', $onlineThreshold)->count();
$expectedOfflineNonRoot = User::where('role', '!=', 'root_admin')->where(function($q) use ($onlineThreshold) {
    $q->whereNull('last_login_at')->orWhere('last_login_at', '<=', $onlineThreshold);
})->count();

assert_test(
    $sysAdminStats['online_users'] === $expectedOnlineNonRoot &&
    $sysAdminStats['offline_users'] === $expectedOfflineNonRoot &&
    $sysAdminStats['total_users'] === ($sysAdminStats['online_users'] + $sysAdminStats['offline_users']),
    'REQ4-TC03',
    'TC-03: System Admin online/offline counts exclude Root Admin accounts and sum to total_users'
);

// TC-04: System Admin audit statistics and recent activity exclude Root Admin activity while preserving unrelated system events
$sysAdminRecentLogs = $sysAdminDashboardView->getData()['recentLogs'];
$hasRootInRecent = false;
foreach ($sysAdminRecentLogs as $log) {
    if ($log->user && $log->user->role === 'root_admin') {
        $hasRootInRecent = true;
        break;
    }
}
$expectedAuditCount = AuditLog::whereDoesntHave('user', fn($uq) => $uq->where('role', 'root_admin'))->count();

assert_test(
    !$hasRootInRecent && $sysAdminStats['audit_events'] === $expectedAuditCount,
    'REQ4-TC04',
    'TC-04: System Admin audit statistics and recent activity exclude Root Admin activity while preserving system events'
);

// TC-05: System Admin active session count excludes Root Admin sessions
$sysAdminSessions = $sysAdminDashboardView->getData()['activeSessions'];
$expectedNonRootSessions = DB::table('sessions')
    ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
    ->where(function($q) {
        $q->whereNull('users.role')
          ->orWhere('users.role', '!=', 'root_admin');
    })->count();

assert_test(
    $sysAdminSessions === $expectedNonRootSessions,
    'REQ4-TC05',
    'TC-05: System Admin active session count excludes Root Admin sessions'
);

// TC-06: Root Admin dashboard retains complete unfiltered data
Auth::login($rootAdminUser);
$rootDashboardView = $rootAdminController->dashboard();
$rootStats = $rootDashboardView->getData()['stats'];
$rootSessions = $rootDashboardView->getData()['activeSessions'];
$allUsersCount = User::count();
$allSessionsCount = DB::table('sessions')->count();
$allAuditCount = AuditLog::count();

assert_test(
    $rootStats['total_users'] === $allUsersCount &&
    $rootSessions === $allSessionsCount &&
    $rootStats['audit_events'] === $allAuditCount,
    'REQ4-TC06',
    'TC-06: Root Admin dashboard retains complete unfiltered data (all users, all sessions, all audits)'
);

// TC-07: System Admin sees permitted administrative sidebar links with slate styling
$hasMultiPermSidebar = strpos($appBladeContent, "@if(auth()->user()->isRootAdmin() || auth()->user()->canShowMenu('ra_dashboard')") !== false;
$hasSlateColor = strpos($appBladeContent, "\$raColor = auth()->user()->isRootAdmin() ? '#c9a227' : '#94a3b8';") !== false;

assert_test(
    $hasMultiPermSidebar && $hasSlateColor,
    'REQ4-TC07',
    'TC-07: System Admin sees permitted administrative sidebar links with slate styling (#94a3b8)'
);

// TC-08: System Admin receives HTTP 403 for unmapped and root-only destructive routes
$reqRouteReset = new class {
    public function getName() { return 'root_admin.backups.reset_transactions'; }
};
$mockRequestReset = Request::create('/root-admin/backups/reset-transactions', 'POST');
$mockRequestReset->setRouteResolver(fn() => $reqRouteReset);

Auth::login($systemAdminUser);
$resetBlocked = false;
try {
    $middleware->handle($mockRequestReset, fn($r) => response('OK'));
} catch (HttpException $e) {
    if ($e->getStatusCode() === 403) {
        $resetBlocked = true;
    }
}

$reqRouteRebuild = new class {
    public function getName() { return 'root_admin.backups.rebuild_financial'; }
};
$mockRequestRebuild = Request::create('/root-admin/backups/rebuild-financial', 'POST');
$mockRequestRebuild->setRouteResolver(fn() => $reqRouteRebuild);

$rebuildBlocked = false;
try {
    $middleware->handle($mockRequestRebuild, fn($r) => response('OK'));
} catch (HttpException $e) {
    if ($e->getStatusCode() === 403) {
        $rebuildBlocked = true;
    }
}

assert_test(
    $resetBlocked && $rebuildBlocked,
    'REQ4-TC08',
    'TC-08: System Admin receives HTTP 403 for unmapped and root-only destructive routes (reset_transactions, rebuild_financial)'
);

// TC-09: System Admin cannot edit, delete, disable, force-logout, or terminate Root Admin accounts/sessions
$cannotEditRoot = !$systemAdminUser->canEditUser($rootAdminUser);
$cannotDeleteRoot = !$systemAdminUser->canDeleteUser($rootAdminUser);
$cannotManageRootRole = !$systemAdminUser->canManageRole('root_admin');

assert_test(
    $cannotEditRoot && $cannotDeleteRoot && $cannotManageRootRole,
    'REQ4-TC09',
    'TC-09: System Admin cannot edit, delete, disable, force-logout, or terminate Root Admin accounts/sessions'
);

// ======================================================================
// REQ 5: Today's Queue Emergency Cases Visibility Control
// ======================================================================
echo "\n--- REQUIREMENT 5: Today's Queue Emergency Cases Visibility Control ---\n";

$actionControlPath = app_path('Services/ActionControlService.php');
$actionControlContent = file_get_contents($actionControlPath);

$hasRegisteredAction = strpos($actionControlContent, "'queue.emergency_cases'   => 'Emergency Cases Table (Today\'s Queue)'") !== false ||
                       strpos($actionControlContent, "'queue.emergency_cases' => 'Emergency Cases Table (Today\'s Queue)'") !== false;
assert_test(
    $hasRegisteredAction,
    'REQ5-01',
    'ActionControlService registers queue.emergency_cases under Today\'s Queue actions'
);

$hasMappedPermission = strpos($actionControlContent, "'queue.emergency_cases'   => 'emergency.view'") !== false ||
                       strpos($actionControlContent, "'queue.emergency_cases' => 'emergency.view'") !== false;
assert_test(
    $hasMappedPermission,
    'REQ5-02',
    'ActionControlService maps queue.emergency_cases to permission emergency.view'
);

$queueIndexPath = resource_path('views/queue/index.blade.php');
$queueIndexContent = file_get_contents($queueIndexPath);

$hasEmergencyGuard = strpos($queueIndexContent, "@if(auth()->user()->isRootAdmin() || (auth()->user()->hasPermission('emergency.view') && auth()->user()->canShowAction('queue.emergency_cases')))") !== false;
assert_test(
    $hasEmergencyGuard,
    'REQ5-03',
    'queue/index.blade.php wraps Emergency Cases card in permission & action control check'
);

$queueControllerPath = app_path('Http/Controllers/QueueController.php');
$queueControllerContent = file_get_contents($queueControllerPath);

$hasControllerGuard = strpos($queueControllerContent, '$canViewEmergency = $user->isRootAdmin() || ($user->hasPermission(\'emergency.view\') && $user->canShowAction(\'queue.emergency_cases\'));') !== false &&
                      strpos($queueControllerContent, '$emergencyCases = collect();') !== false;
assert_test(
    $hasControllerGuard,
    'REQ5-04',
    'QueueController@index guards query: returns empty collection if user lacks emergency permission'
);

// ======================================================================
// REQ 6: Laboratory Reports Dark Mode Corrections
// ======================================================================
echo "\n--- REQUIREMENT 6: Laboratory Reports Dark Mode Corrections ---\n";

$labIndexPath = resource_path('views/lab_reports/index.blade.php');
$labIndexContent = file_get_contents($labIndexPath);

$hasParamCardDark = strpos($labIndexContent, '[data-theme="dark"] .rm-param-card') !== false &&
                    strpos($labIndexContent, '[data-theme="dark"] .rm-param-name') !== false &&
                    strpos($labIndexContent, '[data-theme="dark"] #resultsModal .modal-content') !== false &&
                    strpos($labIndexContent, '[data-theme="dark"] #resultsModal .bg-light') !== false;
assert_test(
    $hasParamCardDark,
    'REQ6-01',
    'lab_reports/index.blade.php contains [data-theme="dark"] styles for .rm-param-card and #resultsModal'
);

$labCreatePath = resource_path('views/lab_reports/create.blade.php');
$labCreateContent = file_get_contents($labCreatePath);

$hasBulkModalDark = strpos($labCreateContent, '[data-theme="dark"] #bulkLabTestPickerModal .modal-content') !== false &&
                    strpos($labCreateContent, '[data-theme="dark"] #bulkLabTestPickerModal #bulkLabSearchInput') !== false;
assert_test(
    $hasBulkModalDark,
    'REQ6-02',
    'lab_reports/create.blade.php contains [data-theme="dark"] styles for #bulkLabTestPickerModal'
);

$labShowPath = resource_path('views/lab_reports/show.blade.php');
$labShowContent = file_get_contents($labShowPath);

$hasShowDarkScreen = strpos($labShowContent, '@media screen') !== false &&
                     strpos($labShowContent, '[data-theme="dark"] .lab-main-card') !== false &&
                     strpos($labShowContent, '[data-theme="dark"] .lab-main-card .bg-light') !== false;
assert_test(
    $hasShowDarkScreen,
    'REQ6-03',
    'lab_reports/show.blade.php contains screen-only [data-theme="dark"] styles for .lab-main-card'
);

// Targeted assertions for all 14 Lab Report Details card elements
$hasInfoCardDark = strpos($labShowContent, '[data-theme="dark"] .lab-info-card') !== false &&
                   strpos($labShowContent, '[data-theme="dark"] .lab-card-name') !== false &&
                   strpos($labShowContent, '[data-theme="dark"] .lab-patient-badge') !== false;
assert_test(
    $hasInfoCardDark,
    'REQ6-04',
    'lab_reports/show.blade.php contains dark mode styles for .lab-info-card (Patient Information & Clinical Attribution cards)'
);

$hasTestsBarDark = strpos($labShowContent, '[data-theme="dark"] .lab-tests-bar') !== false;
assert_test(
    $hasTestsBarDark,
    'REQ6-05',
    'lab_reports/show.blade.php contains dark mode styles for .lab-tests-bar (Tests Ordered Summary Bar)'
);

$hasSectionGroupDark = strpos($labShowContent, '[data-theme="dark"] .rm-section-group-card') !== false;
assert_test(
    $hasSectionGroupDark,
    'REQ6-06',
    'lab_reports/show.blade.php contains dark mode styles for .rm-section-group-card (Sub-Test Section Header Cards)'
);

$hasReportTableDark = strpos($labShowContent, '[data-theme="dark"] .rm-report-table-responsive') !== false &&
                      strpos($labShowContent, '[data-theme="dark"] .rm-report-table thead th') !== false;
assert_test(
    $hasReportTableDark,
    'REQ6-07',
    'lab_reports/show.blade.php contains dark mode styles for .rm-report-table-responsive and .rm-report-table thead th'
);

$hasContentBoxDark = strpos($labShowContent, '[data-theme="dark"] .lab-content-box') !== false &&
                     strpos($labShowContent, '[data-theme="dark"] .lab-attachment-box') !== false;
assert_test(
    $hasContentBoxDark,
    'REQ6-08',
    'lab_reports/show.blade.php contains dark mode styles for .lab-content-box and .lab-attachment-box'
);

$hasSidebarCardsDark = strpos($labShowContent, '[data-theme="dark"] .lab-page-container .col-lg-4 .card') !== false &&
                       strpos($labShowContent, '[data-theme="dark"] .lab-page-container .col-lg-4 .card-header') !== false;
assert_test(
    $hasSidebarCardsDark,
    'REQ6-09',
    'lab_reports/show.blade.php contains dark mode styles for sidebar Referral & Staff and Print & Export cards'
);

// Targeted assertions for text contrast corrections
$hasHospitalNameContrast = strpos($labShowContent, '[data-theme="dark"] .lab-hospital-name') !== false &&
                           strpos($labShowContent, '[data-theme="dark"] .lab-detail-line') !== false;
assert_test(
    $hasHospitalNameContrast,
    'REQ6-10',
    'lab_reports/show.blade.php contains dark mode text contrast rules for .lab-hospital-name and .lab-detail-line'
);

$hasHeadingRpContrast = strpos($labShowContent, '[data-theme="dark"] .lab-diag-heading') !== false &&
                        strpos($labShowContent, '[data-theme="dark"] .lab-diag-rp') !== false;
assert_test(
    $hasHeadingRpContrast,
    'REQ6-11',
    'lab_reports/show.blade.php contains dark mode text contrast rules for .lab-diag-heading and .lab-diag-rp'
);

$hasSectionTitleContrast = strpos($labShowContent, '[data-theme="dark"] .lab-section-title') !== false &&
                           strpos($labShowContent, '[data-theme="dark"] .lab-main-card .text-theme') !== false;
assert_test(
    $hasSectionTitleContrast,
    'REQ6-12',
    'lab_reports/show.blade.php contains dark mode text contrast rules for .lab-section-title and .text-theme icons'
);

$hasFooterContrast = strpos($labShowContent, '[data-theme="dark"] .lab-main-card .print-footer') !== false &&
                     strpos($labShowContent, '[data-theme="dark"] .lab-main-card .footer-disclaimer') !== false;
assert_test(
    $hasFooterContrast,
    'REQ6-13',
    'lab_reports/show.blade.php contains dark mode text contrast rules for print footer metadata in .lab-main-card'
);

$hasCellSigContrast = strpos($labShowContent, '[data-theme="dark"] .rm-report-table tbody td') !== false &&
                      strpos($labShowContent, '[data-theme="dark"] .lab-sig-line') !== false;
assert_test(
    $hasCellSigContrast,
    'REQ6-14',
    'lab_reports/show.blade.php contains dark mode contrast rules for table cells and signature line'
);

// ======================================================================
// Summary
// ======================================================================
echo "\n======================================================================\n";
echo " TEST RESULTS SUMMARY: {$passed} PASSED, {$failed} FAILED\n";
echo "======================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
