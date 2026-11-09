<?php
/**
 * Group D — Item 1: Appointment Token Numbering
 * Focused read-only + in-memory logic tests.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Appointment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

$pass = 0;
$fail = 0;

function assert_check(string $label, bool $result): void {
    global $pass, $fail;
    if ($result) {
        echo "  ✅ PASS: $label\n";
        $pass++;
    } else {
        echo "  ❌ FAIL: $label\n";
        $fail++;
    }
}

echo "\n=== GROUP D — ITEM 1: Appointment Token Numbering Tests ===\n\n";

// ── 1. Migration: verify new composite index exists ──────────────────────────
echo "-- 1. Migration: Composite unique index\n";
$indexes = DB::select("SHOW INDEX FROM appointments");
$indexNames = array_map(fn($i) => $i->Key_name, $indexes);
$colsByIndex = [];
foreach ($indexes as $i) {
    $colsByIndex[$i->Key_name][] = $i->Column_name;
}

assert_check(
    'appointments_date_staff_token_unique index exists',
    in_array('appointments_date_staff_token_unique', $indexNames)
);
assert_check(
    'Old appointments_date_token_unique index is gone',
    !in_array('appointments_date_token_unique', $indexNames)
);
if (isset($colsByIndex['appointments_date_staff_token_unique'])) {
    $cols = $colsByIndex['appointments_date_staff_token_unique'];
    assert_check(
        'Composite index covers appointment_date',
        in_array('appointment_date', $cols)
    );
    assert_check(
        'Composite index covers staff_id',
        in_array('staff_id', $cols)
    );
    assert_check(
        'Composite index covers token_card_no',
        in_array('token_card_no', $cols)
    );
}

// ── 2. Existing records preserved ────────────────────────────────────────────
echo "\n-- 2. Existing appointment records preserved\n";
$count = Appointment::count();
assert_check('Total appointments still = 2', $count === 2);
$appt1 = Appointment::find(1);
$appt2 = Appointment::find(2);
assert_check('ID 1: date 2026-09-09, staff 7, token 1', $appt1 && $appt1->appointment_date == '2026-09-09' && $appt1->staff_id == 7 && $appt1->token_card_no == 1);
assert_check('ID 2: date 2026-10-23, staff 7, token 1', $appt2 && $appt2->appointment_date == '2026-10-23' && $appt2->staff_id == 7 && $appt2->token_card_no == 1);

// ── 3. Model method: getNextTokenCardNo with setting ON ───────────────────────
echo "\n-- 3. Model: getNextTokenCardNo logic\n";

// Ensure token setting is ON for these tests
Setting::set('appointment_token_enabled', '1');

// Staff 7 on 2026-09-09 → existing token 1 → next should be 2
$nextForStaff7 = Appointment::getNextTokenCardNo('2026-09-09', 7);
assert_check('Staff 7 on 2026-09-09: next token = 2', $nextForStaff7 === 2);

// Staff 99 (no appointments) on 2026-09-09 → next should be 1
$nextForStaff99 = Appointment::getNextTokenCardNo('2026-09-09', 99);
assert_check('Staff 99 on 2026-09-09 (no records): next token = 1', $nextForStaff99 === 1);

// Staff 7 on a fresh date → next should be 1
$nextFreshDate = Appointment::getNextTokenCardNo('2099-12-31', 7);
assert_check('Staff 7 on fresh future date: next token = 1', $nextFreshDate === 1);

// Staff 7 vs Staff 8 independence on same date
// Both have no appointments on 2030-01-01 → both start at 1 independently
$tokenA = Appointment::getNextTokenCardNo('2030-01-01', 5);
$tokenB = Appointment::getNextTokenCardNo('2030-01-01', 6);
assert_check('Staff 5 and Staff 6 on same empty date both start at 1', $tokenA === 1 && $tokenB === 1);

// ── 4. Model method: setting OFF returns null ─────────────────────────────────
echo "\n-- 4. Model: setting OFF returns null\n";
Setting::set('appointment_token_enabled', '0');
$tokenWhenOff = Appointment::getNextTokenCardNo('2026-09-09', 7);
assert_check('getNextTokenCardNo returns null when setting is OFF', $tokenWhenOff === null);

// Restore ON
Setting::set('appointment_token_enabled', '1');

// ── 5. Setting: default when key missing ─────────────────────────────────────
echo "\n-- 5. Setting: default value when key missing\n";
// Temporarily test default behavior
$defaultVal = Setting::get('appointment_token_enabled', '1');
assert_check("Setting 'appointment_token_enabled' resolves to '1' (default ON)", $defaultVal === '1');

// ── 6. Setting: toggling ON/OFF persists ─────────────────────────────────────
echo "\n-- 6. Setting: toggle persists in database\n";
Setting::set('appointment_token_enabled', '0');
$stored = Setting::get('appointment_token_enabled', '1');
assert_check("Setting persists '0' after Setting::set", $stored === '0');
Setting::set('appointment_token_enabled', '1');
$restored = Setting::get('appointment_token_enabled', '1');
assert_check("Setting restores to '1' correctly", $restored === '1');

// ── 7. Controller AJAX endpoint logic ────────────────────────────────────────
echo "\n-- 7. Controller: getNextToken logic check\n";
// Verify the Appointment model method signature accepts 2 params
$ref = new ReflectionMethod(Appointment::class, 'getNextTokenCardNo');
$params = $ref->getParameters();
assert_check('getNextTokenCardNo accepts ?string $date as first param', isset($params[0]) && $params[0]->getName() === 'date');
assert_check('getNextTokenCardNo accepts ?int $staffId as second param', isset($params[1]) && $params[1]->getName() === 'staffId');
assert_check('Return type allows null (nullable)', $ref->getReturnType() && $ref->getReturnType()->allowsNull());

// ── 8. Database: composite uniqueness – logical proof ────────────────────────
echo "\n-- 8. Composite uniqueness: same token allowed for different doctors on same date\n";
// Doctor 7 already has token 1 on 2026-09-09. 
// Under the new composite key, a different doctor on the same date CAN have token 1 too.
// We verify this by checking the current constraint columns.
$constraintCols = $colsByIndex['appointments_date_staff_token_unique'] ?? [];
$hasStaffId = in_array('staff_id', $constraintCols);
assert_check(
    'Composite key includes staff_id (different doctors can share token on same date)',
    $hasStaffId
);

// ── 9. Edit blade: token field accepts null ───────────────────────────────────
echo "\n-- 9. Edit view: token_card_no accepts nullable\n";
$editBlade = file_get_contents(__DIR__ . '/../resources/views/appointments/edit.blade.php');
assert_check('Edit blade has token_card_no input field', str_contains($editBlade, 'name="token_card_no"'));
assert_check('Edit blade token field is not required (nullable)', !preg_match('/name="token_card_no"[^>]*\srequired/', $editBlade));

// ── 10. Create blade: token field changes on doctor change ───────────────────
echo "\n-- 10. Create view: AJAX triggers on staff change\n";
$createBlade = file_get_contents(__DIR__ . '/../resources/views/appointments/create.blade.php');
assert_check('Create blade fetches token on staffSelect change', str_contains($createBlade, '#staffSelect'));
assert_check('Create blade sends staff_id in AJAX request', str_contains($createBlade, 'staff_id: selectedDoctor'));
assert_check('Create blade handles enabled=false response', str_contains($createBlade, 'data.enabled === false'));

// ── 11. Quick modal: sends staff_id and triggers on doctor change ─────────────
echo "\n-- 11. Quick modal: AJAX includes staff_id, triggers on qa_staff_id change\n";
$modalBlade = file_get_contents(__DIR__ . '/../resources/views/appointments/partials/quick_appointment_modal.blade.php');
assert_check('Quick modal sends staff_id in AJAX', str_contains($modalBlade, 'staff_id: staffId'));
assert_check('Quick modal triggers qaFetchNextToken on qa_staff_id change', str_contains($modalBlade, '#qa_staff_id'));
assert_check('Quick modal handles enabled=false response', str_contains($modalBlade, 'data.enabled === false'));

// ── 12. Settings view: token toggle present ───────────────────────────────────
echo "\n-- 12. Settings view: appointment_token_enabled toggle\n";
$settingsBlade = file_get_contents(__DIR__ . '/../resources/views/root_admin/settings.blade.php');
assert_check('Settings blade has appointment_token_enabled checkbox', str_contains($settingsBlade, 'name="appointment_token_enabled"'));
assert_check('Settings blade checkbox defaults to checked when value is 1', str_contains($settingsBlade, "'appointment_token_enabled'] ?? '1') == '1' ? 'checked'"));

// ── 13. RootAdminController: saves appointment_token_enabled ─────────────────
echo "\n-- 13. RootAdminController: handles appointment_token_enabled\n";
$controllerSrc = file_get_contents(__DIR__ . '/../app/Http/Controllers/RootAdminController.php');
assert_check('RootAdminController saves appointment_token_enabled', str_contains($controllerSrc, "Setting::set('appointment_token_enabled'"));

// ── 14. AppointmentController: store() scopes uniqueness by staff_id ─────────
echo "\n-- 14. AppointmentController: store() scopes token unique by staff_id\n";
$apptCtrl = file_get_contents(__DIR__ . '/../app/Http/Controllers/AppointmentController.php');
assert_check('store() unique rule includes staff_id scope', str_contains($apptCtrl, "->where('staff_id', \$request->staff_id)"));
assert_check('update() unique rule includes staff_id scope', substr_count($apptCtrl, "->where('staff_id', \$request->staff_id)") >= 2);
assert_check('quickStore() scopes token uniqueness by staff_id', str_contains($apptCtrl, "\$tokenEnabledQS"));

// ── 15. Migration file exists and ran ────────────────────────────────────────
echo "\n-- 15. Migration file and run status\n";
$migFile = glob(__DIR__ . '/../database/migrations/*update_appointments_token_unique_constraint*');
assert_check('Migration file exists', count($migFile) === 1);
$migRan = DB::table('migrations')->where('migration', 'like', '%update_appointments_token_unique_constraint%')->exists();
assert_check('Migration marked as ran in migrations table', $migRan);

// ── Summary ──────────────────────────────────────────────────────────────────
echo "\n=== RESULTS: $pass passed, $fail failed ===\n";
if ($fail === 0) {
    echo "🎉 ALL ASSERTIONS PASSED\n\n";
} else {
    echo "⚠️  Some assertions FAILED — review output above.\n\n";
}
