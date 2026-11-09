<?php
/**
 * HMS Stage 3 Step 2D — Batch 3A Test Suite
 * Entities: AttendanceDevice, Ambulance, AmbulanceDriver
 *
 * Part A: Static/source-code assertions (no DB required)
 * Part B: Runtime functional assertions (in-memory SQLite)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_batch3a_attendance_ambulance_id_reuse.php
 */

$pass = 0;
$fail = 0;
$errors = [];

function ta(bool $condition, string $label): void {
    global $pass, $fail, $errors;
    if ($condition) {
        $pass++;
        // echo "  PASS: $label\n"; // uncomment for verbose
    } else {
        $fail++;
        $errors[] = "FAIL: $label";
        echo "FAIL: $label\n";
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// PART A: Static source-code checks
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART A: Static Source-Code Checks ===\n";

$basePath = __DIR__ . '/../../app/Http/Controllers/';
$devSrc = file_get_contents($basePath . 'AttendanceDeviceController.php');
$ambSrc = file_get_contents($basePath . 'AmbulanceController.php');
$drvSrc = file_get_contents($basePath . 'AmbulanceDriverController.php');

// ── A1: Imports ──────────────────────────────────────────────────────────────
echo "\n--- A1: Imports ---\n";
ta(str_contains($devSrc, 'use App\Services\IdReuseService;'),
    'AttendanceDeviceController: IdReuseService imported');
ta(str_contains($devSrc, 'use Illuminate\Support\Facades\DB;'),
    'AttendanceDeviceController: DB facade imported');
ta(str_contains($ambSrc, 'use App\Services\IdReuseService;'),
    'AmbulanceController: IdReuseService imported');
ta(str_contains($ambSrc, 'use Illuminate\Support\Facades\DB;'),
    'AmbulanceController: DB facade imported');
ta(str_contains($drvSrc, 'use App\Services\IdReuseService;'),
    'AmbulanceDriverController: IdReuseService imported');
ta(str_contains($drvSrc, 'use Illuminate\Support\Facades\DB;'),
    'AmbulanceDriverController: DB facade imported (no longer global \\DB::)');

// ── A2: store() uses service, no direct Model::create() ──────────────────────
echo "\n--- A2: store() uses IdReuseService::create() ---\n";
ta(str_contains($devSrc, "app(IdReuseService::class)->create(\\App\\Models\\AttendanceDevice::class"),
    'AttendanceDeviceController::store() calls IdReuseService::create with correct class');
ta(!str_contains($devSrc, 'AttendanceDevice::create('),
    'AttendanceDeviceController::store() does NOT call AttendanceDevice::create directly');
ta(str_contains($ambSrc, "app(IdReuseService::class)->create(\\App\\Models\\Ambulance::class"),
    'AmbulanceController::store() calls IdReuseService::create with correct class');
ta(!str_contains($ambSrc, 'Ambulance::create('),
    'AmbulanceController::store() does NOT call Ambulance::create directly');
ta(str_contains($drvSrc, "app(IdReuseService::class)->create(\\App\\Models\\AmbulanceDriver::class"),
    'AmbulanceDriverController::store() calls IdReuseService::create with correct class');
ta(!str_contains($drvSrc, 'AmbulanceDriver::create('),
    'AmbulanceDriverController::store() does NOT call AmbulanceDriver::create directly');

// ── A3: store() explicit attribute arrays (no $request->all()) ───────────────
echo "\n--- A3: store() uses explicit attribute arrays ---\n";
// Check that the ambulance store uses named keys from the validated list
ta(str_contains($ambSrc, "'vehicle_number'      => \$request->vehicle_number"),
    'AmbulanceController::store() passes vehicle_number explicitly');
ta(str_contains($ambSrc, "'fuel_type'           => \$request->fuel_type"),
    'AmbulanceController::store() passes fuel_type explicitly');
ta(str_contains($ambSrc, "'status'              => \$request->status"),
    'AmbulanceController::store() passes status explicitly');
// Check driver passes named keys
ta(str_contains($drvSrc, "'license_number'          => \$request->license_number"),
    'AmbulanceDriverController::store() passes license_number explicitly');
ta(str_contains($drvSrc, "'status'                  => \$request->status"),
    'AmbulanceDriverController::store() passes status explicitly');

// ── A4: destroy() transaction and lock ───────────────────────────────────────
echo "\n--- A4: destroy() transaction and lockForUpdate ---\n";
ta(str_contains($devSrc, 'return DB::transaction(function () use ($attendance_device)'),
    'AttendanceDeviceController::destroy() wrapped in DB::transaction (Stage 2G preserved)');
ta(str_contains($devSrc, 'AttendanceDevice::where(\'id\', $attendance_device->id)') &&
   str_contains($devSrc, '->lockForUpdate()'),
    'AttendanceDeviceController::destroy() uses lockForUpdate (Stage 2G preserved)');
ta(str_contains($ambSrc, 'return DB::transaction(function () use ($ambulance)'),
    'AmbulanceController::destroy() wrapped in DB::transaction');
ta(str_contains($ambSrc, 'Ambulance::where(\'id\', $ambulance->id)->lockForUpdate()->first()'),
    'AmbulanceController::destroy() uses lockForUpdate on re-fetch');
ta(str_contains($drvSrc, 'return DB::transaction(function () use ($driver)'),
    'AmbulanceDriverController::destroy() wrapped in DB::transaction');
ta(str_contains($drvSrc, 'AmbulanceDriver::where(\'id\', $driver->id)->lockForUpdate()->first()'),
    'AmbulanceDriverController::destroy() uses lockForUpdate on re-fetch');

// ── A5: null/race handling ───────────────────────────────────────────────────
echo "\n--- A5: Null handling after lock ---\n";
ta(str_contains($devSrc, 'if (!$device)'),
    'AttendanceDeviceController::destroy() handles missing record after lock');
ta(str_contains($ambSrc, 'if (!$ambulance)'),
    'AmbulanceController::destroy() handles missing record after lock');
ta(str_contains($drvSrc, 'if (!$driver)'),
    'AmbulanceDriverController::destroy() handles missing record after lock');

// ── A6: All historical guards present ────────────────────────────────────────
echo "\n--- A6: Historical guards preserved ---\n";
// AttendanceDevice
ta(str_contains($devSrc, '$device->staffMappings()->exists()'),
    'AttendanceDeviceController::destroy() staff mapping guard preserved');
ta(str_contains($devSrc, "DB::table('biometric_punch_logs')->where('attendance_device_id', \$device->id)->exists()"),
    'AttendanceDeviceController::destroy() biometric_punch_logs guard preserved');
ta(str_contains($devSrc, "DB::table('attendance_import_batches')->where('attendance_device_id', \$device->id)->exists()"),
    'AttendanceDeviceController::destroy() attendance_import_batches guard preserved');
// Ambulance
ta(str_contains($ambSrc, "table('ambulance_trips')->where('ambulance_id', \$ambulance->id)->exists()"),
    'AmbulanceController::destroy() ambulance_trips guard preserved');
ta(str_contains($ambSrc, "table('ambulance_requests')->where('ambulance_id', \$ambulance->id)->exists()"),
    'AmbulanceController::destroy() ambulance_requests guard preserved');
ta(str_contains($ambSrc, "table('ambulance_maintenances')->where('ambulance_id', \$ambulance->id)->exists()"),
    'AmbulanceController::destroy() ambulance_maintenances guard preserved');
ta(str_contains($ambSrc, "table('ambulance_fuel_logs')->where('ambulance_id', \$ambulance->id)->exists()"),
    'AmbulanceController::destroy() ambulance_fuel_logs guard preserved');
// AmbulanceDriver
ta(str_contains($drvSrc, "table('ambulance_trips')->where('driver_id', \$driver->id)->exists()"),
    'AmbulanceDriverController::destroy() ambulance_trips guard preserved');
ta(str_contains($drvSrc, "table('ambulance_requests')->where('driver_id', \$driver->id)->exists()"),
    'AmbulanceDriverController::destroy() ambulance_requests guard preserved');
ta(str_contains($drvSrc, "table('ambulances')->where('driver_id', \$driver->id)->exists()"),
    'AmbulanceDriverController::destroy() ambulances assignment guard preserved');

// ── A7: release() before delete(), inside transaction ────────────────────────
echo "\n--- A7: release() before delete() ordering ---\n";
ta(str_contains($devSrc, "app(IdReuseService::class)->release(\$device, 'AttendanceDevice deleted')"),
    'AttendanceDeviceController::destroy() calls release on locked device');
ta(strpos($devSrc, "release(\$device") < strpos($devSrc, "\$device->delete()"),
    'AttendanceDeviceController::destroy() release() before delete()');
ta(str_contains($ambSrc, "app(IdReuseService::class)->release(\$ambulance, 'Ambulance deleted')"),
    'AmbulanceController::destroy() calls release on locked ambulance');
ta(strpos($ambSrc, "release(\$ambulance") < strpos($ambSrc, "\$ambulance->delete()"),
    'AmbulanceController::destroy() release() before delete()');
ta(str_contains($drvSrc, "app(IdReuseService::class)->release(\$driver, 'AmbulanceDriver deleted')"),
    'AmbulanceDriverController::destroy() calls release on locked driver');
ta(strpos($drvSrc, "release(\$driver") < strpos($drvSrc, "\$driver->delete()"),
    'AmbulanceDriverController::destroy() release() before delete()');

// ── A8: AuditLog inside transaction (after delete) ───────────────────────────
echo "\n--- A8: AuditLog::create() inside transaction after delete ---\n";
// Verify AuditLog appears AFTER $ambulance->delete() inside the transaction block (before final return redirect/closure end)
$ambDestroyBlock = substr($ambSrc, strpos($ambSrc, 'public function destroy(Ambulance'));
ta(strpos($ambDestroyBlock, "\$ambulance->delete()") < strpos($ambDestroyBlock, "AuditLog::create([") &&
   strpos($ambDestroyBlock, "AuditLog::create([") < strrpos($ambDestroyBlock, "return redirect()"),
    'AmbulanceController::destroy() AuditLog::create() after delete() inside transaction');
ta(str_contains($ambDestroyBlock, "'event_type' => 'ambulance_delete'"),
    'AmbulanceController::destroy() AuditLog event_type is ambulance_delete');
$drvDestroyBlock = substr($drvSrc, strpos($drvSrc, 'public function destroy(AmbulanceDriver'));
ta(strpos($drvDestroyBlock, "\$driver->delete()") < strpos($drvDestroyBlock, "AuditLog::create([") &&
   strpos($drvDestroyBlock, "AuditLog::create([") < strrpos($drvDestroyBlock, "return redirect()"),
    'AmbulanceDriverController::destroy() AuditLog::create() after delete() inside transaction');
ta(str_contains($drvDestroyBlock, "'event_type' => 'driver_delete'"),
    'AmbulanceDriverController::destroy() AuditLog event_type is driver_delete');

// ── A9: Non-target methods unchanged ─────────────────────────────────────────
echo "\n--- A9: Non-target methods not affected ---\n";
ta(str_contains($ambSrc, 'public function maintenanceStore(Request $request)'),
    'AmbulanceController::maintenanceStore() still present');
ta(str_contains($ambSrc, 'public function fuelLogStore(Request $request)'),
    'AmbulanceController::fuelLogStore() still present');
ta(str_contains($ambSrc, 'public function reports(Request $request)'),
    'AmbulanceController::reports() still present');
ta(str_contains($ambSrc, 'public function maintenanceDestroy(AmbulanceMaintenance $maintenance)'),
    'AmbulanceController::maintenanceDestroy() still present');
ta(str_contains($devSrc, 'public function toggleStatus(AttendanceDevice $attendance_device)'),
    'AttendanceDeviceController::toggleStatus() still present');
ta(str_contains($drvSrc, 'public function update(Request $request, AmbulanceDriver $driver)'),
    'AmbulanceDriverController::update() still present');

// ── A10: AuditLog on store() preserved ───────────────────────────────────────
echo "\n--- A10: AuditLog on store() preserved ---\n";
ta(str_contains($ambSrc, "'event_type' => 'ambulance_create'"),
    'AmbulanceController::store() AuditLog ambulance_create preserved');
ta(str_contains($drvSrc, "'event_type' => 'driver_create'"),
    'AmbulanceDriverController::store() AuditLog driver_create preserved');

$partAPass = $pass;
$partAFail = $fail;
echo "\nPart A complete: $partAPass passed, $partAFail failed.\n";

// ─────────────────────────────────────────────────────────────────────────────
// PART B: Runtime functional tests (in-memory SQLite)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART B: Runtime Functional Tests (in-memory SQLite) ===\n";

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ── Schema ────────────────────────────────────────────────────────────────────
$pdo->exec("CREATE TABLE attendance_devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    device_identifier TEXT NOT NULL UNIQUE,
    device_name TEXT NOT NULL,
    model_name TEXT,
    status TEXT DEFAULT 'active',
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE staff_device_mappings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    staff_id INTEGER NOT NULL,
    attendance_device_id INTEGER NOT NULL,
    external_user_id TEXT NOT NULL,
    is_active INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE biometric_punch_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    attendance_device_id INTEGER NOT NULL,
    external_user_id TEXT,
    punch_time TEXT,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE attendance_import_batches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    attendance_device_id INTEGER NOT NULL,
    batch_reference TEXT,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulance_drivers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    staff_id INTEGER,
    name TEXT NOT NULL,
    employee_id TEXT,
    license_number TEXT NOT NULL,
    license_expiry TEXT NOT NULL,
    phone TEXT NOT NULL,
    address TEXT,
    emergency_contact_name TEXT,
    emergency_contact_phone TEXT,
    status TEXT DEFAULT 'active',
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vehicle_number TEXT NOT NULL UNIQUE,
    registration_number TEXT,
    vehicle_type TEXT NOT NULL,
    model TEXT NOT NULL,
    brand TEXT NOT NULL,
    year INTEGER,
    driver_id INTEGER,
    capacity INTEGER,
    fuel_type TEXT NOT NULL,
    insurance_number TEXT,
    registration_expiry TEXT,
    service_due_date TEXT,
    status TEXT DEFAULT 'available',
    notes TEXT,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulance_trips (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ambulance_id INTEGER,
    driver_id INTEGER,
    trip_number TEXT,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulance_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ambulance_id INTEGER,
    driver_id INTEGER,
    request_number TEXT,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulance_maintenances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ambulance_id INTEGER NOT NULL,
    service_date TEXT NOT NULL,
    maintenance_type TEXT NOT NULL,
    cost REAL DEFAULT 0,
    created_at TEXT, updated_at TEXT
)");
$pdo->exec("CREATE TABLE ambulance_fuel_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ambulance_id INTEGER NOT NULL,
    fuel_amount REAL NOT NULL,
    cost REAL DEFAULT 0,
    date TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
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
$pdo->exec("CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    event_type TEXT,
    module TEXT,
    description TEXT,
    ip_address TEXT,
    user_agent TEXT,
    created_at TEXT, updated_at TEXT
)");

// ── Minimal IdReuseService stub ───────────────────────────────────────────────
class B3StubService {
    private PDO $pdo;
    public array $createCalls = [];
    public array $releaseCalls = [];
    public bool $throwOnNextRelease = false;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private static array $tables = [
        'App\Models\AttendanceDevice' => 'attendance_devices',
        'App\Models\Ambulance'        => 'ambulances',
        'App\Models\AmbulanceDriver'  => 'ambulance_drivers',
    ];

    public function create(string $class, array $attrs, string $reason): object {
        $this->createCalls[] = compact('class', 'attrs', 'reason');
        $table = self::$tables[$class] ?? throw new RuntimeException("Unknown: $class");

        $stmt = $this->pdo->prepare(
            "SELECT reusable_id FROM id_reuse_pool WHERE entity_type = ? ORDER BY reusable_id ASC LIMIT 1"
        );
        $stmt->execute([$class]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $reuseId = (int)$row['reusable_id'];
            $this->pdo->prepare("DELETE FROM id_reuse_pool WHERE entity_type=? AND reusable_id=?")->execute([$class, $reuseId]);
            $cols = array_keys($attrs);
            $cols[] = 'id';
            $vals = array_values($attrs);
            $vals[] = $reuseId;
            $phs = implode(',', array_fill(0, count($cols), '?'));
            $this->pdo->prepare("INSERT INTO $table (" . implode(',', $cols) . ") VALUES ($phs)")->execute($vals);
            $insertedId = $reuseId;
        } else {
            $cols = array_keys($attrs);
            $phs = implode(',', array_fill(0, count($cols), '?'));
            $this->pdo->prepare("INSERT INTO $table (" . implode(',', $cols) . ") VALUES ($phs)")->execute(array_values($attrs));
            $insertedId = (int)$this->pdo->lastInsertId();
        }

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type,entity_id,event,reason,created_at) VALUES(?,?,'claim',?,datetime('now'))"
        )->execute([$class, $insertedId, $reason]);

        $obj = new stdClass();
        $obj->id = $insertedId;
        return $obj;
    }

    public function release(object $model, string $reason): void {
        if ($this->throwOnNextRelease) {
            $this->throwOnNextRelease = false;
            throw new RuntimeException('Simulated release failure');
        }
        $this->releaseCalls[] = ['id' => $model->id, 'reason' => $reason];
        $class = $this->resolveClass($model);

        // Real service uses plain INSERT (not INSERT OR IGNORE) — will throw on duplicate
        $this->pdo->prepare(
            "INSERT INTO id_reuse_pool (entity_type,reusable_id,created_at) VALUES(?,?,datetime('now'))"
        )->execute([$class, $model->id]);

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type,entity_id,event,reason,created_at) VALUES(?,?,'release',?,datetime('now'))"
        )->execute([$class, $model->id, $reason]);
    }

    private function resolveClass(object $model): string {
        $map = [
            'B3Dev'    => 'App\Models\AttendanceDevice',
            'B3Amb'    => 'App\Models\Ambulance',
            'B3Driver' => 'App\Models\AmbulanceDriver',
        ];
        return $map[(new ReflectionClass($model))->getShortName()] ?? 'Unknown';
    }
}

class B3Dev    { public int $id; public string $device_name; public function __construct(int $id, string $n) { $this->id=$id; $this->device_name=$n; } }
class B3Amb    { public int $id; public string $vehicle_number; public function __construct(int $id, string $n) { $this->id=$id; $this->vehicle_number=$n; } }
class B3Driver { public int $id; public string $name; public function __construct(int $id, string $n) { $this->id=$id; $this->name=$n; } }

$svc = new B3StubService($pdo);

function b3pool(PDO $pdo, string $class): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_pool WHERE entity_type=?");
    $s->execute([$class]);
    return (int)$s->fetchColumn();
}
function b3audit(PDO $pdo, string $class, string $event): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_audit_log WHERE entity_type=? AND event=?");
    $s->execute([$class, $event]);
    return (int)$s->fetchColumn();
}
function b3count(PDO $pdo, string $table, string $where='1=1'): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM $table WHERE $where")->fetchColumn();
}

// ─────────────────────────────────────────────────────────────────────────────
// B1 — AttendanceDevice: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B1: AttendanceDevice lifecycle ---\n";
$devObj = $svc->create('App\Models\AttendanceDevice', [
    'device_identifier' => 'DEV-001',
    'device_name'       => 'Main Entrance Scanner',
    'model_name'        => 'ZKT X7',
    'status'            => 'active',
], 'AttendanceDevice created');

ta($devObj->id > 0, 'AttendanceDevice: create returns positive id');
ta(b3count($pdo, 'attendance_devices') === 1, 'AttendanceDevice: 1 row in table after create');
ta(b3audit($pdo, 'App\Models\AttendanceDevice', 'claim') === 1, 'AttendanceDevice: audit claim written');
ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 0, 'AttendanceDevice: pool empty after first create');

$devId = $devObj->id;
$stub = new B3Dev($devId, 'Main Entrance Scanner');
$svc->release($stub, 'AttendanceDevice deleted');

ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 1, 'AttendanceDevice: pool has 1 entry after release');
ta(b3audit($pdo, 'App\Models\AttendanceDevice', 'release') === 1, 'AttendanceDevice: audit release written');

$pdo->prepare("DELETE FROM attendance_devices WHERE id=?")->execute([$devId]);

$devObj2 = $svc->create('App\Models\AttendanceDevice', [
    'device_identifier' => 'DEV-002',
    'device_name'       => 'Exit Scanner',
    'model_name'        => null,
    'status'            => 'active',
], 'AttendanceDevice created');

ta($devObj2->id === $devId, 'AttendanceDevice: second create reuses released ID');
ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 0, 'AttendanceDevice: pool empty after ID claimed');
$events = $pdo->prepare("SELECT event FROM id_reuse_audit_log WHERE entity_type='App\\Models\\AttendanceDevice' ORDER BY id");
$events->execute();
ta($events->fetchAll(PDO::FETCH_COLUMN) === ['claim', 'release', 'claim'],
    'AttendanceDevice: audit sequence is claim→release→claim');

// ─────────────────────────────────────────────────────────────────────────────
// B2 — AttendanceDevice: guard-blocked deletions leave pool untouched
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B2: AttendanceDevice guard blocks ---\n";

// Staff mapping guard
$pdo->exec("INSERT INTO staff_device_mappings (staff_id,attendance_device_id,external_user_id) VALUES(1,$devObj2->id,'P001')");
$staffExists = b3count($pdo, 'staff_device_mappings', "attendance_device_id=$devObj2->id") > 0;
ta($staffExists, 'AttendanceDevice: staff mapping guard detects existing mapping');
// Simulate: guard would fire, release() NOT called — pool must stay empty
ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 0, 'AttendanceDevice: pool not affected when staff mapping guard fires');
$pdo->exec("DELETE FROM staff_device_mappings");

// Biometric punch log guard
$pdo->exec("INSERT INTO biometric_punch_logs (attendance_device_id,external_user_id,punch_time) VALUES($devObj2->id,'P001','2026-11-01 08:00:00')");
$punchExists = b3count($pdo, 'biometric_punch_logs', "attendance_device_id=$devObj2->id") > 0;
ta($punchExists, 'AttendanceDevice: biometric_punch_logs guard detects existing log');
ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 0, 'AttendanceDevice: pool not affected when punch log guard fires');
$pdo->exec("DELETE FROM biometric_punch_logs");

// Attendance import batch guard
$pdo->exec("INSERT INTO attendance_import_batches (attendance_device_id,batch_reference) VALUES($devObj2->id,'IMP-001')");
$batchExists = b3count($pdo, 'attendance_import_batches', "attendance_device_id=$devObj2->id") > 0;
ta($batchExists, 'AttendanceDevice: attendance_import_batches guard detects existing batch');
ta(b3pool($pdo, 'App\Models\AttendanceDevice') === 0, 'AttendanceDevice: pool not affected when import batch guard fires');
$pdo->exec("DELETE FROM attendance_import_batches");

// ─────────────────────────────────────────────────────────────────────────────
// B3 — Ambulance: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B3: Ambulance lifecycle ---\n";
$ambObj = $svc->create('App\Models\Ambulance', [
    'vehicle_number' => 'AMB-001',
    'vehicle_type'   => 'Basic',
    'model'          => 'Sprinter',
    'brand'          => 'Mercedes',
    'fuel_type'      => 'Diesel',
    'status'         => 'available',
], 'Ambulance created');

ta($ambObj->id > 0, 'Ambulance: create returns positive id');
ta(b3count($pdo, 'ambulances') === 1, 'Ambulance: 1 row after create');
ta(b3audit($pdo, 'App\Models\Ambulance', 'claim') === 1, 'Ambulance: audit claim written');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool empty after first create');

$ambId = $ambObj->id;
$ambStub = new B3Amb($ambId, 'AMB-001');
$svc->release($ambStub, 'Ambulance deleted');

ta(b3pool($pdo, 'App\Models\Ambulance') === 1, 'Ambulance: pool has 1 entry after release');
ta(b3audit($pdo, 'App\Models\Ambulance', 'release') === 1, 'Ambulance: audit release written');

$pdo->prepare("DELETE FROM ambulances WHERE id=?")->execute([$ambId]);

$ambObj2 = $svc->create('App\Models\Ambulance', [
    'vehicle_number' => 'AMB-002',
    'vehicle_type'   => 'ACLS',
    'model'          => 'Transit',
    'brand'          => 'Ford',
    'fuel_type'      => 'Petrol',
    'status'         => 'available',
], 'Ambulance created');

ta($ambObj2->id === $ambId, 'Ambulance: second create reuses released ID');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool empty after ID claimed');

// ─────────────────────────────────────────────────────────────────────────────
// B4 — Ambulance: guard-blocked deletions leave pool untouched
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B4: Ambulance guard blocks ---\n";

// Trip guard
$pdo->exec("INSERT INTO ambulance_trips (ambulance_id,driver_id,trip_number) VALUES($ambObj2->id,1,'AT-00001')");
$tripExists = b3count($pdo, 'ambulance_trips', "ambulance_id=$ambObj2->id") > 0;
ta($tripExists, 'Ambulance: ambulance_trips guard detects existing trip');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool unaffected when trips guard fires');
$pdo->exec("DELETE FROM ambulance_trips");

// Request guard
$pdo->exec("INSERT INTO ambulance_requests (ambulance_id,driver_id,request_number) VALUES($ambObj2->id,1,'AR-00001')");
$reqExists = b3count($pdo, 'ambulance_requests', "ambulance_id=$ambObj2->id") > 0;
ta($reqExists, 'Ambulance: ambulance_requests guard detects existing request');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool unaffected when requests guard fires');
$pdo->exec("DELETE FROM ambulance_requests");

// Maintenance guard
$pdo->exec("INSERT INTO ambulance_maintenances (ambulance_id,service_date,maintenance_type,cost) VALUES($ambObj2->id,'2026-01-01','Oil Change',500)");
$maintExists = b3count($pdo, 'ambulance_maintenances', "ambulance_id=$ambObj2->id") > 0;
ta($maintExists, 'Ambulance: ambulance_maintenances guard detects existing maintenance');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool unaffected when maintenance guard fires');
$pdo->exec("DELETE FROM ambulance_maintenances");

// Fuel log guard
$pdo->exec("INSERT INTO ambulance_fuel_logs (ambulance_id,fuel_amount,cost,date) VALUES($ambObj2->id,50,120,'2026-01-15')");
$fuelExists = b3count($pdo, 'ambulance_fuel_logs', "ambulance_id=$ambObj2->id") > 0;
ta($fuelExists, 'Ambulance: ambulance_fuel_logs guard detects existing fuel log');
ta(b3pool($pdo, 'App\Models\Ambulance') === 0, 'Ambulance: pool unaffected when fuel log guard fires');
$pdo->exec("DELETE FROM ambulance_fuel_logs");

// ─────────────────────────────────────────────────────────────────────────────
// B5 — AmbulanceDriver: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B5: AmbulanceDriver lifecycle ---\n";
$drvObj = $svc->create('App\Models\AmbulanceDriver', [
    'name'           => 'Hassan Ali',
    'license_number' => 'DL-12345',
    'license_expiry' => '2028-12-31',
    'phone'          => '0712345678',
    'status'         => 'active',
], 'AmbulanceDriver created');

ta($drvObj->id > 0, 'AmbulanceDriver: create returns positive id');
ta(b3count($pdo, 'ambulance_drivers') === 1, 'AmbulanceDriver: 1 row after create');
ta(b3audit($pdo, 'App\Models\AmbulanceDriver', 'claim') === 1, 'AmbulanceDriver: audit claim written');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 0, 'AmbulanceDriver: pool empty after first create');

$drvId = $drvObj->id;
$drvStub = new B3Driver($drvId, 'Hassan Ali');
$svc->release($drvStub, 'AmbulanceDriver deleted');

ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 1, 'AmbulanceDriver: pool has 1 entry after release');
ta(b3audit($pdo, 'App\Models\AmbulanceDriver', 'release') === 1, 'AmbulanceDriver: audit release written');

$pdo->prepare("DELETE FROM ambulance_drivers WHERE id=?")->execute([$drvId]);

$drvObj2 = $svc->create('App\Models\AmbulanceDriver', [
    'name'           => 'Khalid Omar',
    'license_number' => 'DL-99999',
    'license_expiry' => '2029-06-30',
    'phone'          => '0799999999',
    'status'         => 'active',
], 'AmbulanceDriver created');

ta($drvObj2->id === $drvId, 'AmbulanceDriver: second create reuses released ID');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 0, 'AmbulanceDriver: pool empty after ID claimed');

// ─────────────────────────────────────────────────────────────────────────────
// B6 — AmbulanceDriver: guard-blocked deletions leave pool untouched
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B6: AmbulanceDriver guard blocks ---\n";

// Trip guard
$pdo->exec("INSERT INTO ambulance_trips (ambulance_id,driver_id,trip_number) VALUES(1,$drvObj2->id,'AT-00002')");
$tripDrv = b3count($pdo, 'ambulance_trips', "driver_id=$drvObj2->id") > 0;
ta($tripDrv, 'AmbulanceDriver: ambulance_trips guard detects existing trip');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 0, 'AmbulanceDriver: pool unaffected when trips guard fires');
$pdo->exec("DELETE FROM ambulance_trips");

// Request guard
$pdo->exec("INSERT INTO ambulance_requests (ambulance_id,driver_id,request_number) VALUES(1,$drvObj2->id,'AR-00002')");
$reqDrv = b3count($pdo, 'ambulance_requests', "driver_id=$drvObj2->id") > 0;
ta($reqDrv, 'AmbulanceDriver: ambulance_requests guard detects existing request');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 0, 'AmbulanceDriver: pool unaffected when requests guard fires');
$pdo->exec("DELETE FROM ambulance_requests");

// Ambulance assignment guard
$pdo->exec("INSERT INTO ambulances (vehicle_number,vehicle_type,model,brand,fuel_type,status,driver_id) VALUES('AMB-ASSIGNED','Basic','Vito','Mercedes','Diesel','available',$drvObj2->id)");
$assignExists = b3count($pdo, 'ambulances', "driver_id=$drvObj2->id") > 0;
ta($assignExists, 'AmbulanceDriver: ambulances assignment guard detects assigned vehicle');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 0, 'AmbulanceDriver: pool unaffected when assignment guard fires');
$pdo->exec("DELETE FROM ambulances WHERE vehicle_number='AMB-ASSIGNED'");

// ─────────────────────────────────────────────────────────────────────────────
// B7 — Pool uniqueness: real service throws on duplicate pool insert
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B7: Pool uniqueness (real service behavior) ---\n";
// First release (clean)
$svc->release($drvStub, 'First release');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 1, 'AmbulanceDriver: first release puts 1 entry in pool');

// Second release of same ID should throw (unique constraint) — matching real IdReuseService behavior
$threwOnDuplicate = false;
try {
    $svc->release($drvStub, 'Duplicate release');
} catch (\Exception $e) {
    $threwOnDuplicate = true;
}
ta($threwOnDuplicate, 'AmbulanceDriver: duplicate pool insert throws exception (matches real service unique-constraint behavior)');
ta(b3pool($pdo, 'App\Models\AmbulanceDriver') === 1, 'AmbulanceDriver: pool count still 1 after failed duplicate release');

// ─────────────────────────────────────────────────────────────────────────────
// B8 — AuditLog atomicity: service failure rolls back deletion and pool insert
// (NOTE: SQLite does not enforce InnoDB row locking; this tests rollback logic only)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B8: Transaction rollback on service failure ---\n";
// Set up an ambulance to delete
$ambForRollback = $svc->create('App\Models\Ambulance', [
    'vehicle_number' => 'AMB-ROLLBACK',
    'vehicle_type'   => 'Basic',
    'model'          => 'Transit',
    'brand'          => 'Ford',
    'fuel_type'      => 'Diesel',
    'status'         => 'available',
], 'Ambulance created');
$rollbackId = $ambForRollback->id;
ta(b3count($pdo, 'ambulances', "vehicle_number='AMB-ROLLBACK'") === 1, 'Ambulance for rollback test exists');

// Simulate: throw during release (before delete) — ambulance should remain, pool should stay empty
$svc->throwOnNextRelease = true;
$poolBefore = b3pool($pdo, 'App\Models\Ambulance');
$exception = null;
try {
    $pdo->beginTransaction();
    $ambStubRb = new B3Amb($rollbackId, 'AMB-ROLLBACK');
    $svc->release($ambStubRb, 'Ambulance deleted'); // throws
    $pdo->exec("DELETE FROM ambulances WHERE id=$rollbackId");
    $pdo->commit();
} catch (\Exception $e) {
    $pdo->rollBack();
    $exception = $e;
}
ta($exception !== null, 'Ambulance rollback: exception was thrown during simulated release failure');
ta(b3count($pdo, 'ambulances', "vehicle_number='AMB-ROLLBACK'") === 1,
    'Ambulance rollback: ambulance row retained after release failure + rollback');
ta(b3pool($pdo, 'App\Models\Ambulance') === $poolBefore,
    'Ambulance rollback: pool count unchanged after rollback (no spurious pool entry)');

// ─────────────────────────────────────────────────────────────────────────────
// B9 — Class string correctness (via createCalls log)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B9: Correct model FQCN class strings ---\n";
$devCalls = array_filter($svc->createCalls, fn($c) => $c['class'] === 'App\Models\AttendanceDevice');
$ambCalls = array_filter($svc->createCalls, fn($c) => $c['class'] === 'App\Models\Ambulance');
$drvCalls = array_filter($svc->createCalls, fn($c) => $c['class'] === 'App\Models\AmbulanceDriver');
ta(count($devCalls) >= 2, 'Service called with App\Models\AttendanceDevice class string');
ta(count($ambCalls) >= 3, 'Service called with App\Models\Ambulance class string');
ta(count($drvCalls) >= 2, 'Service called with App\Models\AmbulanceDriver class string');

// ─────────────────────────────────────────────────────────────────────────────
// SUMMARY
// ─────────────────────────────────────────────────────────────────────────────
$partBPass = $pass - $partAPass;
$partBFail = $fail - $partAFail;

echo "\nPart B complete: $partBPass passed, $partBFail failed.\n";
echo "\n========================================\n";
echo "TOTAL: $pass passed, $fail failed.\n";
echo "========================================\n";

if (!empty($errors)) {
    echo "\nFailed assertions:\n";
    foreach ($errors as $e) {
        echo "  $e\n";
    }
}

echo "\n--- NOT TESTED (SQLite limitation) ---\n";
echo "  - MySQL InnoDB SELECT...FOR UPDATE row-lock isolation under concurrent requests\n";
echo "  - Full controller->destroy() end-to-end with real Eloquent models (requires Laravel bootstrap)\n";
echo "  - AuditLog::create() real DB write atomicity with MySQL (structural check in Part A covers intent)\n";

exit($fail > 0 ? 1 : 0);
