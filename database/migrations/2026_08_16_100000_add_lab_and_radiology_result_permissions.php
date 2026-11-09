<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create permissions
        $labResultPerm = Permission::firstOrCreate(
            ['slug' => 'lab_reports.result'],
            [
                'module' => 'Lab Reports & Summaries',
                'action' => 'Result/Summary',
                'description' => 'Enter and submit laboratory test results and clinical summaries.',
            ]
        );

        $radResultPerm = Permission::firstOrCreate(
            ['slug' => 'radiology.result'],
            [
                'module' => 'Radiology',
                'action' => 'Result',
                'description' => 'Enter and submit radiology results, findings, and impressions.',
            ]
        );

        // 2. Attach permissions to appropriate default roles
        $adminRoles = Role::whereIn('slug', ['root_admin', 'super_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            $role->permissions()->syncWithoutDetaching([$labResultPerm->id, $radResultPerm->id]);
        }

        $labTechRole = Role::where('slug', 'lab_technician')->first();
        if ($labTechRole) {
            $labTechRole->permissions()->syncWithoutDetaching([$labResultPerm->id]);
        }

        $doctorRole = Role::where('slug', 'doctor')->first();
        if ($doctorRole) {
            $doctorRole->permissions()->syncWithoutDetaching([$labResultPerm->id, $radResultPerm->id]);
        }

        $radTechRole = Role::where('slug', 'radiology_technician')->first();
        if ($radTechRole) {
            $radTechRole->permissions()->syncWithoutDetaching([$radResultPerm->id]);
        }
    }

    public function down(): void
    {
        Permission::whereIn('slug', ['lab_reports.result', 'radiology.result'])->delete();
    }
};
