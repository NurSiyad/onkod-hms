<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $allPermSlugs = [
            'maternity.view', 'maternity.create', 'maternity.edit', 'maternity.delete',
            'maternity.anc', 'maternity.delivery', 'maternity.newborn', 'maternity.reports'
        ];

        $clinicalPermSlugs = [
            'maternity.view', 'maternity.create', 'maternity.edit',
            'maternity.anc', 'maternity.delivery', 'maternity.newborn', 'maternity.reports'
        ];

        $allPermIds = DB::table('permissions')->whereIn('slug', $allPermSlugs)->pluck('id');
        $clinicalPermIds = DB::table('permissions')->whereIn('slug', $clinicalPermSlugs)->pluck('id');

        // 1. Assign to super_admin, admin, root_admin
        $adminRoles = DB::table('roles')->whereIn('slug', ['root_admin', 'super_admin', 'admin'])->pluck('id');
        foreach ($adminRoles as $roleId) {
            foreach ($allPermIds as $permId) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        }

        // 2. Assign to doctor, nurse
        $clinicalRoles = DB::table('roles')->whereIn('slug', ['doctor', 'nurse'])->pluck('id');
        foreach ($clinicalRoles as $roleId) {
            foreach ($clinicalPermIds as $permId) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        }

        // 3. Update sidebar_menus JSON on roles
        $maternityMenus = [
            'maternity_dashboard',
            'maternity_mothers',
            'maternity_anc',
            'maternity_deliveries',
            'maternity_newborns',
            'maternity_reports',
        ];

        $targetRoles = Role::whereIn('slug', ['root_admin', 'super_admin', 'admin', 'doctor', 'nurse'])->get();
        foreach ($targetRoles as $role) {
            $existingMenus = $role->sidebar_menus ?? [];
            if (!is_array($existingMenus)) {
                $existingMenus = json_decode($existingMenus, true) ?: [];
            }
            $mergedMenus = array_values(array_unique(array_merge($existingMenus, $maternityMenus)));
            $role->update(['sidebar_menus' => $mergedMenus]);
        }
    }

    public function down(): void
    {
        $permIds = DB::table('permissions')->where('module', 'Maternity')->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
    }
};
