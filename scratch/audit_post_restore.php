<?php
/**
 * HMS POST-RESTORE AUDIT SCRIPT
 * Phase 1 & 2 — Full Schema / Permission / Data Audit
 * Safe read-only. Makes zero database changes.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "========================================================================\n";
echo " HMS POST-RESTORE AUDIT REPORT\n";
echo " Date: " . date('Y-m-d H:i:s') . "\n";
echo "========================================================================\n\n";

$issues = [];

function tableExists(string $t): bool { return Schema::hasTable($t); }
function colExists(string $t, string $c): bool { return Schema::hasColumn($t, $c); }
function indexExists(string $t, string $idx): bool {
    try {
        $rows = DB::select("SHOW INDEX FROM `{$t}` WHERE Key_name = ?", [$idx]);
        return count($rows) > 0;
    } catch (\Throwable $e) { return false; }
}
function permExists(string $slug): bool {
    return DB::table('permissions')->where('slug', $slug)->exists();
}
function rolePermExists(string $role, string $perm): bool {
    $r = DB::table('roles')->where('slug', $role)->first();
    $p = DB::table('permissions')->where('slug', $perm)->first();
    if (!$r || !$p) return false;
    return DB::table('role_permission')
              ->where('role_id', $r->id)
              ->where('permission_id', $p->id)
              ->exists();
}

// ─────────────────────────────────────────────────────────────────────────────
echo "--- GROUP 10: users.default_landing_page COLUMN ---\n";
$col = colExists('users', 'default_landing_page');
echo ($col ? "[OK] " : "[MISSING] ") . "users.default_landing_page column\n";
if (!$col) $issues[] = ['type'=>'column','table'=>'users','column'=>'default_landing_page'];

// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- GROUP 13: LAB & RADIOLOGY PAYMENT STATUS PERMISSIONS ---\n";
$g13perms = ['lab_reports.payment_status', 'radiology.payment_status'];
foreach ($g13perms as $p) {
    $cnt = DB::table('permissions')->where('slug', $p)->count();
    echo ($cnt === 1 ? "[OK] " : ($cnt === 0 ? "[MISSING] " : "[DUPLICATE x{$cnt}] ")) . "Permission: {$p}\n";
    if ($cnt === 0) $issues[] = ['type'=>'permission','slug'=>$p];
    if ($cnt > 1)  $issues[] = ['type'=>'duplicate_permission','slug'=>$p,'count'=>$cnt];
}
// Role mappings for G13
$g13roles = ['root_admin','super_admin','admin'];
foreach ($g13perms as $p) {
    foreach ($g13roles as $r) {
        $ok = rolePermExists($r, $p);
        echo ($ok ? "[OK] " : "[MISSING] ") . "  role_permission: {$r} → {$p}\n";
        if (!$ok) $issues[] = ['type'=>'role_permission','role'=>$r,'permission'=>$p];
    }
}

// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- GROUP 14: medication_schedules TABLE ---\n";
if (!tableExists('medication_schedules')) {
    echo "[MISSING] TABLE: medication_schedules\n";
    $issues[] = ['type'=>'table','table'=>'medication_schedules'];
} else {
    echo "[OK] TABLE: medication_schedules\n";
    $cols = ['id','prescription_id','patient_id','admission_id','medicine_id','medicine_name',
             'dose','route','frequency','scheduled_times','start_date','end_date',
             'status','instructions','created_by','created_at','updated_at'];
    foreach ($cols as $c) {
        $ok = colExists('medication_schedules', $c);
        echo ($ok ? "[OK] " : "[MISSING] ") . "  column: {$c}\n";
        if (!$ok) $issues[] = ['type'=>'column','table'=>'medication_schedules','column'=>$c];
    }
}

echo "\n--- GROUP 14: medication_administrations TABLE ---\n";
if (!tableExists('medication_administrations')) {
    echo "[MISSING] TABLE: medication_administrations\n";
    $issues[] = ['type'=>'table','table'=>'medication_administrations'];
} else {
    echo "[OK] TABLE: medication_administrations\n";
    $cols = ['id','medication_schedule_id','patient_id','admission_id','scheduled_at',
             'administered_at','status','administered_by','remarks','created_at','updated_at'];
    foreach ($cols as $c) {
        $ok = colExists('medication_administrations', $c);
        echo ($ok ? "[OK] " : "[MISSING] ") . "  column: {$c}\n";
        if (!$ok) $issues[] = ['type'=>'column','table'=>'medication_administrations','column'=>$c];
    }
    // Check unique constraint
    $uk = indexExists('medication_administrations', 'uq_schedule_slot');
    echo ($uk ? "[OK] " : "[MISSING] ") . "  UNIQUE KEY: uq_schedule_slot\n";
    if (!$uk) $issues[] = ['type'=>'unique_key','table'=>'medication_administrations','key'=>'uq_schedule_slot'];
}

echo "\n--- GROUP 14: NURSING MAR PERMISSIONS ---\n";
$marPerms = [
    'nursing_mar.view','nursing_mar.schedule','nursing_mar.administer',
    'nursing_mar.history','nursing_mar.discontinue',
];
foreach ($marPerms as $p) {
    $cnt = DB::table('permissions')->where('slug', $p)->count();
    echo ($cnt === 1 ? "[OK] " : ($cnt === 0 ? "[MISSING] " : "[DUPLICATE x{$cnt}] ")) . "Permission: {$p}\n";
    if ($cnt === 0) $issues[] = ['type'=>'permission','slug'=>$p];
    if ($cnt > 1)  $issues[] = ['type'=>'duplicate_permission','slug'=>$p,'count'=>$cnt];
}
// Role mappings for MAR
$marRoleMap = [
    'root_admin'  => $marPerms,
    'super_admin' => $marPerms,
    'admin'       => $marPerms,
    'doctor'      => ['nursing_mar.view','nursing_mar.schedule','nursing_mar.history','nursing_mar.discontinue'],
    'nurse'       => ['nursing_mar.view','nursing_mar.schedule','nursing_mar.administer','nursing_mar.history'],
];
foreach ($marRoleMap as $role => $perms) {
    foreach ($perms as $perm) {
        $ok = rolePermExists($role, $perm);
        echo ($ok ? "[OK] " : "[MISSING] ") . "  role_permission: {$role} → {$perm}\n";
        if (!$ok) $issues[] = ['type'=>'role_permission','role'=>$role,'permission'=>$perm];
    }
}

// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- EXISTING DATA PROTECTION AUDIT ---\n";
$tables = [
    'patients','appointments','admissions','bills','payments',
    'medicines','users','roles','prescriptions','nursing_notes',
];
foreach ($tables as $t) {
    if (tableExists($t)) {
        $cnt = DB::table($t)->count();
        echo "[OK] {$t}: {$cnt} rows preserved\n";
    } else {
        echo "[MISSING] Table {$t} does not exist!\n";
    }
}

// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- GL ACCOUNTING INTEGRITY ---\n";
if (tableExists('erp_journal_lines')) {
    $dr = DB::table('erp_journal_lines')->sum('debit');
    $cr = DB::table('erp_journal_lines')->sum('credit');
    $diff = abs($dr - $cr);
    echo "Total Debits:  " . number_format($dr, 2) . "\n";
    echo "Total Credits: " . number_format($cr, 2) . "\n";
    if ($diff < 0.01) {
        echo "[OK] GL BALANCED (diff=" . number_format($diff, 4) . ")\n";
    } else {
        echo "[WARNING] GL OUT OF BALANCE (diff=" . number_format($diff, 4) . ")\n";
    }
}

// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- SUMMARY ---\n";
echo "Total issues found: " . count($issues) . "\n";
if (empty($issues)) {
    echo ">>> DATABASE IS ALREADY IN SYNC — NOTHING TO REPAIR <<<\n";
} else {
    echo "\nIssues requiring repair:\n";
    foreach ($issues as $i => $issue) {
        echo "  " . ($i+1) . ". " . json_encode($issue) . "\n";
    }
}
echo "\n";
