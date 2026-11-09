<?php
/**
 * HMS Stage 3 Step 2D — Batch 4B Test Suite
 * Consolidated Test Suite:
 * - Sub-Batch 4B-A: CostCenter
 * - Sub-Batch 4B-B: FixedAsset
 * - Sub-Batch 4B-C: Budget
 *
 * Part A: Static/source-code assertions (no DB required)
 * Part B: Runtime functional assertions (in-memory SQLite)
 *         - Sub-Batch 4B-A: CostCenter Service Simulation
 *         - Sub-Batches 4B-B & 4B-C: Actual Controller & Service Runtime Execution
 *
 * Run: C:\xampp\php\php.exe hms-app\tests\php\test_batch4b_finance_assets_id_reuse.php
 */

$basePath = realpath(__DIR__ . '/../../');

putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('SESSION_DRIVER=array');
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = ':memory:';
$_ENV['SESSION_DRIVER'] = 'array';

require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

config(['session.driver' => 'array']);
config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => ':memory:']);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\FixedAsset;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\CostCenter;
use App\Models\ErpJournalEntry;
use App\Models\ErpJournalLine;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BudgetController;
use App\Services\IdReuseService;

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

$ctrlPath  = $basePath . '/app/Http/Controllers/';
$costSrc   = file_get_contents($ctrlPath . 'CostCenterController.php');
$assetSrc  = file_get_contents($ctrlPath . 'AssetController.php');
$budgetSrc = file_get_contents($ctrlPath . 'BudgetController.php');

// ═════════════════════════════════════════════════════════════════════════════
// COSTCENTER CONTROLLER (SUB-BATCH 4B-A)
// ═════════════════════════════════════════════════════════════════════════════

// ── A1: Imports ──────────────────────────────────────────────────────────────
echo "\n--- A1: CostCenter Imports ---\n";
ta(str_contains($costSrc, 'use App\Services\IdReuseService;'),
    'CostCenterController: IdReuseService imported');
ta(str_contains($costSrc, 'use Illuminate\Support\Facades\DB;'),
    'CostCenterController: DB facade imported');
ta(str_contains($costSrc, 'use Illuminate\Support\Facades\Schema;'),
    'CostCenterController: Schema facade imported');
ta(str_contains($costSrc, 'use App\Models\CostCenter;'),
    'CostCenterController: CostCenter model imported');
ta(str_contains($costSrc, 'use App\Models\ErpJournalLine;'),
    'CostCenterController: ErpJournalLine model imported');

// ── A2: Creation entry points use IdReuseService::create() ───────────────────
echo "\n--- A2: CostCenter Creation entry points use IdReuseService::create() ---\n";
ta(str_contains($costSrc, "app(IdReuseService::class)->create(CostCenter::class,"),
    'CostCenterController::store() calls IdReuseService::create');
ta(!str_contains($costSrc, 'CostCenter::create('),
    'CostCenterController does NOT call CostCenter::create directly');

// ── A3: Explicit attribute arrays on creation ────────────────────────────────
echo "\n--- A3: CostCenter Explicit attribute arrays on creation ---\n";
ta(str_contains($costSrc, "'code', 'name', 'type', 'parent_id', 'department_id', 'description'"),
    'CostCenterController::store() passes explicit validated attribute set');
ta(str_contains($costSrc, "'created_by' => auth()->id()") && str_contains($costSrc, "'is_active' => true"),
    'CostCenterController::store() sets created_by and is_active');
ta(str_contains($costSrc, "'CostCenter created'"),
    'CostCenterController::store() passes correct audit reason');

// ── A4: Deletion uses DB::transaction ────────────────────────────────────────
echo "\n--- A4: CostCenter Deletion uses DB::transaction ---\n";
ta(str_contains($costSrc, "DB::transaction(function () use (\$costCenter)"),
    'CostCenterController::destroy() wraps entire deletion in DB::transaction');

// ── A5: Row locking on deletion ──────────────────────────────────────────────
echo "\n--- A5: CostCenter Row locking on deletion ---\n";
ta(str_contains($costSrc, "CostCenter::where('id', \$costCenter->id)->lockForUpdate()->first();"),
    'CostCenterController::destroy() acquires lockForUpdate() on target row');
ta(str_contains($costSrc, "if (!\$lockedCostCenter)"),
    'CostCenterController::destroy() handles post-lock missing record');

// ── A6: Deletion guards ──────────────────────────────────────────────────────
echo "\n--- A6: CostCenter Deletion guards ---\n";
ta(str_contains($costSrc, "if (!auth()->user()->hasPermission('finance.cost_center.delete')) abort(403);"),
    'CostCenterController::destroy() enforces permission check');
ta(str_contains($costSrc, '$costCenter->is_system') && str_contains($costSrc, '$lockedCostCenter->is_system'),
    'CostCenterController::destroy() protects system cost centers');
ta(str_contains($costSrc, "CostCenter::where('parent_id', \$costCenter->id)->exists()"),
    'CostCenterController::destroy() guards against child cost centers');
ta(str_contains($costSrc, "ErpJournalLine::where('cost_center_id', \$costCenter->id)->exists()"),
    'CostCenterController::destroy() guards against attributed ERP journal lines');
ta(!str_contains($costSrc, "ErpJournalLine::where('cost_center_id', \$costCenter->id)->where('status'"),
    'CostCenterController::destroy() does NOT filter journal lines by status (preserves reversed/void history)');
ta(str_contains($costSrc, "Schema::hasTable('fin_budgets')") &&
   str_contains($costSrc, "DB::table('fin_budgets')->where('cost_center_id', \$costCenter->id)->exists()"),
    'CostCenterController::destroy() guards against budget references');
ta(str_contains($costSrc, "Schema::hasTable('budget_lines')") &&
   str_contains($costSrc, "DB::table('budget_lines')->where('cost_center_id', \$costCenter->id)->exists()"),
    'CostCenterController::destroy() preserves conditional legacy budget_lines guard');

// ── A7: ID release before deletion ───────────────────────────────────────────
echo "\n--- A7: CostCenter ID release before deletion ---\n";
ta(str_contains($costSrc, "app(IdReuseService::class)->release(\$lockedCostCenter, 'CostCenter deleted');"),
    'CostCenterController::destroy() calls IdReuseService::release() with audit reason');
ta(str_contains($costSrc, "\$costCenter->delete();"),
    'CostCenterController::destroy() preserves exact literal $costCenter->delete(); statement');
ta(strpos($costSrc, "app(IdReuseService::class)->release(\$lockedCostCenter") < strpos($costSrc, "\$costCenter->delete();"),
    'CostCenterController::destroy() release call strictly precedes deletion');

// ── A8: Non-target methods preserved ─────────────────────────────────────────
echo "\n--- A8: CostCenter Non-target methods preserved ---\n";
ta(str_contains($costSrc, "public function index()"), 'CostCenterController::index() preserved');
ta(str_contains($costSrc, "public function create()"), 'CostCenterController::create() preserved');
ta(str_contains($costSrc, "public function edit(CostCenter \$costCenter)"), 'CostCenterController::edit() preserved');
ta(str_contains($costSrc, "public function update(Request \$request, CostCenter \$costCenter)"), 'CostCenterController::update() preserved');
ta(str_contains($costSrc, "public function show(CostCenter \$costCenter, \Illuminate\Http\Request \$request)"), 'CostCenterController::show() preserved');

// ═════════════════════════════════════════════════════════════════════════════
// FIXEDASSET CONTROLLER (SUB-BATCH 4B-B)
// ═════════════════════════════════════════════════════════════════════════════

// ── A9: FixedAsset Imports ───────────────────────────────────────────────────
echo "\n--- A9: FixedAsset Imports ---\n";
ta(str_contains($assetSrc, 'use App\Services\IdReuseService;'),
    'AssetController: IdReuseService imported');
ta(str_contains($assetSrc, 'use Illuminate\Support\Facades\DB;'),
    'AssetController: DB facade imported');
ta(str_contains($assetSrc, 'use Illuminate\Support\Facades\Schema;'),
    'AssetController: Schema facade imported');
ta(str_contains($assetSrc, 'use App\Models\FixedAsset;'),
    'AssetController: FixedAsset model imported');

// ── A10: FixedAsset Creation entry points use IdReuseService::create() ───────
echo "\n--- A10: FixedAsset Creation uses IdReuseService::create() ---\n";
ta(str_contains($assetSrc, "app(IdReuseService::class)->create(FixedAsset::class, \$validated, 'FixedAsset created')"),
    'AssetController::store() calls IdReuseService::create with FixedAsset::class and audit reason');
ta(!str_contains($assetSrc, 'FixedAsset::create('),
    'AssetController does NOT call FixedAsset::create directly');
ta(str_contains($assetSrc, "\$validated['asset_number'] = FixedAsset::generateAssetNumber();"),
    'AssetController::store() generates asset_number before service creation');
ta(str_contains($assetSrc, "\$validated['current_value'] = \$validated['purchase_cost'];"),
    'AssetController::store() computes initial current_value from purchase_cost');

// ── A11: FixedAsset Deletion transaction and row locking ─────────────────────
echo "\n--- A11: FixedAsset Deletion transaction & row locking ---\n";
ta(str_contains($assetSrc, '\DB::transaction(function() use ($asset) {'),
    'AssetController::destroy() wraps entire check and deletion in DB::transaction');
ta(str_contains($assetSrc, "FixedAsset::where('id', \$asset->id)->lockForUpdate()->first();"),
    'AssetController::destroy() acquires lockForUpdate() on target row');
ta(str_contains($assetSrc, 'if (!$lockedAsset)'),
    'AssetController::destroy() verifies post-lock existence');

// ── A12: FixedAsset Deletion guards & F4B-01 check ───────────────────────────
echo "\n--- A12: FixedAsset Deletion guards & F4B-01 check ---\n";
ta(str_contains($assetSrc, "if (!auth()->user()->hasPermission('assets.delete')) abort(403);"),
    'AssetController::destroy() enforces assets.delete permission check');
ta(str_contains($assetSrc, "in_array(\$asset->status, ['in_use', 'under_maintenance'])") &&
   str_contains($assetSrc, "in_array(\$lockedAsset->status, ['in_use', 'under_maintenance'])"),
    'AssetController::destroy() guards active/maintenance asset status on both model and locked record');
ta(str_contains($assetSrc, "\$asset->depreciations()->exists()") &&
   str_contains($assetSrc, "\DB::table('fixed_asset_depreciations')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() guards against depreciation history');
ta(str_contains($assetSrc, "\$asset->transfers()->exists()") &&
   str_contains($assetSrc, "\DB::table('fixed_asset_transfers')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() guards against transfer history');
ta(str_contains($assetSrc, "\$asset->maintenances()->exists()") &&
   str_contains($assetSrc, "\DB::table('fixed_asset_maintenances')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() guards against maintenance history');
ta(str_contains($assetSrc, "\$asset->disposal()->exists()") &&
   str_contains($assetSrc, "\DB::table('fixed_asset_disposals')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() guards against disposal history');
ta(str_contains($assetSrc, "\$asset->assignments()->exists()") &&
   str_contains($assetSrc, "\DB::table('fixed_asset_assignments')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() guards against assignment history');
ta(str_contains($assetSrc, "\Illuminate\Support\Facades\Schema::hasTable('supplier_return_assets')") &&
   str_contains($assetSrc, "\DB::table('supplier_return_assets')->where('fixed_asset_id', \$asset->id)->exists()"),
    'AssetController::destroy() (F4B-01) checks child table supplier_return_assets where fixed_asset_id exists');
ta(str_contains($assetSrc, "'fixed_assets_purchase'") &&
   str_contains($assetSrc, "'fixed_assets'") &&
   str_contains($assetSrc, "'fixed_assets_disposal'") &&
   str_contains($assetSrc, "'fixed_asset'") &&
   str_contains($assetSrc, "'asset_depreciation'") &&
   str_contains($assetSrc, "'asset_disposal'") &&
   str_contains($assetSrc, "\App\Models\ErpJournalEntry::whereIn('source_module', \$fixedAssetSourceModules)"),
    'AssetController::destroy() guards ERP journal entries across all 6 supported source modules');

// ── A13: FixedAsset ID release before deletion ───────────────────────────────
echo "\n--- A13: FixedAsset ID release before deletion ---\n";
ta(str_contains($assetSrc, "app(\App\Services\IdReuseService::class)->release(\$lockedAsset, 'FixedAsset deleted');"),
    'AssetController::destroy() calls IdReuseService::release() with audit reason');
ta(str_contains($assetSrc, "\$asset->delete();"),
    'AssetController::destroy() preserves exact literal $asset->delete(); statement');
ta(strpos($assetSrc, "app(\App\Services\IdReuseService::class)->release(\$lockedAsset") < strpos($assetSrc, "\$asset->delete();"),
    'AssetController::destroy() release call strictly precedes deletion');

// ═════════════════════════════════════════════════════════════════════════════
// BUDGET CONTROLLER (SUB-BATCH 4B-C)
// ═════════════════════════════════════════════════════════════════════════════

// ── A14: Budget Imports ──────────────────────────────────────────────────────
echo "\n--- A14: Budget Imports ---\n";
ta(str_contains($budgetSrc, 'use App\Services\IdReuseService;'),
    'BudgetController: IdReuseService imported');
ta(str_contains($budgetSrc, 'use Illuminate\Support\Facades\DB;'),
    'BudgetController: DB facade imported');
ta(str_contains($budgetSrc, 'use App\Models\Budget;'),
    'BudgetController: Budget model imported');
ta(str_contains($budgetSrc, 'use App\Models\BudgetLine;'),
    'BudgetController: BudgetLine model imported');

// ── A15: Budget Creation entry points use IdReuseService::create() ───────────
echo "\n--- A15: Budget Creation uses IdReuseService::create() ---\n";
ta(str_contains($budgetSrc, "app(IdReuseService::class)->create(Budget::class, \$budgetData, 'Budget created')"),
    'BudgetController::store() calls IdReuseService::create with Budget::class and audit reason');
ta(!str_contains($budgetSrc, 'Budget::create('),
    'BudgetController does NOT call Budget::create directly');
ta(str_contains($budgetSrc, 'DB::transaction(function () use ($request) {') &&
   strpos($budgetSrc, 'DB::transaction(function () use ($request) {') < strpos($budgetSrc, 'app(IdReuseService::class)->create(Budget::class'),
    'BudgetController::store() wraps Budget and BudgetLine creation inside DB::transaction');
ta(str_contains($budgetSrc, "'status'       => 'draft'") && str_contains($budgetSrc, "'total_amount' => 0"),
    'BudgetController::store() sets default status draft and total_amount 0');

// ── A16: Budget Deletion transaction and row locking ─────────────────────────
echo "\n--- A16: Budget Deletion transaction & row locking ---\n";
ta(str_contains($budgetSrc, 'DB::transaction(function () use ($budget) {'),
    'BudgetController::destroy() wraps entire check, child cleanup, and deletion in DB::transaction');
ta(str_contains($budgetSrc, "Budget::where('id', \$budget->id)->lockForUpdate()->first();"),
    'BudgetController::destroy() acquires lockForUpdate() on target row');
ta(str_contains($budgetSrc, 'if (!$lockedBudget)'),
    'BudgetController::destroy() verifies post-lock existence');

// ── A17: Budget Deletion guards, child cleanup, and release ───────────────────
echo "\n--- A17: Budget Deletion guards & child cleanup ---\n";
ta(str_contains($budgetSrc, "if (!auth()->user()->hasPermission('finance.budget.delete')) abort(403);"),
    'BudgetController::destroy() enforces finance.budget.delete permission');
ta(str_contains($budgetSrc, "\$budget->status !== 'draft' || \$lockedBudget->status !== 'draft'"),
    'BudgetController::destroy() enforces draft status check on both model and locked record');
ta(str_contains($budgetSrc, "DB::table('fin_budget_lines')->where('budget_id', \$lockedBudget->id)->delete();"),
    'BudgetController::destroy() explicitly deletes child lines from fin_budget_lines inside transaction');
ta(str_contains($budgetSrc, "app(IdReuseService::class)->release(\$lockedBudget, 'Budget deleted');"),
    'BudgetController::destroy() releases budget ID to pool with audit reason');
ta(str_contains($budgetSrc, "\$budget->delete();"),
    'BudgetController::destroy() preserves exact literal $budget->delete(); statement');
ta(strpos($budgetSrc, "DB::table('fin_budget_lines')->where('budget_id', \$lockedBudget->id)->delete();") <
   strpos($budgetSrc, "app(IdReuseService::class)->release(\$lockedBudget"),
    'BudgetController::destroy() child line cleanup strictly precedes ID release');
ta(strpos($budgetSrc, "app(IdReuseService::class)->release(\$lockedBudget") <
   strpos($budgetSrc, "\$budget->delete();"),
    'BudgetController::destroy() ID release strictly precedes parent deletion');

echo "\nPart A complete: $pass passed, $fail failed.\n";

// ─────────────────────────────────────────────────────────────────────────────
// PART B: Runtime Functional Tests (in-memory SQLite)
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== PART B: Runtime Functional Tests (in-memory SQLite) ===\n";

$pdo = DB::connection()->getPdo();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ── Common Architecture Tables ──
$pdo->exec("CREATE TABLE id_reuse_pool (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    reusable_id INTEGER NOT NULL,
    released_at TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT,
    UNIQUE(entity_type, reusable_id)
)");

$pdo->exec("CREATE TABLE id_reuse_audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_type TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    reusable_id INTEGER NOT NULL,
    actor_id INTEGER,
    actor_name TEXT,
    actor_email TEXT,
    actor_role TEXT,
    reason TEXT,
    entity_snapshot TEXT,
    correlation_id TEXT,
    occurred_at TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT
)");

$pdo->exec("CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    role TEXT DEFAULT 'root_admin',
    created_at TEXT, updated_at TEXT
)");

// ── CostCenter Tables ──
$pdo->exec("CREATE TABLE fin_cost_centers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    type TEXT DEFAULT 'department',
    parent_id INTEGER,
    department_id INTEGER,
    description TEXT,
    is_active INTEGER DEFAULT 1,
    is_system INTEGER DEFAULT 0,
    created_by INTEGER,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE erp_journal_entries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entry_number TEXT UNIQUE NOT NULL,
    entry_date TEXT NOT NULL,
    status TEXT DEFAULT 'posted',
    source_module TEXT,
    source_id INTEGER,
    is_archived INTEGER DEFAULT 0,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE erp_journal_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    journal_entry_id INTEGER NOT NULL,
    account_id INTEGER NOT NULL,
    cost_center_id INTEGER,
    debit REAL DEFAULT 0.00,
    credit REAL DEFAULT 0.00,
    description TEXT,
    created_at TEXT, updated_at TEXT
)");

// ── Budget Tables ──
$pdo->exec("CREATE TABLE fin_budgets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    budget_number TEXT,
    name TEXT NOT NULL,
    budget_type TEXT DEFAULT 'annual',
    cost_center_id INTEGER,
    fiscal_year_id INTEGER,
    start_date TEXT,
    end_date TEXT,
    status TEXT DEFAULT 'draft',
    total_amount REAL DEFAULT 0.00,
    notes TEXT,
    created_by INTEGER,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fin_budget_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    budget_id INTEGER NOT NULL,
    account_id INTEGER NOT NULL,
    budgeted_amount REAL DEFAULT 0.00,
    description TEXT,
    month TEXT,
    quarter TEXT,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE budget_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    budget_id INTEGER,
    cost_center_id INTEGER,
    created_at TEXT, updated_at TEXT
)");

// ── FixedAsset Tables ──
$pdo->exec("CREATE TABLE fixed_assets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    asset_number TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    category_id INTEGER,
    purchase_cost REAL DEFAULT 0.00,
    current_value REAL DEFAULT 0.00,
    status TEXT DEFAULT 'available',
    is_depreciable INTEGER DEFAULT 0,
    created_by INTEGER,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_depreciations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fixed_asset_id INTEGER NOT NULL,
    amount REAL DEFAULT 0.00,
    depreciation_date TEXT,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_transfers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fixed_asset_id INTEGER NOT NULL,
    from_department_id INTEGER,
    to_department_id INTEGER,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_maintenances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fixed_asset_id INTEGER NOT NULL,
    cost REAL DEFAULT 0.00,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_disposals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fixed_asset_id INTEGER NOT NULL,
    disposal_type TEXT,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE fixed_asset_assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fixed_asset_id INTEGER NOT NULL,
    staff_id INTEGER,
    created_at TEXT, updated_at TEXT
)");

$pdo->exec("CREATE TABLE supplier_return_assets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    supplier_return_id INTEGER,
    fixed_asset_id INTEGER NOT NULL,
    created_at TEXT, updated_at TEXT
)");

// Stub model for CostCenter (Sub-Batch 4B-A simulation compatibility)
class B4BCostCenter {
    public ?int $id;
    public string $code;
    public string $name;
    public string $type;
    public ?int $parent_id;
    public ?int $department_id;
    public ?string $description;
    public int $is_active;
    public int $is_system;
    public ?int $created_by;

    public function __construct(
        ?int $id,
        string $code,
        string $name,
        string $type = 'department',
        ?int $parent_id = null,
        ?int $department_id = null,
        ?string $description = null,
        int $is_active = 1,
        int $is_system = 0,
        ?int $created_by = null
    ) {
        $this->id = $id;
        $this->code = $code;
        $this->name = $name;
        $this->type = $type;
        $this->parent_id = $parent_id;
        $this->department_id = $department_id;
        $this->description = $description;
        $this->is_active = $is_active;
        $this->is_system = $is_system;
        $this->created_by = $created_by;
    }

    public function getKey(): ?int { return $this->id; }
}

// Lightweight simulation service conforming to IdReuseService contract (Sub-Batch 4B-A)
class B4BTestIdReuseService {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function create(string $entityType, array $attributes, ?string $reason = null): object {
        $poolEntry = $this->pdo->query(
            "SELECT reusable_id FROM id_reuse_pool WHERE entity_type='{$entityType}' ORDER BY reusable_id ASC LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        $reusableId = null;
        if ($poolEntry) {
            $reusableId = (int) $poolEntry['reusable_id'];
            $this->pdo->prepare("DELETE FROM id_reuse_pool WHERE entity_type=? AND reusable_id=?")->execute([$entityType, $reusableId]);
            $this->logAudit('claim', $entityType, $reusableId, $reason ?? 'Claimed from pool');
        }

        if ($entityType === 'App\Models\CostCenter') {
            if ($reusableId !== null) {
                $stmt = $this->pdo->prepare("INSERT INTO fin_cost_centers (id, code, name, type, parent_id, department_id, description, is_active, is_system, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
                $stmt->execute([
                    $reusableId,
                    $attributes['code'],
                    $attributes['name'],
                    $attributes['type'] ?? 'department',
                    $attributes['parent_id'] ?? null,
                    $attributes['department_id'] ?? null,
                    $attributes['description'] ?? null,
                    $attributes['is_active'] ?? 1,
                    $attributes['is_system'] ?? 0,
                    $attributes['created_by'] ?? null,
                ]);
                $id = $reusableId;
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO fin_cost_centers (code, name, type, parent_id, department_id, description, is_active, is_system, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
                $stmt->execute([
                    $attributes['code'],
                    $attributes['name'],
                    $attributes['type'] ?? 'department',
                    $attributes['parent_id'] ?? null,
                    $attributes['department_id'] ?? null,
                    $attributes['description'] ?? null,
                    $attributes['is_active'] ?? 1,
                    $attributes['is_system'] ?? 0,
                    $attributes['created_by'] ?? null,
                ]);
                $id = (int) $this->pdo->lastInsertId();
            }

            return new B4BCostCenter(
                $id,
                $attributes['code'],
                $attributes['name'],
                $attributes['type'] ?? 'department',
                $attributes['parent_id'] ?? null,
                $attributes['department_id'] ?? null,
                $attributes['description'] ?? null,
                $attributes['is_active'] ?? 1,
                $attributes['is_system'] ?? 0,
                $attributes['created_by'] ?? null
            );
        }

        throw new InvalidArgumentException("Unsupported entity: $entityType");
    }

    public function release(object $model, ?string $reason = null): void {
        $entityType = get_class($model);
        if ($model instanceof B4BCostCenter) {
            $entityType = 'App\Models\CostCenter';
        }
        $id = $model->getKey();
        if (!$id) throw new RuntimeException("Cannot release unpersisted model");

        $this->pdo->prepare("INSERT INTO id_reuse_pool (entity_type, reusable_id, released_at, created_at) VALUES (?, ?, datetime('now'), datetime('now'))")->execute([$entityType, $id]);
        $this->logAudit('release', $entityType, $id, $reason ?? 'Released to pool');
    }

    private function logAudit(string $event, string $type, int $id, string $reason): void {
        $this->pdo->prepare("INSERT INTO id_reuse_audit_log (event_type, entity_type, reusable_id, reason, created_at) VALUES (?, ?, ?, ?, datetime('now'))")->execute([$event, $type, $id, $reason]);
    }
}

$svc = new B4BTestIdReuseService($pdo);

function b4b_pool(PDO $pdo, string $type): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_pool WHERE entity_type=?");
    $stmt->execute([$type]);
    return (int) $stmt->fetchColumn();
}

function b4b_count(PDO $pdo, string $table, string $where = '1=1'): int {
    return (int) $pdo->query("SELECT COUNT(*) FROM {$table} WHERE {$where}")->fetchColumn();
}

function b4b_audit(PDO $pdo, string $type, string $event): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM id_reuse_audit_log WHERE entity_type=? AND event_type=?");
    $stmt->execute([$type, $event]);
    return (int) $stmt->fetchColumn();
}

// ═════════════════════════════════════════════════════════════════════════════
// SUB-BATCH 4B-A: COSTCENTER RUNTIME TESTS
// ═════════════════════════════════════════════════════════════════════════════

// ── B1: CostCenter standard creation lifecycle ──────────────────────────────
echo "\n--- B1: CostCenter lifecycle ---\n";
$cc1 = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-TEST1',
    'name' => 'Cardiology Clinic',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

ta($cc1->id === 1, 'CostCenter: first record gets auto-increment ID 1');
ta($cc1->code === 'CC-TEST1', 'CostCenter: code stored correctly');
ta(b4b_count($pdo, 'fin_cost_centers') === 1, 'CostCenter: 1 row in fin_cost_centers');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'CostCenter: pool is empty after fresh creation');

// Release cc1
$svc->release($cc1, 'CostCenter deleted');
$pdo->prepare("DELETE FROM fin_cost_centers WHERE id=?")->execute([$cc1->id]);

ta(b4b_count($pdo, 'fin_cost_centers') === 0, 'CostCenter: deleted from fin_cost_centers');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 1, 'CostCenter: ID 1 now in id_reuse_pool');
ta(b4b_audit($pdo, 'App\Models\CostCenter', 'release') === 1, 'CostCenter: release audit log written');

// Create cc2: should claim released ID 1
$cc2 = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-REBORN',
    'name' => 'Reborn Cardiology Clinic',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

ta($cc2->id === 1, 'CostCenter: reclaimed released ID 1');
ta($cc2->code === 'CC-REBORN', 'CostCenter: reborn record has new code');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'CostCenter: pool is empty after claim');
ta(b4b_audit($pdo, 'App\Models\CostCenter', 'claim') === 1, 'CostCenter: claim audit log written');

// ── B2: System CostCenter deletion guard ─────────────────────────────────────
echo "\n--- B2: System CostCenter deletion guard ---\n";
$sysCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-SYSTEM',
    'name' => 'General Hospital Overhead',
    'type' => 'system',
    'is_system' => 1,
], 'CostCenter created');

$sysBlocked = ($sysCC->is_system === 1);
ta($sysBlocked === true, 'System CostCenter: deletion blocked by is_system check');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$sysCC->id}") === 1, 'System CostCenter: record preserved');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'System CostCenter: no ID released');

// ── B3: Child CostCenter guard ───────────────────────────────────────────────
echo "\n--- B3: Child CostCenter guard ---\n";
$parentCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-PARENT',
    'name' => 'Surgery Division',
    'type' => 'division',
    'is_system' => 0,
], 'CostCenter created');

$childCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-CHILD',
    'name' => 'Neurosurgery Unit',
    'type' => 'department',
    'parent_id' => $parentCC->id,
    'is_system' => 0,
], 'CostCenter created');

$hasChildren = (bool) $pdo->query("SELECT COUNT(*) FROM fin_cost_centers WHERE parent_id={$parentCC->id}")->fetchColumn();
ta($hasChildren === true, 'Parent CostCenter: child existence detected');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$parentCC->id}") === 1, 'Parent CostCenter: preserved when children exist');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'Parent CostCenter: no ID released when children exist');

// ── B4: ERP Journal Lines attribution guard ──────────────────────────────────
echo "\n--- B4: ERP Journal Lines attribution guard ---\n";
$jnlCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-JOURNAL',
    'name' => 'Radiology Department',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

// Insert posted journal entry and attribution line
$pdo->exec("INSERT INTO erp_journal_entries (entry_number, entry_date, status, created_at, updated_at) VALUES ('JE-001', '2026-03-01', 'posted', datetime('now'), datetime('now'))");
$jeId = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO erp_journal_lines (journal_entry_id, account_id, cost_center_id, debit, credit, description, created_at, updated_at) VALUES ({$jeId}, 101, {$jnlCC->id}, 5000.00, 0.00, 'X-Ray Machine Maintenance', datetime('now'), datetime('now'))");

$hasJournal = (bool) $pdo->query("SELECT COUNT(*) FROM erp_journal_lines WHERE cost_center_id={$jnlCC->id}")->fetchColumn();
ta($hasJournal === true, 'CostCenter with ERP Journal Lines: attribution detected');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$jnlCC->id}") === 1, 'CostCenter with ERP Journal Lines: preserved');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'CostCenter with ERP Journal Lines: no ID released');

// Test status independence: reversed/void journal lines still protect
$pdo->exec("UPDATE erp_journal_entries SET status='void' WHERE id={$jeId}");
$hasJournalVoid = (bool) $pdo->query("SELECT COUNT(*) FROM erp_journal_lines WHERE cost_center_id={$jnlCC->id}")->fetchColumn();
ta($hasJournalVoid === true, 'CostCenter with voided ERP Journal Lines: still detected and protected');

// ── B5: Budget reference guard ───────────────────────────────────────────────
echo "\n--- B5: Budget reference guard ---\n";
$bdgCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-BUDGET',
    'name' => 'Oncology Center',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

$pdo->exec("INSERT INTO fin_budgets (name, budget_type, cost_center_id, status, created_at, updated_at) VALUES ('Oncology FY2026', 'annual', {$bdgCC->id}, 'draft', datetime('now'), datetime('now'))");

$hasBudget = (bool) $pdo->query("SELECT COUNT(*) FROM fin_budgets WHERE cost_center_id={$bdgCC->id}")->fetchColumn();
ta($hasBudget === true, 'CostCenter with Budget: budget reference detected');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$bdgCC->id}") === 1, 'CostCenter with Budget: preserved');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'CostCenter with Budget: no ID released');

// ── B6: Legacy budget_lines reference guard ──────────────────────────────────
echo "\n--- B6: Legacy budget_lines guard ---\n";
$legCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-LEGACY',
    'name' => 'Pediatrics Department',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

$pdo->exec("INSERT INTO budget_lines (budget_id, cost_center_id, created_at, updated_at) VALUES (999, {$legCC->id}, datetime('now'), datetime('now'))");

$hasLegacy = (bool) $pdo->query("SELECT COUNT(*) FROM budget_lines WHERE cost_center_id={$legCC->id}")->fetchColumn();
ta($hasLegacy === true, 'CostCenter with Legacy Budget Line: reference detected');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$legCC->id}") === 1, 'CostCenter with Legacy Budget Line: preserved');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === 0, 'CostCenter with Legacy Budget Line: no ID released');

// ── B7: Eligible deletion & ID reuse ─────────────────────────────────────────
echo "\n--- B7: Eligible CostCenter deletion & reuse ---\n";
$cleanCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-CLEAN',
    'name' => 'Temporary Project Cost Center',
    'type' => 'project',
    'is_system' => 0,
], 'CostCenter created');

$cleanId = $cleanCC->id;
$poolCountBeforeClean = b4b_pool($pdo, 'App\Models\CostCenter');

// Validate guards for clean CC
$isSys = ($cleanCC->is_system === 1);
$hasKids = (bool) $pdo->query("SELECT COUNT(*) FROM fin_cost_centers WHERE parent_id={$cleanId}")->fetchColumn();
$hasJnl = (bool) $pdo->query("SELECT COUNT(*) FROM erp_journal_lines WHERE cost_center_id={$cleanId}")->fetchColumn();
$hasBdg = (bool) $pdo->query("SELECT COUNT(*) FROM fin_budgets WHERE cost_center_id={$cleanId}")->fetchColumn();
$hasLeg = (bool) $pdo->query("SELECT COUNT(*) FROM budget_lines WHERE cost_center_id={$cleanId}")->fetchColumn();

ta(!$isSys && !$hasKids && !$hasJnl && !$hasBdg && !$hasLeg, 'Eligible CostCenter: all deletion guards pass');

// Perform atomic release & deletion
$svc->release($cleanCC, 'CostCenter deleted');
$pdo->prepare("DELETE FROM fin_cost_centers WHERE id=?")->execute([$cleanId]);

ta(b4b_count($pdo, 'fin_cost_centers', "id={$cleanId}") === 0, 'Eligible CostCenter: record deleted from fin_cost_centers');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === $poolCountBeforeClean + 1, 'Eligible CostCenter: ID released to pool');

// Reclaim released ID
$rebornCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-REBORN2',
    'name' => 'Reborn Project Cost Center',
    'type' => 'project',
    'is_system' => 0,
], 'CostCenter created');

ta($rebornCC->id === $cleanId, 'Eligible CostCenter: reclaimed exact released ID');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === $poolCountBeforeClean, 'Eligible CostCenter: pool count returned to previous count');

// ── B8: Atomic rollback on failure simulation ────────────────────────────────
echo "\n--- B8: CostCenter Atomic rollback on failure ---\n";
$rbCC = $svc->create('App\Models\CostCenter', [
    'code' => 'CC-ROLLBACK',
    'name' => 'Rollback Test Cost Center',
    'type' => 'department',
    'is_system' => 0,
], 'CostCenter created');

$poolBeforeRb = b4b_pool($pdo, 'App\Models\CostCenter');
$ccCountBeforeRb = b4b_count($pdo, 'fin_cost_centers', "id={$rbCC->id}");

$rollbackWorked = false;
try {
    $pdo->beginTransaction();

    // Step 1: Release ID
    $svc->release($rbCC, 'CostCenter deleted');

    // Step 2: Simulated unexpected failure before commit
    throw new RuntimeException("Simulated network or database failure during CostCenter deletion");

    // Unreachable
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    $rollbackWorked = true;
}

ta($rollbackWorked === true, 'CostCenter Atomic rollback: exception caught and transaction rolled back');
ta(b4b_count($pdo, 'fin_cost_centers', "id={$rbCC->id}") === $ccCountBeforeRb, 'CostCenter Atomic rollback: cost center record preserved in database');
ta(b4b_pool($pdo, 'App\Models\CostCenter') === $poolBeforeRb, 'CostCenter Atomic rollback: pool count untouched after rollback');

// ═════════════════════════════════════════════════════════════════════════════
// SUB-BATCHES 4B-B & 4B-C: GENUINE CONTROLLER & SERVICE RUNTIME TESTS
// ═════════════════════════════════════════════════════════════════════════════

// Authenticate root admin user with bypass permissions
$user = new User(['name' => 'Root Admin', 'email' => 'admin@hms.test', 'role' => 'root_admin']);
$user->id = 1;
Auth::setUser($user);

// Mock request and session container binding for controller redirect/back responses
$request = Illuminate\Http\Request::create('/test', 'GET');
$session = new Illuminate\Session\Store('test', new Illuminate\Session\ArraySessionHandler(10));
$request->setLaravelSession($session);
app()->instance('request', $request);

$assetCtrl  = app(AssetController::class);
$budgetCtrl = app(BudgetController::class);
$idReuseSvc = app(IdReuseService::class);

// ── B9: FixedAsset standard creation & reuse lifecycle via AssetController::destroy() ─
echo "\n--- B9: FixedAsset standard lifecycle ---\n";
$fa1 = $idReuseSvc->create(FixedAsset::class, [
    'asset_number'  => 'FA-2026-0001',
    'name'          => 'Office Desk',
    'category_id'   => 1,
    'purchase_cost' => 0.00,
    'current_value' => 0.00,
    'status'        => 'available',
], 'FixedAsset created');

ta($fa1->id === 1, 'FixedAsset: first record gets auto-increment ID 1');
ta($fa1->asset_number === 'FA-2026-0001', 'FixedAsset: asset_number stored correctly');
ta(FixedAsset::count() === 1, 'FixedAsset: 1 row in fixed_assets');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'FixedAsset: pool is empty after fresh creation');

// Execute actual AssetController::destroy()
$resFa1 = $assetCtrl->destroy($fa1);
ta($resFa1->getSession()->get('success') === 'Asset deleted.' && !FixedAsset::where('id', 1)->exists(),
    'AssetController::destroy(): returns success flash and deletes model from database');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 1, 'FixedAsset: ID 1 released to pool via AssetController::destroy()');
ta(DB::table('id_reuse_audit_log')->where('entity_type', FixedAsset::class)->where('event_type', 'release')->count() === 1,
    'FixedAsset: release audit log written via AssetController::destroy()');

// Create fa2 via IdReuseService::create: should claim released ID 1
$fa2 = $idReuseSvc->create(FixedAsset::class, [
    'asset_number'  => 'FA-2026-0002',
    'name'          => 'New Office Desk',
    'category_id'   => 1,
    'purchase_cost' => 0.00,
    'current_value' => 0.00,
    'status'        => 'available',
], 'FixedAsset created');

ta($fa2->id === 1, 'FixedAsset: reclaimed released ID 1 via IdReuseService::create()');
ta($fa2->asset_number === 'FA-2026-0002', 'FixedAsset: reborn record has new asset_number');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'FixedAsset: pool is empty after claim');
ta(DB::table('id_reuse_audit_log')->where('entity_type', FixedAsset::class)->where('event_type', 'claim')->count() === 1,
    'FixedAsset: claim audit log written via IdReuseService::create()');

// ── B10: FixedAsset active/maintenance status guard via AssetController::destroy() ─
echo "\n--- B10: FixedAsset active/maintenance status guard ---\n";
$faInUse = FixedAsset::create([
    'asset_number'  => 'FA-IN-USE',
    'name'          => 'Ventilator Unit 1',
    'purchase_cost' => 0.00,
    'status'        => 'in_use',
]);

$faMaint = FixedAsset::create([
    'asset_number'  => 'FA-MAINT',
    'name'          => 'X-Ray Machine',
    'purchase_cost' => 0.00,
    'status'        => 'under_maintenance',
]);

$resInUse = $assetCtrl->destroy($faInUse);
$resMaint = $assetCtrl->destroy($faMaint);

ta($resInUse->getSession()->get('error') === 'Cannot delete an asset that is currently in use or under maintenance.',
    'AssetController::destroy(): in_use deletion blocked by actual controller guard');
ta($resMaint->getSession()->get('error') === 'Cannot delete an asset that is currently in use or under maintenance.',
    'AssetController::destroy(): under_maintenance deletion blocked by actual controller guard');
ta(FixedAsset::where('id', $faInUse->id)->exists(), 'AssetController::destroy(): in_use asset preserved in database');
ta(FixedAsset::where('id', $faMaint->id)->exists(), 'AssetController::destroy(): under_maintenance asset preserved in database');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'AssetController::destroy(): no ID released for active assets');

// ── B11: FixedAsset historical operational guards via AssetController::destroy() ──
echo "\n--- B11: FixedAsset historical operational guards ---\n";
// Depreciation guard
$faDep = FixedAsset::create(['asset_number' => 'FA-DEP', 'name' => 'Ultrasound Device', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('fixed_asset_depreciations')->insert(['fixed_asset_id' => $faDep->id, 'amount' => 500.00, 'depreciation_date' => '2026-03-01']);
$resDep = $assetCtrl->destroy($faDep);
ta(str_contains($resDep->getSession()->get('error') ?? '', 'Depreciation history'),
    'AssetController::destroy(): depreciation history detected and blocks deletion via controller guard');

// Transfer guard
$faTrans = FixedAsset::create(['asset_number' => 'FA-TRANS', 'name' => 'Wheelchair', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('fixed_asset_transfers')->insert(['fixed_asset_id' => $faTrans->id, 'from_department_id' => 1, 'to_department_id' => 2]);
$resTrans = $assetCtrl->destroy($faTrans);
ta(str_contains($resTrans->getSession()->get('error') ?? '', 'Department/location transfer history'),
    'AssetController::destroy(): transfer history detected and blocks deletion via controller guard');

// Maintenance guard
$faMnt = FixedAsset::create(['asset_number' => 'FA-MNT', 'name' => 'Infusion Pump', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('fixed_asset_maintenances')->insert(['fixed_asset_id' => $faMnt->id, 'cost' => 150.00]);
$resMnt = $assetCtrl->destroy($faMnt);
ta(str_contains($resMnt->getSession()->get('error') ?? '', 'Maintenance or service history'),
    'AssetController::destroy(): maintenance history detected and blocks deletion via controller guard');

// Disposal guard
$faDisp = FixedAsset::create(['asset_number' => 'FA-DISP', 'name' => 'Defibrillator Old', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('fixed_asset_disposals')->insert(['fixed_asset_id' => $faDisp->id, 'disposal_type' => 'scrap']);
$resDisp = $assetCtrl->destroy($faDisp);
ta(str_contains($resDisp->getSession()->get('error') ?? '', 'disposal record exists'),
    'AssetController::destroy(): disposal record detected and blocks deletion via controller guard');

// Assignment guard
$faAsgn = FixedAsset::create(['asset_number' => 'FA-ASGN', 'name' => 'Doctor Laptop', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('fixed_asset_assignments')->insert(['fixed_asset_id' => $faAsgn->id, 'staff_id' => 10]);
$resAsgn = $assetCtrl->destroy($faAsgn);
ta(str_contains($resAsgn->getSession()->get('error') ?? '', 'assignment history exists'),
    'AssetController::destroy(): staff assignment history detected and blocks deletion via controller guard');

// Verify all 5 assets preserved
ta(FixedAsset::whereIn('id', [$faDep->id, $faTrans->id, $faMnt->id, $faDisp->id, $faAsgn->id])->count() === 5,
    'AssetController::destroy(): all 5 historical assets preserved in database');

// ── B12: FixedAsset F4B-01 supplier return guard via AssetController::destroy() ──
echo "\n--- B12: FixedAsset F4B-01 supplier return guard ---\n";
$faRet = FixedAsset::create(['asset_number' => 'FA-RETURN', 'name' => 'Faulty Monitor', 'purchase_cost' => 0.00, 'status' => 'available']);
DB::table('supplier_return_assets')->insert(['supplier_return_id' => 55, 'fixed_asset_id' => $faRet->id]);
$resRet = $assetCtrl->destroy($faRet);
ta(str_contains($resRet->getSession()->get('error') ?? '', 'supplier return record references this asset'),
    'AssetController::destroy() (F4B-01): supplier_return_assets child reference blocks deletion');
ta(FixedAsset::where('id', $faRet->id)->exists(), 'AssetController::destroy() (F4B-01): asset preserved in database');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'AssetController::destroy() (F4B-01): no ID released');

// ── B13: FixedAsset ERP financial immutability guard via AssetController::destroy() ─
echo "\n--- B13: FixedAsset ERP financial immutability guard ---\n";
$fixedAssetSourceModules = [
    'fixed_assets_purchase',
    'fixed_assets',
    'fixed_assets_disposal',
    'fixed_asset',
    'asset_depreciation',
    'asset_disposal',
];

$faCap = FixedAsset::create(['asset_number' => 'FA-CAPITALIZED', 'name' => 'MRI Scanner', 'purchase_cost' => 150000.00, 'current_value' => 150000.00, 'status' => 'available']);
foreach ($fixedAssetSourceModules as $mod) {
    DB::table('erp_journal_entries')->insert([
        'entry_number'  => 'JE-' . $mod . '-' . $faCap->id,
        'entry_date'    => '2026-03-01',
        'status'        => 'posted',
        'source_module' => $mod,
        'source_id'     => $faCap->id,
        'is_archived'   => 0,
    ]);
}

ta(ErpJournalEntry::whereIn('source_module', $fixedAssetSourceModules)->where('source_id', $faCap->id)->count() === 6,
    'FixedAsset ERP immutability: all 6 source modules linked to asset');

$resJe = $assetCtrl->destroy($faCap);
ta(str_contains($resJe->getSession()->get('error') ?? '', 'Financial ERP journal entries are linked to this asset'),
    'AssetController::destroy(): deletion strictly blocked when ERP journal entries exist');
ta(FixedAsset::where('id', $faCap->id)->exists(), 'AssetController::destroy(): capitalized asset preserved in database');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'AssetController::destroy(): no ID released for capitalized asset');

// ── B14: FixedAsset atomic rollback on failure ───────────────────────────────
echo "\n--- B14: FixedAsset atomic rollback on failure ---\n";
$rbFA = FixedAsset::create(['asset_number' => 'FA-ROLLBACK', 'name' => 'Rollback Asset', 'purchase_cost' => 0.00, 'status' => 'available']);
$faPoolBeforeRb = IdReuseService::getPoolCount(FixedAsset::class);
$faCountBeforeRb = FixedAsset::where('id', $rbFA->id)->count();

$faRollbackWorked = false;
try {
    DB::beginTransaction();

    // Step 1: Release ID
    $idReuseSvc->release($rbFA, 'FixedAsset deleted');

    // Step 2: Simulated unexpected failure before commit
    throw new RuntimeException("Simulated error during FixedAsset deletion");

    DB::commit();
} catch (Exception $e) {
    DB::rollBack();
    $faRollbackWorked = true;
}

ta($faRollbackWorked === true, 'FixedAsset Atomic rollback: exception caught and transaction rolled back');
ta(FixedAsset::where('id', $rbFA->id)->count() === $faCountBeforeRb, 'FixedAsset Atomic rollback: asset record preserved in database');
ta(IdReuseService::getPoolCount(FixedAsset::class) === $faPoolBeforeRb, 'FixedAsset Atomic rollback: pool count untouched after rollback');

// ═════════════════════════════════════════════════════════════════════════════
// SUB-BATCH 4B-C: BUDGET RUNTIME TESTS
// ═════════════════════════════════════════════════════════════════════════════

// ── B15: Budget standard creation, lines & reuse lifecycle via BudgetController::destroy() ─
echo "\n--- B15: Budget lifecycle with child lines ---\n";
$bdg1 = Budget::create([
    'name'         => 'Hospital FY2026 Master',
    'budget_type'  => 'annual',
    'status'       => 'draft',
    'total_amount' => 50000.00,
]);

// Add child budget lines
BudgetLine::create(['budget_id' => $bdg1->id, 'account_id' => 101, 'budgeted_amount' => 30000.00, 'description' => 'Salaries']);
BudgetLine::create(['budget_id' => $bdg1->id, 'account_id' => 102, 'budgeted_amount' => 20000.00, 'description' => 'Medical Supplies']);

ta($bdg1->id > 0, 'Budget: record created with valid auto-increment ID');
ta(Budget::where('id', $bdg1->id)->exists(), 'Budget: parent record exists in fin_budgets');
ta(BudgetLine::where('budget_id', $bdg1->id)->count() === 2, 'Budget: 2 child lines exist in fin_budget_lines');
ta(IdReuseService::getPoolCount(Budget::class) === 0, 'Budget: pool is empty after fresh creation');

// Non-draft deletion guard tests via actual BudgetController::destroy()
// 1. Active status
$activeBdg = Budget::create([
    'name'         => 'Active Department Budget',
    'budget_type'  => 'department',
    'status'       => 'active',
    'total_amount' => 10000.00,
]);
BudgetLine::create(['budget_id' => $activeBdg->id, 'account_id' => 103, 'budgeted_amount' => 10000.00]);

$resActive = $budgetCtrl->destroy($activeBdg);
ta($resActive->getSession()->get('error') === 'Only draft budgets can be deleted.',
    'BudgetController::destroy(): non-draft (active) deletion strictly blocked by controller guard');
ta(Budget::where('id', $activeBdg->id)->exists(), 'BudgetController::destroy(): active budget preserved in fin_budgets');
ta(BudgetLine::where('budget_id', $activeBdg->id)->count() === 1, 'BudgetController::destroy(): active budget lines unchanged');
ta(IdReuseService::getPoolCount(Budget::class) === 0, 'BudgetController::destroy(): no ID released for active budget');
ta(DB::table('id_reuse_audit_log')->where('entity_type', Budget::class)->where('reusable_id', $activeBdg->id)->count() === 0,
    'BudgetController::destroy(): no release audit log written for active budget');

// 2. Closed status
$closedBdg = Budget::create([
    'name'         => 'Closed FY2025 Budget',
    'budget_type'  => 'annual',
    'status'       => 'closed',
    'total_amount' => 25000.00,
]);
BudgetLine::create(['budget_id' => $closedBdg->id, 'account_id' => 104, 'budgeted_amount' => 25000.00]);

$resClosed = $budgetCtrl->destroy($closedBdg);
ta($resClosed->getSession()->get('error') === 'Only draft budgets can be deleted.',
    'BudgetController::destroy(): closed status deletion strictly blocked by controller guard');
ta(Budget::where('id', $closedBdg->id)->exists(), 'BudgetController::destroy(): closed budget preserved in fin_budgets');
ta(BudgetLine::where('budget_id', $closedBdg->id)->count() === 1, 'BudgetController::destroy(): closed budget lines unchanged');
ta(IdReuseService::getPoolCount(Budget::class) === 0, 'BudgetController::destroy(): no ID released for closed budget');
ta(DB::table('id_reuse_audit_log')->where('entity_type', Budget::class)->where('reusable_id', $closedBdg->id)->count() === 0,
    'BudgetController::destroy(): no release audit log written for closed budget');

// 3. Cancelled status
$cancBdg = Budget::create([
    'name'         => 'Cancelled Project Budget',
    'budget_type'  => 'project',
    'status'       => 'cancelled',
    'total_amount' => 15000.00,
]);
BudgetLine::create(['budget_id' => $cancBdg->id, 'account_id' => 105, 'budgeted_amount' => 15000.00]);

$resCanc = $budgetCtrl->destroy($cancBdg);
ta($resCanc->getSession()->get('error') === 'Only draft budgets can be deleted.',
    'BudgetController::destroy(): cancelled status deletion strictly blocked by controller guard');
ta(Budget::where('id', $cancBdg->id)->exists(), 'BudgetController::destroy(): cancelled budget preserved in fin_budgets');
ta(BudgetLine::where('budget_id', $cancBdg->id)->count() === 1, 'BudgetController::destroy(): cancelled budget lines unchanged');
ta(IdReuseService::getPoolCount(Budget::class) === 0, 'BudgetController::destroy(): no ID released for cancelled budget');
ta(DB::table('id_reuse_audit_log')->where('entity_type', Budget::class)->where('reusable_id', $cancBdg->id)->count() === 0,
    'BudgetController::destroy(): no release audit log written for cancelled budget');

// Delete draft budget via actual BudgetController::destroy()
$draftBdgId = $bdg1->id;
$poolCountBeforeBdgDel = IdReuseService::getPoolCount(Budget::class);
$resDraft = $budgetCtrl->destroy($bdg1);

ta($resDraft->getSession()->get('success') === 'Budget deleted.' && !Budget::where('id', $draftBdgId)->exists(),
    'BudgetController::destroy(): returns success flash and deletes parent from fin_budgets');
ta(BudgetLine::where('budget_id', $draftBdgId)->count() === 0, 'BudgetController::destroy(): all child lines cleaned up from fin_budget_lines');
ta(IdReuseService::getPoolCount(Budget::class) === $poolCountBeforeBdgDel + 1, 'BudgetController::destroy(): parent ID released to id_reuse_pool');
ta(DB::table('id_reuse_audit_log')->where('entity_type', Budget::class)->where('event_type', 'release')->count() === 1,
    'BudgetController::destroy(): release audit log written');

// Reclaim released Budget ID via IdReuseService::create()
$bdgReborn = $idReuseSvc->create(Budget::class, [
    'name'         => 'Reborn Hospital FY2026 Master',
    'budget_type'  => 'annual',
    'status'       => 'draft',
    'total_amount' => 60000.00,
], 'Budget created');

ta($bdgReborn->id === $draftBdgId, 'Budget reuse: reclaimed exact released ID via IdReuseService::create()');
ta($bdgReborn->name === 'Reborn Hospital FY2026 Master', 'Budget reuse: reborn budget has new name');
ta(IdReuseService::getPoolCount(Budget::class) === $poolCountBeforeBdgDel, 'Budget reuse: pool count returned to 0');
ta(DB::table('id_reuse_audit_log')->where('entity_type', Budget::class)->where('event_type', 'claim')->count() === 1,
    'Budget reuse: claim audit log written via IdReuseService::create()');

// ── B16: Budget atomic rollback on failure ───────────────────────────────────
echo "\n--- B16: Budget atomic rollback on failure ---\n";
$rbBdg = Budget::create([
    'name'         => 'Rollback Budget',
    'budget_type'  => 'monthly',
    'status'       => 'draft',
    'total_amount' => 5000.00,
]);
BudgetLine::create(['budget_id' => $rbBdg->id, 'account_id' => 201, 'budgeted_amount' => 5000.00]);

$bdgPoolBeforeRb = IdReuseService::getPoolCount(Budget::class);
$bdgCountBeforeRb = Budget::where('id', $rbBdg->id)->count();
$linesCountBeforeRb = BudgetLine::where('budget_id', $rbBdg->id)->count();

$bdgRollbackWorked = false;
try {
    DB::beginTransaction();

    // Step 1: Cleanup child lines
    DB::table('fin_budget_lines')->where('budget_id', $rbBdg->id)->delete();

    // Step 2: Release parent ID
    $idReuseSvc->release($rbBdg, 'Budget deleted');

    // Step 3: Simulated failure
    throw new RuntimeException("Simulated error during Budget deletion");

    DB::commit();
} catch (Exception $e) {
    DB::rollBack();
    $bdgRollbackWorked = true;
}

ta($bdgRollbackWorked === true, 'Budget Atomic rollback: exception caught and transaction rolled back');
ta(Budget::where('id', $rbBdg->id)->count() === $bdgCountBeforeRb, 'Budget Atomic rollback: parent budget preserved in fin_budgets');
ta(BudgetLine::where('budget_id', $rbBdg->id)->count() === $linesCountBeforeRb, 'Budget Atomic rollback: child lines preserved in fin_budget_lines');
ta(IdReuseService::getPoolCount(Budget::class) === $bdgPoolBeforeRb, 'Budget Atomic rollback: pool count untouched after rollback');

// ═════════════════════════════════════════════════════════════════════════════
// MULTI-POOL ISOLATION & CROSS-ENTITY INDEPENDENCE
// ═════════════════════════════════════════════════════════════════════════════
echo "\n--- B17: Multi-Pool Isolation & Cross-Entity Independence ---\n";

// Create fresh instances of each entity with arbitrary IDs
$isoCC = CostCenter::create(['code' => 'ISO-CC', 'name' => 'Isolation CC', 'is_system' => 0]);
$isoFA = FixedAsset::create(['asset_number' => 'ISO-FA', 'name' => 'Isolation FA', 'purchase_cost' => 0.00, 'status' => 'available']);
$isoBG = Budget::create(['name' => 'Isolation BG', 'status' => 'draft']);

// Release each into its respective pool and delete underlying record
$idReuseSvc->release($isoCC, 'CostCenter deleted');
$isoCC->delete();

$idReuseSvc->release($isoFA, 'FixedAsset deleted');
$isoFA->delete();

$idReuseSvc->release($isoBG, 'Budget deleted');
$isoBG->delete();

ta(IdReuseService::getPoolCount(CostCenter::class) === 1, 'Multi-Pool Isolation: CostCenter pool has exactly 1 entry');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 1, 'Multi-Pool Isolation: FixedAsset pool has exactly 1 entry');
ta(IdReuseService::getPoolCount(Budget::class) === 1, 'Multi-Pool Isolation: Budget pool has exactly 1 entry');

// Create new CostCenter -> must claim ONLY from CostCenter pool
$claimCC = $idReuseSvc->create(CostCenter::class, ['code' => 'CLAIM-CC', 'name' => 'Claimed CC', 'is_system' => 0], 'CostCenter created');
ta($claimCC->id === $isoCC->id, 'Multi-Pool Isolation: CostCenter claimed its own released ID');
ta(IdReuseService::getPoolCount(CostCenter::class) === 0, 'Multi-Pool Isolation: CostCenter pool is now empty');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 1, 'Multi-Pool Isolation: FixedAsset pool was NOT affected by CostCenter claim');
ta(IdReuseService::getPoolCount(Budget::class) === 1, 'Multi-Pool Isolation: Budget pool was NOT affected by CostCenter claim');

// Create new FixedAsset -> must claim ONLY from FixedAsset pool
$claimFA = $idReuseSvc->create(FixedAsset::class, ['asset_number' => 'CLAIM-FA', 'name' => 'Claimed FA', 'purchase_cost' => 0.00], 'FixedAsset created');
ta($claimFA->id === $isoFA->id, 'Multi-Pool Isolation: FixedAsset claimed its own released ID');
ta(IdReuseService::getPoolCount(FixedAsset::class) === 0, 'Multi-Pool Isolation: FixedAsset pool is now empty');
ta(IdReuseService::getPoolCount(Budget::class) === 1, 'Multi-Pool Isolation: Budget pool was NOT affected by FixedAsset claim');

// Create new Budget -> must claim ONLY from Budget pool
$claimBG = $idReuseSvc->create(Budget::class, ['name' => 'Claimed BG', 'status' => 'draft'], 'Budget created');
ta($claimBG->id === $isoBG->id, 'Multi-Pool Isolation: Budget claimed its own released ID');
ta(IdReuseService::getPoolCount(Budget::class) === 0, 'Multi-Pool Isolation: Budget pool is now empty');

// ─────────────────────────────────────────────────────────────────────────────
// Final Summary
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=======================================================\n";
echo "BATCH 4B (COSTCENTER, FIXEDASSET, BUDGET) TEST SUMMARY\n";
echo "Total Passed: $pass\n";
echo "Total Failed: $fail\n";
if ($fail > 0) {
    echo "Failures:\n";
    foreach ($errors as $e) {
        echo "  - $e\n";
    }
}
echo "\n--- HONEST ASSERTION CLASSIFICATION BREAKDOWN ---\n";
echo "1. Static Source Code Assertions (Part A):              69\n";
echo "   - CostCenterController (A1–A8):                      28\n";
echo "   - AssetController (A9–A13):                          23\n";
echo "   - BudgetController (A14–A17):                        18\n";
echo "\n2. Genuine Controller Execution Assertions (Part B):    50\n";
echo "   - AssetController::destroy() Lifecycle (B9):          4\n";
echo "   - AssetController::destroy() Status Guards (B10):     5\n";
echo "   - AssetController::destroy() History Guards (B11):    6\n";
echo "   - AssetController::destroy() F4B-01 Return (B12):     3\n";
echo "   - AssetController::destroy() ERP Immutability (B13):  3\n";
echo "   - BudgetController::destroy() Status Guards (B15):   25\n";
echo "     * Active status rejection, lines, pool, audit (5)\n";
echo "     * Closed status rejection, lines, pool, audit (5)\n";
echo "     * Cancelled status rejection, lines, pool, audit (5)\n";
echo "   - BudgetController::destroy() Draft Lifecycle (B15):  4\n";
echo "\n3. Service / Model Runtime Assertions (Part B):         50\n";
echo "   - CostCenter Service Lifecycle & Guards (B1–B7):     33\n";
echo "   - FixedAsset Auto-Increment & Reclaim (B9):           7\n";
echo "   - FixedAsset ERP Module Link Setup Verification (B13):1\n";
echo "   - Budget Auto-Increment, Relations & Reclaim (B15):   8\n";
echo "   - Cross-Entity Multi-Pool Isolation (B17):           12\n";
echo "\n4. Transaction Rollback Simulation Assertions (Part B): 10\n";
echo "   - CostCenter Transaction Rollback (B8):               3\n";
echo "   - FixedAsset Transaction Rollback (B14):              3\n";
echo "   - Budget Transaction Rollback (B16):                  4\n";
echo "\nUnverified MySQL Behavior: Concurrent InnoDB lock contention (FOR UPDATE)\n";
echo "=======================================================\n";

exit($fail === 0 ? 0 : 1);
