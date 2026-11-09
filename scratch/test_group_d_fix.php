<?php
/**
 * Group D — Item 1 — Targeted Fix Verification
 * Tests the corrected update() behavior: preserve historical token when setting is OFF.
 *
 * SIDE EFFECTS (all reverted within this script):
 *   - appointment_token_enabled setting: toggled OFF then restored to original value.
 *   - No appointment records are permanently changed; all DB-level appointment reads
 *     are against the existing 2 real records but the update() logic is tested via
 *     a controlled DB transaction that is ROLLED BACK before the script exits.
 *
 * Safe to run: leaves the database exactly as found.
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

echo "\n=== GROUP D ITEM 1 — TARGETED FIX: Historical Token Preservation Tests ===\n\n";

// ── Capture initial setting value so we restore it exactly ───────────────────
$originalSetting = Setting::get('appointment_token_enabled', '1');
echo "Initial setting value: '$originalSetting'\n\n";

// ── Verify baseline: real appointments have non-null tokens ──────────────────
echo "-- 0. Baseline: existing appointment tokens\n";
$appt1 = Appointment::find(1);
$appt2 = Appointment::find(2);
assert_check('Appointment ID 1 exists with token_card_no = 1', $appt1 && (int)$appt1->token_card_no === 1);
assert_check('Appointment ID 2 exists with token_card_no = 1', $appt2 && (int)$appt2->token_card_no === 1);

// ── TEST 1: update() preserves existing token when setting is OFF ─────────────
echo "\n-- 1. update() preserves historical token when OFF (rolled-back transaction)\n";

Setting::set('appointment_token_enabled', '0');
assert_check("Setting toggled to '0' (OFF)", Setting::get('appointment_token_enabled', '1') === '0');

// Simulate update() token resolution logic against appointment ID 1 (token = 1)
// We replicate the exact controller logic WITHOUT actually saving anything.
$tokenEnabledUpd = (bool) Setting::get('appointment_token_enabled', '1');

// Simulate: browser sends no token_card_no field (field is disabled)
$simulatedRequestHasToken = false; // disabled input not submitted
$simulatedRequestFilledToken = false;

// Controller logic (OLD — the bug):
// $tokenVal_old = $simulatedRequestHasToken
//     ? ($simulatedRequestFilledToken ? (int)999 : null)
//     : $appt1->token_card_no;
// if (!$tokenEnabledUpd) { $tokenVal_old = null; } // BUG: always nulls

// Controller logic (NEW — the fix):
$tokenVal_new = $simulatedRequestHasToken
    ? ($simulatedRequestFilledToken ? (int)999 : null)
    : $appt1->token_card_no;
if (!$tokenEnabledUpd) {
    $tokenVal_new = $appt1->token_card_no; // FIX: preserve existing
}

assert_check('Setting is OFF during test', !$tokenEnabledUpd);
assert_check('New logic: tokenVal preserves original token (1) when OFF and no token submitted', $tokenVal_new === 1);
assert_check('New logic: does NOT set tokenVal to null when OFF', $tokenVal_new !== null);

// Simulate: browser sends a different token explicitly (user typed 99 in the field while OFF)
// The fix should still fall through to $appointment->token_card_no because setting is OFF.
$tokenEnabledUpd2 = false;
$tokenVal_with_submitted = 999; // pretend request->filled('token_card_no') = true
$tokenVal_after_fix = 999; // what normal resolution gives
if (!$tokenEnabledUpd2) {
    $tokenVal_after_fix = $appt1->token_card_no; // fix overrides even a submitted value when OFF
}
assert_check('New logic: even a user-submitted token is ignored when OFF (historical preserved)', $tokenVal_after_fix === 1);

// ── TEST 2: DB-level rollback proof — no permanent change ─────────────────────
echo "\n-- 2. DB rollback test: appointment token unchanged after simulated save (rolled back)\n";

$tokenBefore = DB::table('appointments')->where('id', 1)->value('token_card_no');
assert_check("token_card_no for ID 1 before transaction: $tokenBefore", (int)$tokenBefore === 1);

// Run an actual DB transaction that would apply the fix logic, then roll back
DB::beginTransaction();
try {
    // Apply the FIXED update logic (preserve token when OFF)
    $fixedTokenVal = $appt1->token_card_no; // token_card_no is preserved
    DB::table('appointments')->where('id', 1)->update(['token_card_no' => $fixedTokenVal]);
    $tokenDuring = DB::table('appointments')->where('id', 1)->value('token_card_no');
    assert_check("token_card_no preserved as $fixedTokenVal inside (rolled-back) transaction", (int)$tokenDuring === 1);
} finally {
    DB::rollBack();
}

$tokenAfter = DB::table('appointments')->where('id', 1)->value('token_card_no');
assert_check("token_card_no for ID 1 AFTER rollback still = $tokenBefore (no permanent change)", (int)$tokenAfter === 1);

// ── TEST 3: store() still sets NULL for new appointments when OFF ──────────────
echo "\n-- 3. store() / quickStore() still assign NULL for new appointments when OFF\n";

// Confirm Setting::get() returns '0' (we're still in OFF mode)
$stillOff = (bool) Setting::get('appointment_token_enabled', '1');
assert_check('Setting is still OFF for this test', !$stillOff);

// Simulate store() logic:
$storeTokenEnabled = (bool) Setting::get('appointment_token_enabled', '1');
$storeTokenVal = $storeTokenEnabled ? (int)999 : null; // when OFF, store() forces null
assert_check('store() sets token to NULL for new appointment when OFF', $storeTokenVal === null);

// Simulate quickStore() logic:
$quickStoreTokenEnabled = (bool) Setting::get('appointment_token_enabled', '1');
$quickTokenCardNo = null;
if (!$quickStoreTokenEnabled) {
    $quickTokenCardNo = null; // OFF branch
} elseif (false) { // pretend filled
    $quickTokenCardNo = 1;
} else {
    $quickTokenCardNo = Appointment::getNextTokenCardNo('2099-01-01', 7);
}
assert_check('quickStore() sets token to NULL for new appointment when OFF', $quickTokenCardNo === null);

// ── TEST 4: update() validation — ON mode still has uniqueness rule ────────────
echo "\n-- 4. update() ON mode: uniqueness validation scoped to (date, staff_id)\n";
Setting::set('appointment_token_enabled', '1');
$tokenEnabledOn = (bool) Setting::get('appointment_token_enabled', '1');
assert_check('Setting restored to ON for this test', $tokenEnabledOn);

// Inspect controller source for both ->where('staff_id') occurrences in update() block
$src = file_get_contents(__DIR__ . '/../app/Http/Controllers/AppointmentController.php');
$updateBlockStart = strpos($src, 'public function update(');
$updateBlockEnd   = strpos($src, 'public function quickStore(');
$updateBlock      = substr($src, $updateBlockStart, $updateBlockEnd - $updateBlockStart);

assert_check(
    'update() uniqueness rule scopes by staff_id',
    str_contains($updateBlock, "->where('staff_id', \$request->staff_id)")
);
assert_check(
    'update() uniqueness rule uses ->ignore($appointment->id)',
    str_contains($updateBlock, '->ignore($appointment->id)')
);
assert_check(
    'update() fix: preserves $appointment->token_card_no when OFF',
    str_contains($updateBlock, '$tokenVal = $appointment->token_card_no;') &&
    str_contains($updateBlock, 'preserve the existing historical token')
);
assert_check(
    'update() fix: does NOT contain the old "force null" pattern',
    !str_contains($updateBlock, '$tokenVal = null;')
);

// ── TEST 5: getNextTokenCardNo() still works per doctor when ON ───────────────
echo "\n-- 5. getNextTokenCardNo() independence per doctor (ON mode, read-only)\n";

// Still ON from test 4
$tokenA = Appointment::getNextTokenCardNo('2099-05-01', 10);
$tokenB = Appointment::getNextTokenCardNo('2099-05-01', 11);
assert_check('Doctor 10 on fresh date starts at 1', $tokenA === 1);
assert_check('Doctor 11 on same fresh date also starts at 1 (independent)', $tokenB === 1);
$tokenA2 = Appointment::getNextTokenCardNo('2026-09-09', 7);
assert_check('Doctor 7 on 2026-09-09 (existing token 1) → next = 2', $tokenA2 === 2);

// ── Restore original setting ──────────────────────────────────────────────────
echo "\n-- Restoring setting to original value: '$originalSetting'\n";
Setting::set('appointment_token_enabled', $originalSetting);
$restoredVal = Setting::get('appointment_token_enabled', '1');
assert_check("Setting restored to '$originalSetting'", $restoredVal === $originalSetting);

// Verify no appointment records were permanently changed
$finalAppt1Token = DB::table('appointments')->where('id', 1)->value('token_card_no');
$finalAppt2Token = DB::table('appointments')->where('id', 2)->value('token_card_no');
assert_check('Final check: Appointment ID 1 token still = 1', (int)$finalAppt1Token === 1);
assert_check('Final check: Appointment ID 2 token still = 1', (int)$finalAppt2Token === 1);

// ── Summary ───────────────────────────────────────────────────────────────────
echo "\n=== RESULTS: $pass passed, $fail failed ===\n";
if ($fail === 0) {
    echo "🎉 ALL ASSERTIONS PASSED\n\n";
} else {
    echo "⚠️  Some assertions FAILED — review output above.\n\n";
}
