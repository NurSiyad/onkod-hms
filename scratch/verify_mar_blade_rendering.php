<?php

/**
 * Targeted MAR Blade Rendering Verification Suite
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Patient;
use App\Models\Admission;
use App\Models\Prescription;
use App\Models\MedicationSchedule;
use App\Http\Controllers\NursingMarController;
use App\Http\Controllers\AdmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

echo "========================================================================\n";
echo " NURSING MAR BLADE VIEW RENDERING VERIFICATION SUITE (PHP 8.2)\n";
echo "========================================================================\n\n";

$nurseUser = User::where('role', 'nurse')->first() ?? User::where('email', 'nurse@hospital.com')->first();
Auth::login($nurseUser);

$patient = Patient::first();
$admission = Admission::where('patient_id', $patient->id)->first() ?? Admission::first();
$prescription = Prescription::where('patient_id', $patient->id)->first() ?? Prescription::first();

$passed = 0;
$failed = 0;

function checkRender(string $viewName, callable $fn) {
    global $passed, $failed;
    try {
        $html = $fn();
        if (is_string($html) && strlen($html) > 100) {
            echo "[PASS] {$viewName} rendered successfully (" . strlen($html) . " bytes)\n";
            $passed++;
        } else {
            echo "[FAIL] {$viewName} returned empty or invalid output\n";
            $failed++;
        }
    } catch (\Throwable $e) {
        echo "[FAIL] {$viewName} -> EXCEPTION: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
        $failed++;
    }
}

$controller = new NursingMarController();

// 1. nursing/mar/index.blade.php
checkRender("nursing.mar.index (GET /nursing/mar)", function () use ($controller) {
    $request = Request::create('/nursing/mar', 'GET');
    $view = $controller->index($request);
    return $view->render();
});

// 2. nursing/mar/patient_mar.blade.php
checkRender("nursing.mar.patient_mar (GET /nursing/mar/patient/{patient})", function () use ($controller, $patient) {
    $request = Request::create("/nursing/mar/patient/{$patient->id}", 'GET');
    $view = $controller->patientMar($request, $patient);
    return $view->render();
});

// 3. nursing/mar/create_schedule.blade.php
checkRender("nursing.mar.create_schedule (GET /nursing/mar/schedule/create/{prescription})", function () use ($controller, $prescription) {
    $request = Request::create("/nursing/mar/schedule/create/{$prescription->id}", 'GET');
    // Share $errors via the Blade view factory — replicating what Laravel's
    // ShareErrorsFromSession HTTP middleware does at runtime.
    $errors = new \Illuminate\Support\ViewErrorBag();
    app('view')->share('errors', $errors);
    $view = $controller->createSchedule($request, $prescription);
    return $view->render();
});

// 4. nursing/mar/history.blade.php
checkRender("nursing.mar.history (GET /nursing/mar/patient/{patient}/history)", function () use ($controller, $patient) {
    $request = Request::create("/nursing/mar/patient/{$patient->id}/history", 'GET');
    $view = $controller->history($request, $patient);
    return $view->render();
});

// 5. nursing/mar/print.blade.php
checkRender("nursing.mar.print (GET /nursing/mar/patient/{patient}/print)", function () use ($controller, $patient) {
    $request = Request::create("/nursing/mar/patient/{$patient->id}/print", 'GET');
    $view = $controller->printMar($request, $patient);
    return $view->render();
});

// 6. admissions/show.blade.php (with MAR Tab)
checkRender("admissions.show (GET /admissions/{admission} with MAR tab)", function () use ($admission) {
    $admController = new AdmissionController();
    $request = Request::create("/admissions/{$admission->id}", 'GET');
    $view = $admController->show($admission);
    return $view->render();
});

echo "\n========================================================================\n";
echo " BLADE RENDERING RESULTS: {$passed} PASSED | {$failed} FAILED\n";
echo "========================================================================\n";

if ($failed === 0) {
    echo ">>> SUCCESS: ALL MAR BLADE VIEWS RENDERED WITH ZERO ERRORS! <<<\n";
    exit(0);
} else {
    echo ">>> FAILURE: ONE OR MORE VIEWS FAILED TO RENDER! <<<\n";
    exit(1);
}
