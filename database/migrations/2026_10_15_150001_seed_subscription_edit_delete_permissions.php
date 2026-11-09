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

        $permissions = [
            [
                'module'      => 'Subscription Management',
                'action'      => 'Edit Subscription Period',
                'slug'        => 'subscriptions.edit',
                'description' => 'Edit existing customer subscription period records and history.',
            ],
            [
                'module'      => 'Subscription Management',
                'action'      => 'Delete Subscription Period',
                'slug'        => 'subscriptions.delete',
                'description' => 'Delete customer subscription period records from history.',
            ],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Attach permissions to administrator roles
        $permIds = DB::table('permissions')->whereIn('slug', [
            'subscriptions.edit',
            'subscriptions.delete',
        ])->pluck('id')->toArray();

        $adminRoles = DB::table('roles')->whereIn('slug', ['system_admin', 'super_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            foreach ($permIds as $pid) {
                DB::table('role_permission')->updateOrInsert([
                    'role_id'       => $role->id,
                    'permission_id' => $pid,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $slugs = [
            'subscriptions.edit',
            'subscriptions.delete',
        ];

        $permIds = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id')->toArray();

        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
        DB::table('permissions')->whereIn('id', $permIds)->delete();
    }
};
