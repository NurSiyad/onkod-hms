<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;

/**
 * HMS — Batch 1 (PERM-001): Discount Requests Authorization Permissions
 *
 * Registers the five configurable permission slugs for Discount Requests
 * operations in the `permissions` table alongside existing `discount.manage_limits`:
 *   - discounts.view_requests
 *   - discounts.create_request
 *   - discounts.approve_request
 *   - discounts.reject_request
 *   - discounts.correct_approved
 *
 * Per policy: Does NOT auto-assign any of these permissions to any role.
 * Administrators grant them explicitly via Role Management (with Level 1 & Level 3).
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        [
            'slug'        => 'discounts.view_requests',
            'module'      => 'Discount Control',
            'action'      => 'View Discount Requests',
            'description' => 'Allows viewing the Discount Authorization Requests queue and details.',
        ],
        [
            'slug'        => 'discounts.create_request',
            'module'      => 'Discount Control',
            'action'      => 'Create Discount Request',
            'description' => 'Allows submitting a standalone discount authorization request.',
        ],
        [
            'slug'        => 'discounts.approve_request',
            'module'      => 'Discount Control',
            'action'      => 'Approve Discount Request',
            'description' => 'Allows approving pending discount requests (subject to Four-Eyes check).',
        ],
        [
            'slug'        => 'discounts.reject_request',
            'module'      => 'Discount Control',
            'action'      => 'Reject Discount Request',
            'description' => 'Allows rejecting pending discount requests (subject to self-rejection check).',
        ],
        [
            'slug'        => 'discounts.correct_approved',
            'module'      => 'Discount Control',
            'action'      => 'Correct Approved Discount',
            'description' => 'Allows reclassifying the expense account on an approved discount request with GL adjustment.',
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
        $perms = Permission::whereIn('slug', $slugs)->get();

        foreach ($perms as $perm) {
            $perm->roles()->detach();
            $perm->users()->detach();
            $perm->delete();
        }
    }
};
