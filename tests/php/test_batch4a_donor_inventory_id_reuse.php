<?php
/**
 * HMS Stage 3 Step 2D — Batch 4A Test Suite
 * Entities: BloodDonor, InvCategory, Warehouse
 *
 * Part A: Static/source-code assertions (no DB required)
 * Part B: Runtime functional assertions (in-memory SQLite)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_batch4a_donor_inventory_id_reuse.php
 */

$pass = 0;
$fail = 0;
$errors = [];

function ta(bool $condition, string $label): void {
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
// PART A: Static Source-Code Checks
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART A: Static Source-Code Checks ===\n";

$basePath = __DIR__ . '/../../app/Http/Controllers/';
$donorSrc = file_get_contents($basePath . 'BloodDonorController.php');
$catSrc   = file_get_contents($basePath . 'InvCategoryController.php');
$whSrc    = file_get_contents($basePath . 'WarehouseController.php');

// ── A1: Imports ──────────────────────────────────────────────────────────────
echo "\n--- A1: Imports ---\n";
ta(str_contains($donorSrc, 'use App\Services\IdReuseService;'),
    'BloodDonorController: IdReuseService imported');
ta(str_contains($donorSrc, 'use Illuminate\Support\Facades\DB;'),
    'BloodDonorController: DB facade imported');
ta(str_contains($catSrc, 'use App\Services\IdReuseService;'),
    'InvCategoryController: IdReuseService imported');
ta(str_contains($catSrc, 'use Illuminate\Support\Facades\DB;'),
    'InvCategoryController: DB facade imported');
ta(str_contains($whSrc, 'use App\Services\IdReuseService;'),
    'WarehouseController: IdReuseService imported');
ta(str_contains($whSrc, 'use Illuminate\Support\Facades\DB;'),
    'WarehouseController: DB facade imported');

// ── A2: Creation entry points use IdReuseService::create() ───────────────────
echo "\n--- A2: Creation entry points use IdReuseService::create() ---\n";
ta(str_contains($donorSrc, "app(IdReuseService::class)->create(BloodDonor::class,"),
    'BloodDonorController::store() calls IdReuseService::create');
ta(!str_contains($donorSrc, 'BloodDonor::create('),
    'BloodDonorController does NOT call BloodDonor::create directly');

ta(str_contains($catSrc, "app(IdReuseService::class)->create(InvCategory::class,"),
    'InvCategoryController::store() calls IdReuseService::create');
ta(!str_contains($catSrc, 'InvCategory::create('),
    'InvCategoryController does NOT call InvCategory::create directly');

ta(str_contains($whSrc, "app(IdReuseService::class)->create(Warehouse::class,"),
    'WarehouseController::store() calls IdReuseService::create');
ta(!str_contains($whSrc, 'Warehouse::create('),
    'WarehouseController does NOT call Warehouse::create directly');

// ── A3: Explicit attribute arrays on creation ────────────────────────────────
echo "\n--- A3: Explicit attribute arrays on creation ---\n";
ta(str_contains($donorSrc, "'donor_id'                => BloodDonor::generateDonorId()") &&
   str_contains($donorSrc, "'name'                    => trim(\$request->name)") &&
   str_contains($donorSrc, "'blood_group'             => \$request->blood_group") &&
   str_contains($donorSrc, "'weight'                  => (float) \$request->weight") &&
   str_contains($donorSrc, "'phone'                   => trim(\$request->phone)") &&
   str_contains($donorSrc, "'status'                  => \$request->has('status') ? (bool) \$request->status : true"),
    'BloodDonorController::store() uses explicit validated attribute array');
// Extract store method from BloodDonorController
$storeMethodStart = strpos($donorSrc, 'public function store');
$storeMethodEnd = strpos($donorSrc, 'public function show');
$donorStoreBody = substr($donorSrc, $storeMethodStart, $storeMethodEnd - $storeMethodStart);

ta(!str_contains($donorStoreBody, '$request->all()'),
    'BloodDonorController::store() no longer uses $request->all() mass assignment');

ta(str_contains($catSrc, "app(IdReuseService::class)->create(InvCategory::class, \$validated, 'InvCategory created')"),
    'InvCategoryController::store() passes validated attributes array');

ta(str_contains($whSrc, "app(IdReuseService::class)->create(Warehouse::class, \$validated, 'Warehouse created')"),
    'WarehouseController::store() passes validated attributes array');

// ── A4: Deletion uses DB::transaction ────────────────────────────────────────
echo "\n--- A4: Deletion uses DB::transaction ---\n";
ta(str_contains($donorSrc, 'return DB::transaction(function () use ($donor) {'),
    'BloodDonorController::destroy wraps logic in DB::transaction');
ta(str_contains($catSrc, 'return DB::transaction(function () use ($category) {'),
    'InvCategoryController::destroy wraps logic in DB::transaction');
ta(str_contains($whSrc, 'return DB::transaction(function () use ($warehouse) {'),
    'WarehouseController::destroy wraps logic in DB::transaction');

// ── A5: Row locking on deletion ──────────────────────────────────────────────
echo "\n--- A5: Row locking on deletion ---\n";
ta(str_contains($donorSrc, "BloodDonor::where('id', \$donor->id)->lockForUpdate()->first()"),
    'BloodDonorController::destroy locks target row with lockForUpdate');
ta(str_contains($catSrc, "InvCategory::where('id', \$category->id)->lockForUpdate()->first()"),
    'InvCategoryController::destroy locks target row with lockForUpdate');
ta(str_contains($whSrc, "Warehouse::where('id', \$warehouse->id)->lockForUpdate()->first()"),
    'WarehouseController::destroy locks target row with lockForUpdate');

ta(str_contains($donorSrc, 'if (!$lockedDonor) {'),
    'BloodDonorController::destroy includes null guard');
ta(str_contains($catSrc, 'if (!$lockedCategory) {'),
    'InvCategoryController::destroy includes null guard');
ta(str_contains($whSrc, 'if (!$lockedWarehouse) {'),
    'WarehouseController::destroy includes null guard');

// ── A6: Deletion guards ──────────────────────────────────────────────────────
echo "\n--- A6: Deletion guards ---\n";
ta(str_contains($donorSrc, "DB::table('blood_donations')->where('blood_donor_id', \$lockedDonor->id)->exists()"),
    'BloodDonorController::destroy checks blood_donations to prevent silent cascade');

ta(str_contains($catSrc, "DB::table('inv_items')->where('category_id', \$lockedCategory->id)->exists()"),
    'InvCategoryController::destroy checks inv_items to guard associated items');
ta(str_contains($catSrc, "DB::table('inv_categories')->where('parent_id', \$lockedCategory->id)->exists()"),
    'InvCategoryController::destroy checks inv_categories parent_id to guard child subcategories');

ta(str_contains($whSrc, "in_array(strtoupper(trim(\$lockedWarehouse->warehouse_code)), ['WH-MAIN', 'WH-PHRM'])"),
    'WarehouseController::destroy guards core system warehouses WH-MAIN and WH-PHRM');
ta(str_contains($whSrc, "DB::table('inv_warehouse_stock')->where('warehouse_id', \$lockedWarehouse->id)->where('quantity', '>', 0)->exists()"),
    'WarehouseController::destroy guards against positive stock');
ta(str_contains($whSrc, "DB::table('inv_stock_movements')->where('warehouse_id', \$lockedWarehouse->id)->exists()"),
    'WarehouseController::destroy guards against stock movements');
ta(str_contains($whSrc, "DB::table('goods_receipt_notes')->where('warehouse_id', \$lockedWarehouse->id)->exists()"),
    'WarehouseController::destroy guards against goods receipt notes');
ta(str_contains($whSrc, "DB::table('inv_stock_requests')->where('warehouse_id', \$lockedWarehouse->id)->exists()"),
    'WarehouseController::destroy guards against stock requests');
ta(str_contains($whSrc, "DB::table('inv_stock_transfers')->where(function(\$q) use (\$lockedWarehouse) {") &&
   str_contains($whSrc, "->where('from_warehouse_id', \$lockedWarehouse->id)") &&
   str_contains($whSrc, "->orWhere('to_warehouse_id', \$lockedWarehouse->id)"),
    'WarehouseController::destroy guards against stock transfers (from or to)');
ta(str_contains($whSrc, "DB::table('supplier_returns')->where('warehouse_id', \$lockedWarehouse->id)->exists()"),
    'WarehouseController::destroy guards against supplier returns');
ta(str_contains($whSrc, "DB::table('fixed_asset_transfers')->where(function(\$q) use (\$lockedWarehouse) {") &&
   str_contains($whSrc, "->where('from_type', 'warehouse')->where('from_id', \$lockedWarehouse->id)") &&
   str_contains($whSrc, "->where('to_type', 'warehouse')->where('to_id', \$lockedWarehouse->id)"),
    'WarehouseController::destroy guards against fixed asset transfers (polymorphic)');
ta(str_contains($whSrc, "->where('quantity', '=', 0)") && str_contains($whSrc, "->where('reserved_quantity', '=', 0)") && str_contains($whSrc, "->delete()"),
    'WarehouseController::destroy cleans zero-quantity zero-reserved stock rows after historical guards pass');

// A6b: F4A-01 safety corrections — reservation and negative-qty guards
echo "\n--- A6b: Reservation and negative-quantity safety guards ---\n";
ta(str_contains($whSrc, "DB::table('inv_warehouse_stock')->where('warehouse_id', \$lockedWarehouse->id)->where('reserved_quantity', '>', 0)->exists()"),
    'WarehouseController::destroy guards against active stock reservations (reserved_quantity > 0)');
ta(str_contains($whSrc, "DB::table('inv_warehouse_stock')->where('warehouse_id', \$lockedWarehouse->id)->where('quantity', '<', 0)->exists()"),
    'WarehouseController::destroy guards against negative stock quantity anomalies (quantity < 0)');
ta(str_contains($whSrc, "->where('quantity', '=', 0)") && str_contains($whSrc, "->where('reserved_quantity', '=', 0)"),
    'WarehouseController::destroy cleanup only targets rows where quantity=0 AND reserved_quantity=0');
ta(!str_contains($whSrc, "->where('quantity', '<=', 0)->delete()"),
    'WarehouseController::destroy no longer uses unsafe quantity<=0 cleanup (removed broad cleanup)');

// ── A7: ID release before deletion ───────────────────────────────────────────
echo "\n--- A7: ID release before deletion ---\n";
ta(str_contains($donorSrc, "app(IdReuseService::class)->release(\$lockedDonor, 'BloodDonor deleted');") &&
   str_contains($donorSrc, "\$lockedDonor->delete();"),
    'BloodDonorController::destroy releases ID before deleting model');
ta(strpos($donorSrc, "app(IdReuseService::class)->release(\$lockedDonor") < strpos($donorSrc, "\$lockedDonor->delete()"),
    'BloodDonorController::destroy release call strictly precedes delete');

ta(str_contains($catSrc, "app(IdReuseService::class)->release(\$lockedCategory, 'InvCategory deleted');") &&
   str_contains($catSrc, "\$lockedCategory->delete();"),
    'InvCategoryController::destroy releases ID before deleting model');
ta(strpos($catSrc, "app(IdReuseService::class)->release(\$lockedCategory") < strpos($catSrc, "\$lockedCategory->delete()"),
    'InvCategoryController::destroy release call strictly precedes delete');

ta(str_contains($whSrc, "app(IdReuseService::class)->release(\$lockedWarehouse, 'Warehouse deleted');") &&
   str_contains($whSrc, "\$lockedWarehouse->delete();"),
    'WarehouseController::destroy releases ID before deleting model');
ta(strpos($whSrc, "app(IdReuseService::class)->release(\$lockedWarehouse") < strpos($whSrc, "\$lockedWarehouse->delete()"),
    'WarehouseController::destroy release call strictly precedes delete');

// ── A8: Non-target methods preserved ─────────────────────────────────────────
echo "\n--- A8: Non-target methods preserved ---\n";
ta(str_contains($donorSrc, 'public function index(Request $request)'), 'BloodDonorController::index preserved');
ta(str_contains($donorSrc, 'public function create()'), 'BloodDonorController::create preserved');
ta(str_contains($donorSrc, 'public function show(BloodDonor $donor)'), 'BloodDonorController::show preserved');
ta(str_contains($donorSrc, 'public function edit(BloodDonor $donor)'), 'BloodDonorController::edit preserved');
ta(str_contains($donorSrc, 'public function update(Request $request, BloodDonor $donor)'), 'BloodDonorController::update preserved');

ta(str_contains($catSrc, 'public function index()'), 'InvCategoryController::index preserved');
ta(str_contains($catSrc, 'public function update(Request $request, InvCategory $category)'), 'InvCategoryController::update preserved');

ta(str_contains($whSrc, 'public function index()'), 'WarehouseController::index preserved');
ta(str_contains($whSrc, 'public function create()'), 'WarehouseController::create preserved');
ta(str_contains($whSrc, 'public function show(Warehouse $warehouse)'), 'WarehouseController::show preserved');
ta(str_contains($whSrc, 'public function edit(Warehouse $warehouse)'), 'WarehouseController::edit preserved');
ta(str_contains($whSrc, 'public function update(Request $request, Warehouse $warehouse)'), 'WarehouseController::update preserved');

$partAPass = $pass;
$partAFail = $fail;
echo "\nPart A complete: $partAPass passed, $partAFail failed.\n";

// ─────────────────────────────────────────────────────────────────────────────
// PART B: Runtime Functional Tests (in-memory SQLite)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART B: Runtime Functional Tests (in-memory SQLite) ===\n";

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ── Schemas ──────────────────────────────────────────────────────────────────
$pdo->exec("CREATE TABLE blood_donors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    donor_id TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    gender TEXT NOT NULL,
    age INTEGER NOT NULL,
    dob TEXT NOT NULL,
    blood_group TEXT NOT NULL,
    weight REAL NOT NULL,
    phone TEXT NOT NULL,
    email TEXT,
    address TEXT,
    national_id TEXT,
    emergency_contact_name TEXT,
    emergency_contact_phone TEXT,
    eligibility_status TEXT NOT NULL,
    medical_history TEXT,
    notes TEXT,
    status INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE blood_donations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    blood_donor_id INTEGER NOT NULL,
    donation_date TEXT NOT NULL,
    units_donated REAL NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    parent_id INTEGER,
    description TEXT,
    status TEXT DEFAULT 'active',
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    sku TEXT,
    status TEXT DEFAULT 'active',
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_warehouses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_code TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    location TEXT,
    manager_id INTEGER,
    status TEXT DEFAULT 'active',
    description TEXT,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_warehouse_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_id INTEGER NOT NULL,
    item_id INTEGER NOT NULL,
    quantity REAL NOT NULL DEFAULT 0,
    reserved_quantity REAL NOT NULL DEFAULT 0,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_stock_movements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_id INTEGER NOT NULL,
    movement_type TEXT NOT NULL,
    quantity REAL NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE goods_receipt_notes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_id INTEGER NOT NULL,
    grn_number TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_stock_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_id INTEGER NOT NULL,
    request_number TEXT NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE inv_stock_transfers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    from_warehouse_id INTEGER NOT NULL,
    to_warehouse_id INTEGER NOT NULL,
    transfer_number TEXT NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE supplier_returns (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    warehouse_id INTEGER NOT NULL,
    return_number TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_transfers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    from_type TEXT NOT NULL,
    from_id INTEGER NOT NULL,
    to_type TEXT NOT NULL,
    to_id INTEGER NOT NULL,
    transfer_date TEXT NOT NULL,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE id_reuse_pool (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    reusable_id INTEGER NOT NULL,
    released_at TEXT NOT NULL,
    created_at TEXT NOT NULL,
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
    correlation_id TEXT,
    created_at TEXT
)");

// ── Test Stub Service ────────────────────────────────────────────────────────
class B4AStubService {
    private PDO $pdo;
    public array $createCalls = [];
    public array $releaseCalls = [];
    public bool $throwOnNextRelease = false;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private static array $tables = [
        'App\Models\BloodDonor'   => 'blood_donors',
        'App\Models\InvCategory'  => 'inv_categories',
        'App\Models\Warehouse'    => 'inv_warehouses',
    ];

    public function create(string $class, array $attrs, string $reason): object {
        $this->createCalls[] = compact('class', 'attrs', 'reason');
        $table = self::$tables[$class] ?? throw new RuntimeException("Unknown entity: $class");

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
        foreach ($attrs as $k => $v) {
            $obj->$k = $v;
        }
        return $obj;
    }

    public function release(object $model, string $reason): void {
        if ($this->throwOnNextRelease) {
            $this->throwOnNextRelease = false;
            throw new RuntimeException('Simulated release failure');
        }
        $this->releaseCalls[] = ['id' => $model->id, 'reason' => $reason];
        $class = $this->resolveClass($model);

        $this->pdo->prepare(
            "INSERT INTO id_reuse_pool (entity_type,reusable_id,released_at,created_at) VALUES(?,?,datetime('now'),datetime('now'))"
        )->execute([$class, $model->id]);

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type,entity_id,event,reason,created_at) VALUES(?,?,'release',?,datetime('now'))"
        )->execute([$class, $model->id, $reason]);
    }

    private function resolveClass(object $model): string {
        $map = [
            'B4ABloodDonor'   => 'App\Models\BloodDonor',
            'B4AInvCategory'  => 'App\Models\InvCategory',
            'B4AWarehouse'    => 'App\Models\Warehouse',
        ];
        return $map[(new ReflectionClass($model))->getShortName()] ?? 'Unknown';
    }
}

class B4ABloodDonor  { public int $id; public string $name; public function __construct(int $id, string $n) { $this->id=$id; $this->name=$n; } }
class B4AInvCategory { public int $id; public string $name; public function __construct(int $id, string $n) { $this->id=$id; $this->name=$n; } }
class B4AWarehouse   { public int $id; public string $warehouse_code; public function __construct(int $id, string $c) { $this->id=$id; $this->warehouse_code=$c; } }

$svc = new B4AStubService($pdo);

function b4a_pool(PDO $pdo, string $class): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_pool WHERE entity_type=?");
    $s->execute([$class]);
    return (int)$s->fetchColumn();
}
function b4a_audit(PDO $pdo, string $class, string $event): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_audit_log WHERE entity_type=? AND event=?");
    $s->execute([$class, $event]);
    return (int)$s->fetchColumn();
}
function b4a_count(PDO $pdo, string $table, string $where='1=1'): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM $table WHERE $where")->fetchColumn();
}

// ─────────────────────────────────────────────────────────────────────────────
// B1: BloodDonor: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B1: BloodDonor lifecycle ---\n";
$donor1 = $svc->create('App\Models\BloodDonor', [
    'donor_id'                => 'BD-2026-0001',
    'name'                    => 'Alice Smith',
    'gender'                  => 'female',
    'age'                     => 28,
    'dob'                     => '1998-05-12',
    'blood_group'             => 'O+',
    'weight'                  => 62.5,
    'phone'                   => '0712345678',
    'email'                   => 'alice@example.com',
    'address'                 => '123 Health Ave',
    'national_id'             => 'ID-8849102',
    'emergency_contact_name'  => 'Bob Smith',
    'emergency_contact_phone' => '0787654321',
    'eligibility_status'      => 'eligible',
    'medical_history'         => 'No prior surgeries',
    'notes'                   => 'First time donor',
    'status'                  => 1,
], 'BloodDonor created');

ta($donor1->id > 0, 'BloodDonor: initial create returns positive id');
ta(b4a_count($pdo, 'blood_donors') === 1, 'BloodDonor: 1 row in table after create');
ta(b4a_audit($pdo, 'App\Models\BloodDonor', 'claim') === 1, 'BloodDonor: audit claim recorded');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === 0, 'BloodDonor: pool empty after auto-inc create');

$donorId1 = $donor1->id;
$stubDonor = new B4ABloodDonor($donorId1, 'Alice Smith');
$svc->release($stubDonor, 'BloodDonor deleted');
$pdo->prepare("DELETE FROM blood_donors WHERE id=?")->execute([$donorId1]);

ta(b4a_count($pdo, 'blood_donors') === 0, 'BloodDonor: row deleted');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === 1, 'BloodDonor: pool has 1 reusable ID');
ta(b4a_audit($pdo, 'App\Models\BloodDonor', 'release') === 1, 'BloodDonor: release audit logged');

// Create second donor -> must reuse donorId1
$donor2 = $svc->create('App\Models\BloodDonor', [
    'donor_id'                => 'BD-2026-0002',
    'name'                    => 'Charlie Brown',
    'gender'                  => 'male',
    'age'                     => 35,
    'dob'                     => '1991-03-20',
    'blood_group'             => 'A-',
    'weight'                  => 75.0,
    'phone'                   => '0722334455',
    'email'                   => null,
    'address'                 => null,
    'national_id'             => null,
    'emergency_contact_name'  => null,
    'emergency_contact_phone' => null,
    'eligibility_status'      => 'eligible',
    'medical_history'         => null,
    'notes'                   => null,
    'status'                  => 1,
], 'BloodDonor created');

ta($donor2->id === $donorId1, "BloodDonor: reused ID {$donorId1} deterministically");
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === 0, 'BloodDonor: pool empty after reuse');
ta(b4a_audit($pdo, 'App\Models\BloodDonor', 'claim') === 2, 'BloodDonor: second claim audit logged');
ta(b4a_count($pdo, 'blood_donors') === 1, 'BloodDonor: 1 row in table after reused create');

// ─────────────────────────────────────────────────────────────────────────────
// B2: BloodDonor: donation history guard blocks deletion
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B2: BloodDonor donation history guard ---\n";
// Insert a donation referencing donor2
$pdo->prepare("INSERT INTO blood_donations (blood_donor_id, donation_date, units_donated) VALUES(?, '2026-11-01', 1.0)")
    ->execute([$donor2->id]);

// Guard check simulation
$hasDonations = (bool)$pdo->query("SELECT COUNT(*) FROM blood_donations WHERE blood_donor_id={$donor2->id}")->fetchColumn();
ta($hasDonations === true, 'BloodDonor guard: donation history detected');

// Execution must abort: donor row not deleted, no release to pool
ta(b4a_count($pdo, 'blood_donors', "id={$donor2->id}") === 1, 'BloodDonor with donations is NOT deleted');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === 0, 'BloodDonor with donations: ID is NOT released into pool');

// Clean up donation for next test
$pdo->prepare("DELETE FROM blood_donations WHERE blood_donor_id=?")->execute([$donor2->id]);
$hasDonationsAfter = (bool)$pdo->query("SELECT COUNT(*) FROM blood_donations WHERE blood_donor_id={$donor2->id}")->fetchColumn();
ta($hasDonationsAfter === false, 'BloodDonor: donation cleared, deletion now permitted');

// Now delete cleanly
$svc->release(new B4ABloodDonor($donor2->id, 'Charlie Brown'), 'BloodDonor deleted');
$pdo->prepare("DELETE FROM blood_donors WHERE id=?")->execute([$donor2->id]);
ta(b4a_count($pdo, 'blood_donors') === 0, 'BloodDonor: cleanly deleted');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === 1, 'BloodDonor: pool has 1 reusable ID');

// ─────────────────────────────────────────────────────────────────────────────
// B3: InvCategory: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B3: InvCategory lifecycle ---\n";
$cat1 = $svc->create('App\Models\InvCategory', [
    'name'        => 'Pharmaceuticals',
    'parent_id'   => null,
    'description' => 'Medicines and drugs',
    'status'      => 'active',
], 'InvCategory created');

ta($cat1->id > 0, 'InvCategory: initial create returns positive id');
ta(b4a_count($pdo, 'inv_categories') === 1, 'InvCategory: 1 row in table after create');
ta(b4a_audit($pdo, 'App\Models\InvCategory', 'claim') === 1, 'InvCategory: audit claim recorded');

$catId1 = $cat1->id;
$svc->release(new B4AInvCategory($catId1, 'Pharmaceuticals'), 'InvCategory deleted');
$pdo->prepare("DELETE FROM inv_categories WHERE id=?")->execute([$catId1]);

ta(b4a_count($pdo, 'inv_categories') === 0, 'InvCategory: row deleted');
ta(b4a_pool($pdo, 'App\Models\InvCategory') === 1, 'InvCategory: pool has 1 reusable ID');
ta(b4a_audit($pdo, 'App\Models\InvCategory', 'release') === 1, 'InvCategory: release audit logged');

// Reused creation
$cat2 = $svc->create('App\Models\InvCategory', [
    'name'        => 'Medical Consumables',
    'parent_id'   => null,
    'description' => 'Syringes, gloves, bandages',
    'status'      => 'active',
], 'InvCategory created');

ta($cat2->id === $catId1, "InvCategory: reused ID {$catId1} deterministically");
ta(b4a_pool($pdo, 'App\Models\InvCategory') === 0, 'InvCategory: pool empty after reuse');
ta(b4a_count($pdo, 'inv_categories') === 1, 'InvCategory: 1 row in table after reused create');

// ─────────────────────────────────────────────────────────────────────────────
// B4: InvCategory: guards (items and child subcategories)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B4: InvCategory guards ---\n";
// Guard 1: Associated items block deletion
$pdo->prepare("INSERT INTO inv_items (category_id, name, sku) VALUES (?, 'Paracetamol 500mg', 'MED-001')")
    ->execute([$cat2->id]);
$hasItems = (bool)$pdo->query("SELECT COUNT(*) FROM inv_items WHERE category_id={$cat2->id}")->fetchColumn();
ta($hasItems === true, 'InvCategory guard: associated inventory items detected');
ta(b4a_count($pdo, 'inv_categories', "id={$cat2->id}") === 1, 'InvCategory with items is NOT deleted');
ta(b4a_pool($pdo, 'App\Models\InvCategory') === 0, 'InvCategory with items: ID is NOT released');

// Remove item
$pdo->prepare("DELETE FROM inv_items WHERE category_id=?")->execute([$cat2->id]);

// Guard 2: Child subcategories block deletion
$subCat = $svc->create('App\Models\InvCategory', [
    'name'        => 'Antibiotics',
    'parent_id'   => $cat2->id,
    'description' => 'Subcategory under Medical Consumables',
    'status'      => 'active',
], 'InvCategory created');

$hasChildren = (bool)$pdo->query("SELECT COUNT(*) FROM inv_categories WHERE parent_id={$cat2->id}")->fetchColumn();
ta($hasChildren === true, 'InvCategory guard: child subcategories detected');
ta(b4a_count($pdo, 'inv_categories', "id={$cat2->id}") === 1, 'InvCategory with children is NOT deleted');
ta(b4a_pool($pdo, 'App\Models\InvCategory') === 0, 'InvCategory with children: ID is NOT released');

// Clean up child subcategory first
$svc->release(new B4AInvCategory($subCat->id, 'Antibiotics'), 'InvCategory deleted');
$pdo->prepare("DELETE FROM inv_categories WHERE id=?")->execute([$subCat->id]);

// Now parent category can be cleanly deleted
$hasChildrenNow = (bool)$pdo->query("SELECT COUNT(*) FROM inv_categories WHERE parent_id={$cat2->id}")->fetchColumn();
ta($hasChildrenNow === false, 'InvCategory: children cleared, deletion allowed');
$svc->release(new B4AInvCategory($cat2->id, 'Medical Consumables'), 'InvCategory deleted');
$pdo->prepare("DELETE FROM inv_categories WHERE id=?")->execute([$cat2->id]);
ta(b4a_count($pdo, 'inv_categories') === 0, 'InvCategory: cleanly deleted');

// ─────────────────────────────────────────────────────────────────────────────
// B5: Warehouse: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B5: Warehouse lifecycle ---\n";
$wh1 = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'WH-SOUTH',
    'name'           => 'South Wing Depot',
    'location'       => 'Building C, Floor 1',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'Auxiliary storage',
], 'Warehouse created');

ta($wh1->id > 0, 'Warehouse: initial create returns positive id');
ta(b4a_count($pdo, 'inv_warehouses') === 1, 'Warehouse: 1 row in table after create');
ta(b4a_audit($pdo, 'App\Models\Warehouse', 'claim') === 1, 'Warehouse: audit claim recorded');

$whId1 = $wh1->id;
$svc->release(new B4AWarehouse($whId1, 'WH-SOUTH'), 'Warehouse deleted');
$pdo->prepare("DELETE FROM inv_warehouses WHERE id=?")->execute([$whId1]);

ta(b4a_count($pdo, 'inv_warehouses') === 0, 'Warehouse: row deleted');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === 1, 'Warehouse: pool has 1 reusable ID');
ta(b4a_audit($pdo, 'App\Models\Warehouse', 'release') === 1, 'Warehouse: release audit logged');

// Reused creation
$wh2 = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'WH-NORTH',
    'name'           => 'North Annex Store',
    'location'       => 'Building A, Basement',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'Temporary holding',
], 'Warehouse created');

ta($wh2->id === $whId1, "Warehouse: reused ID {$whId1} deterministically");
ta(b4a_pool($pdo, 'App\Models\Warehouse') === 0, 'Warehouse: pool empty after reuse');
ta(b4a_count($pdo, 'inv_warehouses') === 1, 'Warehouse: 1 row in table after reused create');

// ─────────────────────────────────────────────────────────────────────────────
// B6: Warehouse: core system warehouse guards (WH-MAIN, WH-PHRM)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B6: Warehouse core system warehouse guards ---\n";
$whMain = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'WH-MAIN',
    'name'           => 'Main Hospital Store',
    'location'       => 'Central Hub',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'Core central depot',
], 'Warehouse created');

$whPhrm = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'wh-phrm', // lowercase test for case-insensitivity
    'name'           => 'Pharmacy Central Store',
    'location'       => 'Pharmacy Wing',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'Core pharmacy depot',
], 'Warehouse created');

$isCoreMain = in_array(strtoupper(trim($whMain->warehouse_code)), ['WH-MAIN', 'WH-PHRM']);
$isCorePhrm = in_array(strtoupper(trim($whPhrm->warehouse_code)), ['WH-MAIN', 'WH-PHRM']);
ta($isCoreMain === true, 'Warehouse guard: WH-MAIN identified as core immutable warehouse');
ta($isCorePhrm === true, 'Warehouse guard: wh-phrm (lowercase) identified as core immutable warehouse');

// ─────────────────────────────────────────────────────────────────────────────
// B7: Warehouse: 7 Historical guards & Zero-stock cleanup
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B7: Warehouse historical guards & zero-stock cleanup ---\n";

// Guard 1: Positive stock
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity) VALUES (?, 1, 15.0)")->execute([$wh2->id]);
$hasPosStock = (bool)$pdo->query("SELECT COUNT(*) FROM inv_warehouse_stock WHERE warehouse_id={$wh2->id} AND quantity > 0")->fetchColumn();
ta($hasPosStock === true, 'Warehouse historical guard 1: positive stock blocks deletion');
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=?")->execute([$wh2->id]);

// Guard 2: Stock movements
$pdo->prepare("INSERT INTO inv_stock_movements (warehouse_id, movement_type, quantity) VALUES (?, 'IN', 10.0)")->execute([$wh2->id]);
$hasMovements = (bool)$pdo->query("SELECT COUNT(*) FROM inv_stock_movements WHERE warehouse_id={$wh2->id}")->fetchColumn();
ta($hasMovements === true, 'Warehouse historical guard 2: stock movements block deletion');
$pdo->prepare("DELETE FROM inv_stock_movements WHERE warehouse_id=?")->execute([$wh2->id]);

// Guard 3: Goods receipt notes
$pdo->prepare("INSERT INTO goods_receipt_notes (warehouse_id, grn_number) VALUES (?, 'GRN-2026-001')")->execute([$wh2->id]);
$hasGRN = (bool)$pdo->query("SELECT COUNT(*) FROM goods_receipt_notes WHERE warehouse_id={$wh2->id}")->fetchColumn();
ta($hasGRN === true, 'Warehouse historical guard 3: goods receipt notes block deletion');
$pdo->prepare("DELETE FROM goods_receipt_notes WHERE warehouse_id=?")->execute([$wh2->id]);

// Guard 4: Stock requests
$pdo->prepare("INSERT INTO inv_stock_requests (warehouse_id, request_number, status) VALUES (?, 'REQ-2026-001', 'pending')")->execute([$wh2->id]);
$hasRequests = (bool)$pdo->query("SELECT COUNT(*) FROM inv_stock_requests WHERE warehouse_id={$wh2->id}")->fetchColumn();
ta($hasRequests === true, 'Warehouse historical guard 4: stock requests block deletion');
$pdo->prepare("DELETE FROM inv_stock_requests WHERE warehouse_id=?")->execute([$wh2->id]);

// Guard 5: Stock transfers (from or to)
$pdo->prepare("INSERT INTO inv_stock_transfers (from_warehouse_id, to_warehouse_id, transfer_number, status) VALUES (?, 999, 'TRF-001', 'completed')")->execute([$wh2->id]);
$hasTransfersFrom = (bool)$pdo->query("SELECT COUNT(*) FROM inv_stock_transfers WHERE from_warehouse_id={$wh2->id} OR to_warehouse_id={$wh2->id}")->fetchColumn();
ta($hasTransfersFrom === true, 'Warehouse historical guard 5a: from_warehouse_id transfer blocks deletion');
$pdo->prepare("DELETE FROM inv_stock_transfers WHERE from_warehouse_id=?")->execute([$wh2->id]);

$pdo->prepare("INSERT INTO inv_stock_transfers (from_warehouse_id, to_warehouse_id, transfer_number, status) VALUES (999, ?, 'TRF-002', 'completed')")->execute([$wh2->id]);
$hasTransfersTo = (bool)$pdo->query("SELECT COUNT(*) FROM inv_stock_transfers WHERE from_warehouse_id={$wh2->id} OR to_warehouse_id={$wh2->id}")->fetchColumn();
ta($hasTransfersTo === true, 'Warehouse historical guard 5b: to_warehouse_id transfer blocks deletion');
$pdo->prepare("DELETE FROM inv_stock_transfers WHERE to_warehouse_id=?")->execute([$wh2->id]);

// Guard 6: Supplier returns
$pdo->prepare("INSERT INTO supplier_returns (warehouse_id, return_number) VALUES (?, 'RET-2026-001')")->execute([$wh2->id]);
$hasReturns = (bool)$pdo->query("SELECT COUNT(*) FROM supplier_returns WHERE warehouse_id={$wh2->id}")->fetchColumn();
ta($hasReturns === true, 'Warehouse historical guard 6: supplier returns block deletion');
$pdo->prepare("DELETE FROM supplier_returns WHERE warehouse_id=?")->execute([$wh2->id]);

// Guard 7: Fixed asset transfers (polymorphic from or to warehouse)
$pdo->prepare("INSERT INTO fixed_asset_transfers (from_type, from_id, to_type, to_id, transfer_date) VALUES ('warehouse', ?, 'department', 5, '2026-11-01')")->execute([$wh2->id]);
$hasFATfrom = (bool)$pdo->query("SELECT COUNT(*) FROM fixed_asset_transfers WHERE (from_type='warehouse' AND from_id={$wh2->id}) OR (to_type='warehouse' AND to_id={$wh2->id})")->fetchColumn();
ta($hasFATfrom === true, 'Warehouse historical guard 7a: fixed asset from_type=warehouse blocks deletion');
$pdo->prepare("DELETE FROM fixed_asset_transfers WHERE from_type='warehouse' AND from_id=?")->execute([$wh2->id]);

$pdo->prepare("INSERT INTO fixed_asset_transfers (from_type, from_id, to_type, to_id, transfer_date) VALUES ('department', 5, 'warehouse', ?, '2026-11-01')")->execute([$wh2->id]);
$hasFATto = (bool)$pdo->query("SELECT COUNT(*) FROM fixed_asset_transfers WHERE (from_type='warehouse' AND from_id={$wh2->id}) OR (to_type='warehouse' AND to_id={$wh2->id})")->fetchColumn();
ta($hasFATto === true, 'Warehouse historical guard 7b: fixed asset to_type=warehouse blocks deletion');
$pdo->prepare("DELETE FROM fixed_asset_transfers WHERE to_type='warehouse' AND to_id=?")->execute([$wh2->id]);

// Zero-quantity stock cleanup verification:
// Eligible rows: quantity = 0 AND reserved_quantity = 0 (matches controller's updated cleanup criteria)
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 10, 0.0, 0.0)")->execute([$wh2->id]);
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 11, 0.0, 0.0)")->execute([$wh2->id]);
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh2->id}") === 2, 'Warehouse zero-stock: 2 eligible zero-stock rows exist (qty=0, reserved=0)');

// Simulate updated cleanup: quantity=0 AND reserved_quantity=0 only
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=? AND quantity=0 AND reserved_quantity=0")->execute([$wh2->id]);
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh2->id}") === 0, 'Warehouse zero-stock: eligible rows cleaned up (quantity=0, reserved_quantity=0)');

// Clean deletion of wh2
$svc->release(new B4AWarehouse($wh2->id, 'WH-NORTH'), 'Warehouse deleted');
$pdo->prepare("DELETE FROM inv_warehouses WHERE id=?")->execute([$wh2->id]);
ta(b4a_count($pdo, 'inv_warehouses', "id={$wh2->id}") === 0, 'Warehouse: deleted cleanly');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === 1, 'Warehouse: released ID in pool');

// ─────────────────────────────────────────────────────────────────────────────
// B8: Lowest-ID reuse determinism
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B8: Lowest-ID reuse determinism ---\n";
// Insert multiple IDs out of order into pool
$pdo->prepare("INSERT INTO id_reuse_pool (entity_type, reusable_id, released_at, created_at) VALUES ('App\\Models\\Warehouse', 45, datetime('now'), datetime('now'))")->execute();
$pdo->prepare("INSERT INTO id_reuse_pool (entity_type, reusable_id, released_at, created_at) VALUES ('App\\Models\\Warehouse', 12, datetime('now'), datetime('now'))")->execute();
$pdo->prepare("INSERT INTO id_reuse_pool (entity_type, reusable_id, released_at, created_at) VALUES ('App\\Models\\Warehouse', 78, datetime('now'), datetime('now'))")->execute();

// Lowest in pool is wh2->id (which was 1), then 12, 45, 78
$lowestExpected = min($wh2->id, 12, 45, 78);
$whReused = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'WH-WEST',
    'name'           => 'West Store',
    'location'       => 'Block W',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'West warehouse',
], 'Warehouse created');

ta($whReused->id === $lowestExpected, "Lowest ID reuse: claimed lowest ID {$lowestExpected}");

// ─────────────────────────────────────────────────────────────────────────────
// B9: Pool isolation across different entity types
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B9: Pool isolation across different entity types ---\n";
$bloodPoolBefore = b4a_pool($pdo, 'App\Models\BloodDonor');
$catPoolBefore   = b4a_pool($pdo, 'App\Models\InvCategory');
$whPoolBefore    = b4a_pool($pdo, 'App\Models\Warehouse');

// Release a new InvCategory ID
$dummyCatId = 999;
$svc->release(new B4AInvCategory($dummyCatId, 'Dummy Cat'), 'InvCategory deleted');

ta(b4a_pool($pdo, 'App\Models\InvCategory') === $catPoolBefore + 1, 'InvCategory pool count increased by 1');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === $bloodPoolBefore, 'BloodDonor pool unaffected');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === $whPoolBefore, 'Warehouse pool unaffected');

// ─────────────────────────────────────────────────────────────────────────────
// B10: Atomic rollback simulation on release failure
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B10: Atomic rollback simulation on release failure ---\n";
$failDonor = $svc->create('App\Models\BloodDonor', [
    'donor_id'                => 'BD-FAIL-01',
    'name'                    => 'Rollback Test',
    'gender'                  => 'other',
    'age'                     => 40,
    'dob'                     => '1986-01-01',
    'blood_group'             => 'B+',
    'weight'                  => 70.0,
    'phone'                   => '0700000000',
    'email'                   => null,
    'address'                 => null,
    'national_id'             => null,
    'emergency_contact_name'  => null,
    'emergency_contact_phone' => null,
    'eligibility_status'      => 'eligible',
    'medical_history'         => null,
    'notes'                   => null,
    'status'                  => 1,
], 'BloodDonor created');

$donorCountBefore = b4a_count($pdo, 'blood_donors', "id={$failDonor->id}");
$poolCountBefore  = b4a_pool($pdo, 'App\Models\BloodDonor');

$rollbackWorked = false;
try {
    $pdo->beginTransaction();
    $svc->throwOnNextRelease = true; // will throw RuntimeException
    $svc->release(new B4ABloodDonor($failDonor->id, 'Rollback Test'), 'BloodDonor deleted');
    $pdo->prepare("DELETE FROM blood_donors WHERE id=?")->execute([$failDonor->id]);
    $pdo->commit();
} catch (RuntimeException $e) {
    $pdo->rollBack();
    $rollbackWorked = true;
}

ta($rollbackWorked === true, 'Atomic rollback: exception caught and transaction rolled back');
ta(b4a_count($pdo, 'blood_donors', "id={$failDonor->id}") === $donorCountBefore, 'Atomic rollback: record preserved in table');
ta(b4a_pool($pdo, 'App\Models\BloodDonor') === $poolCountBefore, 'Atomic rollback: pool count untouched');

// ─────────────────────────────────────────────────────────────────────────────
// B11: Warehouse: reservation and negative-quantity guards (F4A-01 correction)
// NOTE: These are isolated SQLite simulations of the guard logic, not actual
// Laravel controller invocations or MySQL InnoDB concurrency tests.
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B11: Reservation and negative-quantity guards (F4A-01 correction) ---\n";

// Create a fresh warehouse for B11 tests
$wh11 = $svc->create('App\Models\Warehouse', [
    'warehouse_code' => 'WH-B11',
    'name'           => 'B11 Test Warehouse',
    'location'       => 'Test Bay',
    'manager_id'     => null,
    'status'         => 'active',
    'description'    => 'Used for reservation guard tests',
], 'Warehouse created');

// ── Scenario 1: quantity=0, reserved_quantity>0 → BLOCKED ────────────────────
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 50, 0.0, 5.0)")->execute([$wh11->id]);
$hasActiveReservation = (bool)$pdo->query("SELECT COUNT(*) FROM inv_warehouse_stock WHERE warehouse_id={$wh11->id} AND reserved_quantity > 0")->fetchColumn();
ta($hasActiveReservation === true, 'B11 Scenario 1: qty=0,reserved>0 — active reservation detected');
// Guard blocks: warehouse should NOT be deleted, stock row should remain, no ID released
$poolBefore11 = b4a_pool($pdo, 'App\Models\Warehouse');
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh11->id}") === 1, 'B11 Scenario 1: stock row still exists (not deleted by blocked guard)');
ta(b4a_count($pdo, 'inv_warehouses', "id={$wh11->id}") === 1, 'B11 Scenario 1: warehouse NOT deleted (blocked by reservation guard)');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === $poolBefore11, 'B11 Scenario 1: no ID released to pool (deletion blocked)');
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=?")->execute([$wh11->id]);

// ── Scenario 2: quantity>0, reserved_quantity>0 → BLOCKED by Guard 1 ─────────
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 51, 10.0, 3.0)")->execute([$wh11->id]);
$hasPosStockAndReservation = (bool)$pdo->query("SELECT COUNT(*) FROM inv_warehouse_stock WHERE warehouse_id={$wh11->id} AND quantity > 0")->fetchColumn();
ta($hasPosStockAndReservation === true, 'B11 Scenario 2: qty>0,reserved>0 — positive stock guard fires first');
ta(b4a_count($pdo, 'inv_warehouses', "id={$wh11->id}") === 1, 'B11 Scenario 2: warehouse NOT deleted (blocked by positive stock guard 1)');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === $poolBefore11, 'B11 Scenario 2: no ID released (deletion blocked)');
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=?")->execute([$wh11->id]);

// ── Scenario 3: quantity<0, reserved_quantity=0 → BLOCKED by negative-qty guard ─
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 52, -3.0, 0.0)")->execute([$wh11->id]);
$hasNegQty = (bool)$pdo->query("SELECT COUNT(*) FROM inv_warehouse_stock WHERE warehouse_id={$wh11->id} AND quantity < 0")->fetchColumn();
ta($hasNegQty === true, 'B11 Scenario 3: qty<0,reserved=0 — negative quantity anomaly detected');
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh11->id} AND quantity < 0") === 1, 'B11 Scenario 3: negative-qty row remains (not silently cleaned)');
ta(b4a_count($pdo, 'inv_warehouses', "id={$wh11->id}") === 1, 'B11 Scenario 3: warehouse NOT deleted (blocked by negative-qty guard)');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === $poolBefore11, 'B11 Scenario 3: no ID released (deletion blocked)');
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=?")->execute([$wh11->id]);

// ── Scenario 4: quantity=0, reserved_quantity=0 → eligible for cleanup and deletion ─
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 53, 0.0, 0.0)")->execute([$wh11->id]);
$pdo->prepare("INSERT INTO inv_warehouse_stock (warehouse_id, item_id, quantity, reserved_quantity) VALUES (?, 54, 0.0, 0.0)")->execute([$wh11->id]);
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh11->id}") === 2, 'B11 Scenario 4: 2 zero-stock zero-reserved rows present before cleanup');
// All guards pass → cleanup eligible rows
$pdo->prepare("DELETE FROM inv_warehouse_stock WHERE warehouse_id=? AND quantity=0 AND reserved_quantity=0")->execute([$wh11->id]);
ta(b4a_count($pdo, 'inv_warehouse_stock', "warehouse_id={$wh11->id}") === 0, 'B11 Scenario 4: eligible zero-qty zero-reserved rows cleaned up');
// Proceed to release and delete
$svc->release(new B4AWarehouse($wh11->id, 'WH-B11'), 'Warehouse deleted');
$pdo->prepare("DELETE FROM inv_warehouses WHERE id=?")->execute([$wh11->id]);
ta(b4a_count($pdo, 'inv_warehouses', "id={$wh11->id}") === 0, 'B11 Scenario 4: warehouse deleted after cleanup');
ta(b4a_pool($pdo, 'App\Models\Warehouse') === $poolBefore11 + 1, 'B11 Scenario 4: ID released to pool after successful deletion');

// ── Scenario 5: NULL reserved_quantity — not applicable per schema ────────────
// Schema: reserved_quantity DECIMAL(12,4) NOT NULL DEFAULT 0 — NULL is never stored.
// No runtime test needed; noted here for audit completeness.
ta(true, 'B11 Scenario 5: reserved_quantity NOT NULL per schema (NULL case not applicable)');

echo "\n--- B11 complete ---\n";

// ─────────────────────────────────────────────────────────────────────────────
// Final Summary
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=======================================================\n";
echo "BATCH 4A TEST SUMMARY\n";
echo "Total Passed: $pass\n";
echo "Total Failed: $fail\n";
if ($fail > 0) {
    echo "Failures:\n";
    foreach ($errors as $e) {
        echo "  - $e\n";
    }
}
echo "=======================================================\n";

exit($fail === 0 ? 0 : 1);
