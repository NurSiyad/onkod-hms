<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissions = [
            // Emergency
            ['module' => 'Emergency',   'action' => 'View',    'slug' => 'emergency.view',    'description' => 'View Emergency cases.'],
            ['module' => 'Emergency',   'action' => 'Create',  'slug' => 'emergency.create',  'description' => 'Create Emergency cases.'],
            ['module' => 'Emergency',   'action' => 'Edit',    'slug' => 'emergency.edit',    'description' => 'Edit Emergency cases.'],
            ['module' => 'Emergency',   'action' => 'Delete',  'slug' => 'emergency.delete',  'description' => 'Delete Emergency cases.'],
            // Nursing
            ['module' => 'Nursing',     'action' => 'View',    'slug' => 'nursing.view',      'description' => 'View Nursing Station.'],
            ['module' => 'Nursing',     'action' => 'Manage',  'slug' => 'nursing.manage',    'description' => 'Manage Nursing records.'],
            // Radiology
            ['module' => 'Radiology',   'action' => 'View',    'slug' => 'radiology.view',    'description' => 'View Radiology requests.'],
            ['module' => 'Radiology',   'action' => 'Create',  'slug' => 'radiology.create',  'description' => 'Create Radiology requests.'],
            ['module' => 'Radiology',   'action' => 'Edit',    'slug' => 'radiology.edit',    'description' => 'Edit Radiology requests.'],
            ['module' => 'Radiology',   'action' => 'Delete',  'slug' => 'radiology.delete',  'description' => 'Delete Radiology requests.'],
            // Operations
            ['module' => 'Operations',  'action' => 'View',    'slug' => 'operations.view',   'description' => 'View Operation Theater records.'],
            ['module' => 'Operations',  'action' => 'Create',  'slug' => 'operations.create', 'description' => 'Schedule Operations.'],
            ['module' => 'Operations',  'action' => 'Edit',    'slug' => 'operations.edit',   'description' => 'Edit Operations.'],
            ['module' => 'Operations',  'action' => 'Delete',  'slug' => 'operations.delete', 'description' => 'Delete Operations.'],
            // Referrals
            ['module' => 'Referrals',   'action' => 'View',    'slug' => 'referrals.view',    'description' => 'View Referrals.'],
            ['module' => 'Referrals',   'action' => 'Create',  'slug' => 'referrals.create',  'description' => 'Create Referrals.'],
            ['module' => 'Referrals',   'action' => 'Edit',    'slug' => 'referrals.edit',    'description' => 'Edit Referrals.'],
            ['module' => 'Referrals',   'action' => 'Delete',  'slug' => 'referrals.delete',  'description' => 'Delete Referrals.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }

    public function down(): void
    {
        $slugs = [
            'emergency.view','emergency.create','emergency.edit','emergency.delete',
            'nursing.view','nursing.manage',
            'radiology.view','radiology.create','radiology.edit','radiology.delete',
            'operations.view','operations.create','operations.edit','operations.delete',
            'referrals.view','referrals.create','referrals.edit','referrals.delete',
        ];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
};
