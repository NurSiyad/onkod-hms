<?php

/**
 * Targeted Verification Script for Root Admin Access to Nursing MAR
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\MedicationSchedule;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

echo "========================================================================\n";
echo " TARGETED VERIFICATION: ROOT ADMIN ACCESS TO NURSING MAR\n";
echo "========================================================================\n\n";

$passed = 0;
$failed = 0;

function check(string $desc, bool $condition) {
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] " . $desc . "\n";
        $passed++;
    } else {
        echo "[FAIL] " . $desc . "\n";
        $failed++;
    }
}

// 1. Get or create root admin user
$rootUser = User::where('role', 'root_admin')->first();
if (!$rootUser) {
    $rootUser = User::firstOrCreate(
        ['email' => 'root@hospital.com'],
        ['name' => 'Root Administrator', 'password' => bcrypt('password'), 'role' => 'root_admin', 'is_active' => 1]
    );
}
Auth::login($rootUser);

// Test 1: User isRootAdmin() helper returns true
check("Root Admin user identifies as isRootAdmin() === true", $rootUser->isRootAdmin() === true);

// Test 2: Root Admin role has all 5 permissions attached in DB
$rootRole = Role::where('slug', 'root_admin')->first();
$rootPerms = $rootRole ? $rootRole->permissions->pluck('slug')->toArray() : [];
$marSlugs = ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history', 'nursing_mar.discontinue'];
$hasAllMarPerms = true;
foreach ($marSlugs as $slug) {
    if (!in_array($slug, $rootPerms)) {
        $hasAllMarPerms = false;
        break;
    }
}
check("Root Admin role has all 5 MAR permissions in role_permission table", $hasAllMarPerms);

// Test 3: Root Admin hasPermission() returns true for all MAR permissions
$hasAllPermsDirect = true;
foreach ($marSlugs as $slug) {
    if (!$rootUser->hasPermission($slug)) {
        $hasAllPermsDirect = false;
        break;
    }
}
check("Root Admin user hasPermission() returns true for all MAR permissions", $hasAllPermsDirect);

// Test 4: Root Admin canShowMenu('nursing_mar') returns true
check("Root Admin user canShowMenu('nursing_mar') returns true", $rootUser->canShowMenu('nursing_mar') === true);

// Test 5: RoleMiddleware allows Root Admin through all 8 MAR routes
$patient = Patient::first();
$prescription = Prescription::first();
$schedule = MedicationSchedule::first();

$middleware = new RoleMiddleware();
$marRoutes = [
    'nursing_mar.index'                => ['uri' => '/nursing/mar', 'params' => []],
    'nursing_mar.patient'              => ['uri' => "/nursing/mar/patient/{$patient->id}", 'params' => ['patient' => $patient]],
    'nursing_mar.schedule.create'      => ['uri' => "/nursing/mar/schedule/create/{$prescription->id}", 'params' => ['prescription' => $prescription]],
    'nursing_mar.history'              => ['uri' => "/nursing/mar/patient/{$patient->id}/history", 'params' => ['patient' => $patient]],
    'nursing_mar.print'                => ['uri' => "/nursing/mar/patient/{$patient->id}/print", 'params' => ['patient' => $patient]],
];

$allPassedMiddleware = true;
foreach ($marRoutes as $routeName => $data) {
    $request = Request::create($data['uri'], 'GET');
    $route = Route::getRoutes()->getByName($routeName);
    $request->setRouteResolver(function () use ($route) {
        return $route;
    });

    $response = $middleware->handle($request, function ($req) {
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'root_admin', 'super_admin', 'admin', 'nurse', 'doctor');

    if ($response->getStatusCode() !== 200) {
        $allPassedMiddleware = false;
        echo "   -> Failed on route: {$routeName} with code " . $response->getStatusCode() . "\n";
    }
}
check("RoleMiddleware allows Root Admin through all MAR GET routes", $allPassedMiddleware);

// Test 6: Route group in routes/web.php explicitly includes root_admin
$webContent = file_get_contents(__DIR__ . '/../routes/web.php');
$hasExplicitRoot = str_contains($webContent, "role:root_admin,super_admin,admin,nurse,doctor");
check("routes/web.php Nursing group explicitly includes role:root_admin", $hasExplicitRoot);

echo "\n========================================================================\n";
echo " TARGETED RESULTS: {$passed} PASSED | {$failed} FAILED\n";
echo "========================================================================\n";

if ($failed === 0) {
    echo ">>> ROOT ADMIN ACCESS TO NURSING MAR FULLY VERIFIED! <<<\n";
    exit(0);
} else {
    echo ">>> ROOT ADMIN ACCESS INCONSISTENCY FOUND! <<<\n";
    exit(1);
}
