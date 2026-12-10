<?php

/**
 * Focused Verification Suite: Phase 10 — Billing Generate New Bill Patient-Wide Discovery for Active/Pending Appointments
 *
 * Verifies:
 * 1. PT-00001 scenario: Patient with pending appointment(s) has their diagnostic services (lab, radiology)
 *    discovered when calling getAppointmentServices() with patient_id and scope='all'.
 * 2. LR-143 (MALARIA) and RAD-00001 (ghgfj) both appear with correct metadata and appointment labels.
 * 3. Consultation fees remain strictly restricted to confirmed/completed appointments only (pending apt card_fee excluded).
 * 4. Single-appointment mode (appointment_id=57) continues to discover the services.
 * 5. BillController::store() accepts consolidated bill with lab and radiology on active (pending) appointments.
 * 6. BillController::store() strictly rejects lab and radiology on cancelled appointments.
 * 7. Transaction isolation: All test effects rolled back, leaving zero persistent database modifications.
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\test_phase10_create_patient_wide_pending_apt.php
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/');
$app->instance('request', $request);

use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\LabReport;
use App\Models\RadiologyRequest;
use App\Http\Controllers\BillController;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

$passed = 0;
$failed = 0;

function test_ok(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
        $failed++;
    }
}

function test_fail(string $label, string $detail = ''): void {
    global $passed, $failed;
    echo "  [FAIL] $label" . ($detail ? " ($detail)" : '') . "\n";
    $failed++;
}

echo "=== HMS Phase 10: Patient-Wide Services Discovery for Pending Appointments ===\n\n";

DB::beginTransaction();

try {
    $authUser = User::where('role', 'accountant')->first()
             ?? User::where('role', 'admin')->first()
             ?? User::first();
    auth()->setUser($authUser);

    $controller = app(BillController::class);

    // ── 1. Live PT-00001 Verification ──────────────────────────────────────────
    echo "--- Group 1: Live PT-00001 Patient-Wide Discovery ---\n";

    $reqWide = Request::create('/bills/appointment-services', 'GET', [
        'patient_id' => 1,
        'scope'      => 'all',
    ]);
    $resWide = $controller->getAppointmentServices($reqWide);
    $dataWide = $resWide->getData(true);

    test_ok('getAppointmentServices(patient_id=1, scope=all) returns success=true', ($dataWide['success'] ?? false) === true);

    $services = $dataWide['services'] ?? [];
    $serviceTypes = array_column($services, 'type');

    // Verify LR-143 is present
    $foundLr143 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == 143) {
            $foundLr143 = true;
            test_ok('LR-143 (MALARIA) is returned in patient-wide services', true);
            test_ok('LR-143 appointment_id is 57 with appointment_label', 
                (int)$s['appointment_id'] === 57 && !empty($s['appointment_label']));
            break;
        }
    }
    if (!$foundLr143) {
        test_fail('LR-143 (MALARIA) NOT found in patient-wide discovery for PT-00001');
    }

    // Verify RAD-00001 (ID=25) is present
    $foundRad25 = false;
    foreach ($services as $s) {
        if ($s['type'] === 'radiology' && $s['id'] == 25) {
            $foundRad25 = true;
            test_ok('RAD-00001 (ID=25) is returned in patient-wide services', true);
            test_ok('RAD-00001 appointment_id is 57 with appointment_label', 
                (int)$s['appointment_id'] === 57 && !empty($s['appointment_label']));
            break;
        }
    }
    if (!$foundRad25) {
        test_fail('RAD-00001 NOT found in patient-wide discovery for PT-00001');
    }

    // Verify consultation fee is NOT returned for pending appointments
    $foundConsultation = false;
    foreach ($services as $s) {
        if ($s['type'] === 'consultation') {
            $foundConsultation = true;
            break;
        }
    }
    test_ok('Consultation fee for pending appointments (Apt 12, Apt 57) is strictly excluded', !$foundConsultation);

    // ── 2. Single-Appointment Mode Verification ────────────────────────────────
    echo "\n--- Group 2: Single-Appointment Mode (Apt 57) ---\n";

    $reqSingle = Request::create('/bills/appointment-services', 'GET', [
        'patient_id'     => 1,
        'appointment_id' => 57,
    ]);
    $resSingle = $controller->getAppointmentServices($reqSingle);
    $dataSingle = $resSingle->getData(true);

    test_ok('Single appointment mode for Apt 57 returns success=true', ($dataSingle['success'] ?? false) === true);
    $singleServices = $dataSingle['services'] ?? [];
    $singleLr143 = false;
    $singleRad25 = false;
    foreach ($singleServices as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == 143) $singleLr143 = true;
        if ($s['type'] === 'radiology' && $s['id'] == 25) $singleRad25 = true;
    }
    test_ok('LR-143 present in single-appointment mode for Apt 57', $singleLr143);
    test_ok('RAD-00001 present in single-appointment mode for Apt 57', $singleRad25);

    // ── 3. Billing Store Submission for Pending Appointment Services ───────────
    echo "\n--- Group 3: Consolidated Bill Persistence for Pending Appointment Services ---\n";

    $reqStore = Request::create('/bills', 'POST', [
        'patient_id'         => 1,
        'amount'             => 5.00,
        'lab_reports'        => [143 => ['cost' => 5.00]],
        'radiology_requests' => [25 => ['cost' => 0.00]], // unpriced requires cost assignment
    ]);

    // Unpriced radiology requires a valid price
    $unpricedCaught = false;
    try {
        $controller->store($reqStore);
    } catch (ValidationException $e) {
        $unpricedCaught = true;
        test_ok('Unpriced radiology request requires cost assignment (422)', true);
    }
    if (!$unpricedCaught) {
        test_fail('Store allowed 0.00 unpriced radiology without price assignment');
    }

    // Now submit with valid assigned price for radiology
    $reqStoreValid = Request::create('/bills', 'POST', [
        'patient_id'         => 1,
        'amount'             => 35.00,
        'lab_reports'        => [143 => ['cost' => 5.00]],
        'radiology_requests' => [25 => ['cost' => 30.00]],
        'paid_amount'        => 0.00,
        'payment_status'     => 'unpaid',
    ]);

    $resStore = $controller->store($reqStoreValid);
    test_ok('Consolidated bill submission with active/pending appointment services succeeds', 
        $resStore->isRedirection() || ($resStore->getStatusCode() >= 200 && $resStore->getStatusCode() < 300));

    // Verify source records were linked
    $lr143Record = LabReport::find(143);
    $rad25Record = RadiologyRequest::find(25);
    test_ok('LR-143 bill_id was populated after store()', !empty($lr143Record->bill_id));
    test_ok('RAD-25 bill_id was populated after store()', !empty($rad25Record->bill_id));

    // ── 4. Cancelled Appointment Protection ────────────────────────────────────
    echo "\n--- Group 4: Cancelled Appointment Protection ---\n";

    $staff = DB::table('staff')->first();
    $dept  = DB::table('departments')->first();

    $aptCancelled = Appointment::create([
        'patient_id'       => 1,
        'staff_id'         => $staff ? $staff->id : 3,
        'department_id'    => $dept ? $dept->id : 5,
        'appointment_date' => '2026-11-20',
        'status'           => 'cancelled',
    ]);

    $lrCancelled = LabReport::create([
        'patient_id'     => 1,
        'appointment_id' => $aptCancelled->id,
        'test_date'      => '2026-11-20',
        'status'         => 'completed',
    ]);

    $radCancelled = RadiologyRequest::create([
        'patient_id'     => 1,
        'appointment_id' => $aptCancelled->id,
        'request_date'   => '2026-11-20',
        'service_name'   => 'Cancelled Scan',
        'request_number' => 'RAD-CANC-' . uniqid(),
        'cost'           => 40.00,
        'status'         => 'completed',
    ]);

    // Patient-wide discovery must exclude cancelled appointment services
    $resWideAfterCancel = $controller->getAppointmentServices($reqWide);
    $servicesAfterCancel = $resWideAfterCancel->getData(true)['services'] ?? [];
    $hasCancelledLr = false;
    $hasCancelledRad = false;
    foreach ($servicesAfterCancel as $s) {
        if ($s['type'] === 'lab' && ($s['lab_report_id'] ?? $s['id']) == $lrCancelled->id) $hasCancelledLr = true;
        if ($s['type'] === 'radiology' && $s['id'] == $radCancelled->id) $hasCancelledRad = true;
    }
    test_ok('Cancelled appointment lab report excluded from patient-wide discovery', !$hasCancelledLr);
    test_ok('Cancelled appointment radiology request excluded from patient-wide discovery', !$hasCancelledRad);

    // store() must reject cancelled appointment services
    $cancelledStoreFailed = false;
    try {
        $reqStoreCancelled = Request::create('/bills', 'POST', [
            'patient_id'  => 1,
            'amount'      => 40.00,
            'lab_reports' => [$lrCancelled->id => ['cost' => 40.00]],
            'paid_amount' => 0.00,
            'payment_status' => 'unpaid',
        ]);
        $controller->store($reqStoreCancelled);
    } catch (ValidationException $e) {
        $cancelledStoreFailed = true;
        test_ok('store() strictly rejects lab report on cancelled appointment with 422', true);
    }
    if (!$cancelledStoreFailed) {
        test_fail('store() allowed lab report on cancelled appointment!');
    }

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $failed++;
} finally {
    DB::rollBack();
    echo "\nDatabase transaction rolled back. Zero persistent test records created.\n";
}

echo "\n=======================================================\n";
echo "Test Results: {$passed} passed, {$failed} failed.\n";
echo "=======================================================\n";

if ($failed > 0) {
    exit(1);
}
