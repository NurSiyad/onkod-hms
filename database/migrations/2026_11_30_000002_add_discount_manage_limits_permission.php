<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

/**
 * Phase 4 — Requirement 4 Hardening
 *
 * Creates the 'discount.manage_limits' permission and assigns it to the
 * established administrative roles (super_admin, system_admin, admin).
 *
 * Root Admin bypasses all permission checks natively via isRootAdmin()
 * inside User::hasPermission(), so no explicit assignment is needed for root_admin.
 *
 * Roles NOT assigned:
 *   - doctor, receptionist, nurse, lab_technician, pharmacist, cashier, accountant
 *     (no discount limit management access — do not broaden access)
 *
 * This migration replaces the hardcoded in_array() role check in
 * DiscountControlController::correctApprovedDiscount() with the
 * established hasPermission() mechanism used throughout the HMS.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Create the permission record if it does not already exist
        //    'action' is the human-readable label stored in the permissions table.
        $perm = Permission::firstOrCreate(
            ['slug' => 'discount.manage_limits'],
            [
                'module'      => 'Discount Control',
                'action'      => 'Manage Discount Limits',
                'description' => 'Allows viewing, creating, editing, and deleting discount authorization limits, '
                               . 'and correcting the expense account on approved discount transactions. '
                               . 'Restricted to senior administrative roles only.',
            ]
        );

        // 2. Assign to administrative roles only — matches the previous hardcoded role set
        //    without granting any new access to roles that did not already have it.
        $adminRoles = Role::whereIn('slug', ['super_admin', 'system_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }
    }

    public function down(): void
    {
        $perm = Permission::where('slug', 'discount.manage_limits')->first();
        if (!$perm) {
            return;
        }

        // Detach from all roles before deleting
        $adminRoles = Role::whereIn('slug', ['super_admin', 'system_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            $role->permissions()->detach([$perm->id]);
        }

        $perm->delete();
    }
};
