<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create permissions
        $labPaymentPerm = Permission::firstOrCreate(
            ['slug' => 'lab_reports.payment_status'],
            [
                'module' => 'Lab Reports & Summaries',
                'action' => 'Payment Status',
                'description' => 'View payment status and settlement information in Lab Reports module.',
            ]
        );

        $radPaymentPerm = Permission::firstOrCreate(
            ['slug' => 'radiology.payment_status'],
            [
                'module' => 'Radiology',
                'action' => 'Payment Status',
                'description' => 'View payment status and settlement information in Radiology module.',
            ]
        );

        // 2. Attach permissions to admin roles by default
        $adminRoles = Role::whereIn('slug', ['root_admin', 'super_admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            $role->permissions()->syncWithoutDetaching([$labPaymentPerm->id, $radPaymentPerm->id]);
        }
    }

    public function down(): void
    {
        Permission::whereIn('slug', ['lab_reports.payment_status', 'radiology.payment_status'])->delete();
    }
};