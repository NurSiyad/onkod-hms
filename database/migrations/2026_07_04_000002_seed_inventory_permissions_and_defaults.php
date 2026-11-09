<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. SEED INVENTORY PERMISSIONS ───────────────────────────────────────
        $permissions = [
            ['module' => 'Inventory', 'action' => 'View',            'slug' => 'inventory.view',            'description' => 'View inventory items and warehouse stocks.'],
            ['module' => 'Inventory', 'action' => 'Create',          'slug' => 'inventory.create',          'description' => 'Create inventory items and transactions.'],
            ['module' => 'Inventory', 'action' => 'Edit',            'slug' => 'inventory.edit',            'description' => 'Edit inventory items.'],
            ['module' => 'Inventory', 'action' => 'Delete',          'slug' => 'inventory.delete',          'description' => 'Delete inventory items.'],
            ['module' => 'Inventory', 'action' => 'Manage Warehouses','slug' => 'inventory.manage_warehouses','description' => 'Manage warehouses.'],
            ['module' => 'Inventory', 'action' => 'Approve Requests','slug' => 'inventory.approve_requests','description' => 'Approve internal stock requests.'],
            ['module' => 'Inventory', 'action' => 'Issue Stock',     'slug' => 'inventory.issue_stock',     'description' => 'Issue stock from warehouse.'],
            ['module' => 'Inventory', 'action' => 'Transfer Stock',  'slug' => 'inventory.transfer',        'description' => 'Transfer stock between warehouses.'],
            ['module' => 'Inventory', 'action' => 'Adjust Stock',    'slug' => 'inventory.adjust_stock',    'description' => 'Record stock adjustments.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        // ─── 2. ASSIGN PERMISSIONS TO ROLES ──────────────────────────────────────
        $adminViewPerms = [
            'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',
            'inventory.manage_warehouses', 'inventory.approve_requests',
            'inventory.issue_stock', 'inventory.transfer', 'inventory.adjust_stock',
        ];

        $adminRoles = DB::table('roles')->whereIn('slug', ['root_admin', 'super_admin', 'admin'])->pluck('id');
        $viewOnlyRoles = DB::table('roles')->whereIn('slug', ['pharmacist', 'nurse', 'doctor', 'lab_technician', 'accountant'])->pluck('id');

        $allPerms = DB::table('permissions')->whereIn('slug', $adminViewPerms)->pluck('id');
        $viewPerms = DB::table('permissions')->whereIn('slug', ['inventory.view'])->pluck('id');

        foreach ($adminRoles as $roleId) {
            foreach ($allPerms as $permId) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
        foreach ($viewOnlyRoles as $roleId) {
            foreach ($viewPerms as $permId) {
                DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }

        // ─── 3. SEED DEFAULT WAREHOUSES ───────────────────────────────────────────
        $warehouses = [
            ['code' => 'WH-MAIN',  'name' => 'Main Warehouse',         'location' => 'Central Store'],
            ['code' => 'WH-PHRM',  'name' => 'Pharmacy Store',         'location' => 'Pharmacy Department'],
            ['code' => 'WH-LAB',   'name' => 'Laboratory Store',        'location' => 'Laboratory'],
            ['code' => 'WH-RAD',   'name' => 'Radiology Store',         'location' => 'Radiology Department'],
            ['code' => 'WH-BLOOD', 'name' => 'Blood Bank Store',        'location' => 'Blood Bank'],
            ['code' => 'WH-EMRG',  'name' => 'Emergency Store',         'location' => 'Emergency Department'],
            ['code' => 'WH-OT',    'name' => 'Operation Theater Store', 'location' => 'Operation Theater'],
            ['code' => 'WH-NURS',  'name' => 'Nursing Station Store',   'location' => 'Nursing Station'],
        ];

        foreach ($warehouses as $wh) {
            DB::table('inv_warehouses')->insertOrIgnore([
                'warehouse_code' => $wh['code'],
                'name'           => $wh['name'],
                'location'       => $wh['location'],
                'status'         => 'active',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        // ─── 4. SEED DEFAULT CATEGORIES ───────────────────────────────────────────
        $categories = [
            'Medicines & Pharmaceuticals',
            'Medical Supplies & Consumables',
            'Laboratory Reagents & Supplies',
            'Radiology Supplies',
            'Surgical Instruments',
            'Blood Bank Supplies',
            'Emergency Supplies',
            'Cleaning & Hygiene',
            'Office Supplies',
            'Equipment & Accessories',
        ];

        foreach ($categories as $cat) {
            DB::table('inv_categories')->insertOrIgnore([
                'name'       => $cat,
                'status'     => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ─── 5. MIGRATE EXISTING MEDICINES → INV_ITEMS ───────────────────────────
        // Get pharma category id
        $pharmaCatId = DB::table('inv_categories')->where('name', 'Medicines & Pharmaceuticals')->value('id');
        $pharmWareId = DB::table('inv_warehouses')->where('warehouse_code', 'WH-PHRM')->value('id');

        $medicines = DB::table('medicines')->get();
        $itemCounter = 1;

        foreach ($medicines as $med) {
            // Check if already linked
            $exists = DB::table('inv_items')->where('medicine_id', $med->id)->exists();
            if ($exists) continue;

            // Generate item code
            $itemCode = 'ITEM-' . str_pad($itemCounter, 5, '0', STR_PAD_LEFT);
            while (DB::table('inv_items')->where('item_code', $itemCode)->exists()) {
                $itemCounter++;
                $itemCode = 'ITEM-' . str_pad($itemCounter, 5, '0', STR_PAD_LEFT);
            }

            // Create the inv_item record
            $itemId = DB::table('inv_items')->insertGetId([
                'item_code'       => $itemCode,
                'name'            => $med->name,
                'category_id'     => $pharmaCatId,
                'manufacturer'    => $med->manufacturer ?? null,
                'unit_id'         => $med->unit_id ?? null,
                'medicine_id'     => $med->id,
                'purchase_price'  => $med->cost ?? $med->price ?? 0,
                'average_cost'    => $med->average_cost ?? $med->cost ?? $med->price ?? 0,
                'selling_price'   => $med->price ?? null,
                'expiry_tracking' => 1,
                'batch_tracking'  => 0,
                'status'          => $med->status ? 'active' : 'inactive',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            // Create opening stock record in pharmacy warehouse if stock > 0
            $stock = $med->stock ?? 0;
            if ($stock > 0 && $pharmWareId && $itemId) {
                // Check if warehouse stock already exists
                $wsExists = DB::table('inv_warehouse_stock')
                    ->where('warehouse_id', $pharmWareId)
                    ->where('item_id', $itemId)
                    ->whereNull('batch_number')
                    ->exists();

                if (!$wsExists) {
                    DB::table('inv_warehouse_stock')->insert([
                        'warehouse_id' => $pharmWareId,
                        'item_id'      => $itemId,
                        'batch_number' => null,
                        'expiry_date'  => isset($med->expiry_date) ? $med->expiry_date : null,
                        'quantity'     => $stock,
                        'unit_cost'    => $med->cost ?? $med->price ?? 0,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);

                    // Record opening stock movement
                    $movNum = 'IMOV-' . str_pad(DB::table('inv_stock_movements')->count() + 1, 7, '0', STR_PAD_LEFT);
                    DB::table('inv_stock_movements')->insert([
                        'movement_number' => $movNum,
                        'warehouse_id'    => $pharmWareId,
                        'item_id'         => $itemId,
                        'movement_type'   => 'opening',
                        'quantity'        => $stock,
                        'before_quantity' => 0,
                        'after_quantity'  => $stock,
                        'unit_cost'       => $med->cost ?? $med->price ?? 0,
                        'total_value'     => $stock * ($med->cost ?? $med->price ?? 0),
                        'notes'           => 'Opening stock migrated from existing medicine records.',
                        'created_at'      => now(),
                    ]);
                }
            }

            $itemCounter++;
        }
    }

    public function down(): void
    {
        // Remove seeded permissions
        DB::table('role_permission')
            ->whereIn('permission_id', DB::table('permissions')->whereIn('slug', [
                'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',
                'inventory.manage_warehouses', 'inventory.approve_requests',
                'inventory.issue_stock', 'inventory.transfer', 'inventory.adjust_stock',
            ])->pluck('id'))
            ->delete();

        DB::table('permissions')->whereIn('slug', [
            'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',
            'inventory.manage_warehouses', 'inventory.approve_requests',
            'inventory.issue_stock', 'inventory.transfer', 'inventory.adjust_stock',
        ])->delete();
    }
};
