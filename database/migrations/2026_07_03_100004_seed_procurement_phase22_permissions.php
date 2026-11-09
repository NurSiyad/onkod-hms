<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. New permissions for Phase 2.2
        $permissions = [
            ['module' => 'Procurement', 'action' => 'View',            'slug' => 'procurement.view',            'description' => 'View vendors, purchase orders, requisitions, GRNs, and vendor payments.'],
            ['module' => 'Procurement', 'action' => 'Create',          'slug' => 'procurement.create',          'description' => 'Create vendors, purchase orders, and purchase requisitions.'],
            ['module' => 'Procurement', 'action' => 'Edit',            'slug' => 'procurement.edit',            'description' => 'Edit vendors, purchase orders, and requisitions.'],
            ['module' => 'Procurement', 'action' => 'Delete',          'slug' => 'procurement.delete',          'description' => 'Delete vendors, purchase orders, and requisitions.'],
            ['module' => 'Procurement', 'action' => 'Approve PR',      'slug' => 'procurement.approve_pr',      'description' => 'Approve or reject purchase requisitions.'],
            ['module' => 'Procurement', 'action' => 'Approve PO',      'slug' => 'procurement.approve_po',      'description' => 'Approve purchase orders and send to vendor.'],
            ['module' => 'Procurement', 'action' => 'Receive Goods',   'slug' => 'procurement.receive_goods',   'description' => 'Create and confirm Goods Receipt Notes.'],
            ['module' => 'Procurement', 'action' => 'Process Payment', 'slug' => 'procurement.process_payment', 'description' => 'Process vendor payments and post to finance.'],
            ['module' => 'Procurement', 'action' => 'View Reports',    'slug' => 'procurement.reports',         'description' => 'View all procurement reports and exports.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // 2. Grant all procurement permissions to root_admin and super_admin
        $adminRoles = DB::table('roles')->whereIn('slug', ['root_admin', 'super_admin'])->pluck('id')->toArray();
        $allProcurementPermIds = DB::table('permissions')
            ->where('slug', 'like', 'procurement.%')
            ->pluck('id')->toArray();

        // Also include existing procurement slugs
        $existingProcurementPermIds = DB::table('permissions')
            ->where('module', 'like', 'Procure%')
            ->orWhere('slug', 'like', 'procurement%')
            ->pluck('id')->toArray();

        $allPermIds = array_unique(array_merge($allProcurementPermIds, $existingProcurementPermIds));

        foreach ($adminRoles as $roleId) {
            foreach ($allPermIds as $permId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId],
                    ['role_id' => $roleId, 'permission_id' => $permId]
                );
            }
        }

        // 3. Update sidebar_menus for admin roles to include new procurement sections
        $newMenuKeys = ['procurement_dashboard', 'purchase_requisitions', 'goods_receipts'];
        foreach ($adminRoles as $roleId) {
            $role = DB::table('roles')->find($roleId);
            $sidebar = json_decode($role->sidebar_menus ?? '[]', true) ?? [];
            foreach ($newMenuKeys as $key) {
                if (!in_array($key, $sidebar)) {
                    $sidebar[] = $key;
                }
            }
            DB::table('roles')->where('id', $roleId)->update(['sidebar_menus' => json_encode($sidebar)]);
        }
    }

    public function down(): void
    {
        $slugs = ['procurement.view', 'procurement.create', 'procurement.edit', 'procurement.delete',
                  'procurement.approve_pr', 'procurement.approve_po', 'procurement.receive_goods',
                  'procurement.process_payment', 'procurement.reports'];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
};
