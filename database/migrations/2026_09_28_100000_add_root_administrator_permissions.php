<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * Migration: Add Root Administrator Menu Permissions
 *
 * Registers the 10 Root Administrator sidebar menu items and associated action controls
 * as permission-manageable entries in the existing permission architecture,
 * and attaches them to the System Administrator role.
 *
 * Preserves Root Administrator unrestricted access.
 */
return new class extends Migration
{
    public function up(): void
    {
        $raPermissions = [
            // 1. RA Dashboard
            ['slug' => 'ra.dashboard.view',          'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View RA Dashboard.'],

            // 2. User Management
            ['slug' => 'ra.user_management.view',    'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View User Management via RA panel.'],
            ['slug' => 'ra.user_management.create',  'action' => 'Create', 'module' => 'Root Administrator', 'description' => 'Create User via RA panel.'],
            ['slug' => 'ra.user_management.edit',    'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Edit User via RA panel.'],
            ['slug' => 'ra.user_management.delete',  'action' => 'Delete', 'module' => 'Root Administrator', 'description' => 'Delete User via RA panel.'],

            // 3. Role Management
            ['slug' => 'ra.role_management.view',    'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Role Management via RA panel.'],
            ['slug' => 'ra.role_management.create',  'action' => 'Create', 'module' => 'Root Administrator', 'description' => 'Create Role via RA panel.'],
            ['slug' => 'ra.role_management.edit',    'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Edit Role via RA panel.'],
            ['slug' => 'ra.role_management.delete',  'action' => 'Delete', 'module' => 'Root Administrator', 'description' => 'Delete Role via RA panel.'],

            // 4. Radiology Services
            ['slug' => 'ra.radiology.view',          'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Radiology Service Types.'],
            ['slug' => 'ra.radiology.create',        'action' => 'Create', 'module' => 'Root Administrator', 'description' => 'Add Radiology Service Type.'],
            ['slug' => 'ra.radiology.edit',          'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Edit Radiology Service Type.'],
            ['slug' => 'ra.radiology.delete',        'action' => 'Delete', 'module' => 'Root Administrator', 'description' => 'Delete Radiology Service Type.'],

            // 5. System Settings
            ['slug' => 'ra.system_settings.view',    'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View RA System Settings.'],
            ['slug' => 'ra.system_settings.edit',    'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Update RA System Settings.'],

            // 6. Sessions & Security
            ['slug' => 'ra.sessions.view',           'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Sessions & Security panel.'],
            ['slug' => 'ra.sessions.manage',         'action' => 'Manage', 'module' => 'Root Administrator', 'description' => 'Force Logout / Kill Sessions.'],

            // 7. Audit Logs
            ['slug' => 'ra.audit_logs.view',         'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View RA Audit Logs.'],

            // 8. Backup & Restore
            ['slug' => 'ra.backups.view',            'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Backup & Restore panel.'],
            ['slug' => 'ra.backups.trigger',         'action' => 'Create', 'module' => 'Root Administrator', 'description' => 'Trigger Database Backup.'],
            ['slug' => 'ra.backups.restore',         'action' => 'Manage', 'module' => 'Root Administrator', 'description' => 'Restore / Download Backup.'],

            // 9. Hospital Settings
            ['slug' => 'ra.hospital_settings.view',  'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Hospital Settings.'],
            ['slug' => 'ra.hospital_settings.edit',  'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Update Hospital Settings.'],

            // 10. Footer Settings
            ['slug' => 'ra.footer_settings.view',    'action' => 'View',   'module' => 'Root Administrator', 'description' => 'View Footer Settings.'],
            ['slug' => 'ra.footer_settings.edit',    'action' => 'Edit',   'module' => 'Root Administrator', 'description' => 'Update Footer Settings.'],
        ];

        $createdPermIds = [];
        $allSlugs = [];

        foreach ($raPermissions as $data) {
            $perm = Permission::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'module'      => $data['module'],
                    'action'      => $data['action'],
                    'description' => $data['description'],
                ]
            );
            $createdPermIds[] = $perm->id;
            $allSlugs[] = $data['slug'];
        }

        // Attach to System Administrator role
        $systemAdminRole = Role::where('slug', 'system_admin')->first();

        if ($systemAdminRole) {
            $systemAdminRole->permissions()->syncWithoutDetaching($createdPermIds);

            // Update sidebar_menus
            $raSidebarKeys = [
                'ra_dashboard',
                'ra_user_management',
                'ra_role_management',
                'ra_radiology',
                'ra_system_settings',
                'ra_sessions',
                'ra_audit_logs',
                'ra_backups',
                'ra_hospital_settings',
                'ra_footer_settings',
            ];

            $existingMenus = $systemAdminRole->sidebar_menus ?? [];
            if (!is_array($existingMenus)) {
                $existingMenus = json_decode($existingMenus, true) ?: [];
            }
            $mergedMenus = array_values(array_unique(array_merge($existingMenus, $raSidebarKeys)));

            // Update action_controls
            $existingActions = $systemAdminRole->action_controls ?? [];
            if (!is_array($existingActions)) {
                $existingActions = json_decode($existingActions, true) ?: [];
            }
            $mergedActions = array_values(array_unique(array_merge($existingActions, $allSlugs)));

            $systemAdminRole->sidebar_menus = $mergedMenus;
            $systemAdminRole->action_controls = $mergedActions;
            $systemAdminRole->save();
        }

        // Also ensure Root Administrator role has all sidebar_menus and action_controls if defined
        $rootAdminRole = Role::where('slug', 'root_admin')->first();
        if ($rootAdminRole) {
            $rootAdminRole->permissions()->syncWithoutDetaching($createdPermIds);

            $raSidebarKeys = [
                'ra_dashboard',
                'ra_user_management',
                'ra_role_management',
                'ra_radiology',
                'ra_system_settings',
                'ra_sessions',
                'ra_audit_logs',
                'ra_backups',
                'ra_hospital_settings',
                'ra_footer_settings',
            ];

            $existingMenus = $rootAdminRole->sidebar_menus ?? [];
            if (!is_array($existingMenus)) {
                $existingMenus = json_decode($existingMenus, true) ?: [];
            }
            $mergedMenus = array_values(array_unique(array_merge($existingMenus, $raSidebarKeys)));

            $existingActions = $rootAdminRole->action_controls ?? [];
            if (!is_array($existingActions)) {
                $existingActions = json_decode($existingActions, true) ?: [];
            }
            $mergedActions = array_values(array_unique(array_merge($existingActions, $allSlugs)));

            $rootAdminRole->sidebar_menus = $mergedMenus;
            $rootAdminRole->action_controls = $mergedActions;
            $rootAdminRole->save();
        }
    }

    public function down(): void
    {
        $raSlugs = [
            'ra.dashboard.view',
            'ra.user_management.view',   'ra.user_management.create',
            'ra.user_management.edit',   'ra.user_management.delete',
            'ra.role_management.view',   'ra.role_management.create',
            'ra.role_management.edit',   'ra.role_management.delete',
            'ra.radiology.view',         'ra.radiology.create',
            'ra.radiology.edit',         'ra.radiology.delete',
            'ra.system_settings.view',   'ra.system_settings.edit',
            'ra.sessions.view',          'ra.sessions.manage',
            'ra.audit_logs.view',
            'ra.backups.view',           'ra.backups.trigger',  'ra.backups.restore',
            'ra.hospital_settings.view', 'ra.hospital_settings.edit',
            'ra.footer_settings.view',   'ra.footer_settings.edit',
        ];

        $permIds = Permission::whereIn('slug', $raSlugs)->pluck('id')->toArray();

        if (!empty($permIds)) {
            DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
            Permission::whereIn('id', $permIds)->delete();
        }
    }
};
