<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create the System Administrator role if it does not already exist
        $role = Role::firstOrCreate(
            ['slug' => 'system_admin'],
            [
                'name'            => 'System Administrator',
                'description'     => 'System Administrator role positioned directly below Root Administrator.',
                'is_active'       => true,
                'is_system'       => true,
                'sidebar_menus'   => \App\Services\SidebarService::allKeys(),
                'action_controls' => \App\Services\ActionControlService::allKeys(),
            ]
        );

        // 2. Assign all available system permissions to System Administrator
        $allPermIds = DB::table('permissions')->pluck('id');
        $syncData = [];
        foreach ($allPermIds as $permId) {
            $syncData[] = [
                'role_id'       => $role->id,
                'permission_id' => $permId,
            ];
        }

        if (!empty($syncData)) {
            DB::table('role_permission')->insertOrIgnore($syncData);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $role = Role::where('slug', 'system_admin')->first();
        if ($role) {
            DB::table('role_permission')->where('role_id', $role->id)->delete();
            $role->delete();
        }
    }
};
