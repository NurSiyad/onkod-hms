<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // ── Subscription Management Permissions ────────────────────────────────
        $permissions = [
            // Customers
            ['module' => 'Subscription Management', 'action' => 'View Customers',
             'slug' => 'subscriptions.customers.view',
             'description' => 'View customer organisations and their subscription details.'],
            ['module' => 'Subscription Management', 'action' => 'Create Customers',
             'slug' => 'subscriptions.customers.create',
             'description' => 'Register new customer organisations.'],
            ['module' => 'Subscription Management', 'action' => 'Edit Customers',
             'slug' => 'subscriptions.customers.edit',
             'description' => 'Edit existing customer organisation details.'],
            ['module' => 'Subscription Management', 'action' => 'Delete Customers',
             'slug' => 'subscriptions.customers.delete',
             'description' => 'Delete customer organisation records.'],

            // Plans
            ['module' => 'Subscription Management', 'action' => 'Manage Plans',
             'slug' => 'subscriptions.plans.manage',
             'description' => 'Create, edit, and deactivate subscription plans.'],

            // Subscriptions
            ['module' => 'Subscription Management', 'action' => 'Assign Subscription',
             'slug' => 'subscriptions.assign',
             'description' => 'Assign a subscription plan to a customer.'],
            ['module' => 'Subscription Management', 'action' => 'Renew Subscription',
             'slug' => 'subscriptions.renew',
             'description' => 'Renew an existing subscription (creates a new history record).'],
            ['module' => 'Subscription Management', 'action' => 'Suspend Subscription',
             'slug' => 'subscriptions.suspend',
             'description' => 'Suspend or reactivate a customer subscription.'],

            // Payments
            ['module' => 'Subscription Management', 'action' => 'Record Payment',
             'slug' => 'subscriptions.payments.create',
             'description' => 'Manually record a subscription payment received.'],
            ['module' => 'Subscription Management', 'action' => 'View Payments',
             'slug' => 'subscriptions.payments.view',
             'description' => 'View subscription payment history.'],

            // Customer self-service
            ['module' => 'Subscription Management', 'action' => 'View Own Subscription',
             'slug' => 'subscriptions.my_subscription',
             'description' => 'View own (customer-facing) subscription details and payment history. Read-only.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Attach permissions to administrator roles
        $allSubPermIds = DB::table('permissions')->where('module', 'Subscription Management')->pluck('id')->toArray();
        $adminRoles = DB::table('roles')->whereIn('slug', ['system_admin', 'super_admin'])->get();
        foreach ($adminRoles as $role) {
            foreach ($allSubPermIds as $pid) {
                DB::table('role_permission')->updateOrInsert(['role_id' => $role->id, 'permission_id' => $pid]);
            }
            $menus = json_decode($role->sidebar_menus ?? '[]', true) ?: [];
            foreach (['subscription_customers', 'subscription_plans', 'subscription_payments'] as $m) {
                if (!in_array($m, $menus)) {
                    $menus[] = $m;
                }
            }
            DB::table('roles')->where('id', $role->id)->update(['sidebar_menus' => json_encode($menus)]);
        }

        $adminRole = DB::table('roles')->where('slug', 'admin')->first();
        if ($adminRole) {
            $adminPermIds = DB::table('permissions')->where('module', 'Subscription Management')
                ->whereIn('slug', [
                    'subscriptions.customers.view', 'subscriptions.customers.create', 'subscriptions.customers.edit',
                    'subscriptions.plans.manage', 'subscriptions.assign', 'subscriptions.renew', 'subscriptions.suspend',
                    'subscriptions.payments.create', 'subscriptions.payments.view', 'subscriptions.my_subscription',
                ])->pluck('id')->toArray();
            foreach ($adminPermIds as $pid) {
                DB::table('role_permission')->updateOrInsert(['role_id' => $adminRole->id, 'permission_id' => $pid]);
            }
            $menus = json_decode($adminRole->sidebar_menus ?? '[]', true) ?: [];
            foreach (['subscription_customers', 'subscription_plans', 'subscription_payments'] as $m) {
                if (!in_array($m, $menus)) {
                    $menus[] = $m;
                }
            }
            DB::table('roles')->where('id', $adminRole->id)->update(['sidebar_menus' => json_encode($menus)]);
        }

        // Allow my_subscription permission on owner and manager roles
        $mySubPerm = DB::table('permissions')->where('slug', 'subscriptions.my_subscription')->first();
        if ($mySubPerm) {
            $custRoles = DB::table('roles')->whereIn('slug', ['owner', 'manager'])->get();
            foreach ($custRoles as $cr) {
                DB::table('role_permission')->updateOrInsert(['role_id' => $cr->id, 'permission_id' => $mySubPerm->id]);
                $menus = json_decode($cr->sidebar_menus ?? '[]', true) ?: [];
                if (!in_array('my_subscription', $menus)) {
                    $menus[] = 'my_subscription';
                    DB::table('roles')->where('id', $cr->id)->update(['sidebar_menus' => json_encode($menus)]);
                }
            }
        }
    }

    public function down(): void
    {
        $slugs = [
            'subscriptions.customers.view',
            'subscriptions.customers.create',
            'subscriptions.customers.edit',
            'subscriptions.customers.delete',
            'subscriptions.plans.manage',
            'subscriptions.assign',
            'subscriptions.renew',
            'subscriptions.suspend',
            'subscriptions.payments.create',
            'subscriptions.payments.view',
            'subscriptions.my_subscription',
        ];
        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
};
