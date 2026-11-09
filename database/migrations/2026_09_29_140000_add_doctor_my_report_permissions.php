<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

/**
 * Migration: Add doctor_my_report.* permissions (Level 2) and assign them
 * to roles that already have access via legacy role-based middleware.
 *
 * Also ensures super_admin has the three doctor_analytics.* Level 2 permissions
 * it needs so that switching from canShowMenu-based access to hasPermission-based
 * access does not revoke its existing access.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Create doctor_my_report.* permissions (idempotent) ─────────────
        $permissions = [
            [
                'slug'        => 'doctor_my_report.view',
                'action'      => 'View',
                'module'      => 'Doctor Analytics',
                'description' => 'View My Performance & Financials private doctor report.',
            ],
            [
                'slug'        => 'doctor_my_report.export',
                'action'      => 'Export',
                'module'      => 'Doctor Analytics',
                'description' => 'Export / Print View of My Performance & Financials report.',
            ],
        ];

        $createdPermissions = [];
        foreach ($permissions as $data) {
            $perm = Permission::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'action'      => $data['action'],
                    'module'      => $data['module'],
                    'description' => $data['description'],
                ]
            );
            $createdPermissions[$data['slug']] = $perm->id;
        }

        // Also fetch the existing doctor_analytics Level 2 permissions
        $daView   = Permission::where('slug', 'doctor_analytics.view')->first();
        $daExport = Permission::where('slug', 'doctor_analytics.export')->first();
        $daPrint  = Permission::where('slug', 'doctor_analytics.print')->first();

        // ── 2. Grant doctor_my_report.* permissions to roles that currently
        //       have access via the role-based middleware (doctor, super_admin, admin).
        //       Also add the doctor_my_report sidebar key to their sidebar_menus so
        //       Level 1 is satisfied and hasPermission() can pass the L1 gate.
        //
        //       Additionally, grant doctor_analytics Level 2 permissions to super_admin
        //       so it retains access to Performance & Revenue after the change from
        //       canShowMenu-bypass to hasPermission-based enforcement.
        // ────────────────────────────────────────────────────────────────────────

        $roleGrants = [
            // Doctors: own report access
            'doctor' => [
                'sidebar_keys'   => ['doctor_my_report'],
                'permission_ids' => array_values(array_filter([
                    $createdPermissions['doctor_my_report.view']   ?? null,
                    $createdPermissions['doctor_my_report.export'] ?? null,
                ])),
            ],
            // Super Admin: full access to both analytics modules
            'super_admin' => [
                'sidebar_keys'   => [], // already has doctor_analytics, doctor_my_report
                'permission_ids' => array_values(array_filter([
                    $daView   ? $daView->id   : null,
                    $daExport ? $daExport->id : null,
                    $daPrint  ? $daPrint->id  : null,
                    $createdPermissions['doctor_my_report.view']   ?? null,
                    $createdPermissions['doctor_my_report.export'] ?? null,
                ])),
            ],
            // Admin: analytics access (already has doctor_analytics.* permissions,
            //        needs the sidebar key + my_report permissions)
            'admin' => [
                'sidebar_keys'   => ['doctor_analytics', 'doctor_my_report'],
                'permission_ids' => array_values(array_filter([
                    $createdPermissions['doctor_my_report.view']   ?? null,
                    $createdPermissions['doctor_my_report.export'] ?? null,
                ])),
            ],
        ];

        foreach ($roleGrants as $roleSlug => $grants) {
            $role = Role::where('slug', $roleSlug)->first();
            if (!$role) {
                continue;
            }

            // ── Sidebar keys ──────────────────────────────────────────────────
            if (!empty($grants['sidebar_keys'])) {
                $menus = $role->sidebar_menus ?? [];
                foreach ($grants['sidebar_keys'] as $key) {
                    if (!in_array($key, $menus, true)) {
                        $menus[] = $key;
                    }
                }
                $role->sidebar_menus = $menus;
                $role->save();
            }

            // ── Level 2 permissions ───────────────────────────────────────────
            if (!empty($grants['permission_ids'])) {
                foreach ($grants['permission_ids'] as $permId) {
                    if (!$role->permissions()->where('permission_id', $permId)->exists()) {
                        $role->permissions()->attach($permId);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Remove doctor_my_report.* permissions (cascade detaches from roles)
        Permission::whereIn('slug', [
            'doctor_my_report.view',
            'doctor_my_report.export',
        ])->delete();
    }
};
