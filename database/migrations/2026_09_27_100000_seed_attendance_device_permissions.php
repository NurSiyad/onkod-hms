<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permissionsData = [
            // Attendance Devices
            [
                'module'      => 'Attendance Devices',
                'action'      => 'View',
                'slug'        => 'attendance_devices.view',
                'description' => 'View attendance devices catalog.',
            ],
            [
                'module'      => 'Attendance Devices',
                'action'      => 'Create',
                'slug'        => 'attendance_devices.create',
                'description' => 'Add new attendance devices.',
            ],
            [
                'module'      => 'Attendance Devices',
                'action'      => 'Edit',
                'slug'        => 'attendance_devices.edit',
                'description' => 'Edit attendance devices and toggle active/inactive status.',
            ],
            [
                'module'      => 'Attendance Devices',
                'action'      => 'Delete',
                'slug'        => 'attendance_devices.delete',
                'description' => 'Delete attendance devices.',
            ],

            // Device Mappings
            [
                'module'      => 'Device Mappings',
                'action'      => 'View',
                'slug'        => 'staff_device_mappings.view',
                'description' => 'View staff device mappings.',
            ],
            [
                'module'      => 'Device Mappings',
                'action'      => 'Create',
                'slug'        => 'staff_device_mappings.create',
                'description' => 'Add staff device mappings.',
            ],
            [
                'module'      => 'Device Mappings',
                'action'      => 'Edit',
                'slug'        => 'staff_device_mappings.edit',
                'description' => 'Edit staff device mappings and toggle active status.',
            ],
            [
                'module'      => 'Device Mappings',
                'action'      => 'Delete',
                'slug'        => 'staff_device_mappings.delete',
                'description' => 'Delete staff device mappings.',
            ],

            // Import Device Data
            [
                'module'      => 'Import Device Data',
                'action'      => 'View',
                'slug'        => 'attendance_import.view',
                'description' => 'View attendance device import interface.',
            ],
            [
                'module'      => 'Import Device Data',
                'action'      => 'Create',
                'slug'        => 'attendance_import.create',
                'description' => 'Upload, preview, and commit attendance device data imports.',
            ],
        ];

        $createdPermIds = [];
        $allSlugs = [];
        foreach ($permissionsData as $data) {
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

        // Assign to admin / super_admin / root_admin roles, and roles with attendance/hrm permissions
        $roles = Role::where('is_active', true)->get();
        $newMenus = ['attendance_devices', 'staff_device_mappings', 'attendance_import'];

        foreach ($roles as $role) {
            $existingMenus = $role->sidebar_menus ?? [];
            if (!is_array($existingMenus)) {
                $existingMenus = json_decode($existingMenus, true) ?: [];
            }

            // Grant to admin roles or roles that already have attendance access
            $shouldGrant = in_array($role->slug, ['root_admin', 'super_admin', 'admin'])
                || in_array('attendance', $existingMenus)
                || in_array('hrm_dashboard', $existingMenus);

            if ($shouldGrant) {
                // Sync permissions
                $role->permissions()->syncWithoutDetaching($createdPermIds);

                // Add to sidebar_menus
                $mergedMenus = array_values(array_unique(array_merge($existingMenus, $newMenus)));
                $updates = ['sidebar_menus' => $mergedMenus];

                // If action_controls is set (array), append the new action keys
                if (is_array($role->action_controls)) {
                    $mergedActions = array_values(array_unique(array_merge($role->action_controls, $allSlugs)));
                    $updates['action_controls'] = $mergedActions;
                }

                $role->update($updates);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('slug', [
            'attendance_devices.view',
            'attendance_devices.create',
            'attendance_devices.edit',
            'attendance_devices.delete',
            'staff_device_mappings.view',
            'staff_device_mappings.create',
            'staff_device_mappings.edit',
            'staff_device_mappings.delete',
            'attendance_import.view',
            'attendance_import.create',
        ])->delete();
    }
};
