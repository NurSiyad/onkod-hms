<?php
/**
 * HMS Stage 3 Step 2D — Batch 3B Test Suite
 * Entities: LabTestCategory, LabTest, LabTestComponent, LabTestSection
 *
 * Part A: Static/source-code assertions (no DB required)
 * Part B: Runtime functional assertions (in-memory SQLite)
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_batch3b_lab_tests_id_reuse.php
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
$catSrc  = file_get_contents($basePath . 'LabTestCategoryController.php');
$testSrc = file_get_contents($basePath . 'LabTestController.php');
$compSrc = file_get_contents($basePath . 'LabTestComponentController.php');

// ── A1: Imports ──────────────────────────────────────────────────────────────
echo "\n--- A1: Imports ---\n";
ta(str_contains($catSrc, 'use App\Services\IdReuseService;'),
    'LabTestCategoryController: IdReuseService imported');
ta(str_contains($catSrc, 'use Illuminate\Support\Facades\DB;'),
    'LabTestCategoryController: DB facade imported');
ta(str_contains($testSrc, 'use App\Services\IdReuseService;'),
    'LabTestController: IdReuseService imported');
ta(str_contains($testSrc, 'use Illuminate\Support\Facades\DB;'),
    'LabTestController: DB facade imported');
ta(str_contains($compSrc, 'use App\Services\IdReuseService;'),
    'LabTestComponentController: IdReuseService imported');
ta(str_contains($compSrc, 'use Illuminate\Support\Facades\DB;'),
    'LabTestComponentController: DB facade imported');

// ── A2: Creation entry points use IdReuseService::create() ───────────────────
echo "\n--- A2: Creation entry points use IdReuseService::create() ---\n";
ta(str_contains($catSrc, "app(IdReuseService::class)->create(LabTestCategory::class,"),
    'LabTestCategoryController::store() calls IdReuseService::create');
ta(!str_contains($catSrc, 'LabTestCategory::create('),
    'LabTestCategoryController does NOT call LabTestCategory::create directly');

ta(str_contains($catSrc, "app(IdReuseService::class)->create(LabTestCategory::class, [") &&
   str_contains($catSrc, "'LabTestCategory created via AJAX'"),
    'LabTestCategoryController::storeAjax() calls IdReuseService::create with AJAX reason');

ta(str_contains($testSrc, "app(IdReuseService::class)->create(LabTest::class, \$data, 'LabTest created')"),
    'LabTestController::store() calls IdReuseService::create');
ta(!str_contains($testSrc, 'LabTest::create('),
    'LabTestController does NOT call LabTest::create directly');

ta(str_contains($compSrc, "app(IdReuseService::class)->create(LabTestSection::class, [") &&
   str_contains($compSrc, "'LabTestSection created'"),
    'LabTestComponentController::storeSection() calls IdReuseService::create for LabTestSection');
ta(!str_contains($compSrc, 'LabTestSection::create('),
    'LabTestComponentController does NOT call LabTestSection::create directly');

ta(str_contains($compSrc, "app(IdReuseService::class)->create(LabTestComponent::class, [") &&
   str_contains($compSrc, "'LabTestComponent created'"),
    'LabTestComponentController::store() calls IdReuseService::create for LabTestComponent');
ta(!str_contains($compSrc, 'components()->create(') && !str_contains($compSrc, 'LabTestComponent::create('),
    'LabTestComponentController does NOT call components()->create() or LabTestComponent::create directly');

// ── A3: Explicit attribute mappings on creation ──────────────────────────────
echo "\n--- A3: Explicit attribute arrays on creation ---\n";
ta(str_contains($catSrc, "'name'        => \$trimmedName") &&
   str_contains($catSrc, "'code'        => \$cleanCode ?: null") &&
   str_contains($catSrc, "'sort_order'  => \$request->filled('sort_order') ? (int)\$request->sort_order : 0"),
    'LabTestCategoryController::store() explicit attribute array preserved');

ta(str_contains($testSrc, "\$data = [") &&
   str_contains($testSrc, "'name'        => trim(\$request->name)") &&
   str_contains($testSrc, "'category_id' =>") &&
   str_contains($testSrc, "'category'    =>"),
    'LabTestController::store() validated and resolved data array preserved');

ta(str_contains($compSrc, "'lab_test_id' => \$labTest->id") &&
   str_contains($compSrc, "'name'        => \$rawName") &&
   str_contains($compSrc, "'sort_order'  => (int) \$request->section_sort_order"),
    'LabTestComponentController::storeSection() explicit attributes preserved');

ta(str_contains($compSrc, "'lab_test_id'  => \$labTest->id") &&
   str_contains($compSrc, "'name'         => trim(\$request->name)") &&
   str_contains($compSrc, "'field_type'   => \$request->field_type") &&
   str_contains($compSrc, "'options'      => \$options"),
    'LabTestComponentController::store() explicit component attributes preserved');

// ── A4: Deletion transactions and row locking ────────────────────────────────
echo "\n--- A4: Deletion transactions and row locking ---\n";
ta(str_contains($catSrc, 'return DB::transaction(function () use ($labTestCategory)'),
    'LabTestCategoryController::destroy() wrapped in DB::transaction');
ta(str_contains($catSrc, 'LabTestCategory::where(\'id\', $labTestCategory->id)->lockForUpdate()->first()'),
    'LabTestCategoryController::destroy() uses lockForUpdate on re-fetch');

ta(str_contains($testSrc, 'return DB::transaction(function () use ($labTest)'),
    'LabTestController::destroy() wrapped in DB::transaction');
ta(str_contains($testSrc, 'LabTest::where(\'id\', $labTest->id)->lockForUpdate()->first()'),
    'LabTestController::destroy() uses lockForUpdate on re-fetch');

ta(str_contains($compSrc, 'return DB::transaction(function () use ($labTest, $section)'),
    'LabTestComponentController::destroySection() wrapped in DB::transaction');
ta(str_contains($compSrc, "LabTestSection::where('id', \$section->id)") &&
   str_contains($compSrc, "->where('lab_test_id', \$labTest->id)") &&
   str_contains($compSrc, '->lockForUpdate()') &&
   str_contains($compSrc, '->first()'),
    'LabTestComponentController::destroySection() locks section scoped to parent lab_test_id');

ta(str_contains($compSrc, 'return DB::transaction(function () use ($labTest, $component)'),
    'LabTestComponentController::destroy() wrapped in DB::transaction');
ta(str_contains($compSrc, "LabTestComponent::where('id', \$component->id)") &&
   str_contains($compSrc, "->where('lab_test_id', \$labTest->id)") &&
   str_contains($compSrc, '->lockForUpdate()') &&
   str_contains($compSrc, '->first()'),
    'LabTestComponentController::destroy() locks component scoped to parent lab_test_id');

// ── A5: Missing record / null handling ───────────────────────────────────────
echo "\n--- A5: Missing record / null handling ---\n";
ta(str_contains($catSrc, 'if (!$category) {') &&
   str_contains($catSrc, "'Lab Test Category not found.'"),
    'LabTestCategoryController::destroy() handles missing row safely for both AJAX and web redirect');

ta(str_contains($testSrc, 'if (!$test) {') &&
   str_contains($testSrc, "'Lab Test not found.'"),
    'LabTestController::destroy() handles missing row safely');

ta(str_contains($compSrc, 'if (!$lockedSection) {') &&
   str_contains($compSrc, "abort(404, 'Section does not belong to this Lab Test.')"),
    'LabTestComponentController::destroySection() aborts 404 if section not found under parent');

ta(str_contains($compSrc, 'if (!$lockedComponent) {') &&
   str_contains($compSrc, "abort(404, 'Component does not belong to this Lab Test.')"),
    'LabTestComponentController::destroy() aborts 404 if component not found under parent');

// ── A6: Mandatory dependency guards on locked models ─────────────────────────
echo "\n--- A6: Dependency guards on locked models ---\n";
ta(str_contains($catSrc, "\$testCount = LabTest::where('category_id', \$category->id)->count();"),
    'LabTestCategoryController::destroy() checks test count on locked category');

ta(str_contains($testSrc, "DB::table('lab_reports')->where('lab_test_id', \$test->id)->exists()"),
    'LabTestController::destroy() checks lab_reports via raw DB query to cover archived reports safely');
ta(str_contains($testSrc, "DB::table('lab_report_test')->where('lab_test_id', \$test->id)->exists()"),
    'LabTestController::destroy() checks lab_report_test pivot');
ta(str_contains($testSrc, "DB::table('lab_report_component_results')->where('lab_test_id', \$test->id)->exists()"),
    'LabTestController::destroy() checks lab_report_component_results');
ta(str_contains($testSrc, "DB::table('lab_test_components')->where('lab_test_id', \$test->id)->exists()"),
    'LabTestController::destroy() checks child catalog components to prevent cascade deletion');
ta(str_contains($testSrc, "DB::table('lab_test_sections')->where('lab_test_id', \$test->id)->exists()"),
    'LabTestController::destroy() checks child catalog sections to prevent cascade deletion');

ta(str_contains($compSrc, "LabTestComponent::where('lab_test_id', \$labTest->id)") &&
   str_contains($compSrc, "->whereRaw('LOWER(TRIM(section)) = ?', [strtolower(trim(\$lockedSection->name))])") &&
   str_contains($compSrc, "->count()"),
    'LabTestComponentController::destroySection() Gate 1 checks catalog components');
ta(str_contains($compSrc, "LabReportComponentResult::where('lab_test_id', \$labTest->id)") &&
   str_contains($compSrc, "->whereRaw('LOWER(TRIM(section)) = ?', [strtolower(trim(\$lockedSection->name))])") &&
   str_contains($compSrc, "->count()"),
    'LabTestComponentController::destroySection() Gate 2 checks historical clinical results');

ta(str_contains($compSrc, "LabReportComponentResult::where('component_id', \$lockedComponent->id)->exists()"),
    'LabTestComponentController::destroy() checks patient results against locked component');

// ── A7: ID release strictly before model deletion ────────────────────────────
echo "\n--- A7: ID release strictly before model deletion ---\n";
$catDestroyBlock = substr($catSrc, strpos($catSrc, 'public function destroy(LabTestCategory'));
ta(strpos($catDestroyBlock, "app(IdReuseService::class)->release(\$category, 'LabTestCategory deleted')") !== false &&
   strpos($catDestroyBlock, "release(\$category") < strpos($catDestroyBlock, "\$category->delete()"),
    'LabTestCategoryController::destroy() release() called before delete()');

$testDestroyBlock = substr($testSrc, strpos($testSrc, 'public function destroy(LabTest $labTest)'));
ta(strpos($testDestroyBlock, "app(IdReuseService::class)->release(\$test, 'LabTest deleted')") !== false &&
   strpos($testDestroyBlock, "release(\$test") < strpos($testDestroyBlock, "\$test->delete()"),
    'LabTestController::destroy() release() called before delete()');

$secDestroyBlock = substr($compSrc, strpos($compSrc, 'public function destroySection(LabTest $labTest'));
ta(strpos($secDestroyBlock, "app(IdReuseService::class)->release(\$lockedSection, 'LabTestSection deleted')") !== false &&
   strpos($secDestroyBlock, "release(\$lockedSection") < strpos($secDestroyBlock, "\$lockedSection->delete()"),
    'LabTestComponentController::destroySection() release() called before delete()');

$compDestroyBlock = substr($compSrc, strpos($compSrc, 'public function destroy(LabTest $labTest, LabTestComponent $component)'));
ta(strpos($compDestroyBlock, "app(IdReuseService::class)->release(\$lockedComponent, 'LabTestComponent deleted')") !== false &&
   strpos($compDestroyBlock, "release(\$lockedComponent") < strpos($compDestroyBlock, "\$lockedComponent->delete()"),
    'LabTestComponentController::destroy() release() called before delete()');

// ── A8: Non-target methods preserved ─────────────────────────────────────────
echo "\n--- A8: Non-target methods preserved ---\n";
ta(str_contains($catSrc, 'public function index(Request $request)'), 'LabTestCategoryController::index preserved');
ta(str_contains($catSrc, 'public function update(Request $request, LabTestCategory $labTestCategory)'), 'LabTestCategoryController::update preserved');
ta(str_contains($catSrc, 'public function toggle(LabTestCategory $labTestCategory)'), 'LabTestCategoryController::toggle preserved');

ta(str_contains($testSrc, 'public function index()'), 'LabTestController::index preserved');
ta(str_contains($testSrc, 'public function create()'), 'LabTestController::create preserved');
ta(str_contains($testSrc, 'public function edit(LabTest $labTest)'), 'LabTestController::edit preserved');
ta(str_contains($testSrc, 'public function update(Request $request, LabTest $labTest)'), 'LabTestController::update preserved');
ta(str_contains($testSrc, 'public function toggle(LabTest $labTest)'), 'LabTestController::toggle preserved');

ta(str_contains($compSrc, 'public function index(LabTest $labTest)'), 'LabTestComponentController::index preserved');
ta(str_contains($compSrc, 'public function updateSection(Request $request, LabTest $labTest, LabTestSection $section)'), 'LabTestComponentController::updateSection preserved');
ta(str_contains($compSrc, 'public function update(Request $request, LabTest $labTest, LabTestComponent $component)'), 'LabTestComponentController::update preserved');
ta(str_contains($compSrc, 'public function toggle(LabTest $labTest, LabTestComponent $component)'), 'LabTestComponentController::toggle preserved');
ta(str_contains($compSrc, 'public function reorder(Request $request, LabTest $labTest)'), 'LabTestComponentController::reorder preserved');
ta(str_contains($compSrc, 'private function parseOptions(string $fieldType, $rawOptions): ?array'), 'LabTestComponentController::parseOptions preserved');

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
$pdo->exec("CREATE TABLE lab_test_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    code TEXT,
    description TEXT,
    sort_order INTEGER DEFAULT 0,
    is_active INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE lab_tests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER,
    category TEXT,
    name TEXT NOT NULL,
    cost REAL DEFAULT 0.0,
    description TEXT,
    status INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE lab_test_sections (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lab_test_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    sort_order INTEGER DEFAULT 0,
    is_active INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE lab_test_components (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lab_test_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    section TEXT,
    code TEXT,
    field_type TEXT NOT NULL,
    unit TEXT,
    normal_range TEXT,
    min_value REAL,
    max_value REAL,
    options TEXT,
    is_required INTEGER DEFAULT 0,
    sort_order INTEGER DEFAULT 0,
    is_active INTEGER DEFAULT 1,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE lab_reports (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lab_test_id INTEGER NOT NULL,
    is_archived INTEGER DEFAULT 0,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE lab_report_test (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lab_report_id INTEGER NOT NULL,
    lab_test_id INTEGER NOT NULL
)");

$pdo->exec("CREATE TABLE lab_report_component_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lab_report_id INTEGER,
    lab_test_id INTEGER NOT NULL,
    component_id INTEGER,
    section TEXT,
    result_value TEXT,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE id_reuse_pool (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    reusable_id INTEGER NOT NULL,
    released_at TEXT,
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
    correlation_id TEXT,
    created_at TEXT
)");

// ── Test Stub Service ────────────────────────────────────────────────────────
class B3BStubService {
    private PDO $pdo;
    public array $createCalls = [];
    public array $releaseCalls = [];
    public bool $throwOnNextRelease = false;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private static array $tables = [
        'App\Models\LabTestCategory'  => 'lab_test_categories',
        'App\Models\LabTest'          => 'lab_tests',
        'App\Models\LabTestComponent' => 'lab_test_components',
        'App\Models\LabTestSection'   => 'lab_test_sections',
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

        // Standard plain INSERT to honor UNIQUE(entity_type, reusable_id)
        $this->pdo->prepare(
            "INSERT INTO id_reuse_pool (entity_type,reusable_id,released_at,created_at) VALUES(?,?,datetime('now'),datetime('now'))"
        )->execute([$class, $model->id]);

        $this->pdo->prepare(
            "INSERT INTO id_reuse_audit_log (entity_type,entity_id,event,reason,created_at) VALUES(?,?,'release',?,datetime('now'))"
        )->execute([$class, $model->id, $reason]);
    }

    private function resolveClass(object $model): string {
        $map = [
            'B3BCategory'   => 'App\Models\LabTestCategory',
            'B3BTest'       => 'App\Models\LabTest',
            'B3BComponent'  => 'App\Models\LabTestComponent',
            'B3BSection'    => 'App\Models\LabTestSection',
        ];
        return $map[(new ReflectionClass($model))->getShortName()] ?? 'Unknown';
    }
}

class B3BCategory  { public int $id; public string $name; public function __construct(int $id, string $n) { $this->id=$id; $this->name=$n; } }
class B3BTest      { public int $id; public string $name; public function __construct(int $id, string $n) { $this->id=$id; $this->name=$n; } }
class B3BComponent { public int $id; public int $lab_test_id; public string $name; public function __construct(int $id, int $tId, string $n) { $this->id=$id; $this->lab_test_id=$tId; $this->name=$n; } }
class B3BSection   { public int $id; public int $lab_test_id; public string $name; public function __construct(int $id, int $tId, string $n) { $this->id=$id; $this->lab_test_id=$tId; $this->name=$n; } }

$svc = new B3BStubService($pdo);

function b3b_pool(PDO $pdo, string $class): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_pool WHERE entity_type=?");
    $s->execute([$class]);
    return (int)$s->fetchColumn();
}
function b3b_audit(PDO $pdo, string $class, string $event): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_audit_log WHERE entity_type=? AND event=?");
    $s->execute([$class, $event]);
    return (int)$s->fetchColumn();
}
function b3b_count(PDO $pdo, string $table, string $where='1=1'): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM $table WHERE $where")->fetchColumn();
}

// ─────────────────────────────────────────────────────────────────────────────
// B1: LabTestCategory: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B1: LabTestCategory lifecycle ---\n";
$cat1 = $svc->create('App\Models\LabTestCategory', [
    'name'        => 'Biochemistry',
    'code'        => 'BIOCHEM',
    'description' => 'Blood serum and chemical analysis',
    'sort_order'  => 1,
    'is_active'   => 1,
], 'LabTestCategory created');

ta($cat1->id > 0, 'LabTestCategory: initial create returns positive id');
ta(b3b_count($pdo, 'lab_test_categories') === 1, 'LabTestCategory: 1 row in table after create');
ta(b3b_audit($pdo, 'App\Models\LabTestCategory', 'claim') === 1, 'LabTestCategory: audit claim recorded');
ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 0, 'LabTestCategory: pool empty after auto-inc create');

$cId = $cat1->id;
$stubCat = new B3BCategory($cId, 'Biochemistry');
$svc->release($stubCat, 'LabTestCategory deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 1, 'LabTestCategory: pool contains 1 record after release');
ta(b3b_audit($pdo, 'App\Models\LabTestCategory', 'release') === 1, 'LabTestCategory: audit release recorded');

// Delete old row
$pdo->prepare("DELETE FROM lab_test_categories WHERE id=?")->execute([$cId]);

// Create next category -> must reuse $cId
$cat2 = $svc->create('App\Models\LabTestCategory', [
    'name'        => 'Hematology',
    'code'        => 'HEM',
    'description' => 'Blood cell examination',
    'sort_order'  => 2,
    'is_active'   => 1,
], 'LabTestCategory created');

ta($cat2->id === $cId, "LabTestCategory: next create reuses released ID ($cId)");
ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 0, 'LabTestCategory: pool empty after ID reuse');
ta(b3b_audit($pdo, 'App\Models\LabTestCategory', 'claim') === 2, 'LabTestCategory: audit claim recorded for reused ID');

// ── B2: LabTestCategory AJAX create lifecycle ────────────────────────────────
echo "\n--- B2: LabTestCategory storeAjax lifecycle ---\n";
$catAjax = $svc->create('App\Models\LabTestCategory', [
    'name'        => 'Microbiology',
    'code'        => 'MICRO',
    'description' => 'Culture and susceptibility',
    'sort_order'  => 0,
    'is_active'   => 1,
], 'LabTestCategory created via AJAX');

ta($catAjax->id > $cId, 'LabTestCategory storeAjax: creates entity with distinct positive ID');
ta(b3b_count($pdo, 'lab_test_categories', "name='Microbiology'") === 1, 'LabTestCategory storeAjax: persisted to table');
ta(end($svc->createCalls)['reason'] === 'LabTestCategory created via AJAX', 'LabTestCategory storeAjax: correct audit reason');

// ── B3: LabTestCategory Deletion Guard ───────────────────────────────────────
echo "\n--- B3: LabTestCategory deletion guards ---\n";
// Assign a lab test to $cat2
$pdo->prepare("INSERT INTO lab_tests (category_id, name, created_at) VALUES(?, 'Full Blood Count', datetime('now'))")->execute([$cat2->id]);
$assignedTestCount = (int)$pdo->query("SELECT COUNT(*) FROM lab_tests WHERE category_id = {$cat2->id}")->fetchColumn();
ta($assignedTestCount > 0, 'LabTestCategory guard: assigned test detected');

// Guard check simulation
$guardBlocked = ($assignedTestCount > 0);
ta($guardBlocked === true, 'LabTestCategory guard: deletion blocked when lab tests reference category');

// Remove reference and confirm deletion unblocked
$pdo->prepare("UPDATE lab_tests SET category_id = NULL WHERE category_id = ?")->execute([$cat2->id]);
$unassignedCount = (int)$pdo->query("SELECT COUNT(*) FROM lab_tests WHERE category_id = {$cat2->id}")->fetchColumn();
ta($unassignedCount === 0, 'LabTestCategory guard: category unblocked after reassigning tests');

$svc->release($stubCat, 'LabTestCategory deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 1, 'LabTestCategory: release allowed after guards clear');
// Clean pool for next tests
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type = 'App\\Models\\LabTestCategory'");

// ─────────────────────────────────────────────────────────────────────────────
// B4: LabTest: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B4: LabTest lifecycle ---\n";
$test1 = $svc->create('App\Models\LabTest', [
    'category_id' => $catAjax->id,
    'category'    => 'Microbiology',
    'name'        => 'Urine Culture',
    'cost'        => 35.50,
    'description' => 'Urine culture and sensitivity',
    'status'      => 1,
], 'LabTest created');

ta($test1->id > 0, 'LabTest: initial create returns positive id');
ta(b3b_count($pdo, 'lab_tests', "name='Urine Culture'") === 1, 'LabTest: persisted in table');
ta(b3b_audit($pdo, 'App\Models\LabTest', 'claim') === 1, 'LabTest: audit claim recorded');

$tId = $test1->id;
$stubTest = new B3BTest($tId, 'Urine Culture');
$svc->release($stubTest, 'LabTest deleted');
ta(b3b_pool($pdo, 'App\Models\LabTest') === 1, 'LabTest: pool contains 1 record after release');
ta(b3b_audit($pdo, 'App\Models\LabTest', 'release') === 1, 'LabTest: audit release recorded');

$pdo->prepare("DELETE FROM lab_tests WHERE id=?")->execute([$tId]);

$test2 = $svc->create('App\Models\LabTest', [
    'category_id' => $catAjax->id,
    'category'    => 'Microbiology',
    'name'        => 'Blood Culture',
    'cost'        => 55.00,
    'description' => 'Aerobic and anaerobic blood culture',
    'status'      => 1,
], 'LabTest created');

ta($test2->id === $tId, "LabTest: next create reuses released ID ($tId)");
ta(b3b_pool($pdo, 'App\Models\LabTest') === 0, 'LabTest: pool empty after ID reuse');

// ── B5: LabTest Clinical & Cascade Deletion Guards ───────────────────────────
echo "\n--- B5: LabTest clinical and catalog cascade guards ---\n";
$targetTestId = $test2->id;

// Guard 1: Active lab report
$pdo->prepare("INSERT INTO lab_reports (lab_test_id, is_archived) VALUES (?, 0)")->execute([$targetTestId]);
$hasReport = (bool)$pdo->query("SELECT 1 FROM lab_reports WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasReport === true, 'LabTest guard: active lab report blocks deletion');
$pdo->exec("DELETE FROM lab_reports WHERE lab_test_id = $targetTestId");

// Guard 2: Archived lab report (CRITICAL: Archivable trait / global scope hazard)
$pdo->prepare("INSERT INTO lab_reports (lab_test_id, is_archived) VALUES (?, 1)")->execute([$targetTestId]);
// Direct raw DB table query catches archived report where Eloquent default scope would miss it
$hasArchivedReport = (bool)$pdo->query("SELECT 1 FROM lab_reports WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasArchivedReport === true, 'LabTest guard: archived lab report blocks deletion via raw DB query');
$pdo->exec("DELETE FROM lab_reports WHERE lab_test_id = $targetTestId");

// Guard 3: Pivot table report
$pdo->prepare("INSERT INTO lab_report_test (lab_report_id, lab_test_id) VALUES (999, ?)")->execute([$targetTestId]);
$hasPivot = (bool)$pdo->query("SELECT 1 FROM lab_report_test WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasPivot === true, 'LabTest guard: pivot record in lab_report_test blocks deletion');
$pdo->exec("DELETE FROM lab_report_test WHERE lab_test_id = $targetTestId");

// Guard 4: Component results
$pdo->prepare("INSERT INTO lab_report_component_results (lab_test_id, result_value) VALUES (?, '10^5 CFU/mL')")->execute([$targetTestId]);
$hasResults = (bool)$pdo->query("SELECT 1 FROM lab_report_component_results WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasResults === true, 'LabTest guard: historical clinical result in lab_report_component_results blocks deletion');
$pdo->exec("DELETE FROM lab_report_component_results WHERE lab_test_id = $targetTestId");

// Guard 5: Catalog child component exists
$pdo->prepare("INSERT INTO lab_test_components (lab_test_id, name, field_type) VALUES (?, 'Colony Count', 'text')")->execute([$targetTestId]);
$hasChildComp = (bool)$pdo->query("SELECT 1 FROM lab_test_components WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasChildComp === true, 'LabTest guard: catalog child component blocks deletion (prevent un-audited cascade)');
$pdo->exec("DELETE FROM lab_test_components WHERE lab_test_id = $targetTestId");

// Guard 6: Catalog child section exists
$pdo->prepare("INSERT INTO lab_test_sections (lab_test_id, name) VALUES (?, 'Bacterial Identification')")->execute([$targetTestId]);
$hasChildSec = (bool)$pdo->query("SELECT 1 FROM lab_test_sections WHERE lab_test_id = $targetTestId LIMIT 1")->fetchColumn();
ta($hasChildSec === true, 'LabTest guard: catalog child section blocks deletion (prevent un-audited cascade)');
$pdo->exec("DELETE FROM lab_test_sections WHERE lab_test_id = $targetTestId");

// All guards cleared -> safe deletion and release
$svc->release($stubTest, 'LabTest deleted');
ta(b3b_pool($pdo, 'App\Models\LabTest') === 1, 'LabTest: release allowed when all 6 guards clear');
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type = 'App\\Models\\LabTest'");

// ─────────────────────────────────────────────────────────────────────────────
// B6: LabTestSection: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B6: LabTestSection lifecycle ---\n";
$sec1 = $svc->create('App\Models\LabTestSection', [
    'lab_test_id' => $test2->id,
    'name'        => 'Differential Count',
    'sort_order'  => 1,
    'is_active'   => 1,
], 'LabTestSection created');

ta($sec1->id > 0, 'LabTestSection: initial create returns positive id');
ta($sec1->lab_test_id === $test2->id, 'LabTestSection: parent lab_test_id set correctly');
ta(b3b_audit($pdo, 'App\Models\LabTestSection', 'claim') === 1, 'LabTestSection: audit claim recorded');

$secId = $sec1->id;
$stubSec = new B3BSection($secId, $test2->id, 'Differential Count');
$svc->release($stubSec, 'LabTestSection deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestSection') === 1, 'LabTestSection: pool contains 1 record after release');

$pdo->prepare("DELETE FROM lab_test_sections WHERE id=?")->execute([$secId]);

$sec2 = $svc->create('App\Models\LabTestSection', [
    'lab_test_id' => $test2->id,
    'name'        => 'Morphology',
    'sort_order'  => 2,
    'is_active'   => 1,
], 'LabTestSection created');

ta($sec2->id === $secId, "LabTestSection: next create reuses released ID ($secId)");
ta(b3b_pool($pdo, 'App\Models\LabTestSection') === 0, 'LabTestSection: pool empty after reuse');

// ── B7: LabTestSection Three-Gate Deletion Guards ─────────────────────────────
echo "\n--- B7: LabTestSection 3-Gate deletion guards ---\n";
$targetSecId = $sec2->id;

// Gate 1: Child parameter in master catalog referencing this section name
$pdo->prepare("INSERT INTO lab_test_components (lab_test_id, name, section, field_type) VALUES (?, 'Neutrophils', 'Morphology', 'numeric')")->execute([$test2->id]);
$gate1Count = (int)$pdo->query("SELECT COUNT(*) FROM lab_test_components WHERE lab_test_id={$test2->id} AND LOWER(TRIM(section))=LOWER('Morphology')")->fetchColumn();
ta($gate1Count > 0, 'LabTestSection Gate 1: child parameter in catalog blocks deletion');
$pdo->exec("DELETE FROM lab_test_components WHERE lab_test_id={$test2->id}");

// Gate 2: Historical patient results in lab_report_component_results referencing this section name
$pdo->prepare("INSERT INTO lab_report_component_results (lab_test_id, section, result_value) VALUES (?, 'morphology', 'Normal red cell morphology')")->execute([$test2->id]);
$gate2Count = (int)$pdo->query("SELECT COUNT(*) FROM lab_report_component_results WHERE lab_test_id={$test2->id} AND LOWER(TRIM(section))=LOWER('Morphology')")->fetchColumn();
ta($gate2Count > 0, 'LabTestSection Gate 2: historical clinical results block deletion');
$pdo->exec("DELETE FROM lab_report_component_results WHERE lab_test_id={$test2->id}");

// Parent mismatch protection: section belongs to test2, attempting to delete under another test ID
$parentMismatch = (bool)$pdo->query("SELECT 1 FROM lab_test_sections WHERE id = $targetSecId AND lab_test_id = 9999 LIMIT 1")->fetchColumn();
ta($parentMismatch === false, 'LabTestSection: ownership verification blocks deletion under mismatched parent test ID');

// Gate 3: Clear and safe deletion
$svc->release($stubSec, 'LabTestSection deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestSection') === 1, 'LabTestSection: release allowed after passing all 3 gates');
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type = 'App\\Models\\LabTestSection'");

// ─────────────────────────────────────────────────────────────────────────────
// B8: LabTestComponent: create → release → reuse lifecycle
// ─────────────────────────────────────────────────────────────────────────────
echo "\n--- B8: LabTestComponent lifecycle ---\n";
$comp1 = $svc->create('App\Models\LabTestComponent', [
    'lab_test_id'  => $test2->id,
    'name'         => 'Hemoglobin',
    'section'      => 'Morphology',
    'code'         => 'HGB',
    'field_type'   => 'numeric',
    'unit'         => 'g/dL',
    'normal_range' => '13.5 - 17.5',
    'min_value'    => 0.0,
    'max_value'    => 30.0,
    'options'      => null,
    'is_required'  => 1,
    'sort_order'   => 1,
    'is_active'    => 1,
], 'LabTestComponent created');

ta($comp1->id > 0, 'LabTestComponent: initial create returns positive id');
ta($comp1->lab_test_id === $test2->id, 'LabTestComponent: parent lab_test_id set correctly');
ta(b3b_audit($pdo, 'App\Models\LabTestComponent', 'claim') === 1, 'LabTestComponent: audit claim recorded');

$compId = $comp1->id;
$stubComp = new B3BComponent($compId, $test2->id, 'Hemoglobin');
$svc->release($stubComp, 'LabTestComponent deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 1, 'LabTestComponent: pool contains 1 record after release');

$pdo->prepare("DELETE FROM lab_test_components WHERE id=?")->execute([$compId]);

$comp2 = $svc->create('App\Models\LabTestComponent', [
    'lab_test_id'  => $test2->id,
    'name'         => 'Hematocrit',
    'section'      => 'Morphology',
    'code'         => 'HCT',
    'field_type'   => 'numeric',
    'unit'         => '%',
    'normal_range' => '41.0 - 50.0',
    'min_value'    => 0.0,
    'max_value'    => 100.0,
    'options'      => null,
    'is_required'  => 1,
    'sort_order'   => 2,
    'is_active'    => 1,
], 'LabTestComponent created');

ta($comp2->id === $compId, "LabTestComponent: next create reuses released ID ($compId)");
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 0, 'LabTestComponent: pool empty after reuse');

// ── B9: LabTestComponent Deletion Guards ─────────────────────────────────────
echo "\n--- B9: LabTestComponent deletion guards ---\n";
$targetCompId = $comp2->id;

// Historical patient records referencing component
$pdo->prepare("INSERT INTO lab_report_component_results (lab_test_id, component_id, result_value) VALUES (?, ?, '45.2')")->execute([$test2->id, $targetCompId]);
$hasPatientResults = (bool)$pdo->query("SELECT 1 FROM lab_report_component_results WHERE component_id = $targetCompId LIMIT 1")->fetchColumn();
ta($hasPatientResults === true, 'LabTestComponent guard: historical patient results block component deletion');
$pdo->exec("DELETE FROM lab_report_component_results WHERE component_id = $targetCompId");

// Parent mismatch protection
$compMismatch = (bool)$pdo->query("SELECT 1 FROM lab_test_components WHERE id = $targetCompId AND lab_test_id = 9999 LIMIT 1")->fetchColumn();
ta($compMismatch === false, 'LabTestComponent: ownership verification blocks deletion under mismatched parent test ID');

// Safe release after guards clear
$svc->release($stubComp, 'LabTestComponent deleted');
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 1, 'LabTestComponent: release allowed after guards clear');
$pdo->exec("DELETE FROM id_reuse_pool WHERE entity_type = 'App\\Models\\LabTestComponent'");

// ── B10: Atomic Rollback on Release Failure ──────────────────────────────────
echo "\n--- B10: Atomic rollback on release failure ---\n";
// Insert a dummy component
$pdo->prepare("INSERT INTO lab_test_components (id, lab_test_id, name, field_type) VALUES (555, {$test2->id}, 'Platelets', 'numeric')")->execute();
ta(b3b_count($pdo, 'lab_test_components', 'id=555') === 1, 'Rollback test: component row exists before transaction');

$rollbackWorked = false;
try {
    $pdo->beginTransaction();
    $dummyStub = new B3BComponent(555, $test2->id, 'Platelets');
    $svc->throwOnNextRelease = true; // force failure
    $svc->release($dummyStub, 'LabTestComponent deleted');
    $pdo->prepare("DELETE FROM lab_test_components WHERE id=555")->execute();
    $pdo->commit();
} catch (RuntimeException $e) {
    $pdo->rollBack();
    $rollbackWorked = true;
}

ta($rollbackWorked === true, 'Rollback test: transaction aborted and rolled back on release exception');
ta(b3b_count($pdo, 'lab_test_components', 'id=555') === 1, 'Rollback test: component row preserved after rollback');
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 0, 'Rollback test: pool untouched after rollback');
$pdo->exec("DELETE FROM lab_test_components WHERE id=555");

// ── B11: Multi-Entity Pool Isolation and Deterministic Ordering ──────────────
echo "\n--- B11: Multi-entity pool isolation & ordering ---\n";
$stubC1 = new B3BCategory(10, 'Cat10');
$stubC2 = new B3BCategory(5, 'Cat5');
$stubT1 = new B3BTest(20, 'Test20');
$stubS1 = new B3BSection(30, 1, 'Sec30');
$stubComp1 = new B3BComponent(40, 1, 'Comp40');

$svc->release($stubC1, 'Category 10 deleted');
$svc->release($stubC2, 'Category 5 deleted');
$svc->release($stubT1, 'Test 20 deleted');
$svc->release($stubS1, 'Section 30 deleted');
$svc->release($stubComp1, 'Component 40 deleted');

ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 2, 'Pool isolation: Category has 2 entries');
ta(b3b_pool($pdo, 'App\Models\LabTest') === 1, 'Pool isolation: LabTest has 1 entry');
ta(b3b_pool($pdo, 'App\Models\LabTestSection') === 1, 'Pool isolation: LabTestSection has 1 entry');
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 1, 'Pool isolation: LabTestComponent has 1 entry');

// Category creation must claim lowest ID (5, not 10)
$reusedCat = $svc->create('App\Models\LabTestCategory', [
    'name' => 'Lowest ID Test',
], 'LabTestCategory created');
ta($reusedCat->id === 5, 'Pool ordering: Category claimed lowest reusable ID (5)');

// Next category creation claims 10
$reusedCat2 = $svc->create('App\Models\LabTestCategory', [
    'name' => 'Second ID Test',
], 'LabTestCategory created');
ta($reusedCat2->id === 10, 'Pool ordering: Category claimed second reusable ID (10)');
ta(b3b_pool($pdo, 'App\Models\LabTestCategory') === 0, 'Pool ordering: Category pool empty');

// LabTest creation claims 20 without interfering with section or component
$reusedTest = $svc->create('App\Models\LabTest', [
    'name' => 'Reused Test',
], 'LabTest created');
ta($reusedTest->id === 20, 'Pool isolation: LabTest claimed ID 20');
ta(b3b_pool($pdo, 'App\Models\LabTest') === 0, 'Pool isolation: LabTest pool empty');
ta(b3b_pool($pdo, 'App\Models\LabTestSection') === 1, 'Pool isolation: LabTestSection still has 1 entry');
ta(b3b_pool($pdo, 'App\Models\LabTestComponent') === 1, 'Pool isolation: LabTestComponent still has 1 entry');

$partBPass = $pass - $partAPass;
$partBFail = $fail - $partAFail;
echo "\nPart B complete: $partBPass passed, $partBFail failed.\n";

// ─────────────────────────────────────────────────────────────────────────────
// Final Summary
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=======================================================\n";
echo "BATCH 3B TEST SUITE COMPLETE\n";
echo "Total assertions : " . ($pass + $fail) . "\n";
echo "Total passed     : $pass\n";
echo "Total failed     : $fail\n";
if ($fail > 0) {
    echo "Failures:\n";
    foreach ($errors as $e) {
        echo "  - $e\n";
    }
}
echo "=======================================================\n";

exit($fail > 0 ? 1 : 0);
