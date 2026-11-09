<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permissionsData = [
            [
                'module'      => 'Nursing MAR',
                'action'      => 'View',
                'slug'        => 'nursing_mar.view',
                'description' => 'View Medication Administration Record (MAR).',
            ],
            [
                'module'      => 'Nursing MAR',
                'action'      => 'Schedule',
                'slug'        => 'nursing_mar.schedule',
                'description' => 'Create and transcribe medication schedules from doctor prescriptions.',
            ],
            [
                'module'      => 'Nursing MAR',
                'action'      => 'Administer',
                'slug'        => 'nursing_mar.administer',
                'description' => 'Record medication administration events (Given, Not Given, Refused, Held).',
            ],
            [
                'module'      => 'Nursing MAR',
                'action'      => 'History',
                'slug'        => 'nursing_mar.history',
                'description' => 'View patient medication administration history and audit trails.',
            ],
            [
                'module'      => 'Nursing MAR',
                'action'      => 'Discontinue',
                'slug'        => 'nursing_mar.discontinue',
                'description' => 'Discontinue an active medication schedule.',
            ],
        ];

        $createdPerms = [];
        foreach ($permissionsData as $data) {
            $perm = Permission::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'module'      => $data['module'],
                    'action'      => $data['action'],
                    'description' => $data['description'],
                ]
            );
            $createdPerms[$data['slug']] = $perm->id;
        }

        // Assign to system roles
        $rolePermissionMap = [
            'root_admin'  => ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history', 'nursing_mar.discontinue'],
            'super_admin' => ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history', 'nursing_mar.discontinue'],
            'admin'       => ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history', 'nursing_mar.discontinue'],
            'doctor'      => ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.history', 'nursing_mar.discontinue'],
            'nurse'       => ['nursing_mar.view', 'nursing_mar.schedule', 'nursing_mar.administer', 'nursing_mar.history'],
        ];

        foreach ($rolePermissionMap as $roleSlug => $slugs) {
            $role = Role::where('slug', $roleSlug)->first();
            if (!$role) continue;

            $permIdsToSync = [];
            foreach ($slugs as $s) {
                if (isset($createdPerms[$s])) {
                    $permIdsToSync[] = $createdPerms[$s];
                }
            }
            if (!empty($permIdsToSync)) {
                $role->permissions()->syncWithoutDetaching($permIdsToSync);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('slug', [
            'nursing_mar.view',
            'nursing_mar.schedule',
            'nursing_mar.administer',
            'nursing_mar.history',
            'nursing_mar.discontinue',
        ])->delete();
    }
};
