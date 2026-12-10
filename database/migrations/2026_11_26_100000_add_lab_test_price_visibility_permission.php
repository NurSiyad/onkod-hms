<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create dedicated permission if it does not already exist
        $perm = Permission::firstOrCreate(
            ['slug' => 'lab_reports.view_prices'],
            [
                'name' => 'View Lab Test Prices',
                'module' => 'Lab Reports & Summaries',
                'action' => 'View Prices',
                'description' => 'View laboratory test costs and prices when ordering or reviewing lab investigations.',
            ]
        );

        // 2. Attach by default to administrator roles only (Root Admin, Super Admin, Hospital Admin)
        // Doctor role is strictly NOT attached by default.
        $adminRoles = Role::whereIn('slug', ['root_admin', 'super_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }
    }

    public function down(): void
    {
        Permission::where('slug', 'lab_reports.view_prices')->delete();
    }
};
