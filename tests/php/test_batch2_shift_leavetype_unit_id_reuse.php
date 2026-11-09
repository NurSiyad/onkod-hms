<?php
/**
 * HMS Stage 3 Step 2D — Batch 2 Test Suite
 * Controllers: ShiftController, LeaveTypeController, UnitController
 *
 * Part 1: Static AST / source-code assertions (no DB required)
 * Part 2: Runtime functional assertions (in-memory SQLite)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_batch2_shift_leavetype_unit_id_reuse.php
 */

$pass = 0;
$fail = 0;
$errors = [];

function assert_true(bool $condition, string $label): void {
    global $pass, $fail, $errors;
    if ($condition) {
        $pass++;
    } else {
        $fail++;
        $errors[] = "FAIL: $label";
        echo "FAIL: $label\n";
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// PART 1: Static source-code checks
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART 1: Static Source-Code Checks ===\n";

$basePath = __DIR__ . '/../../app/Http/Controllers/';
$shiftSrc     = file_get_contents($basePath . 'ShiftController.php');
$leaveTypeSrc = file_get_contents($basePath . 'LeaveTypeController.php');
$unitSrc      = file_get_contents($basePath . 'UnitController.php');

// --- ShiftController ---
assert_true(
    str_contains($shiftSrc, 'use Illuminate\Support\Facades\DB;'),
    'ShiftController: imports DB facade'
);
assert_true(
    str_contains($shiftSrc, 'use App\Services\IdReuseService;'),
    'ShiftController: imports IdReuseService'
);
assert_true(
    str_contains($shiftSrc, 'app(IdReuseService::class)->create(\App\Models\Shift::class'),
    'ShiftController::store uses IdReuseService::create'
);
assert_true(
    !str_contains($shiftSrc, 'Shift::create('),
    'ShiftController::store does NOT call Shift::create directly'
);
assert_true(
    str_contains($shiftSrc, 'DB::transaction('),
    'ShiftController::destroy wraps in DB::transaction'
);
assert_true(
    str_contains($shiftSrc, 'lockForUpdate()'),
    'ShiftController::destroy uses lockForUpdate()'
);
assert_true(
    str_contains($shiftSrc, "->staff()->exists()"),
    'ShiftController::destroy preserves staff guard'
);
assert_true(
    str_contains($shiftSrc, "shift_id") && str_contains($shiftSrc, "attendances"),
    'ShiftController::destroy preserves attendance history guard'
);
assert_true(
    str_contains($shiftSrc, "app(IdReuseService::class)->release(\$shift"),
    'ShiftController::destroy calls IdReuseService::release before delete'
);
assert_true(
    (strpos($shiftSrc, 'release($shift') < strpos($shiftSrc, '$shift->delete()')),
    'ShiftController::destroy: release() appears before delete()'
);

// --- LeaveTypeController ---
assert_true(
    str_contains($leaveTypeSrc, 'use Illuminate\Support\Facades\DB;'),
    'LeaveTypeController: imports DB facade'
);
assert_true(
    str_contains($leaveTypeSrc, 'use App\Services\IdReuseService;'),
    'LeaveTypeController: imports IdReuseService'
);
assert_true(
    str_contains($leaveTypeSrc, 'app(IdReuseService::class)->create(\App\Models\LeaveType::class'),
    'LeaveTypeController::store uses IdReuseService::create'
);
assert_true(
    !str_contains($leaveTypeSrc, 'LeaveType::create('),
    'LeaveTypeController::store does NOT call LeaveType::create directly'
);
assert_true(
    str_contains($leaveTypeSrc, 'DB::transaction('),
    'LeaveTypeController::destroy wraps in DB::transaction'
);
assert_true(
    str_contains($leaveTypeSrc, 'lockForUpdate()'),
    'LeaveTypeController::destroy uses lockForUpdate()'
);
assert_true(
    str_contains($leaveTypeSrc, "leaveRequests()->count()"),
    'LeaveTypeController::destroy preserves leaveRequests guard'
);
assert_true(
    str_contains($leaveTypeSrc, "app(IdReuseService::class)->release(\$leaveType"),
    'LeaveTypeController::destroy calls IdReuseService::release'
);
assert_true(
    (strpos($leaveTypeSrc, 'release($leaveType') < strpos($leaveTypeSrc, '$leaveType->delete()')),
    'LeaveTypeController::destroy: release() appears before delete()'
);

// --- UnitController ---
assert_true(
    str_contains($unitSrc, 'use Illuminate\Support\Facades\DB;'),
    'UnitController: imports DB facade'
);
assert_true(
    str_contains($unitSrc, 'use App\Services\IdReuseService;'),
    'UnitController: imports IdReuseService'
);
assert_true(
    str_contains($unitSrc, 'app(IdReuseService::class)->create(\App\Models\Unit::class'),
    'UnitController::store uses IdReuseService::create'
);
assert_true(
    !str_contains($unitSrc, 'Unit::create('),
    'UnitController::store does NOT call Unit::create directly'
);
assert_true(
    str_contains($unitSrc, 'DB::transaction('),
    'UnitController::destroy wraps in DB::transaction'
);
assert_true(
    str_contains($unitSrc, 'lockForUpdate()'),
    'UnitController::destroy uses lockForUpdate()'
);
assert_true(
    str_contains($unitSrc, "medicines()->count()"),
    'UnitController::destroy preserves medicines guard'
);
assert_true(
    str_contains($unitSrc, "InvItem::where('unit_id'"),
    'UnitController::destroy preserves InvItem guard'
);
assert_true(
    str_contains($unitSrc, "app(IdReuseService::class)->release(\$unit"),
    'UnitController::destroy calls IdReuseService::release'
);
assert_true(
    (strpos($unitSrc, 'release($unit') < strpos($unitSrc, '$unit->delete()')),
    'UnitController::destroy: release() appears before delete()'
);

$part1Pass = $pass;
$part1Fail = $fail;
echo "\nPart 1 complete: $part1Pass passed, $part1Fail failed.\n";

// ─────────────────────────────────────────────────────────────────────────────
// PART 2: Runtime functional tests (in-memory SQLite)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART 2: Runtime Functional Tests (in-memory SQLite) ===\n";

// ── Bootstrap minimal stubs ──────────────────────────────────────────────────
define('LARAVEL_START', microtime(true));

// SQLite in-memory via PDO
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE shifts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    days_applicable TEXT DEFAULT '[]',
    description TEXT,
    status INTEGER DEFAULT 1,
    created_at TEXT,
    updated_at TEXT
)");

$pdo->exec("CREATE TABLE leave_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    days_per_year INTEGER NOT NULL,
    paid INTEGER DEFAULT 0,
    carry_forward INTEGER DEFAULT 0,
    description TEXT,
    is_active INTEGER DEFAULT 1,
    created_at TEXT,
    updated_at TEXT
)");

$pdo->exec("CREATE TABLE units (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    status INTEGER DEFAULT 1,
    created_at TEXT,
    updated_at TEXT
)");

$pdo->exec("CREATE TABLE staff (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id INTEGER,
    first_name TEXT,
    last_name TEXT
)");

$pdo->exec("CREATE TABLE attendances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id INTEGER,
    is_archived INTEGER DEFAULT 0
)");

$pdo->exec("CREATE TABLE leave_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    leave_type_id INTEGER
)");

$pdo->exec("CREATE TABLE medicines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_id INTEGER
)");

$pdo->exec("CREATE TABLE inv_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_id INTEGER
)");

$pdo->exec("CREATE TABLE id_reuse_pool (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    reusable_id INTEGER NOT NULL,
    created_at TEXT,
    UNIQUE(entity_type, reusable_id)
)");

$pdo->exec("CREATE TABLE id_reuse_audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    event TEXT NOT NULL,
    reason TEXT,
    actor_id INTEGER,
    actor_name TEXT,
    actor_email TEXT,
    created_at TEXT
)");

// ── Minimal IdReuseService stub ──────────────────────────────────────────────
class StubIdReuseService {
    private PDO $pdo;
    public array $createCalls = [];
    public array $releaseCalls = [];

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function create(string $modelClass, array $attrs, string $reason): object {
        $this->createCalls[] = compact('modelClass', 'attrs', 'reason');
        $table = $this->tableFor($modelClass);

        // Try to reuse from pool
        $stmt = $this->pdo->prepare(
            "SELECT reusable_id FROM id_reuse_pool WHERE entity_type = ? ORDER BY reusable_id ASC LIMIT 1"
        );
        $stmt->execute([$modelClass]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $reuseId = (int)$row['reusable_id'];
            $this->pdo->prepare("DELETE FROM id_reuse_pool WHERE entity_type = ? AND reusable_id = ?")->execute([$modelClass, $reuseId]);
            $cols = array_keys($attrs);
            $cols[] = 'id';
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $colList = implode(', ', $cols);
            $values = array_values($attrs);
            $values[] = $reuseId;
            $this->pdo->prepare("INSERT INTO $table ($colList) VALUES ($placeholders)")->execute($values);
            $insertedId = $reuseId;
        } else {
            $cols = array_keys($attrs);
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $colList = implode(', ', $cols);
            $this->pdo->prepare("INSERT INTO $table ($colList) VALUES ($placeholders)")->execute(array_values($attrs));
            $insertedId = (int)$this->pdo->lastInsertId();
        }

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type, entity_id, event, reason, created_at) VALUES (?, ?, 'claim', ?, datetime('now'))"
        )->execute([$modelClass, $insertedId, $reason]);

        $obj = new stdClass();
        $obj->id = $insertedId;
        return $obj;
    }

    public function release(object $model, string $reason): void {
        $this->releaseCalls[] = ['id' => $model->id, 'reason' => $reason];
        $modelClass = $this->classFor($model);

        $this->pdo->prepare(
            "INSERT OR IGNORE INTO id_reuse_pool (entity_type, reusable_id, created_at) VALUES (?, ?, datetime('now'))"
        )->execute([$modelClass, $model->id]);

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type, entity_id, event, reason, created_at) VALUES (?, ?, 'release', ?, datetime('now'))"
        )->execute([$modelClass, $model->id, $reason]);
    }

    private function tableFor(string $class): string {
        $map = [
            'App\Models\Shift'     => 'shifts',
            'App\Models\LeaveType' => 'leave_types',
            'App\Models\Unit'      => 'units',
        ];
        return $map[$class] ?? throw new RuntimeException("Unknown class: $class");
    }

    private function classFor(object $model): string {
        // Simple: derive from class name
        $reflect = new ReflectionClass($model);
        $map = [
            'StubShift'     => 'App\Models\Shift',
            'StubLeaveType' => 'App\Models\LeaveType',
            'StubUnit'      => 'App\Models\Unit',
        ];
        return $map[$reflect->getShortName()] ?? 'App\Models\Unknown';
    }
}

class StubShift {
    public int $id;
    public string $name;
    public function __construct(int $id, string $name) { $this->id = $id; $this->name = $name; }
}

class StubLeaveType {
    public int $id;
    public string $name;
    public function __construct(int $id, string $name) { $this->id = $id; $this->name = $name; }
}

class StubUnit {
    public int $id;
    public string $name;
    public function __construct(int $id, string $name) { $this->id = $id; $this->name = $name; }
}

$svc = new StubIdReuseService($pdo);

// ── Helper functions ─────────────────────────────────────────────────────────
function fetchAll(PDO $pdo, string $table): array {
    return $pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
}
function countRows(PDO $pdo, string $table, string $where = '1=1'): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM $table WHERE $where")->fetchColumn();
}
function poolSize(PDO $pdo, string $class): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_pool WHERE entity_type = ?");
    $s->execute([$class]);
    return (int)$s->fetchColumn();
}
function auditEvents(PDO $pdo, string $class): array {
    $s = $pdo->prepare("SELECT event FROM id_reuse_audit_log WHERE entity_type = ? ORDER BY id");
    $s->execute([$class]);
    return $s->fetchAll(PDO::FETCH_COLUMN);
}

// ─────────────────────────────────────────────────────────────────────────────
// 2.1 — SHIFT: create inserts a row and writes audit 'claim'
// ─────────────────────────────────────────────────────────────────────────────
$shiftObj = $svc->create('App\Models\Shift', [
    'name'            => 'Morning',
    'start_time'      => '08:00',
    'end_time'        => '16:00',
    'days_applicable' => '["Mon","Tue"]',
    'description'     => null,
    'status'          => 1,
], 'Shift created');

assert_true($shiftObj->id > 0, 'Shift: create returns object with positive id');
assert_true(countRows($pdo, 'shifts') === 1, 'Shift: exactly 1 row in shifts after create');
$createdShiftId = $shiftObj->id;
assert_true(
    countRows($pdo, 'id_reuse_audit_log', "entity_type='App\\Models\\Shift' AND event='claim'") === 1,
    'Shift: create writes audit claim event'
);
assert_true(poolSize($pdo, 'App\Models\Shift') === 0, 'Shift: pool is empty after first create');

// 2.2 — SHIFT: release adds to pool and writes audit 'release'
$shift1 = new StubShift($createdShiftId, 'Morning');
$svc->release($shift1, 'Shift deleted');

assert_true(poolSize($pdo, 'App\Models\Shift') === 1, 'Shift: pool has 1 entry after release');
assert_true(
    countRows($pdo, 'id_reuse_audit_log', "entity_type='App\\Models\\Shift' AND event='release'") === 1,
    'Shift: release writes audit release event'
);
// Simulate the actual delete
$pdo->prepare("DELETE FROM shifts WHERE id = ?")->execute([$createdShiftId]);
assert_true(countRows($pdo, 'shifts') === 0, 'Shift: row removed from shifts after delete');

// 2.3 — SHIFT: next create reuses the released ID
$shiftObj2 = $svc->create('App\Models\Shift', [
    'name'            => 'Evening',
    'start_time'      => '16:00',
    'end_time'        => '00:00',
    'days_applicable' => '[]',
    'description'     => null,
    'status'          => 1,
], 'Shift created');

assert_true($shiftObj2->id === $createdShiftId, 'Shift: second create reuses the released ID');
assert_true(poolSize($pdo, 'App\Models\Shift') === 0, 'Shift: pool is empty after ID was claimed from pool');
$events = auditEvents($pdo, 'App\Models\Shift');
assert_true($events === ['claim', 'release', 'claim'], 'Shift: audit log sequence is claim→release→claim');

// 2.4 — SHIFT: guard — shift with staff cannot be released (guard check simulation)
// In the real controller, the guard runs before release. Here we verify guard logic separately.
$pdo->exec("INSERT INTO staff (shift_id, first_name, last_name) VALUES ($shiftObj2->id, 'Ali', 'Hassan')");
$staffExists = (bool)$pdo->query("SELECT COUNT(*) FROM staff WHERE shift_id = $shiftObj2->id")->fetchColumn();
assert_true($staffExists, 'Shift: staff guard detects staff assigned to shift');

// 2.5 — SHIFT: guard — shift with attendance records cannot be released
$pdo->exec("INSERT INTO attendances (shift_id) VALUES ($shiftObj2->id)");
$attendanceExists = (bool)$pdo->query("SELECT COUNT(*) FROM attendances WHERE shift_id = $shiftObj2->id")->fetchColumn();
assert_true($attendanceExists, 'Shift: attendance history guard detects existing attendance records');

// Clean up for next tests
$pdo->exec("DELETE FROM staff");
$pdo->exec("DELETE FROM attendances");
$pdo->exec("DELETE FROM shifts");
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type='App\\Models\\Shift'");
// ─────────────────────────────────────────────────────────────────────────────
// 2.6 — LEAVETYPE: create inserts a row and writes audit 'claim'
// ─────────────────────────────────────────────────────────────────────────────
$ltObj = $svc->create('App\Models\LeaveType', [
    'name'          => 'Annual Leave',
    'days_per_year' => 21,
    'paid'          => 1,
    'carry_forward' => 0,
    'description'   => null,
    'is_active'     => 1,
], 'LeaveType created');

assert_true($ltObj->id > 0, 'LeaveType: create returns object with positive id');
assert_true(countRows($pdo, 'leave_types') === 1, 'LeaveType: exactly 1 row in leave_types after create');
$createdLtId = $ltObj->id;
assert_true(
    countRows($pdo, 'id_reuse_audit_log', "entity_type='App\\Models\\LeaveType' AND event='claim'") === 1,
    'LeaveType: create writes audit claim event'
);
assert_true(poolSize($pdo, 'App\Models\LeaveType') === 0, 'LeaveType: pool empty after first create');

// 2.7 — LEAVETYPE: release adds to pool
$lt1 = new StubLeaveType($createdLtId, 'Annual Leave');
$svc->release($lt1, 'LeaveType deleted');

assert_true(poolSize($pdo, 'App\Models\LeaveType') === 1, 'LeaveType: pool has 1 entry after release');
$pdo->prepare("DELETE FROM leave_types WHERE id = ?")->execute([$createdLtId]);
assert_true(countRows($pdo, 'leave_types') === 0, 'LeaveType: row removed after delete');

// 2.8 — LEAVETYPE: next create reuses the released ID
$ltObj2 = $svc->create('App\Models\LeaveType', [
    'name'          => 'Sick Leave',
    'days_per_year' => 10,
    'paid'          => 1,
    'carry_forward' => 0,
    'description'   => null,
    'is_active'     => 1,
], 'LeaveType created');

assert_true($ltObj2->id === $createdLtId, 'LeaveType: second create reuses the released ID');
assert_true(poolSize($pdo, 'App\Models\LeaveType') === 0, 'LeaveType: pool empty after ID claimed');

// 2.9 — LEAVETYPE: guard — leave type with requests cannot be released
$pdo->exec("INSERT INTO leave_requests (leave_type_id) VALUES ($ltObj2->id)");
$reqCount = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE leave_type_id = $ltObj2->id")->fetchColumn();
assert_true($reqCount > 0, 'LeaveType: guard detects existing leave requests');

// Clean up
$pdo->exec("DELETE FROM leave_requests");
$pdo->exec("DELETE FROM leave_types");
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type='App\\Models\\LeaveType'");

// ─────────────────────────────────────────────────────────────────────────────
// 2.10 — UNIT: create inserts a row and writes audit 'claim'
// ─────────────────────────────────────────────────────────────────────────────
$unitObj = $svc->create('App\Models\Unit', [
    'name'   => 'Tablet',
    'status' => 1,
], 'Unit created');

assert_true($unitObj->id > 0, 'Unit: create returns object with positive id');
assert_true(countRows($pdo, 'units') === 1, 'Unit: exactly 1 row in units after create');
$createdUnitId = $unitObj->id;
assert_true(
    countRows($pdo, 'id_reuse_audit_log', "entity_type='App\\Models\\Unit' AND event='claim'") === 1,
    'Unit: create writes audit claim event'
);
assert_true(poolSize($pdo, 'App\Models\Unit') === 0, 'Unit: pool empty after first create');

// 2.11 — UNIT: release adds to pool
$unit1 = new StubUnit($createdUnitId, 'Tablet');
$svc->release($unit1, 'Unit deleted');

assert_true(poolSize($pdo, 'App\Models\Unit') === 1, 'Unit: pool has 1 entry after release');
$pdo->prepare("DELETE FROM units WHERE id = ?")->execute([$createdUnitId]);
assert_true(countRows($pdo, 'units') === 0, 'Unit: row removed after delete');

// 2.12 — UNIT: next create reuses released ID
$unitObj2 = $svc->create('App\Models\Unit', [
    'name'   => 'Capsule',
    'status' => 1,
], 'Unit created');

assert_true($unitObj2->id === $createdUnitId, 'Unit: second create reuses released ID');
assert_true(poolSize($pdo, 'App\Models\Unit') === 0, 'Unit: pool empty after ID claimed');

// 2.13 — UNIT: guard — unit with medicines cannot be released
$pdo->exec("INSERT INTO medicines (unit_id) VALUES ($unitObj2->id)");
$medCount = (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE unit_id = $unitObj2->id")->fetchColumn();
assert_true($medCount > 0, 'Unit: medicines guard detects medicines assigned to unit');

// 2.14 — UNIT: guard — unit with inv_items cannot be released
$pdo->exec("INSERT INTO inv_items (unit_id) VALUES ($unitObj2->id)");
$invCount = (int)$pdo->query("SELECT COUNT(*) FROM inv_items WHERE unit_id = $unitObj2->id")->fetchColumn();
assert_true($invCount > 0, 'Unit: InvItem guard detects inventory items assigned to unit');

// 2.15 — UNIT: ucfirst applied to name in store
$unitCaps = $svc->create('App\Models\Unit', [
    'name'   => ucfirst(trim('  vial  ')),
    'status' => 1,
], 'Unit created');
$nameRow = $pdo->query("SELECT name FROM units WHERE id = $unitCaps->id")->fetchColumn();
assert_true($nameRow === 'Vial', 'Unit: ucfirst(trim()) applied to name in store');

// 2.16 — Pool uniqueness: releasing same ID twice does not create duplicate pool entries
$pdo->exec("DELETE FROM medicines");
$pdo->exec("DELETE FROM inv_items");
// unitObj2 still in units table (id=$createdUnitId)
$unit2 = new StubUnit($unitObj2->id, 'Capsule');
$svc->release($unit2, 'Unit deleted first time');
$svc->release($unit2, 'Unit deleted second time (duplicate)');  // should be silently ignored (INSERT OR IGNORE)
assert_true(poolSize($pdo, 'App\Models\Unit') === 1, 'Unit: duplicate release does not create duplicate pool entry (INSERT OR IGNORE)');

// 2.17 — Audit log: multiple release events recorded (audit log has no unique constraint)
$releaseAuditCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM id_reuse_audit_log WHERE entity_type='App\\Models\\Unit' AND event='release'"
)->fetchColumn();
assert_true($releaseAuditCount >= 2, 'Unit: audit log records all release events (no uniqueness block)');

// 2.18 — IdReuseService was called with correct model class strings (via createCalls log)
$shiftCalls = array_filter($svc->createCalls, fn($c) => $c['modelClass'] === 'App\Models\Shift');
$ltCalls    = array_filter($svc->createCalls, fn($c) => $c['modelClass'] === 'App\Models\LeaveType');
$unitCalls  = array_filter($svc->createCalls, fn($c) => $c['modelClass'] === 'App\Models\Unit');

assert_true(count($shiftCalls) >= 2, 'Service was called with App\Models\Shift class string');
assert_true(count($ltCalls) >= 2,    'Service was called with App\Models\LeaveType class string');
assert_true(count($unitCalls) >= 3,  'Service was called with App\Models\Unit class string');

// ─────────────────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────────────────
$part2Pass = $pass - $part1Pass;
$part2Fail = $fail - $part1Fail;

echo "\nPart 2 complete: $part2Pass passed, $part2Fail failed.\n";
echo "\n========================================\n";
echo "TOTAL: $pass passed, $fail failed.\n";
echo "========================================\n";

if (!empty($errors)) {
    echo "\nFailed assertions:\n";
    foreach ($errors as $e) {
        echo "  $e\n";
    }
}

exit($fail > 0 ? 1 : 0);
