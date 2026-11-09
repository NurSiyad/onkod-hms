<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RadiologyRoleSeeder extends Seeder
{
    /**
     * Create the Radiology Technician role and assign radiology permissions to it.
     */
    public function run(): void
    {
        // 1. Create / update the Radiology Technician role
        $role = Role::updateOrCreate(
            ['slug' => 'radiology_technician'],
            [
                'name'          => 'Radiology Technician',
                'description'   => 'Radiology staff member who performs imaging procedures (X-Ray, CT, MRI, Ultrasound, etc.) and uploads reports.',
                'sidebar_menus' => ['dashboard', 'patients', 'radiology'],
                'is_active'     => true,
                'is_system'     => true,
            ]
        );

        // 2. Ensure radiology permissions exist
        $radiologyPermissions = [
            'radiology.view'        => ['module' => 'Radiology', 'action' => 'View',                 'description' => 'View radiology requests and reports.'],
            'radiology.create'      => ['module' => 'Radiology', 'action' => 'Create',               'description' => 'Create new radiology requests.'],
            'radiology.edit'        => ['module' => 'Radiology', 'action' => 'Edit',                 'description' => 'Edit radiology requests and upload results.'],
            'radiology.delete'      => ['module' => 'Radiology', 'action' => 'Delete',               'description' => 'Delete radiology requests.'],
            'radiology.approve'     => ['module' => 'Radiology', 'action' => 'Approve',              'description' => 'Mark radiology requests as completed.'],
            'radiology.print'       => ['module' => 'Radiology', 'action' => 'Print',                'description' => 'Print radiology reports.'],
            'radiology.export'      => ['module' => 'Radiology', 'action' => 'Export',               'description' => 'Export radiology data.'],
            'radiology.manage'      => ['module' => 'Radiology', 'action' => 'Manage',               'description' => 'Full administrative access to radiology module.'],
            'radiology.assignable'  => ['module' => 'Radiology', 'action' => 'Assignable Technician','description' => 'User can be assigned as a radiology technician in request forms. Only users with this permission appear in the Assigned Technician dropdown.'],
        ];

        $permIds = [];
        foreach ($radiologyPermissions as $slug => $data) {
            $perm = Permission::updateOrCreate(
                ['slug' => $slug],
                array_merge(['slug' => $slug], $data)
            );
            $permIds[] = $perm->id;
        }

        // 3. Assign all radiology permissions to the role
        $role->permissions()->syncWithoutDetaching($permIds);

        $this->command->info('RadiologyRoleSeeder: Radiology Technician role created and permissions assigned.');
    }
}
