<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $perm = Permission::firstOrCreate(
            ['slug' => 'sidebar.user_profile'],
            [
                'module'      => 'Sidebar Navigation',
                'action'      => 'User Profile',
                'description' => 'Controls visibility of the bottom User Profile section in the sidebar.',
            ]
        );

        // Assign by default to all active system roles following existing architecture
        $roles = Role::where('is_active', true)->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }
    }

    public function down(): void
    {
        Permission::where('slug', 'sidebar.user_profile')->delete();
    }
};
