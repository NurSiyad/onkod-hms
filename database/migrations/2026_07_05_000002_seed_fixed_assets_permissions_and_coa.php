<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
                'module' => 'Fixed Assets',
                'action' => 'View',
                'slug' => 'assets.view',
                'description' => 'View asset register dashboard, categories, levels, and tracking logs.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Create',
                'slug' => 'assets.create',
                'description' => 'Register new fixed assets manually or from GRN items.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Edit',
                'slug' => 'assets.edit',
                'description' => 'Modify assets, details, warranty info, and status.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Delete',
                'slug' => 'assets.delete',
                'description' => 'Delete custom asset categories or unregistered assets.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Assign',
                'slug' => 'assets.assign',
                'description' => 'Assign and return assets to/from departments, staff, wards, and rooms.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Transfer',
                'slug' => 'assets.transfer',
                'description' => 'Initiate, approve, or reject asset transfers.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Maintenance',
                'slug' => 'assets.maintenance',
                'description' => 'Create and manage preventive and corrective maintenance requests.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Disposal',
                'slug' => 'assets.dispose',
                'description' => 'Dispose of fixed assets via sale, scrap, donation, or write-off.'
            ],
            [
                'module' => 'Fixed Assets',
                'action' => 'Reports',
                'slug' => 'assets.reports',
                'description' => 'View and print depreciation logs, asset registers, and disposal reports.'
            ]
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // 2. Fetch Group IDs for seeding accounts
        $fixedAssetsGroup = DB::table('erp_account_groups')->where('name', 'Fixed Assets')->first();
        $expensesGroup = DB::table('erp_account_groups')->where('name', 'Expenses')->first();

        $fixedAssetsGroupId = $fixedAssetsGroup ? $fixedAssetsGroup->id : null;
        $expensesGroupId = $expensesGroup ? $expensesGroup->id : null;

        // 3. Seed accounts
        $accounts = [
            [
                'code' => '105100',
                'name' => 'Accumulated Depreciation - Medical Equipment',
                'type' => 'asset',
                'account_type' => 'income', // default mapping
                'group_id' => $fixedAssetsGroupId,
                'is_coa_only' => true,
            ],
            [
                'code' => '506000',
                'name' => 'Depreciation Expense',
                'type' => 'expense',
                'account_type' => 'expense',
                'group_id' => $expensesGroupId,
                'is_coa_only' => true,
            ],
            [
                'code' => '507000',
                'name' => 'Loss/Gain on Disposal of Fixed Assets',
                'type' => 'expense',
                'account_type' => 'expense',
                'group_id' => $expensesGroupId,
                'is_coa_only' => true,
            ]
        ];

        foreach ($accounts as $acc) {
            DB::table('accounts')->updateOrInsert(
                ['code' => $acc['code']],
                array_merge($acc, [
                    'balance' => 0.00,
                    'opening_balance' => 0.00,
                    'is_active' => true,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now
                ])
            );
        }

        // 4. Fetch the Account IDs to map default categories
        $medicalEquipId = DB::table('accounts')->where('code', '105000')->value('id');
        $accumDepId = DB::table('accounts')->where('code', '105100')->value('id');
        $depExpId = DB::table('accounts')->where('code', '506000')->value('id');

        if ($medicalEquipId && $accumDepId && $depExpId) {
            // Seed Default Asset Categories
            $categories = [
                ['name' => 'Medical Equipment', 'description' => 'Clinical and therapeutic equipment'],
                ['name' => 'Laboratory Equipment', 'description' => 'Lab diagnostic instruments'],
                ['name' => 'Radiology Equipment', 'description' => 'MRI, CT Scanners, X-Ray devices'],
                ['name' => 'Ambulance Equipment', 'description' => 'Ambulance fittings and systems'],
                ['name' => 'Surgical Equipment', 'description' => 'OT instruments and surgical beds'],
                ['name' => 'IT Equipment', 'description' => 'Laptops, servers, switches, printers'],
                ['name' => 'Furniture & Office', 'description' => 'Hospital beds, desks, office tables']
            ];

            foreach ($categories as $cat) {
                DB::table('fixed_asset_categories')->updateOrInsert(
                    ['name' => $cat['name']],
                    [
                        'name' => $cat['name'],
                        'description' => $cat['description'],
                        'asset_account_id' => $medicalEquipId,
                        'accum_depreciation_account_id' => $accumDepId,
                        'depreciation_expense_account_id' => $depExpId,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        $slugs = [
            'assets.view', 'assets.create', 'assets.edit', 'assets.delete',
            'assets.assign', 'assets.transfer', 'assets.maintenance', 'assets.dispose', 'assets.reports'
        ];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();

        DB::table('fixed_asset_categories')->delete();
        DB::table('accounts')->whereIn('code', ['105100', '506000', '507000'])->delete();
    }
};
