<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $perm = Permission::where('slug', 'lab_reports.view_prices')->first();
        if (!$perm) {
            return;
        }

        // Establish initial assignments for operational roles that previously had price visibility,
        // so removing the hardcoded non-doctor bypass does not unexpectedly break their workflows.
        // Doctors are strictly NOT assigned by default (preserving clinical price restriction).
        $rolesToAssign = ['super_admin', 'system_admin', 'receptionist', 'lab_technician', 'accountant'];
        $roles = Role::whereIn('slug', $rolesToAssign)->get();

        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $perm = Permission::where('slug', 'lab_reports.view_prices')->first();
        if (!$perm) {
            return;
        }

        $rolesToDetach = ['super_admin', 'system_admin', 'receptionist', 'lab_technician', 'accountant'];
        $roles = Role::whereIn('slug', $rolesToDetach)->get();

        foreach ($roles as $role) {
            $role->permissions()->detach([$perm->id]);
        }
    }
};
