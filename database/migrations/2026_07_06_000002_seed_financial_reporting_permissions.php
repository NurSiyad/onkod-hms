<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Seed system cost centers
        $costCenters = [
            ['code' => 'CC-EMR', 'name' => 'Emergency Department',  'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-OPD', 'name' => 'OPD',                   'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-IPD', 'name' => 'IPD',                   'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-LAB', 'name' => 'Laboratory',             'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-RAD', 'name' => 'Radiology',              'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-PHR', 'name' => 'Pharmacy',               'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-BLB', 'name' => 'Blood Bank',             'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-AMB', 'name' => 'Ambulance',              'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-OT',  'name' => 'Operation Theater',      'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-NRS', 'name' => 'Nursing Station',        'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-ADM', 'name' => 'Administration',         'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-FIN', 'name' => 'Finance',                'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-HR',  'name' => 'Human Resources',        'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-PRO', 'name' => 'Procurement',            'type' => 'department', 'is_system' => 1],
            ['code' => 'CC-INV', 'name' => 'Inventory',              'type' => 'department', 'is_system' => 1],
        ];

        foreach ($costCenters as $cc) {
            DB::table('fin_cost_centers')->updateOrInsert(
                ['code' => $cc['code']],
                array_merge($cc, ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now])
            );
        }

        // 2. Seed Phase 2.5 Permissions (using existing table schema: module, action, slug, description)
        $permissions = [
            ['module' => 'Financial Reporting', 'action' => 'View Reports',         'slug' => 'finance.reports.view',         'description' => 'View financial statements and general ledger reports.'],
            ['module' => 'Financial Reporting', 'action' => 'Export Reports',       'slug' => 'finance.reports.export',       'description' => 'Export financial reports to PDF and Excel.'],
            ['module' => 'Budget Management',   'action' => 'View',                 'slug' => 'finance.budget.view',          'description' => 'View budget register and variance analysis.'],
            ['module' => 'Budget Management',   'action' => 'Create',               'slug' => 'finance.budget.create',        'description' => 'Create new fiscal, department, or project budgets.'],
            ['module' => 'Budget Management',   'action' => 'Edit',                 'slug' => 'finance.budget.edit',          'description' => 'Edit existing budgets and budget lines.'],
            ['module' => 'Budget Management',   'action' => 'Delete',               'slug' => 'finance.budget.delete',        'description' => 'Delete draft budgets.'],
            ['module' => 'Cost Centers',        'action' => 'View',                 'slug' => 'finance.cost_center.view',     'description' => 'View cost center registry and analysis.'],
            ['module' => 'Cost Centers',        'action' => 'Create',               'slug' => 'finance.cost_center.create',   'description' => 'Create new cost centers.'],
            ['module' => 'Cost Centers',        'action' => 'Edit',                 'slug' => 'finance.cost_center.edit',     'description' => 'Edit cost center details.'],
            ['module' => 'Cost Centers',        'action' => 'Delete',               'slug' => 'finance.cost_center.delete',   'description' => 'Delete non-system cost centers.'],
            ['module' => 'Business Intelligence','action' => 'View BI Dashboard',   'slug' => 'finance.bi.view',              'description' => 'View executive business intelligence dashboard.'],
            ['module' => 'Business Intelligence','action' => 'View KPI Analytics',  'slug' => 'finance.kpi.view',             'description' => 'View KPI and performance analytics.'],
            ['module' => 'Custom Reports',      'action' => 'View Builder',         'slug' => 'finance.custom_report.view',   'description' => 'Access the custom report builder.'],
            ['module' => 'Custom Reports',      'action' => 'Create Reports',       'slug' => 'finance.custom_report.create', 'description' => 'Create and save custom financial reports.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // 3. Grant all new permissions to root_admin, admin, accountant roles
        $permIds = DB::table('permissions')
            ->whereIn('slug', array_column($permissions, 'slug'))
            ->pluck('id');

        $roleIds = DB::table('roles')
            ->whereIn('name', ['root_admin', 'admin', 'accountant'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            foreach ($permIds as $permId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId]
                );
            }
        }
    }

    public function down(): void
    {
        $slugs = [
            'finance.reports.view', 'finance.reports.export',
            'finance.budget.view', 'finance.budget.create', 'finance.budget.edit', 'finance.budget.delete',
            'finance.cost_center.view', 'finance.cost_center.create', 'finance.cost_center.edit', 'finance.cost_center.delete',
            'finance.bi.view', 'finance.kpi.view',
            'finance.custom_report.view', 'finance.custom_report.create',
        ];

        $ids = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        DB::table('fin_cost_centers')->where('is_system', 1)->delete();
    }
};
