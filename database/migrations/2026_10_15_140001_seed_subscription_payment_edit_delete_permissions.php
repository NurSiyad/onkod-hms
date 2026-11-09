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
                'action'      => 'Edit Payment',
                'slug'        => 'subscriptions.payments.edit',
                'description' => 'Edit existing subscription payment records.',
            ],
            [
                'module'      => 'Subscription Management',
                'action'      => 'Delete Payment',
                'slug'        => 'subscriptions.payments.delete',
                'description' => 'Delete subscription payment records.',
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
            'subscriptions.payments.edit',
            'subscriptions.payments.delete',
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
            'subscriptions.payments.edit',
            'subscriptions.payments.delete',
        ];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
};
