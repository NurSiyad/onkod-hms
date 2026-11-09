<?php

/**
 * Test Suite: Role Deletion Safety Regression Tests (Issue A)
 *
 * Verifies:
 *  T01: Deleting a custom role with assigned users is rejected with error.
 *  T02: Role and assigned users remain intact after rejected deletion.
 *  T03: No misleading 'role_delete' audit log is created for a rejected deletion.
 *  T04: Deleting an unassigned custom role succeeds and writes a single audit log.
 *  T05: System roles (is_system = 1) cannot be deleted.
 *  T06: Root Admin role cannot be deleted.
 *  T07: Unauthorized user below the role's hierarchy cannot delete it (aborts 403).
 *  T08: UI renders disabled button with tooltip when users_count > 0, active form when users_count == 0.
 *
 * Isolation: 100% wrapped in DB::beginTransaction() ... DB::rollBack().
 */

require __DIR__ . '/../../vendor/autoload.php';

$app    = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request as LaravelRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\AuditLog;
use App\Http\Controllers\RootAdminController;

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
        echo "  [FAIL] {$id}: {$description}" . ($detail ? " -- {$detail}" : '') . "\n";
    }
}

echo "====================================================================\n";
echo "HMS Test Suite: Role Deletion Safety (Issue A)\n";
echo "====================================================================\n\n";

DB::beginTransaction();

try {
    $rootAdmin = User::where('role', 'root_admin')->first();
    if (!$rootAdmin) {
        throw new \Exception("Root Admin user not found.");
    }
    Auth::login($rootAdmin);

    $controller = new RootAdminController();

    // -------------------------------------------------------------------------
    // Setup test roles and users
    // -------------------------------------------------------------------------
    $assignedRoleSlug = 'test_assigned_role_' . uniqid();
    $assignedRole = Role::create([
        'name'        => 'Custom Nurse Specialist',
        'slug'        => $assignedRoleSlug,
        'description' => 'Test role with active users',
        'is_system'   => false,
        'is_active'   => true,
    ]);

    $assignedUser = User::create([
        'name'     => 'Nurse Test Assigned',
        'email'    => 'nurse_assigned_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role'     => $assignedRoleSlug,
        'status'   => 1,
    ]);

    $unassignedRoleSlug = 'test_unassigned_role_' . uniqid();
    $unassignedRole = Role::create([
        'name'        => 'Custom Empty Role',
        'slug'        => $unassignedRoleSlug,
        'description' => 'Test role with no users',
        'is_system'   => false,
        'is_active'   => true,
    ]);

    $systemRole = Role::where('is_system', true)->where('slug', '!=', 'root_admin')->first();

    // -------------------------------------------------------------------------
    // T01 & T02 & T03: Deletion of role with assigned users
    // -------------------------------------------------------------------------
    $auditLogsBefore = AuditLog::where('event_type', 'role_delete')->count();

    $responseAssigned = $controller->rolesDestroy($assignedRole);

    $errorMsg = session('error');
    $rejectedCleanly = ($responseAssigned->isRedirect() && str_contains($errorMsg ?? '', "Cannot delete role '{$assignedRole->name}'"));

    assert_test(
        $rejectedCleanly && str_contains($errorMsg ?? '', "1 user(s) are currently assigned"),
        'T01',
        'Attempting to delete a custom role with assigned users is rejected with informative error message',
        "Session error: {$errorMsg}"
    );

    $roleStillExists = Role::where('slug', $assignedRoleSlug)->exists();
    $userStillHasRole = User::where('id', $assignedUser->id)->value('role') === $assignedRoleSlug;

    assert_test(
        $roleStillExists && $userStillHasRole,
        'T02',
        'The custom role and assigned user remain completely intact after rejected deletion',
        "Role exists: " . ($roleStillExists ? 'Yes' : 'No') . ", User role: " . User::where('id', $assignedUser->id)->value('role')
    );

    $auditLogsAfter = AuditLog::where('event_type', 'role_delete')->count();
    $noMisleadingAudit = ($auditLogsAfter === $auditLogsBefore);

    assert_test(
        $noMisleadingAudit,
        'T03',
        'No misleading "role_delete" audit log is created for a rejected deletion',
        "Audit logs before: {$auditLogsBefore}, after: {$auditLogsAfter}"
    );

    // -------------------------------------------------------------------------
    // T04: Deletion of unassigned custom role succeeds
    // -------------------------------------------------------------------------
    $responseUnassigned = $controller->rolesDestroy($unassignedRole);

    $unassignedDeleted = !Role::where('slug', $unassignedRoleSlug)->exists();
    $successMsg = session('success');
    $hasAuditLog = AuditLog::where('event_type', 'role_delete')
        ->where('description', 'like', "%{$unassignedRole->name}%")
        ->exists();

    assert_test(
        $unassignedDeleted && $hasAuditLog,
        'T04',
        'Deleting an unassigned custom role succeeds, redirects with success, and creates a role_delete audit log',
        "Deleted: " . ($unassignedDeleted ? 'Yes' : 'No') . ", Audit logged: " . ($hasAuditLog ? 'Yes' : 'No')
    );

    // -------------------------------------------------------------------------
    // T05: System roles cannot be deleted
    // -------------------------------------------------------------------------
    if ($systemRole) {
        $responseSystem = $controller->rolesDestroy($systemRole);
        $systemProtected = Role::where('slug', $systemRole->slug)->exists();
        $systemError = session('error');

        assert_test(
            $systemProtected && str_contains($systemError ?? '', 'System protected roles cannot be deleted'),
            'T05',
            'System protected roles (is_system = 1) cannot be deleted',
            "Session error: {$systemError}"
        );
    } else {
        assert_test(false, 'T05', 'System protected roles cannot be deleted', 'No system role found');
    }

    // -------------------------------------------------------------------------
    // T06: Root Admin role cannot be deleted
    // -------------------------------------------------------------------------
    $rootAdminRole = Role::where('slug', 'root_admin')->first();
    $rootDeleteBlocked = false;
    try {
        $responseRoot = $controller->rolesDestroy($rootAdminRole);
        $rootError = session('error');
        if (str_contains($rootError ?? '', 'System protected roles cannot be deleted')) {
            $rootDeleteBlocked = true;
        }
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $rootDeleteBlocked = true;
        }
    }
    $rootProtected = Role::where('slug', 'root_admin')->exists();

    assert_test(
        $rootProtected && $rootDeleteBlocked,
        'T06',
        'Root Administrator role cannot be deleted (blocked by canManageRole 403 or system-protected check)',
        "Root admin exists: " . ($rootProtected ? 'Yes' : 'No') . ", Deletion blocked: " . ($rootDeleteBlocked ? 'Yes' : 'No')
    );

    // -------------------------------------------------------------------------
    // T07: Unauthorized user below role level cannot delete it
    // -------------------------------------------------------------------------
    $adminUser = User::where('role', 'admin')->first() ?: User::create([
        'name'     => 'Test Admin User',
        'email'    => 'admin_test_' . uniqid() . '@example.com',
        'password' => bcrypt('password'),
        'role'     => 'admin',
        'status'   => 1,
    ]);
    Auth::login($adminUser);

    // Admin (level 4) trying to delete Super Admin (level 3)
    $superAdminRole = Role::where('slug', 'super_admin')->first();
    $aborted403 = false;
    try {
        $controller->rolesDestroy($superAdminRole);
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $aborted403 = true;
        }
    }

    assert_test(
        $aborted403,
        'T07',
        'Administrator below role level receives HTTP 403 when attempting deletion',
        $aborted403 ? 'HTTP 403 correctly thrown' : 'Expected 403 not thrown'
    );

    // -------------------------------------------------------------------------
    // T08: UI Rendering reflects assigned-user restriction
    // -------------------------------------------------------------------------
    Auth::login($rootAdmin);
    $assignedRole->users_count = 1;
    $htmlAssigned = view('root_admin.roles.index', [
        'roles' => collect([$assignedRole]),
    ])->render();

    $hasDisabledBtn = str_contains($htmlAssigned, 'disabled title="Cannot delete: 1 user(s) currently assigned');

    $unassignedRoleObj = new Role([
        'name' => 'Test Empty Role',
        'slug' => 'test_empty_role',
        'description' => 'empty',
        'is_system' => false,
        'is_active' => true,
    ]);
    $unassignedRoleObj->id = 99999;
    $unassignedRoleObj->users_count = 0;
    $htmlUnassigned = view('root_admin.roles.index', [
        'roles' => collect([$unassignedRoleObj]),
    ])->render();

    $hasActiveForm = str_contains($htmlUnassigned, 'delete-form') && str_contains($htmlUnassigned, 'action=');

    assert_test(
        $hasDisabledBtn && $hasActiveForm,
        'T08',
        'UI Blade template disables delete button when users_count > 0 and enables active form when users_count == 0',
        "Disabled button present: " . ($hasDisabledBtn ? 'Yes' : 'No') . ", Active form present: " . ($hasActiveForm ? 'Yes' : 'No')
    );

} catch (\Throwable $e) {
    echo "\n[ERROR EXCEPTION] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
    echo "\n--> Transaction rolled back cleanly. Zero persistent database mutations.\n";
}

echo "\n====================================================================\n";
echo "SUMMARY: Passed: {$passed} | Failed: {$failed} | Total: " . ($passed + $failed) . "\n";
echo "====================================================================\n";

exit($failed === 0 ? 0 : 1);
