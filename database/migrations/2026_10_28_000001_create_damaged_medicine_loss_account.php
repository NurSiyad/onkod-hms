<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $existing = DB::table('accounts')->where('code', '502500')->first();

        if ($existing) {
            // If already exists with matching metadata, skip without duplicating
            if ($existing->type === 'expense' && $existing->name === 'Damaged & Expired Medicine Loss') {
                return;
            }

            // If exists with conflicting metadata, throw clear exception and abort
            throw new \RuntimeException(
                "Account code 502500 already exists with conflicting metadata: name='{$existing->name}', type='{$existing->type}'."
            );
        }

        // Dynamically resolve Expenses group ID
        $expenseGroup = DB::table('erp_account_groups')->where('name', 'Expenses')->first();
        if (!$expenseGroup) {
            $expenseGroup = DB::table('erp_account_groups')->where('type', 'expense')->first();
        }

        if (!$expenseGroup) {
            throw new \RuntimeException("Cannot create account 502500: No 'Expenses' group found in erp_account_groups.");
        }

        $now = now();
        DB::table('accounts')->insert([
            'name'            => 'Damaged & Expired Medicine Loss',
            'code'            => '502500',
            'type'            => 'expense',
            'account_type'    => 'expense',
            'group_id'        => $expenseGroup->id,
            'is_coa_only'     => 1,
            'is_active'       => 1,
            'status'          => 'active',
            'balance'         => 0.00,
            'opening_balance' => 0.00,
            'description'     => 'Damaged and expired pharmacy stock write-off loss',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $acc = DB::table('accounts')->where('code', '502500')->first();
        if (!$acc) {
            return;
        }

        // Check if journal lines reference this account
        $hasJournals = DB::table('erp_journal_lines')->where('account_id', $acc->id)->exists();

        if ($hasJournals) {
            // Deactivate rather than deleting to preserve GL referential integrity
            DB::table('accounts')->where('id', $acc->id)->update([
                'is_active'  => 0,
                'status'     => 'inactive',
                'updated_at' => now(),
            ]);
        } else {
            // Safe to delete if never referenced in any journal voucher
            DB::table('accounts')->where('id', $acc->id)->delete();
        }
    }
};
