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
            // Blood Bank
            ['module' => 'Blood Bank', 'action' => 'View',   'slug' => 'blood_bank.view',   'description' => 'View Blood Bank dashboard, donors, donations, inventory, requests, and reports.'],
            ['module' => 'Blood Bank', 'action' => 'Create', 'slug' => 'blood_bank.create', 'description' => 'Record blood donations and create blood requests.'],
            ['module' => 'Blood Bank', 'action' => 'Edit',   'slug' => 'blood_bank.edit',   'description' => 'Edit donors, donations, approve/reject requests, issue blood, and transfer stock.'],
            ['module' => 'Blood Bank', 'action' => 'Delete', 'slug' => 'blood_bank.delete', 'description' => 'Delete donor records, donations, requests, and transfer logs.'],

            // Ambulance
            ['module' => 'Ambulance', 'action' => 'View',   'slug' => 'ambulance.view',   'description' => 'View Ambulance dashboard, fleet, drivers, requests, and reports.'],
            ['module' => 'Ambulance', 'action' => 'Create', 'slug' => 'ambulance.create', 'description' => 'Add ambulance vehicles, drivers, and create ambulance requests.'],
            ['module' => 'Ambulance', 'action' => 'Edit',   'slug' => 'ambulance.edit',   'description' => 'Edit vehicle details, driver info, update trip status, maintenance, and fuel logs.'],
            ['module' => 'Ambulance', 'action' => 'Delete', 'slug' => 'ambulance.delete', 'description' => 'Delete ambulance/driver records, requests, maintenance logs, and fuel logs.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Seed inventory rows for all 8 blood groups so they always exist
        $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        foreach ($bloodGroups as $bg) {
            DB::table('blood_inventories')->updateOrInsert(
                ['blood_group' => $bg],
                [
                    'blood_group'     => $bg,
                    'quantity'        => 0,
                    'available_units' => 0,
                    'reserved_units'  => 0,
                    'issued_units'    => 0,
                    'expired_units'   => 0,
                    'storage_location'=> 'Main Blood Bank',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        $slugs = [
            'blood_bank.view', 'blood_bank.create', 'blood_bank.edit', 'blood_bank.delete',
            'ambulance.view',  'ambulance.create',  'ambulance.edit',  'ambulance.delete',
        ];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();
        DB::table('blood_inventories')->delete();
    }
};
