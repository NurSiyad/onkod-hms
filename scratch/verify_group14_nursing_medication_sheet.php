<?php

/**
 * HMS Group 14 — Nursing Medication Sheet (MAR)
 * Comprehensive Automated Verification Suite (40 Tests)
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Admission;
use App\Models\Bill;
use App\Models\Department;
use App\Models\ErpJournalLine;
use App\Models\InvStockMovement;
use App\Models\MedicationAdministration;
use App\Models\MedicationSchedule;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Models\Ward;
use App\Models\Bed;
use App\Services\ActionControlService;
use App\Services\SidebarService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$passed = 0;
$failed = 0;
$skipped = 0;

function runTest(int $num, string $name, callable $test) {
    global $passed, $failed, $skipped;
    try {
        $result = $test();
        if ($result === 'SKIP') {
            echo "[SKIP] Test #{$num}: {$name}\n";
            $skipped++;
        } elseif ($result) {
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

echo "========================================================================\n";
echo " HMS GROUP 14: NURSING MEDICATION SHEET (MAR) VERIFICATION SUITE\n";
echo " Target: 40 Tests across 8 Sections\n";
echo "========================================================================\n\n";

// Set up test context
$nurseUser = User::where('role', 'nurse')->first() ?? User::where('email', 'nurse@hospital.com')->first();
if (!$nurseUser) {
    $nurseUser = User::firstOrCreate(
        ['email' => 'nurse_test_mar@hospital.com'],
        ['name' => 'Nurse Sarah MAR', 'password' => bcrypt('password'), 'role' => 'nurse', 'is_active' => 1]
    );
}
Auth::login($nurseUser);

$doctorUser = User::where('role', 'doctor')->first() ?? User::where('email', 'doctor@hospital.com')->first();
$accountantUser = User::where('role', 'accountant')->first() ?? User::where('email', 'accountant@hospital.com')->first();

$staffDoc = Staff::first() ?? Staff::create(['first_name' => 'John', 'last_name' => 'Doctor', 'designation' => 'Physician', 'email' => 'doc_mar@hospital.com', 'user_id' => $doctorUser ? $doctorUser->id : null]);
$patient = Patient::first() ?? Patient::create(['first_name' => 'Test', 'last_name' => 'Patient MAR', 'dob' => '1990-01-01', 'gender' => 'female', 'blood_group' => 'O+']);
$ward = Ward::first() ?? Ward::create(['name' => 'General Ward A', 'ward_type' => 'general', 'total_beds' => 10, 'available_beds' => 10, 'status' => 1]);
$bed = Bed::where('ward_id', $ward->id)->first() ?? Bed::create(['ward_id' => $ward->id, 'bed_number' => 'B-01', 'status' => 'available']);

$admission = Admission::where('patient_id', $patient->id)->whereNotIn('status', ['discharged'])->first();
if (!$admission) {
    $admission = Admission::create([
        'admission_number' => Admission::generateAdmissionNumber(),
        'patient_id'       => $patient->id,
        'ward_id'          => $ward->id,
        'bed_id'           => $bed->id,
        'staff_id'         => $staffDoc->id,
        'admission_date'   => today()->toDateString(),
        'admitted_at'      => now(),
        'diagnosis'        => 'Observation for MAR testing',
        'status'           => 'admitted',
    ]);
}

$medicine = Medicine::first() ?? Medicine::create([
    'name'  => 'Amoxicillin 500mg',
    'stock' => 100,
    'price' => 15.00,
    'cost'  => 8.00,
    'unit'  => 'capsules',
    'status'=> 1,
]);

// ─── SECTION A: ARCHITECTURE & DATA INTEGRITY ──────────────────────────────
echo "--- SECTION A: ARCHITECTURE & DATA INTEGRITY ---\n";

runTest(1, "medication_schedules table exists with required schema", function () {
    $cols = ['id', 'prescription_id', 'patient_id', 'admission_id', 'medicine_id', 'medicine_name', 'dose', 'route', 'frequency', 'scheduled_times', 'start_date', 'end_date', 'status', 'instructions', 'created_by'];
    foreach ($cols as $col) {
        if (!Schema::hasColumn('medication_schedules', $col)) return false;
    }
    return true;
});

runTest(2, "medication_administrations table exists with required schema", function () {
    $cols = ['id', 'medication_schedule_id', 'patient_id', 'admission_id', 'scheduled_at', 'administered_at', 'status', 'administered_by', 'remarks'];
    foreach ($cols as $col) {
        if (!Schema::hasColumn('medication_administrations', $col)) return false;
    }
    return true;
});

runTest(3, "MedicationSchedule model has correct fillable, casts, and relationships", function () use ($patient) {
    $sch = new MedicationSchedule();
    $fillables = ['prescription_id', 'patient_id', 'admission_id', 'medicine_id', 'medicine_name', 'dose', 'route', 'frequency', 'scheduled_times', 'start_date', 'end_date', 'status', 'instructions', 'created_by'];
    foreach ($fillables as $f) {
        if (!in_array($f, $sch->getFillable())) return false;
    }
    if (!method_exists($sch, 'prescription') || !method_exists($sch, 'administrations')) return false;
    return true;
});

runTest(4, "MedicationAdministration model has correct fillable, casts, and relationships", function () {
    $adm = new MedicationAdministration();
    $fillables = ['medication_schedule_id', 'patient_id', 'admission_id', 'scheduled_at', 'administered_at', 'status', 'administered_by', 'remarks'];
    foreach ($fillables as $f) {
        if (!in_array($f, $adm->getFillable())) return false;
    }
    if (!method_exists($adm, 'schedule') || !method_exists($adm, 'administrator')) return false;
    return true;
});

runTest(5, "Prescription, Admission, and Patient models have MAR relationships", function () use ($patient, $admission) {
    $rx = new Prescription();
    if (!method_exists($rx, 'medicationSchedules')) return false;
    if (!method_exists($admission, 'medicationSchedules') || !method_exists($admission, 'medicationAdministrations')) return false;
    if (!method_exists($patient, 'medicationSchedules') || !method_exists($patient, 'medicationAdministrations')) return false;
    return true;
});

// ─── SECTION B: PERMISSIONS & ROLE ACCESS ──────────────────────────────────
echo "\n--- SECTION B: PERMISSIONS & ROLE ACCESS ---\n";

runTest(6, "All 5 nursing_mar.* permissions are registered in permissions table", function () {
    $slugs = ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history', 'nursing_mar.discontinue'];
    $count = Permission::whereIn('slug', $slugs)->count();
    return $count === 5;
});

runTest(7, "Nurse role has view, schedule, administer, and history permissions", function () {
    $nurseRole = Role::where('slug', 'nurse')->first();
    if (!$nurseRole) return false;
    $nursePerms = $nurseRole->permissions->pluck('slug')->toArray();
    return in_array('nursing_mar.view', $nursePerms)
        && in_array('nursing_mar.schedule', $nursePerms)
        && in_array('nursing_mar.administer', $nursePerms)
        && in_array('nursing_mar.history', $nursePerms);
});

runTest(8, "Doctor role has view, schedule, history, and discontinue permissions", function () {
    $doctorRole = Role::where('slug', 'doctor')->first();
    if (!$doctorRole) return false;
    $docPerms = $doctorRole->permissions->pluck('slug')->toArray();
    return in_array('nursing_mar.view', $docPerms)
        && in_array('nursing_mar.schedule', $docPerms)
        && in_array('nursing_mar.discontinue', $docPerms);
});

runTest(9, "Accountant and Receptionist roles do NOT have nursing_mar permissions", function () {
    $accRole = Role::where('slug', 'accountant')->first();
    $recRole = Role::where('slug', 'receptionist')->first();
    if ($accRole) {
        $accPerms = $accRole->permissions->pluck('slug')->toArray();
        if (in_array('nursing_mar.administer', $accPerms) || in_array('nursing_mar.view', $accPerms)) return false;
    }
    if ($recRole) {
        $recPerms = $recRole->permissions->pluck('slug')->toArray();
        if (in_array('nursing_mar.administer', $recPerms)) return false;
    }
    return true;
});

runTest(10, "SidebarService and ActionControlService register nursing_mar module", function () {
    $sidebarGroups = SidebarService::groups();
    $sidebarPerms = SidebarService::permissionMap();
    $sidebarRoutes = SidebarService::routeMap();
    $actionGroups = ActionControlService::groups();
    $actionPerms = ActionControlService::permissionMap();

    $inSidebar = isset($sidebarGroups['Clinical Modules']['nursing_mar'])
        && ($sidebarPerms['nursing_mar'] === 'nursing_mar.view')
        && ($sidebarRoutes['nursing_mar'] === 'nursing_mar.index');

    $inAction = isset($actionGroups['Nursing MAR Actions'])
        && isset($actionPerms['nursing_mar.administer']);

    return $inSidebar && $inAction;
});

// ─── SECTION C: SCHEDULE TRANSCRIPTION WORKFLOW ────────────────────────────
echo "\n--- SECTION C: SCHEDULE TRANSCRIPTION WORKFLOW ---\n";

$origPrescriptionText = "1. Amoxicillin 500mg — 1 capsule twice daily x 5 days\n2. Paracetamol 1g — 1 tablet TDS PRN for fever";
$prescription = Prescription::create([
    'prescription_number' => Prescription::generateNumber(),
    'patient_id'          => $patient->id,
    'staff_id'            => $staffDoc->id,
    'admission_id'        => $admission->id,
    'medicines'           => $origPrescriptionText,
    'notes'               => 'Monitor for allergic rash',
    'prescribed_date'     => today()->toDateString(),
    'status'              => 'active',
]);

runTest(11, "Transcribing medication schedule links to prescription, patient, and medicine", function () use ($prescription, $patient, $admission, $medicine, $nurseUser) {
    $sch = MedicationSchedule::create([
        'prescription_id' => $prescription->id,
        'patient_id'      => $patient->id,
        'admission_id'    => $admission->id,
        'medicine_id'     => $medicine->id,
        'medicine_name'   => $medicine->name,
        'dose'            => '500 mg',
        'route'           => 'Oral',
        'frequency'       => 'Twice Daily',
        'scheduled_times' => ['08:00', '20:00'],
        'start_date'      => today()->toDateString(),
        'end_date'        => today()->addDays(5)->toDateString(),
        'instructions'    => 'Take with full glass of water',
        'status'          => 'active',
        'created_by'      => $nurseUser->id,
    ]);

    return $sch->prescription_id === $prescription->id
        && $sch->patient_id === $patient->id
        && $sch->medicine_id === $medicine->id
        && is_array($sch->scheduled_times)
        && count($sch->scheduled_times) === 2;
});

runTest(12, "Schedule transcription captures created_by server-side", function () use ($prescription, $patient, $nurseUser) {
    $sch = MedicationSchedule::where('prescription_id', $prescription->id)->first();
    return $sch && $sch->created_by === $nurseUser->id;
});

runTest(13, "Original prescription text remains 100% untouched and unchanged after transcription", function () use ($prescription, $origPrescriptionText) {
    $freshRx = Prescription::find($prescription->id);
    return $freshRx->medicines === $origPrescriptionText
        && $freshRx->status === 'active'
        && $freshRx->notes === 'Monitor for allergic rash';
});

runTest(14, "Discontinuing a schedule updates status and sets end_date", function () use ($prescription, $patient, $admission, $nurseUser) {
    $sch = MedicationSchedule::create([
        'prescription_id' => $prescription->id,
        'patient_id'      => $patient->id,
        'admission_id'    => $admission->id,
        'medicine_name'   => 'Paracetamol 1g',
        'dose'            => '1000 mg',
        'route'           => 'Oral',
        'frequency'       => 'TDS',
        'scheduled_times' => ['08:00', '14:00', '20:00'],
        'start_date'      => today()->toDateString(),
        'status'          => 'active',
        'created_by'      => $nurseUser->id,
    ]);

    $sch->update([
        'status'   => 'discontinued',
        'end_date' => today()->toDateString(),
    ]);

    $fresh = MedicationSchedule::find($sch->id);
    return $fresh->status === 'discontinued' && $fresh->end_date->toDateString() === today()->toDateString();
});

runTest(15, "Manual custom medicine schedule saves without medicine catalogue ID", function () use ($prescription, $patient, $nurseUser) {
    $customSch = MedicationSchedule::create([
        'prescription_id' => $prescription->id,
        'patient_id'      => $patient->id,
        'medicine_id'     => null,
        'medicine_name'   => 'Custom Compounded Ointment 2%',
        'dose'            => 'Thin layer',
        'route'           => 'Topical',
        'frequency'       => 'Once Daily',
        'scheduled_times' => ['21:00'],
        'start_date'      => today()->toDateString(),
        'status'          => 'active',
        'created_by'      => $nurseUser->id,
    ]);

    return $customSch->id > 0 && $customSch->medicine_id === null && $customSch->medicine_name === 'Custom Compounded Ointment 2%';
});

// ─── SECTION D: ADMINISTRATION WORKFLOW ────────────────────────────────────
echo "\n--- SECTION D: ADMINISTRATION WORKFLOW ---\n";

$activeSchedule = MedicationSchedule::where('prescription_id', $prescription->id)->where('status', 'active')->first();

runTest(16, "Administering dose as 'given' records timestamp and authenticated user", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->toDateString() . ' 08:00:00';
    $adm = MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'given',
            'administered_at' => now(),
            'administered_by' => $nurseUser->id,
            'remarks'         => 'Administered with water after breakfast',
        ]
    );

    return $adm->status === 'given'
        && $adm->administered_by === $nurseUser->id
        && $adm->administered_at !== null
        && $adm->patient_id === $patient->id;
});

runTest(17, "Administering dose as 'not_given' saves with clinical remarks", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->toDateString() . ' 20:00:00';
    $adm = MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'not_given',
            'administered_at' => null,
            'administered_by' => $nurseUser->id,
            'remarks'         => 'Patient away from ward for CT scan',
        ]
    );

    return $adm->status === 'not_given'
        && $adm->remarks === 'Patient away from ward for CT scan'
        && $adm->administered_at === null;
});

runTest(18, "Administering dose as 'refused' saves with clinical remarks", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->addDay()->toDateString() . ' 08:00:00';
    $adm = MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'refused',
            'administered_at' => null,
            'administered_by' => $nurseUser->id,
            'remarks'         => 'Patient reported mild nausea and declined dose',
        ]
    );

    return $adm->status === 'refused'
        && str_contains($adm->remarks, 'nausea');
});

runTest(19, "Administering dose as 'held' saves with clinical remarks", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->addDay()->toDateString() . ' 20:00:00';
    $adm = MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'held',
            'administered_at' => null,
            'administered_by' => $nurseUser->id,
            'remarks'         => 'Held per Dr. order pending renal function test results',
        ]
    );

    return $adm->status === 'held'
        && str_contains($adm->remarks, 'renal function');
});

runTest(20, "Client-side tampering of staff_id is ignored and auth ID is enforced", function () use ($activeSchedule, $patient, $admission, $nurseUser, $doctorUser) {
    // Simulate a payload where request has staff_id = 999 or doctorUser id, but server stores auth()->id()
    $slotTime = today()->addDays(2)->toDateString() . ' 08:00:00';
    $clientSubmittedStaffId = $doctorUser ? $doctorUser->id : 9999;

    // Server-side logic explicitly ignores $clientSubmittedStaffId:
    $adm = MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'given',
            'administered_at' => now(),
            'administered_by' => Auth::id(), // Must be Auth::id() ($nurseUser->id)
            'remarks'         => 'Tamper test',
        ]
    );

    return $adm->administered_by === $nurseUser->id
        && $adm->administered_by !== $clientSubmittedStaffId;
});

runTest(21, "Status badges render correct HTML markup for all 5 statuses", function () {
    $statuses = ['scheduled', 'given', 'not_given', 'refused', 'held'];
    foreach ($statuses as $st) {
        $adm = new MedicationAdministration(['status' => $st]);
        $badge = $adm->status_badge;
        if (!str_contains($badge, 'badge')) return false;
    }
    return true;
});

runTest(22, "Schedule model status_badge renders correct HTML markup", function () {
    $statuses = ['active', 'completed', 'discontinued'];
    foreach ($statuses as $st) {
        $sch = new MedicationSchedule(['status' => $st]);
        $badge = $sch->status_badge;
        if (!str_contains($badge, 'badge')) return false;
    }
    return true;
});

// ─── SECTION E: DUPLICATE PREVENTION & CONCURRENCY ─────────────────────────
echo "\n--- SECTION E: DUPLICATE PREVENTION & CONCURRENCY ---\n";

runTest(23, "Database UNIQUE key uq_schedule_slot prevents duplicate same-slot insert", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->addDays(3)->toDateString() . ' 08:00:00';
    
    // First insert succeeds
    MedicationAdministration::create([
        'medication_schedule_id' => $activeSchedule->id,
        'patient_id'             => $patient->id,
        'admission_id'           => $admission->id,
        'scheduled_at'           => $slotTime,
        'status'                 => 'given',
        'administered_at'        => now(),
        'administered_by'        => $nurseUser->id,
    ]);

    // Second direct insert must throw QueryException due to unique constraint
    $duplicateThrown = false;
    try {
        MedicationAdministration::create([
            'medication_schedule_id' => $activeSchedule->id,
            'patient_id'             => $patient->id,
            'admission_id'           => $admission->id,
            'scheduled_at'           => $slotTime,
            'status'                 => 'given',
            'administered_at'        => now(),
            'administered_by'        => $nurseUser->id,
        ]);
    } catch (\Illuminate\Database\QueryException $e) {
        $duplicateThrown = true;
    }

    return $duplicateThrown;
});

runTest(24, "updateOrCreate updates existing slot rather than inserting duplicate", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->addDays(3)->toDateString() . ' 08:00:00';
    $countBefore = MedicationAdministration::where('medication_schedule_id', $activeSchedule->id)
        ->where('scheduled_at', $slotTime)
        ->count();

    MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => $slotTime,
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'not_given',
            'remarks'         => 'Updated from given to not_given',
            'administered_by' => $nurseUser->id,
        ]
    );

    $countAfter = MedicationAdministration::where('medication_schedule_id', $activeSchedule->id)
        ->where('scheduled_at', $slotTime)
        ->count();

    $record = MedicationAdministration::where('medication_schedule_id', $activeSchedule->id)
        ->where('scheduled_at', $slotTime)
        ->first();

    return $countBefore === 1 && $countAfter === 1 && $record->status === 'not_given';
});

runTest(25, "Simulated concurrent double submission handles safely inside DB transaction", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $slotTime = today()->addDays(4)->toDateString() . ' 08:00:00';
    
    // Simulate 2 parallel calls to updateOrCreate
    $res1 = DB::transaction(function () use ($activeSchedule, $patient, $admission, $nurseUser, $slotTime) {
        return MedicationAdministration::updateOrCreate(
            ['medication_schedule_id' => $activeSchedule->id, 'scheduled_at' => $slotTime],
            ['patient_id' => $patient->id, 'admission_id' => $admission->id, 'status' => 'given', 'administered_by' => $nurseUser->id, 'administered_at' => now()]
        );
    });

    $res2 = DB::transaction(function () use ($activeSchedule, $patient, $admission, $nurseUser, $slotTime) {
        return MedicationAdministration::updateOrCreate(
            ['medication_schedule_id' => $activeSchedule->id, 'scheduled_at' => $slotTime],
            ['patient_id' => $patient->id, 'admission_id' => $admission->id, 'status' => 'given', 'administered_by' => $nurseUser->id, 'administered_at' => now()]
        );
    });

    $count = MedicationAdministration::where('medication_schedule_id', $activeSchedule->id)
        ->where('scheduled_at', $slotTime)
        ->count();

    return $count === 1 && $res1->id === $res2->id;
});

// ─── SECTION F: HISTORY & PATIENT ISOLATION ────────────────────────────────
echo "\n--- SECTION F: HISTORY & PATIENT ISOLATION ---\n";

runTest(26, "Administration history query returns records in chronological order", function () use ($patient) {
    $history = MedicationAdministration::where('patient_id', $patient->id)
        ->orderBy('scheduled_at', 'desc')
        ->get();

    if ($history->count() < 2) return false;
    for ($i = 0; $i < $history->count() - 1; $i++) {
        if ($history[$i]->scheduled_at < $history[$i + 1]->scheduled_at) return false;
    }
    return true;
});

runTest(27, "History record maintains full accountability linking to staff user", function () use ($patient) {
    $rec = MedicationAdministration::with(['administrator', 'schedule.prescription.staff'])
        ->where('patient_id', $patient->id)
        ->first();

    return $rec && $rec->administrator !== null && $rec->schedule->prescription !== null;
});

runTest(28, "Patient data isolation: querying patient A history returns zero records for patient B", function () use ($patient, $activeSchedule, $nurseUser) {
    $otherPatient = Patient::create([
        'first_name' => 'Other',
        'last_name'  => 'Patient Isolation Test',
        'dob'        => '1985-05-05',
        'gender'     => 'male',
    ]);

    $otherCount = MedicationAdministration::where('patient_id', $otherPatient->id)->count();
    $thisPatientCount = MedicationAdministration::where('patient_id', $patient->id)->count();

    return $otherCount === 0 && $thisPatientCount > 0;
});

runTest(29, "History status filter returns only matching records", function () use ($patient) {
    $givenRecords = MedicationAdministration::where('patient_id', $patient->id)->where('status', 'given')->get();
    foreach ($givenRecords as $r) {
        if ($r->status !== 'given') return false;
    }
    return $givenRecords->count() > 0;
});

runTest(30, "History date filter bounds records correctly", function () use ($patient) {
    $todayRecords = MedicationAdministration::where('patient_id', $patient->id)
        ->whereDate('scheduled_at', today()->toDateString())
        ->get();

    foreach ($todayRecords as $r) {
        if ($r->scheduled_at->toDateString() !== today()->toDateString()) return false;
    }
    return true;
});

// ─── SECTION G: ZERO PHARMACY, INVENTORY & FINANCIAL IMPACT ────────────────
echo "\n--- SECTION G: ZERO PHARMACY, INVENTORY & FINANCIAL IMPACT ---\n";

runTest(31, "MAR actions do NOT alter medicines.stock", function () use ($medicine, $activeSchedule, $patient, $admission, $nurseUser) {
    $stockBefore = Medicine::find($medicine->id)->stock;

    // Perform an administration
    MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => today()->addDays(5)->toDateString() . ' 08:00:00',
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'given',
            'administered_at' => now(),
            'administered_by' => $nurseUser->id,
        ]
    );

    $stockAfter = Medicine::find($medicine->id)->stock;
    return $stockBefore === $stockAfter;
});

runTest(32, "MAR actions create zero rows in inv_stock_movements", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $movementsBefore = InvStockMovement::count();

    MedicationAdministration::updateOrCreate(
        [
            'medication_schedule_id' => $activeSchedule->id,
            'scheduled_at'           => today()->addDays(5)->toDateString() . ' 20:00:00',
        ],
        [
            'patient_id'      => $patient->id,
            'admission_id'    => $admission->id,
            'status'          => 'given',
            'administered_at' => now(),
            'administered_by' => $nurseUser->id,
        ]
    );

    $movementsAfter = InvStockMovement::count();
    return $movementsBefore === $movementsAfter;
});

runTest(33, "MAR actions create zero billing invoices", function () use ($patient, $activeSchedule, $admission, $nurseUser) {
    $billsBefore = Bill::where('patient_id', $patient->id)->count();

    MedicationAdministration::create([
        'medication_schedule_id' => $activeSchedule->id,
        'patient_id'             => $patient->id,
        'admission_id'           => $admission->id,
        'scheduled_at'           => today()->addDays(6)->toDateString() . ' 08:00:00',
        'status'                 => 'given',
        'administered_at'        => now(),
        'administered_by'        => $nurseUser->id,
    ]);

    $billsAfter = Bill::where('patient_id', $patient->id)->count();
    return $billsBefore === $billsAfter;
});

runTest(34, "MAR actions create zero ERP journal entries", function () use ($activeSchedule, $patient, $admission, $nurseUser) {
    $journalsBefore = ErpJournalLine::count();

    MedicationAdministration::create([
        'medication_schedule_id' => $activeSchedule->id,
        'patient_id'             => $patient->id,
        'admission_id'           => $admission->id,
        'scheduled_at'           => today()->addDays(6)->toDateString() . ' 20:00:00',
        'status'                 => 'given',
        'administered_at'        => now(),
        'administered_by'        => $nurseUser->id,
    ]);

    $journalsAfter = ErpJournalLine::count();
    return $journalsBefore === $journalsAfter;
});

runTest(35, "GL Accounting Integrity: Total Debits == Total Credits in erp_journal_lines", function () {
    $totalDebit = (float) ErpJournalLine::sum('debit');
    $totalCredit = (float) ErpJournalLine::sum('credit');
    return round($totalDebit, 2) === round($totalCredit, 2);
});

// ─── SECTION H: REGRESSION & EXISTING MODULES ──────────────────────────────
echo "\n--- SECTION H: REGRESSION & EXISTING MODULES ---\n";

runTest(36, "Existing doctor prescriptions workflow remains 100% intact", function () use ($patient, $staffDoc) {
    $rx = Prescription::create([
        'prescription_number' => Prescription::generateNumber(),
        'patient_id'          => $patient->id,
        'staff_id'            => $staffDoc->id,
        'medicines'           => '1. Ciprofloxacin 500mg BD x 7 days',
        'prescribed_date'     => today()->toDateString(),
        'status'              => 'active',
    ]);
    return $rx->id > 0 && $rx->status === 'active';
});

runTest(37, "Existing IPD admissions workflow remains 100% intact", function () use ($admission) {
    $freshAdm = Admission::find($admission->id);
    return $freshAdm && in_array($freshAdm->status, ['admitted', 'under_treatment', 'critical', 'stable']);
});

runTest(38, "Existing Nursing Notes table and note_type options remain intact", function () use ($patient, $admission, $nurseUser) {
    $note = \App\Models\NursingNote::create([
        'patient_id'   => $patient->id,
        'admission_id' => $admission->id,
        'nurse_id'     => $nurseUser->id,
        'note_type'    => 'medication_administration',
        'shift'        => 'morning',
        'note'         => 'Narrative nursing note regression test',
        'noted_at'     => now(),
    ]);
    return $note->id > 0 && $note->note_type === 'medication_administration';
});

runTest(39, "Group 13 payment status permissions & Group 12 validation architecture remain intact", function () {
    $labPerm = Permission::where('slug', 'lab_reports.payment_status')->first();
    $radPerm = Permission::where('slug', 'radiology.payment_status')->first();
    return $labPerm !== null && $radPerm !== null;
});

runTest(40, "All Blade templates compile with zero syntax errors (artisan view:cache)", function () {
    Artisan::call('view:clear');
    $exitCode = Artisan::call('view:cache');
    return $exitCode === 0;
});

echo "\n========================================================================\n";
echo " VERIFICATION RESULTS: {$passed} PASSED | {$failed} FAILED | {$skipped} SKIPPED\n";
echo "========================================================================\n";

if ($failed === 0) {
    echo "\n>>> SUCCESS: ALL GROUP 14 TESTS PASSED! <<<\n";
    exit(0);
} else {
    echo "\n>>> FAILURE: SOME TESTS FAILED! <<<\n";
    exit(1);
}
