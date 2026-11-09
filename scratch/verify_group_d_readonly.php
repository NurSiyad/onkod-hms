<?php
/**
 * Group D — Item 1: Independent Verification Read-Only DB Audit
 * STRICT READ-ONLY. No writes, no mutations, no setting changes.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Appointment;
use App\Models\Setting;

echo "\n=== GROUP D ITEM 1 — INDEPENDENT VERIFICATION (READ-ONLY DB CHECKS) ===\n\n";

// ── 1. Schema: current indexes ────────────────────────────────────────────────
echo "-- SCHEMA: Indexes on appointments table\n";
$indexes = DB::select("SHOW INDEX FROM appointments");
$byName  = [];
foreach ($indexes as $idx) {
    $byName[$idx->Key_name][] = $idx->Column_name;
}

echo "Index names present:\n";
foreach ($byName as $name => $cols) {
    echo "  $name: (" . implode(', ', $cols) . ") Non_unique=" . ($indexes[array_search($name, array_column($indexes, 'Key_name'))]->Non_unique) . "\n";
}

// Specific checks
$newIndex    = isset($byName['appointments_date_staff_token_unique']);
$oldIndex    = isset($byName['appointments_date_token_unique']);
$newCols     = $byName['appointments_date_staff_token_unique'] ?? [];
echo "\nNew composite index exists: " . ($newIndex ? 'YES' : 'NO') . "\n";
echo "Old index removed: "           . ($oldIndex ? 'STILL EXISTS — PROBLEM' : 'YES — GONE') . "\n";
echo "New index columns: [" . implode(', ', $newCols) . "]\n";
echo "Covers (appointment_date, staff_id, token_card_no): " .
    (in_array('appointment_date', $newCols) && in_array('staff_id', $newCols) && in_array('token_card_no', $newCols) ? 'YES' : 'NO') . "\n";

// ── 2. Migration log ──────────────────────────────────────────────────────────
echo "\n-- MIGRATIONS: Run status\n";
$migRows = DB::table('migrations')
    ->where('migration', 'like', '%token_unique%')
    ->orderBy('batch')
    ->get(['migration', 'batch']);
foreach ($migRows as $m) {
    echo "  Batch {$m->batch}: {$m->migration}\n";
}
echo "  Token-related migrations found: " . $migRows->count() . "\n";

// ── 3. Existing records ───────────────────────────────────────────────────────
echo "\n-- EXISTING RECORDS: Appointments\n";
$rows = DB::table('appointments')->get(['id','appointment_date','staff_id','token_card_no','status']);
echo "  Total rows: " . $rows->count() . "\n";
foreach ($rows as $r) {
    echo "  ID={$r->id} date={$r->appointment_date} staff={$r->staff_id} token=" .
         (is_null($r->token_card_no) ? 'NULL' : $r->token_card_no) .
         " status={$r->status}\n";
}

// ── 4. Duplicate check: (date, staff_id, non-null token) ─────────────────────
echo "\n-- DUPLICATE CHECK: No two rows share (date, staff_id, token) where token IS NOT NULL\n";
$dupes = DB::select("
    SELECT appointment_date, staff_id, token_card_no, COUNT(*) as cnt
    FROM appointments
    WHERE token_card_no IS NOT NULL
    GROUP BY appointment_date, staff_id, token_card_no
    HAVING cnt > 1
");
echo "  Duplicate (date, staff_id, token) groups: " . count($dupes) . "\n";
if (count($dupes) > 0) {
    foreach ($dupes as $d) {
        echo "  DUPLICATE: date={$d->appointment_date} staff={$d->staff_id} token={$d->token_card_no} count={$d->cnt}\n";
    }
}

// ── 5. NULL token compatibility with composite unique index ───────────────────
echo "\n-- NULL COMPATIBILITY: Multiple NULLs allowed per (date, staff_id)?\n";
// MariaDB allows multiple NULLs in a unique index per SQL standard
// Verify the column is actually nullable
$columns = DB::select("SHOW COLUMNS FROM appointments LIKE 'token_card_no'");
$col = $columns[0] ?? null;
if ($col) {
    echo "  token_card_no: Type={$col->Type} Null={$col->Null} Default=" . ($col->Default ?? 'NULL') . "\n";
    echo "  Nullable: " . ($col->Null === 'YES' ? 'YES — multiple NULLs allowed by MariaDB' : 'NO — PROBLEM') . "\n";
}

// ── 6. Setting current value ──────────────────────────────────────────────────
echo "\n-- SETTINGS: appointment_token_enabled current value\n";
$settingRow = DB::table('settings')->where('key', 'appointment_token_enabled')->first();
if ($settingRow) {
    echo "  DB value: '{$settingRow->value}'\n";
} else {
    echo "  Not in DB — will use default '1' (ON)\n";
}

// Verify via model
$viaModel = Setting::get('appointment_token_enabled', '1');
echo "  Via Setting::get (with default '1'): '$viaModel'\n";

// ── 7. getNextTokenCardNo: logic trace ────────────────────────────────────────
echo "\n-- MODEL: Token generation sequence trace (READ-ONLY)\n";
// Staff 7 has token 1 on 2026-09-09
$max1 = DB::table('appointments')
    ->where('appointment_date', '2026-09-09')
    ->where('staff_id', 7)
    ->max('token_card_no');
echo "  MAX token for staff=7 on 2026-09-09: " . ($max1 ?? 'NULL/0') . " → next would be " . ($max1 ? $max1+1 : 1) . "\n";

// Staff 999 on same date (no records) → should start at 1
$max2 = DB::table('appointments')
    ->where('appointment_date', '2026-09-09')
    ->where('staff_id', 999)
    ->max('token_card_no');
echo "  MAX token for staff=999 on 2026-09-09: " . ($max2 ?? 'NULL/0') . " → next would be " . ($max2 ? $max2+1 : 1) . "\n";

// Staff 7 on 2026-10-23 (token=1) → next would be 2
$max3 = DB::table('appointments')
    ->where('appointment_date', '2026-10-23')
    ->where('staff_id', 7)
    ->max('token_card_no');
echo "  MAX token for staff=7 on 2026-10-23: " . ($max3 ?? 'NULL/0') . " → next would be " . ($max3 ? $max3+1 : 1) . "\n";

// Fresh date for any doctor → starts at 1
$max4 = DB::table('appointments')
    ->where('appointment_date', '2030-01-01')
    ->max('token_card_no');
echo "  MAX token on fresh date 2030-01-01 (any doctor): " . ($max4 ?? 'NULL/0') . " → next would be " . ($max4 ? $max4+1 : 1) . "\n";

echo "\n=== READ-ONLY DB AUDIT COMPLETE ===\n";
