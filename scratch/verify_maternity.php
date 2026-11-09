<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\Maternity;
use App\Models\MaternityAncVisit;
use App\Models\MaternityDelivery;
use App\Models\MaternityNewborn;
use App\Models\Bill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

echo "=== MATERNAL & CHILD HEALTH MODULE VERIFICATION ===\n\n";

// 1. Check Permissions
echo "1. Checking Seeded Permissions:\n";
$expectedPerms = [
    'maternity.view', 'maternity.create', 'maternity.edit', 'maternity.delete',
    'maternity.anc', 'maternity.delivery', 'maternity.newborn', 'maternity.reports'
];
foreach ($expectedPerms as $slug) {
    $exists = DB::table('permissions')->where('slug', $slug)->exists();
    echo " - Permission [$slug]: " . ($exists ? "OK" : "MISSING") . "\n";
}

// 2. Check Database Tables
echo "\n2. Checking Database Tables:\n";
$tables = ['maternities', 'maternity_anc_visits', 'maternity_deliveries', 'maternity_newborns'];
foreach ($tables as $t) {
    $count = DB::table($t)->count();
    echo " - Table [$t]: OK ($count rows)\n";
}

// 3. Test End-to-End Workflow
echo "\n3. Testing End-to-End Clinical Flow:\n";

// Ensure a female patient exists
$adminUser = User::first();
$mother = Patient::where('gender', 'female')->first();
if (!$mother) {
    $mother = Patient::create([
        'first_name' => 'Sarah',
        'last_name' => 'Jenkins',
        'gender' => 'female',
        'dob' => '1995-04-12',
        'phone' => '555-0199',
        'blood_group' => 'O+',
        'address' => '123 Elm Street'
    ]);
    echo " - Created female patient: Sarah Jenkins (ID: {$mother->id})\n";
} else {
    echo " - Found female patient: {$mother->full_name} (ID: {$mother->id})\n";
}

// Create doctor/staff if needed
$doctor = Staff::first();

// A. Create Maternity Case
$maternity = Maternity::create([
    'maternity_number'      => Maternity::generateMaternityNumber(),
    'patient_id'            => $mother->id,
    'gravida'               => 2,
    'para'                  => 1,
    'abortions'             => 0,
    'living_children'       => 1,
    'lmp'                   => now()->subWeeks(30)->toDateString(),
    'edd'                   => now()->addWeeks(10)->toDateString(),
    'gestational_age_weeks' => 30.0,
    'blood_group'           => 'O+',
    'attending_doctor_id'   => $doctor ? $doctor->id : null,
    'risk_level'            => 'moderate',
    'risk_factors'          => 'Previous C-Section, mild gestational hypertension',
    'notes'                 => 'Automated test maternity case',
    'status'                => 'active',
    'created_by'            => $adminUser ? $adminUser->id : null,
]);
echo " - Created Maternity Case: {$maternity->maternity_number} (ID: {$maternity->id}, Risk: {$maternity->risk_level})\n";

// B. Create ANC Visit
$anc = MaternityAncVisit::create([
    'visit_number'          => MaternityAncVisit::generateVisitNumber(),
    'maternity_id'          => $maternity->id,
    'patient_id'            => $mother->id,
    'visit_date'            => now()->toDateString(),
    'gestational_age_weeks' => 30.0,
    'weight'                => 68.5,
    'systolic_bp'           => 125,
    'diastolic_bp'          => 82,
    'fundal_height'         => 30.0,
    'fetal_heart_rate'      => 142,
    'fetal_movement'        => 'Present - Active',
    'fetal_presentation'    => 'Cephalic',
    'urine_protein'         => 'Trace',
    'urine_sugar'           => 'Nil',
    'hemoglobin'            => 11.8,
    'next_visit_date'       => now()->addWeeks(2)->toDateString(),
    'staff_id'              => $doctor ? $doctor->id : null,
    'clinical_notes'        => 'Vitals stable. FHR reactive.',
    'treatment_prescribed'  => 'Iron + Folic acid 1 tab daily',
    'charges'               => 45.00,
    'payment_status'        => 'unpaid',
    'created_by'            => $adminUser ? $adminUser->id : null,
]);
echo " - Created ANC Visit: {$anc->visit_number} (ID: {$anc->id}, Charges: \${$anc->charges})\n";

// C. Create Delivery Record
$delivery = MaternityDelivery::create([
    'delivery_number'        => MaternityDelivery::generateDeliveryNumber(),
    'maternity_id'           => $maternity->id,
    'patient_id'             => $mother->id,
    'labour_start_time'      => now()->subHours(6),
    'delivery_date'          => now(),
    'delivery_type'          => 'Normal Vaginal Delivery',
    'attending_doctor_id'    => $doctor ? $doctor->id : null,
    'episiotomy'             => true,
    'perineal_tear'          => '2nd Degree',
    'blood_loss_ml'          => 250,
    'placenta_delivery_mode' => 'Spontaneous',
    'placenta_complete'      => true,
    'delivery_status'        => 'successful',
    'charges'                => 450.00,
    'created_by'             => $adminUser ? $adminUser->id : null,
]);
$maternity->update(['status' => 'delivered']);
echo " - Created Delivery Record: {$delivery->delivery_number} (ID: {$delivery->id}, Charges: \${$delivery->charges})\n";

// D. Create Newborn Record with auto patient creation
$newPatient = Patient::create([
    'first_name' => 'Baby Boy',
    'last_name' => $mother->last_name,
    'gender' => 'male',
    'dob' => now()->toDateString(),
    'medical_history' => 'Newborn of ' . $mother->full_name . ' (Delivery #' . $delivery->delivery_number . ')'
]);

$newborn = MaternityNewborn::create([
    'newborn_number'           => MaternityNewborn::generateNewbornNumber(),
    'delivery_id'              => $delivery->id,
    'maternity_id'             => $maternity->id,
    'mother_id'                => $mother->id,
    'patient_id'               => $newPatient->id,
    'baby_name'                => 'Baby Boy ' . $mother->last_name,
    'gender'                   => 'male',
    'birth_date_time'          => now(),
    'birth_weight_kg'          => 3.45,
    'birth_length_cm'          => 51.0,
    'head_circumference_cm'    => 35.0,
    'apgar_score_1min'         => 9,
    'apgar_score_5min'         => 10,
    'apgar_score_10min'        => 10,
    'gestational_age_at_birth' => 39.2,
    'cry_status'               => 'Immediate Vigorous',
    'resuscitation_done'       => false,
    'health_status'            => 'healthy',
    'vaccines_given'           => 'BCG, OPV-0, Hepatitis B',
    'created_by'               => $adminUser ? $adminUser->id : null,
]);
echo " - Created Newborn Record: {$newborn->newborn_number} (ID: {$newborn->id}, Linked Patient: P-{$newPatient->id}, APGAR: {$newborn->apgar_score_1min}/{$newborn->apgar_score_5min}/{$newborn->apgar_score_10min})\n";

// 4. Test Billing Integration
echo "\n4. Testing Billing Integration (BillController::getAppointmentServices):\n";
$billCtrl = new App\Http\Controllers\BillController();
$req = new Illuminate\Http\Request(['patient_id' => $mother->id]);
$resp = $billCtrl->getAppointmentServices($req);
$services = $resp->getData(true)['services'] ?? [];

$foundAnc = false;
$foundDelivery = false;
foreach ($services as $s) {
    if ($s['type'] === 'anc_visit' && $s['id'] == $anc->id) {
        $foundAnc = true;
        echo " - Found ANC Service: [{$s['name']}] Cost: \${$s['cost']} (is_billed: " . ($s['is_billed'] ? 'true' : 'false') . ", default_checked: " . ($s['default_checked'] ? 'true' : 'false') . ")\n";
    }
    if ($s['type'] === 'delivery' && $s['id'] == $delivery->id) {
        $foundDelivery = true;
        echo " - Found Delivery Service: [{$s['name']}] Cost: \${$s['cost']} (is_billed: " . ($s['is_billed'] ? 'true' : 'false') . ", default_checked: " . ($s['default_checked'] ? 'true' : 'false') . ")\n";
    }
}

if ($foundAnc && $foundDelivery) {
    echo " ===> BILLING INTEGRATION FULLY FUNCTIONAL!\n";
} else {
    echo " ===> ERROR: Maternity services not properly detected in BillController.\n";
}

// 5. Test Blade View Compilation
echo "\n5. Testing View Rendering:\n";
$adminUser = User::where('role', 'super_admin')->orWhere('role', 'admin')->first() ?: User::first();
Auth::login($adminUser);

$viewNames = [
    'maternity.dashboard' => [
        'stats' => ['active_pregnancies' => 1, 'deliveries_this_month' => 1, 'anc_this_month' => 1, 'newborns_this_month' => 1, 'total_mothers' => 1, 'high_risk' => 0],
        'recentAnc' => MaternityAncVisit::with(['patient', 'staff'])->take(5)->get(),
        'recentDeliveries' => MaternityDelivery::with(['patient', 'attendingDoctor'])->take(5)->get(),
        'recentNewborns' => MaternityNewborn::with(['mother'])->take(5)->get(),
        'activePregnancies' => Maternity::with(['patient'])->take(5)->get(),
    ],
    'maternity.mothers.index' => [
        'maternities' => Maternity::with(['patient'])->paginate(20)
    ],
    'maternity.mothers.show' => [
        'maternity' => $maternity->load(['patient', 'ancVisits', 'deliveries', 'newborns', 'attendingDoctor', 'attendingMidwife'])
    ],
    'maternity.anc.index' => [
        'visits' => MaternityAncVisit::with(['patient', 'maternity'])->paginate(20)
    ],
    'maternity.anc.show' => [
        'ancVisit' => $anc->load(['patient', 'maternity', 'staff', 'midwife', 'bill'])
    ],
    'maternity.deliveries.index' => [
        'deliveries' => MaternityDelivery::with(['patient', 'maternity', 'newborns'])->paginate(20),
        'deliveryTypes' => ['Normal Vaginal Delivery', 'Caesarean Section']
    ],
    'maternity.deliveries.show' => [
        'delivery' => $delivery->load(['patient', 'maternity', 'newborns.patient', 'attendingDoctor', 'attendingMidwife'])
    ],
    'maternity.newborns.index' => [
        'newborns' => MaternityNewborn::with(['mother', 'delivery'])->paginate(20)
    ],
    'maternity.newborns.show' => [
        'newborn' => $newborn->load(['mother', 'delivery', 'patient'])
    ],
    'maternity.reports' => [
        'maternities' => Maternity::with(['patient'])->get(),
        'ancVisits' => MaternityAncVisit::with(['patient'])->get(),
        'deliveries' => MaternityDelivery::with(['patient'])->get(),
        'newborns' => MaternityNewborn::with(['mother'])->get(),
        'dateFrom' => now()->startOfMonth()->toDateString(),
        'dateTo' => now()->endOfMonth()->toDateString(),
        'deliverySummary' => ['Normal Vaginal Delivery' => 1, 'Caesarean Section' => 0]
    ]
];

foreach ($viewNames as $name => $data) {
    try {
        $rendered = view($name, $data)->render();
        echo " - View [$name]: RENDER OK (" . strlen($rendered) . " bytes)\n";
    } catch (\Throwable $e) {
        echo " - View [$name]: FAILED -> " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    }
}

echo "\n=== ALL VERIFICATIONS COMPLETE ===\n";

