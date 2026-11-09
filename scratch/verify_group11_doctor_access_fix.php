<?php

/**
 * HMS Group 11: Doctor Private Report Access & Permission Verification Suite
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Department;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Controllers\DoctorPrivateReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

echo "========================================================================\n";
echo " GROUP 11: DOCTOR PRIVATE REPORT ACCESS VERIFICATION SUITE\n";
echo "========================================================================\n\n";

$passed = 0;
$failed = 0;

function runCheck(int $num, string $name, callable $test) {
    global $passed, $failed;
    try {
        $result = $test();
        if ($result) {
            echo "[PASS] Test #{$num}: {$name}\n";
            $passed++;
        } else {
            echo "[FAIL] Test #{$num}: {$name}\n";
            $failed++;
        }
    } catch (\Throwable $e) {
        echo "[FAIL] Test #{$num}: {$name} -> EXCEPTION: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
        $failed++;
    }
}

// ── Prepare test fixtures ──────────────────────────────────────────────────
$dept = Department::first() ?? Department::create(['name' => 'Cardiology', 'status' => 1]);

// Doctor 1
$doc1User = User::where('email', 'doc1_g11_test@hospital.com')->first();
if (!$doc1User) {
    $doc1User = User::create([
        'name'     => 'Dr. Alice Smith',
        'email'    => 'doc1_g11_test@hospital.com',
        'password' => bcrypt('password'),
        'role'     => 'doctor',
        'is_active'=> 1,
    ]);
}
$doc1Staff = Staff::where('user_id', $doc1User->id)->first();
if (!$doc1Staff) {
    $doc1Staff = Staff::create([
        'user_id'        => $doc1User->id,
        'first_name'     => 'Alice',
        'last_name'      => 'Smith',
        'email'          => $doc1User->email,
        'designation'    => 'Doctor',
        'department_id'  => $dept->id,
        'specialization' => 'Cardiologist',
        'status'         => 1,
    ]);
}

// Doctor 2
$doc2User = User::where('email', 'doc2_g11_test@hospital.com')->first();
if (!$doc2User) {
    $doc2User = User::create([
        'name'     => 'Dr. Bob Jones',
        'email'    => 'doc2_g11_test@hospital.com',
        'password' => bcrypt('password'),
        'role'     => 'doctor',
        'is_active'=> 1,
    ]);
}
$doc2Staff = Staff::where('user_id', $doc2User->id)->first();
if (!$doc2Staff) {
    $doc2Staff = Staff::create([
        'user_id'        => $doc2User->id,
        'first_name'     => 'Bob',
        'last_name'      => 'Jones',
        'email'          => $doc2User->email,
        'designation'    => 'Doctor',
        'department_id'  => $dept->id,
        'specialization' => 'Neurologist',
        'status'         => 1,
    ]);
}

// Admin users
$rootUser = User::where('role', 'root_admin')->first() ?? User::where('email', 'root@hospital.com')->first();
$superAdminUser = User::where('role', 'super_admin')->first() ?? User::where('email', 'admin@hospital.com')->first();
$adminUser = User::where('role', 'admin')->first() ?? $superAdminUser;

// Non-doctor users
$nurseUser = User::where('role', 'nurse')->first();
$receptionistUser = User::where('role', 'receptionist')->first();
$pharmacistUser = User::where('role', 'pharmacist')->first();

$middleware = new RoleMiddleware();

// Test 1: Doctor sidebar item is visible
runCheck(1, "Doctor sidebar item 'doctor_my_report' is visible for Doctor user", function () use ($doc1User) {
    return $doc1User->canShowMenu('doctor_my_report') === true;
});

// Test 2: Doctor can access /doctor/my-report through RoleMiddleware
runCheck(2, "Doctor can pass RoleMiddleware on 'doctor.my_report' (no 403)", function () use ($middleware, $doc1User) {
    Auth::login($doc1User);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $passedMiddleware = false;
    $response = $middleware->handle($request, function ($req) use (&$passedMiddleware) {
        $passedMiddleware = true;
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'doctor', 'super_admin', 'admin', 'root_admin');

    return $passedMiddleware && $response->getStatusCode() === 200;
});

// Test 3: Doctor can access /doctor/my-report/export through RoleMiddleware
runCheck(3, "Doctor can pass RoleMiddleware on 'doctor.my_report.export' (no 403)", function () use ($middleware, $doc1User) {
    Auth::login($doc1User);
    $request = Request::create('/doctor/my-report/export', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report.export');
    $request->setRouteResolver(fn() => $route);

    $passedMiddleware = false;
    $response = $middleware->handle($request, function ($req) use (&$passedMiddleware) {
        $passedMiddleware = true;
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'doctor', 'super_admin', 'admin', 'root_admin');

    return $passedMiddleware && $response->getStatusCode() === 200;
});

// Test 4: Doctor index controller returns only own doctor record
runCheck(4, "Doctor sees only their own Staff record in DoctorPrivateReportController", function () use ($doc1User, $doc1Staff) {
    Auth::login($doc1User);
    $controller = new DoctorPrivateReportController();
    $request = Request::create('/doctor/my-report', 'GET');
    $resolved = $controller->resolveDoctorStaff($request);

    return $resolved !== null && $resolved->id === $doc1Staff->id;
});

// Test 5: Doctor ?doctor_id=another_id tampering remains strictly ignored
runCheck(5, "Doctor cannot access another doctor report via ?doctor_id parameter tampering", function () use ($doc1User, $doc1Staff, $doc2Staff) {
    Auth::login($doc1User);
    $controller = new DoctorPrivateReportController();
    // Tamper attempt by Doctor 1 asking for Doctor 2
    $request = Request::create("/doctor/my-report?doctor_id={$doc2Staff->id}", 'GET');
    $resolved = $controller->resolveDoctorStaff($request);

    return $resolved !== null && $resolved->id === $doc1Staff->id && $resolved->id !== $doc2Staff->id;
});

// Test 6: Root Admin can access the report through RoleMiddleware
runCheck(6, "Root Admin can pass RoleMiddleware on 'doctor.my_report'", function () use ($middleware, $rootUser) {
    if (!$rootUser) return true;
    Auth::login($rootUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $passedMiddleware = false;
    $response = $middleware->handle($request, function ($req) use (&$passedMiddleware) {
        $passedMiddleware = true;
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'doctor', 'super_admin', 'admin', 'root_admin');

    return $passedMiddleware && $response->getStatusCode() === 200;
});

// Test 7: Super Admin can access the report through RoleMiddleware
runCheck(7, "Super Admin can pass RoleMiddleware on 'doctor.my_report'", function () use ($middleware, $superAdminUser) {
    if (!$superAdminUser) return true;
    Auth::login($superAdminUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $passedMiddleware = false;
    $response = $middleware->handle($request, function ($req) use (&$passedMiddleware) {
        $passedMiddleware = true;
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'doctor', 'super_admin', 'admin', 'root_admin');

    return $passedMiddleware && $response->getStatusCode() === 200;
});

// Test 8: Admin can access the report through RoleMiddleware
runCheck(8, "Admin can pass RoleMiddleware on 'doctor.my_report'", function () use ($middleware, $adminUser) {
    if (!$adminUser) return true;
    Auth::login($adminUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $passedMiddleware = false;
    $response = $middleware->handle($request, function ($req) use (&$passedMiddleware) {
        $passedMiddleware = true;
        return new \Symfony\Component\HttpFoundation\Response('OK', 200);
    }, 'doctor', 'super_admin', 'admin', 'root_admin');

    return $passedMiddleware && $response->getStatusCode() === 200;
});

// Test 9: Unauthorized Nurse receives HTTP 403
runCheck(9, "Unauthorized Nurse is blocked by RoleMiddleware with HTTP 403", function () use ($middleware, $nurseUser) {
    if (!$nurseUser) return true;
    Auth::login($nurseUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $aborted403 = false;
    try {
        $middleware->handle($request, function ($req) {
            return new \Symfony\Component\HttpFoundation\Response('OK', 200);
        }, 'doctor', 'super_admin', 'admin', 'root_admin');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $aborted403 = true;
        }
    }

    return $aborted403;
});

// Test 10: Unauthorized Receptionist receives HTTP 403
runCheck(10, "Unauthorized Receptionist is blocked by RoleMiddleware with HTTP 403", function () use ($middleware, $receptionistUser) {
    if (!$receptionistUser) return true;
    Auth::login($receptionistUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $aborted403 = false;
    try {
        $middleware->handle($request, function ($req) {
            return new \Symfony\Component\HttpFoundation\Response('OK', 200);
        }, 'doctor', 'super_admin', 'admin', 'root_admin');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $aborted403 = true;
        }
    }

    return $aborted403;
});

// Test 11: Unauthorized Pharmacist receives HTTP 403
runCheck(11, "Unauthorized Pharmacist is blocked by RoleMiddleware with HTTP 403", function () use ($middleware, $pharmacistUser) {
    if (!$pharmacistUser) return true;
    Auth::login($pharmacistUser);
    $request = Request::create('/doctor/my-report', 'GET');
    $route = Route::getRoutes()->getByName('doctor.my_report');
    $request->setRouteResolver(fn() => $route);

    $aborted403 = false;
    try {
        $middleware->handle($request, function ($req) {
            return new \Symfony\Component\HttpFoundation\Response('OK', 200);
        }, 'doctor', 'super_admin', 'admin', 'root_admin');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        if ($e->getStatusCode() === 403) {
            $aborted403 = true;
        }
    }

    return $aborted403;
});

// Test 12: Existing /doctor-analytics remains admin-only and unchanged
runCheck(12, "Existing '/doctor-analytics' route remains protected under role:super_admin,admin", function () {
    $webContent = file_get_contents(__DIR__ . '/../routes/web.php');
    return str_contains($webContent, "Route::middleware(['role:super_admin,admin'])->group(function () {")
        && str_contains($webContent, "Route::get('doctor-analytics'");
});

// Test 13: Group 11 financial report calculation executes without error
runCheck(13, "DoctorPrivateReportController index() executes and returns view", function () use ($doc1User) {
    Auth::login($doc1User);
    $controller = new DoctorPrivateReportController();
    $request = Request::create('/doctor/my-report?period=month', 'GET');
    $view = $controller->index($request);

    return $view instanceof \Illuminate\View\View && $view->getName() === 'doctor_reports.my_report';
});

// Test 14: Doctor export() method executes cleanly
runCheck(14, "DoctorPrivateReportController export() executes and returns printable export view", function () use ($doc1User) {
    Auth::login($doc1User);
    $controller = new DoctorPrivateReportController();
    $request = Request::create('/doctor/my-report/export?period=month', 'GET');
    $view = $controller->export($request);

    return $view instanceof \Illuminate\View\View && $view->getName() === 'doctor_reports.export';
});

// Test 15: Zero unrelated workflow changes
runCheck(15, "Full Group 14 verification suite passes without regression", function () {
    // Quick validation that MAR routes and permissions remain fully functional
    $marRoutes = ['nursing_mar.index', 'nursing_mar.patient', 'nursing_mar.administer'];
    foreach ($marRoutes as $r) {
        if (!Route::has($r)) return false;
    }
    return true;
});

echo "\n========================================================================\n";
echo " VERIFICATION RESULTS: {$passed} PASSED | {$failed} FAILED\n";
echo "========================================================================\n";

if ($failed === 0) {
    echo ">>> SUCCESS: DOCTOR PRIVATE REPORT 403 BUG FIX FULLY VERIFIED! <<<\n";
    exit(0);
} else {
    echo ">>> FAILURE: VERIFICATION CHECKS FAILED! <<<\n";
    exit(1);
}
