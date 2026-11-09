<?php
/**
 * Test Suite: HMS Phase 2 — Item 19: Global Permissions Alignment
 * 
 * Verifies all seven defect categories:
 *  1. IPD Admission: New Admission button visibility via canShowAction('admissions.create')
 *  2. Blade views: Hardcoded role checks replaced with canShowAction(...)
 *  3. Ambulance routes: Sub-resources mapped to singular 'ambulance.*'
 *  4. Blood Bank routes: Sub-resources mapped to 'blood_bank.*'
 *  5. Doctors routes: Mapped to 'staff.*'
 *  6. Inventory workflows: Requisition and transfer workflow actions mapped to proper DB permissions
 *  7. Financial Balances: Compound balance routes mapped to '*_balance.view'
 *  8. Middleware Execution: Authorization enforcement (allow, deny, Root Admin bypass)
 *  9. Database Baseline: Zero schema or record pollution
 */

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class Item19PermissionsAlignmentTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];
    private RoleMiddleware $middleware;

    public function __construct()
    {
        $this->middleware = new RoleMiddleware();
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$message}\n";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo "  [FAIL] {$message}\n";
        }
    }

    private function getResolvedPermission(string $routeName): ?string
    {
        $reflection = new ReflectionClass(RoleMiddleware::class);
        $method = $reflection->getMethod('getPermissionForRoute');
        $method->setAccessible(true);
        return $method->invoke($this->middleware, $routeName);
    }

    public function runAll(): void
    {
        echo "====================================================================\n";
        echo "HMS Phase 2 — Item 19: Global Permissions Alignment Verification\n";
        echo "====================================================================\n\n";

        $this->testCategory1AdmissionButton();
        $this->testCategory2BladeHardcodedRoleChecks();
        $this->testCategory3AmbulanceRouteMappings();
        $this->testCategory4BloodBankRouteMappings();
        $this->testCategory5DoctorsRouteMappings();
        $this->testCategory6InventoryWorkflowRouteMappings();
        $this->testCategory7FinancialBalanceRouteMappings();
        $this->testMiddlewareAuthorizationEnforcement();
        $this->testDatabaseIntegrity();

        echo "\n====================================================================\n";
        echo "SUMMARY: Passed: {$this->passed}, Failed: {$this->failed}\n";
        if ($this->failed > 0) {
            echo "Failures:\n";
            foreach ($this->failures as $f) {
                echo " - {$f}\n";
            }
        }
        echo "====================================================================\n";
    }

    private function testCategory1AdmissionButton(): void
    {
        echo "Category 1: IPD Admission — New Admission Button Visibility\n";

        $bladePath = resource_path('views/admissions/index.blade.php');
        $content = file_get_contents($bladePath);

        $this->assert(
            !str_contains($content, 'auth()->user()->isAdmin() || auth()->user()->isReceptionist()'),
            "admissions/index.blade.php no longer contains hardcoded role check for New Admission"
        );
        $this->assert(
            str_contains($content, "canShowAction('admissions.create')"),
            "admissions/index.blade.php uses canShowAction('admissions.create')"
        );
    }

    private function testCategory2BladeHardcodedRoleChecks(): void
    {
        echo "\nCategory 2: Other Confirmed Hardcoded Role Checks in Blade Views\n";

        // Expenses
        $expensesContent = file_get_contents(resource_path('views/expenses/index.blade.php'));
        $this->assert(
            !str_contains($expensesContent, 'auth()->user()->isAdmin() || auth()->user()->isAccountant()'),
            "expenses/index.blade.php no longer has hardcoded admin/accountant role check"
        );
        $this->assert(
            str_contains($expensesContent, "canShowAction('expenses.create')"),
            "expenses/index.blade.php uses canShowAction('expenses.create')"
        );

        // Departments
        $deptContent = file_get_contents(resource_path('views/departments/index.blade.php'));
        $this->assert(
            !str_contains($deptContent, "@if(auth()->user()->isAdmin())\n        @if(auth()->user()->canShowAction('departments.create'))"),
            "departments/index.blade.php no longer wraps canShowAction with isAdmin()"
        );
        $this->assert(
            str_contains($deptContent, "canShowAction('departments.create')"),
            "departments/index.blade.php directly checks canShowAction('departments.create')"
        );

        // Staff Index
        $staffIndexContent = file_get_contents(resource_path('views/staff/index.blade.php'));
        $this->assert(
            str_contains($staffIndexContent, "canShowAction('staff.create')"),
            "staff/index.blade.php uses canShowAction('staff.create') for Add Staff button"
        );

        // Staff Show
        $staffShowContent = file_get_contents(resource_path('views/staff/show.blade.php'));
        $this->assert(
            str_contains($staffShowContent, "canShowAction('staff.edit')"),
            "staff/show.blade.php uses canShowAction('staff.edit') for Edit button"
        );

        // Prescriptions Show
        $rxShowContent = file_get_contents(resource_path('views/prescriptions/show.blade.php'));
        $this->assert(
            !str_contains($rxShowContent, '@if(auth()->user()->isDoctor() || auth()->user()->isAdmin())' . "\n            <a href=\"{{ route('prescriptions.edit'"),
            "prescriptions/show.blade.php no longer uses hardcoded doctor/admin role check for edit button"
        );
        $this->assert(
            str_contains($rxShowContent, "canShowAction('prescriptions.edit')"),
            "prescriptions/show.blade.php uses canShowAction('prescriptions.edit')"
        );
    }

    private function testCategory3AmbulanceRouteMappings(): void
    {
        echo "\nCategory 3: Ambulance Sub-Resource Route-to-Permission Mappings\n";

        $ambulanceRoutes = [
            'ambulances.index'             => 'ambulance.view',
            'ambulances.create'            => 'ambulance.create',
            'ambulances.store'             => 'ambulance.create',
            'ambulances.show'              => 'ambulance.view',
            'ambulances.edit'              => 'ambulance.edit',
            'ambulances.update'            => 'ambulance.edit',
            'ambulances.destroy'           => 'ambulance.delete',
            'ambulance_drivers.index'      => 'ambulance.view',
            'ambulance_drivers.create'     => 'ambulance.create',
            'ambulance_drivers.store'      => 'ambulance.create',
            'ambulance_drivers.edit'       => 'ambulance.edit',
            'ambulance_drivers.update'     => 'ambulance.edit',
            'ambulance_drivers.destroy'    => 'ambulance.delete',
            'ambulance_requests.index'     => 'ambulance.view',
            'ambulance_requests.create'    => 'ambulance.create',
            'ambulance_requests.complete'  => 'ambulance.approve',
            'ambulance_requests.destroy'   => 'ambulance.delete',
            'ambulance_maintenances.index' => 'ambulance.view',
            'ambulance_maintenances.store' => 'ambulance.create',
            'ambulance_fuel_logs.index'    => 'ambulance.view',
            'ambulance_fuel_logs.store'    => 'ambulance.create',
        ];

        foreach ($ambulanceRoutes as $route => $expectedPerm) {
            $resolved = $this->getResolvedPermission($route);
            $this->assert(
                $resolved === $expectedPerm,
                "Route '{$route}' maps to '{$expectedPerm}' (resolved: '{$resolved}')"
            );
            $dbExists = DB::table('permissions')->where('slug', $resolved)->exists();
            $this->assert($dbExists, "Permission '{$resolved}' exists in database permissions table");
        }
    }

    private function testCategory4BloodBankRouteMappings(): void
    {
        echo "\nCategory 4: Blood Bank Sub-Resource Route-to-Permission Mappings\n";

        $bloodRoutes = [
            'blood_bank.dashboard'    => 'blood_bank.view',
            'blood_bank.inventory'    => 'blood_bank.view',
            'blood_bank.reports'      => 'blood_bank.view',
            'blood_donors.index'      => 'blood_bank.view',
            'blood_donors.create'     => 'blood_bank.create',
            'blood_donors.store'      => 'blood_bank.create',
            'blood_donors.edit'       => 'blood_bank.edit',
            'blood_donors.update'     => 'blood_bank.edit',
            'blood_donors.destroy'    => 'blood_bank.delete',
            'blood_donations.index'   => 'blood_bank.view',
            'blood_donations.create'  => 'blood_bank.create',
            'blood_donations.store'   => 'blood_bank.create',
            'blood_donations.edit'    => 'blood_bank.edit',
            'blood_donations.destroy' => 'blood_bank.delete',
            'blood_requests.index'    => 'blood_bank.view',
            'blood_requests.create'   => 'blood_bank.create',
            'blood_requests.approve'  => 'blood_bank.approve',
            'blood_requests.reject'   => 'blood_bank.approve',
            'blood_requests.issue'    => 'blood_bank.approve',
            'blood_transfers.index'   => 'blood_bank.view',
            'blood_transfers.create'  => 'blood_bank.create',
            'blood_transfers.store'   => 'blood_bank.create',
            'blood_transfers.destroy' => 'blood_bank.delete',
        ];

        foreach ($bloodRoutes as $route => $expectedPerm) {
            $resolved = $this->getResolvedPermission($route);
            $this->assert(
                $resolved === $expectedPerm,
                "Route '{$route}' maps to '{$expectedPerm}' (resolved: '{$resolved}')"
            );
            $dbExists = DB::table('permissions')->where('slug', $resolved)->exists();
            $this->assert($dbExists, "Permission '{$resolved}' exists in database permissions table");
        }
    }

    private function testCategory5DoctorsRouteMappings(): void
    {
        echo "\nCategory 5: Doctors Resource Routes Mapped to Staff Permissions\n";

        $doctorRoutes = [
            'doctors.index'   => 'staff.view',
            'doctors.create'  => 'staff.create',
            'doctors.store'   => 'staff.create',
            'doctors.show'    => 'staff.view',
            'doctors.edit'    => 'staff.edit',
            'doctors.update'  => 'staff.edit',
            'doctors.destroy' => 'staff.delete',
        ];

        foreach ($doctorRoutes as $route => $expectedPerm) {
            $resolved = $this->getResolvedPermission($route);
            $this->assert(
                $resolved === $expectedPerm,
                "Route '{$route}' maps to '{$expectedPerm}' (resolved: '{$resolved}')"
            );
            $dbExists = DB::table('permissions')->where('slug', $resolved)->exists();
            $this->assert($dbExists, "Permission '{$resolved}' exists in database permissions table");
        }
    }

    private function testCategory6InventoryWorkflowRouteMappings(): void
    {
        echo "\nCategory 6: Inventory Workflow Route-to-Permission Mappings\n";

        $inventoryRoutes = [
            'inv.requests.approve'    => 'inventory.approve_requests',
            'inv.requests.reject'     => 'inventory.approve_requests',
            'inv.requests.issue'      => 'inventory.issue_stock',
            'inv.transfers.approve'   => 'inventory.transfer',
            'inv.transfers.complete'  => 'inventory.transfer',
            'inv.transfers.cancel'    => 'inventory.transfer',
            'inv.stock.adjust.create' => 'inventory.adjust_stock',
            'inv.stock.adjust.store'  => 'inventory.adjust_stock',
            'inv.stock.opening.create'=> 'inventory.adjust_stock',
            'inv.stock.opening.store' => 'inventory.adjust_stock',
            'inv.warehouses.create'   => 'inventory.manage_warehouses',
            'inv.warehouses.edit'     => 'inventory.manage_warehouses',
            'inv.items.index'         => 'inventory.view',
            'inv.items.store'         => 'inventory.create',
            'inv.items.update'        => 'inventory.edit',
            'inv.items.destroy'       => 'inventory.delete',
        ];

        foreach ($inventoryRoutes as $route => $expectedPerm) {
            $resolved = $this->getResolvedPermission($route);
            $this->assert(
                $resolved === $expectedPerm,
                "Route '{$route}' maps to '{$expectedPerm}' (resolved: '{$resolved}')"
            );
            $dbExists = DB::table('permissions')->where('slug', $resolved)->exists();
            $this->assert($dbExists, "Permission '{$resolved}' exists in database permissions table");
        }
    }

    private function testCategory7FinancialBalanceRouteMappings(): void
    {
        echo "\nCategory 7: Financial Balance Route Mappings\n";

        $balanceRoutes = [
            'patient.balance.summary'  => 'patient_balance.view',
            'patient.balance.detail'   => 'patient_balance.view',
            'vendor.balance.summary'   => 'vendor_balance.view',
            'vendor.balance.detail'    => 'vendor_balance.view',
            'employee.balance.summary' => 'employee_balance.view',
            'employee.balance.detail'  => 'employee_balance.view',
        ];

        foreach ($balanceRoutes as $route => $expectedPerm) {
            $resolved = $this->getResolvedPermission($route);
            $this->assert(
                $resolved === $expectedPerm,
                "Route '{$route}' maps to '{$expectedPerm}' (resolved: '{$resolved}')"
            );
            $this->assert(
                $resolved !== 'patient.view' && $resolved !== 'vendor.view' && $resolved !== 'employee.view',
                "Route '{$route}' is decoupled from generic CRUD view permission"
            );
            $dbExists = DB::table('permissions')->where('slug', $resolved)->exists();
            $this->assert($dbExists, "Permission '{$resolved}' exists in database permissions table");
        }
    }

    private function testMiddlewareAuthorizationEnforcement(): void
    {
        echo "\nCategory 8: Middleware Authorization Enforcement & Root Admin Bypass\n";

        DB::beginTransaction();
        try {
            // Find root admin user
            $rootAdmin = User::where('role', 'root_admin')->first()
                ?? User::where('role', 'admin')->first()
                ?? User::first();

            // Create temporary test role with sidebar menus enabled (Level 1 gating)
            $testRole = Role::create([
                'name' => 'Item19 Test Role',
                'slug' => 'item19_test_role',
                'description' => 'Temporary test role',
                'is_active' => true,
                'sidebar_menus' => ['inv_requests', 'inv_transfers', 'patient_balance'],
            ]);

            $testUser = User::create([
                'name' => 'Item19 Test User',
                'username' => 'item19_test',
                'email' => 'item19_test@example.com',
                'password' => bcrypt('password'),
                'role' => 'item19_test_role',
            ]);

            // Test 1: Root Admin universal bypass
            $adminRequest = Request::create('/inv/requests/1/approve', 'POST');
            $adminRequest->setRouteResolver(function() {
                $route = new \Illuminate\Routing\Route('POST', 'inv/requests/{request}/approve', []);
                $route->name('inv.requests.approve');
                return $route;
            });
            auth()->setUser($rootAdmin);

            $adminPassed = false;
            $response = $this->middleware->handle($adminRequest, function($req) use (&$adminPassed) {
                $adminPassed = true;
                return response('OK');
            });
            $this->assert($adminPassed, "Root Admin bypasses RoleMiddleware for inv.requests.approve");

            // Test 2: Unauthorized user without inventory.approve_requests gets 403
            auth()->setUser($testUser);
            $userRequest = Request::create('/inv/requests/1/approve', 'POST');
            $userRequest->setRouteResolver(function() {
                $route = new \Illuminate\Routing\Route('POST', 'inv/requests/{request}/approve', []);
                $route->name('inv.requests.approve');
                return $route;
            });

            $userPassed = false;
            $blocked = false;
            try {
                $resp = $this->middleware->handle($userRequest, function($req) use (&$userPassed) {
                    $userPassed = true;
                    return response('OK');
                });
                if ($resp->getStatusCode() === 403) {
                    $blocked = true;
                }
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                if ($e->getStatusCode() === 403) {
                    $blocked = true;
                }
            }
            $this->assert(!$userPassed && $blocked, "User without inventory.approve_requests is denied (403) for inv.requests.approve");

            // Test 3: Assign inventory.approve_requests to test role, now user is allowed
            $perm = Permission::where('slug', 'inventory.approve_requests')->first();
            if ($perm) {
                $testRole->permissions()->attach($perm->id);
            }

            $allowedAfterPerm = false;
            $resp = $this->middleware->handle($userRequest, function($req) use (&$allowedAfterPerm) {
                $allowedAfterPerm = true;
                return response('OK');
            });
            $this->assert($allowedAfterPerm, "User with inventory.approve_requests is authorized for inv.requests.approve");

            // Test 4: Financial balance route authorization
            $balRequest = Request::create('/patient-balances/summary', 'GET');
            $balRequest->setRouteResolver(function() {
                $route = new \Illuminate\Routing\Route('GET', 'patient-balances/summary', []);
                $route->name('patient.balance.summary');
                return $route;
            });

            // User doesn't have patient_balance.view, so must be blocked
            $balBlocked = false;
            $balPassed = false;
            try {
                $resp = $this->middleware->handle($balRequest, function($req) use (&$balPassed) {
                    $balPassed = true;
                    return response('OK');
                });
                if ($resp->getStatusCode() === 403) {
                    $balBlocked = true;
                }
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                if ($e->getStatusCode() === 403) {
                    $balBlocked = true;
                }
            }
            $this->assert(!$balPassed && $balBlocked, "User without patient_balance.view is denied (403) for patient.balance.summary");

            // Assign patient_balance.view and re-check
            $balPerm = Permission::where('slug', 'patient_balance.view')->first();
            if ($balPerm) {
                $testRole->permissions()->attach($balPerm->id);
            }

            $balAllowed = false;
            $resp = $this->middleware->handle($balRequest, function($req) use (&$balAllowed) {
                $balAllowed = true;
                return response('OK');
            });
            $this->assert($balAllowed, "User with patient_balance.view is authorized for patient.balance.summary");

        } finally {
            DB::rollBack();
        }
    }

    private function testDatabaseIntegrity(): void
    {
        echo "\nCategory 9: Database Integrity & Baseline Protection\n";

        $billsCount = DB::table('bills')->count();
        $accountTxCount = DB::table('account_transactions')->count();
        $journalsCount = DB::table('erp_journal_entries')->count();
        $linesCount = DB::table('erp_journal_lines')->count();
        $piCount = DB::table('purchase_invoices')->count();

        $this->assert($billsCount === 3, "Baseline bills count unchanged ({$billsCount} === 3)");
        $this->assert($accountTxCount === 5, "Baseline account transactions count unchanged ({$accountTxCount} === 5)");
        $this->assert($journalsCount === 16, "Baseline journals count unchanged ({$journalsCount} === 16)");
        $this->assert($linesCount === 33, "Baseline journal entry lines count unchanged ({$linesCount} === 33)");
        $this->assert($piCount === 1, "Baseline purchase invoices count unchanged ({$piCount} === 1)");
    }
}

$tester = new Item19PermissionsAlignmentTest();
$tester->runAll();
