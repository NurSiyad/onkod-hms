<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $permSlug = 'pharmacy_sales.collect_payment';

        // 1. Insert or update the permission record
        DB::table('permissions')->updateOrInsert(
            ['slug' => $permSlug],
            [
                'module'      => 'Pharmacy POS & Sales',
                'action'      => 'Collect Payment',
                'slug'        => $permSlug,
                'description' => 'Collect payments for outstanding pharmacy sales',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]
        );

        $permission = DB::table('permissions')->where('slug', $permSlug)->first();

        if ($permission) {
            // 2. Grant by default to admin, super_admin, system_admin, and pharmacist
            // Matching the established precedent from migration 2026_10_25_000001_create_pharmacy_returns_table
            // and RootAdminSeeder pharmacy_sales.* assignment conventions.
            $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'admin', 'system_admin', 'pharmacist'])->get();
            foreach ($roles as $role) {
                DB::table('role_permission')->updateOrInsert([
                    'role_id'       => $role->id,
                    'permission_id' => $permission->id,
                ]);
            }

            // 3. Ensure super_admin's explicit action_controls list includes the action key
            $superAdmin = DB::table('roles')->where('slug', 'super_admin')->first();
            if ($superAdmin && !empty($superAdmin->action_controls)) {
                $controls = json_decode($superAdmin->action_controls, true) ?? [];
                if (is_array($controls) && !in_array('pharmacy_sales.collect_payment', $controls, true)) {
                    $controls[] = 'pharmacy_sales.collect_payment';
                    DB::table('roles')->where('id', $superAdmin->id)->update([
                        'action_controls' => json_encode(array_values($controls)),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permSlug = 'pharmacy_sales.collect_payment';
        $permission = DB::table('permissions')->where('slug', $permSlug)->first();

        if ($permission) {
            DB::table('role_permission')->where('permission_id', $permission->id)->delete();
            DB::table('permissions')->where('id', $permission->id)->delete();
        }
    }
};
