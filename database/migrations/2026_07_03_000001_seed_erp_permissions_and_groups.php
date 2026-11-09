<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Seed Permissions
        $permissions = [
            [
                'module' => 'ERP Finance',
                'action' => 'View',
                'slug' => 'erp.view',
                'description' => 'Access ERP Finance modules, including Chart of Accounts, General Ledger, Fiscal Years, and Journal Entries.'
            ],
            [
                'module' => 'ERP Finance',
                'action' => 'Create',
                'slug' => 'erp.create',
                'description' => 'Create accounts, manual journal entries, account groups, and fiscal years.'
            ],
            [
                'module' => 'ERP Finance',
                'action' => 'Edit',
                'slug' => 'erp.edit',
                'description' => 'Modify accounts, account groups, fiscal years, and open/close accounting periods.'
            ],
            [
                'module' => 'ERP Finance',
                'action' => 'Delete',
                'slug' => 'erp.delete',
                'description' => 'Delete custom account groups or inactive accounts.'
            ]
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // 2. Seed System Account Groups
        $groups = [
            ['name' => 'Cash', 'type' => 'asset', 'description' => 'Physical cash accounts', 'is_system' => true],
            ['name' => 'Banks', 'type' => 'asset', 'description' => 'Bank checking and savings accounts', 'is_system' => true],
            ['name' => 'Receivables', 'type' => 'asset', 'description' => 'Amounts owed by patients and insurance companies', 'is_system' => true],
            ['name' => 'Inventory', 'type' => 'asset', 'description' => 'Medicines and medical supplies inventory', 'is_system' => true],
            ['name' => 'Fixed Assets', 'type' => 'asset', 'description' => 'Long-term assets like buildings, vehicles, and equipment', 'is_system' => true],
            ['name' => 'Payables', 'type' => 'liability', 'description' => 'Amounts owed to vendors and suppliers', 'is_system' => true],
            ['name' => 'Equity', 'type' => 'equity', 'description' => 'Owner capital and retained earnings', 'is_system' => true],
            ['name' => 'Revenue', 'type' => 'revenue', 'description' => 'Operating revenues from services and sales', 'is_system' => true],
            ['name' => 'Expenses', 'type' => 'expense', 'description' => 'Operating expenses, salaries, and costs', 'is_system' => true],
        ];

        foreach ($groups as $g) {
            DB::table('erp_account_groups')->updateOrInsert(
                ['name' => $g['name']],
                array_merge($g, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Fetch group IDs for seeding accounts
        $groupIds = DB::table('erp_account_groups')->pluck('id', 'name')->toArray();

        // 3. Map/Update existing accounts in the 'accounts' table
        $existing = DB::table('accounts')->get();
        $codeIndex = 1;
        foreach ($existing as $acc) {
            $grpName = 'Cash';
            if (stripos($acc->name, 'bank') !== false || stripos($acc->name, 'checking') !== false) {
                $grpName = 'Banks';
            }

            // Assign group and code to existing payment accounts
            $gId = $groupIds[$grpName] ?? null;
            $code = ($grpName === 'Cash' ? '101' : '102') . str_pad($codeIndex++, 3, '0', STR_PAD_LEFT);

            DB::table('accounts')->where('id', $acc->id)->update([
                'code' => $code,
                'group_id' => $gId,
                'is_coa_only' => false,
                'status' => 'active'
            ]);
        }

        // 4. Seed standard COA Accounts
        $coaAccounts = [
            // Assets
            ['code' => '103000', 'name' => 'Accounts Receivable', 'group' => 'Receivables', 'is_coa_only' => true],
            ['code' => '104000', 'name' => 'Inventory - Pharmacy', 'group' => 'Inventory', 'is_coa_only' => true],
            ['code' => '104100', 'name' => 'Inventory - Medical Supplies', 'group' => 'Inventory', 'is_coa_only' => true],
            ['code' => '105000', 'name' => 'Medical Equipment', 'group' => 'Fixed Assets', 'is_coa_only' => true],

            // Liabilities
            ['code' => '201000', 'name' => 'Accounts Payable', 'group' => 'Payables', 'is_coa_only' => true],
            ['code' => '202000', 'name' => 'Accrued Payroll', 'group' => 'Payables', 'is_coa_only' => true],

            // Equity
            ['code' => '301000', 'name' => 'Share Capital', 'group' => 'Equity', 'is_coa_only' => true],
            ['code' => '302000', 'name' => 'Retained Earnings', 'group' => 'Equity', 'is_coa_only' => true],

            // Revenue
            ['code' => '401000', 'name' => 'OPD Consultation Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '402000', 'name' => 'IPD Admission Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '403000', 'name' => 'Pharmacy Sales Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '404000', 'name' => 'Laboratory Service Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '405000', 'name' => 'Radiology Service Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '406000', 'name' => 'Ambulance Service Revenue', 'group' => 'Revenue', 'is_coa_only' => true],
            ['code' => '407000', 'name' => 'Blood Bank Revenue', 'group' => 'Revenue', 'is_coa_only' => true],

            // Expenses
            ['code' => '501000', 'name' => 'Staff Salaries Expense', 'group' => 'Expenses', 'is_coa_only' => true],
            ['code' => '502000', 'name' => 'Pharmacy COGS', 'group' => 'Expenses', 'is_coa_only' => true],
            ['code' => '503000', 'name' => 'Utility Bills Expense', 'group' => 'Expenses', 'is_coa_only' => true],
            ['code' => '504000', 'name' => 'Medical Equipment Maintenance', 'group' => 'Expenses', 'is_coa_only' => true],
            ['code' => '505000', 'name' => 'Ambulance Fuel & Maintenance', 'group' => 'Expenses', 'is_coa_only' => true],
        ];

        foreach ($coaAccounts as $coa) {
            $gId = $groupIds[$coa['group']] ?? null;
            $grp = DB::table('erp_account_groups')->find($gId);

            DB::table('accounts')->updateOrInsert(
                ['code' => $coa['code']],
                [
                    'name' => $coa['name'],
                    'type' => $grp ? $grp->type : 'asset',
                    'account_type' => $grp ? ($grp->name === 'Cash' ? 'cash' : ($grp->name === 'Banks' ? 'bank' : 'income')) : 'income',
                    'group_id' => $gId,
                    'is_coa_only' => $coa['is_coa_only'],
                    'balance' => 0.00,
                    'opening_balance' => 0.00,
                    'is_active' => true,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now
                ]
            );
        }
    }

    public function down(): void
    {
        $slugs = ['erp.view', 'erp.create', 'erp.edit', 'erp.delete'];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();

        // Delete seeded accounts
        DB::table('accounts')->where('is_coa_only', true)->delete();
        DB::table('erp_account_groups')->delete();
    }
};
