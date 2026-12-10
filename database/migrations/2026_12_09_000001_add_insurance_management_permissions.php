<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;

/**
 * PERM-005: Register configurable Insurance Management permissions.
 *
 * Additive & reversible migration:
 *  - Creates the 20 granular Insurance permissions under module 'Insurance Management'
 *    if they do not already exist.
 *  - Does NOT automatically assign any permission to any role or user.
 *  - Existing roles, role_permission, user_permissions, sidebar_menus, and action_controls
 *    remain completely untouched for manual owner configuration via Role Management.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        // Insurance Claims & Dashboard
        [
            'module'      => 'Insurance Management',
            'action'      => 'View Insurance Claims Dashboard',
            'slug'        => 'insurance.view',
            'description' => 'Allows viewing the Insurance Management dashboard and patient claim drilldowns.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Adjudicate Insurance Claims',
            'slug'        => 'insurance.claims.adjudicate',
            'description' => 'Allows adjudicating submitted insurance claims (EOB approved/disallowed/disputed amounts).',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Resolve Disputed Claims',
            'slug'        => 'insurance.claims.resolve_dispute',
            'description' => 'Allows resolving disputed claims (recovery, transfer to patient, or bad-debt write-off).',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Record Insurance Remittances',
            'slug'        => 'insurance.claims.remittance',
            'description' => 'Allows posting insurer cash/bank remittances and GL settlement receipts.',
        ],

        // Patient Insurance Cards
        [
            'module'      => 'Insurance Management',
            'action'      => 'View Patient Insurance Cards',
            'slug'        => 'insurance.cards.view',
            'description' => 'Allows viewing patient insurance cards and policy coverage details.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Create Patient Insurance Card',
            'slug'        => 'insurance.cards.create',
            'description' => 'Allows registering new patient insurance cards.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Edit Patient Insurance Card',
            'slug'        => 'insurance.cards.edit',
            'description' => 'Allows editing patient insurance cards and validity dates.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Delete Patient Insurance Card',
            'slug'        => 'insurance.cards.delete',
            'description' => 'Allows deleting unreferenced patient insurance cards.',
        ],

        // Insurance Coverage Plans
        [
            'module'      => 'Insurance Management',
            'action'      => 'View Insurance Plans',
            'slug'        => 'insurance.plans.view',
            'description' => 'Allows viewing insurance coverage plans and agreements.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Create Insurance Plan',
            'slug'        => 'insurance.plans.create',
            'description' => 'Allows creating insurance coverage plans.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Edit Insurance Plan',
            'slug'        => 'insurance.plans.edit',
            'description' => 'Allows editing insurance coverage plans.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Delete Insurance Plan',
            'slug'        => 'insurance.plans.delete',
            'description' => 'Allows deleting unreferenced insurance coverage plans.',
        ],

        // Insurance Providers
        [
            'module'      => 'Insurance Management',
            'action'      => 'View Insurance Providers',
            'slug'        => 'insurance.providers.view',
            'description' => 'Allows viewing insurance companies and providers.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Create Insurance Provider',
            'slug'        => 'insurance.providers.create',
            'description' => 'Allows registering new insurance providers.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Edit Insurance Provider',
            'slug'        => 'insurance.providers.edit',
            'description' => 'Allows editing insurance provider details.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Delete Insurance Provider',
            'slug'        => 'insurance.providers.delete',
            'description' => 'Allows deleting unreferenced insurance providers.',
        ],

        // Employer Organizations
        [
            'module'      => 'Insurance Management',
            'action'      => 'View Employer Organizations',
            'slug'        => 'insurance.organizations.view',
            'description' => 'Allows viewing insured employer organizations.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Create Employer Organization',
            'slug'        => 'insurance.organizations.create',
            'description' => 'Allows registering new employer organizations.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Edit Employer Organization',
            'slug'        => 'insurance.organizations.edit',
            'description' => 'Allows editing employer organization details.',
        ],
        [
            'module'      => 'Insurance Management',
            'action'      => 'Delete Employer Organization',
            'slug'        => 'insurance.organizations.delete',
            'description' => 'Allows deleting unreferenced employer organizations.',
        ],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $perm) {
            Permission::firstOrCreate(
                ['slug' => $perm['slug']],
                [
                    'module'      => $perm['module'],
                    'action'      => $perm['action'],
                    'description' => $perm['description'],
                ]
            );
        }
    }

    public function down(): void
    {
        $slugs = array_column(self::PERMISSIONS, 'slug');
        Permission::whereIn('slug', $slugs)->delete();
    }
};
