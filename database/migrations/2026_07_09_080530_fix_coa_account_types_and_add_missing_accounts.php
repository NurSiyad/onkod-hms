<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fix Chart of Accounts:
 * 1. Correct account_type for all COA accounts (they were incorrectly set to 'income').
 * 2. Add missing accounts required by hospital ERP.
 * 3. Update account group memberships.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // ─────────────────────────────────────────────────────────
        // 1. FIX account_type for existing COA accounts
        // ─────────────────────────────────────────────────────────
        // Expand the ENUM to include all needed types
        \Illuminate\Support\Facades\Schema::getConnection()->statement(
            "ALTER TABLE `accounts` MODIFY `account_type` ENUM('cash','bank','mobile_money','income','expense','receivable','payable','inventory','fixed_asset','accum_depreciation','equity','revenue','prepaid') NOT NULL DEFAULT 'income'"
        );

        $fixes = [
            // Assets
            '103000' => ['account_type' => 'receivable'],
            '104000' => ['account_type' => 'inventory'],
            '104100' => ['account_type' => 'inventory'],
            '105000' => ['account_type' => 'fixed_asset'],
            '105100' => ['account_type' => 'accum_depreciation'],
            // Liabilities
            '201000' => ['account_type' => 'payable'],
            '202000' => ['account_type' => 'payable'],
            // Equity
            '301000' => ['account_type' => 'equity'],
            '302000' => ['account_type' => 'equity'],
            // Revenue
            '401000' => ['account_type' => 'revenue'],
            '402000' => ['account_type' => 'revenue'],
            '403000' => ['account_type' => 'revenue'],
            '404000' => ['account_type' => 'revenue'],
            '405000' => ['account_type' => 'revenue'],
            '406000' => ['account_type' => 'revenue'],
            '407000' => ['account_type' => 'revenue'],
            // Expenses
            '501000' => ['account_type' => 'expense'],
            '502000' => ['account_type' => 'expense'],
            '503000' => ['account_type' => 'expense'],
            '504000' => ['account_type' => 'expense'],
            '505000' => ['account_type' => 'expense'],
            '506000' => ['account_type' => 'expense'],
            '507000' => ['account_type' => 'expense'],
        ];

        foreach ($fixes as $code => $update) {
            DB::table('accounts')
                ->where('code', $code)
                ->update(array_merge($update, ['updated_at' => $now]));
        }

        // Fix payment method accounts: EVC = cash, E-Dahab = mobile_money (already set, but ensure)
        DB::table('accounts')->where('code', '101001')->update(['account_type' => 'cash', 'type' => 'asset', 'updated_at' => $now]);
        DB::table('accounts')->where('code', '101002')->update(['account_type' => 'mobile_money', 'type' => 'asset', 'updated_at' => $now]);

        // ─────────────────────────────────────────────────────────
        // 2. Fetch group IDs for seeding
        // ─────────────────────────────────────────────────────────
        $groupIds = DB::table('erp_account_groups')->pluck('id', 'name')->toArray();

        // Create missing groups if needed
        $missingGroups = [
            ['name' => 'Accrued Liabilities', 'type' => 'liability', 'description' => 'Tax payable and accrued liabilities', 'is_system' => true],
            ['name' => 'Loans & Long-term Liabilities', 'type' => 'liability', 'description' => 'Long-term borrowings and loans payable', 'is_system' => true],
            ['name' => 'Other Income', 'type' => 'revenue', 'description' => 'Non-core income streams', 'is_system' => true],
            ['name' => 'Admin & General Expenses', 'type' => 'expense', 'description' => 'General administrative and overhead expenses', 'is_system' => true],
        ];
        foreach ($missingGroups as $g) {
            DB::table('erp_account_groups')->updateOrInsert(['name' => $g['name']], array_merge($g, ['created_at' => $now, 'updated_at' => $now]));
        }

        // Re-fetch group IDs
        $groupIds = DB::table('erp_account_groups')->pluck('id', 'name')->toArray();

        // ─────────────────────────────────────────────────────────
        // 3. Add missing COA accounts
        // ─────────────────────────────────────────────────────────
        $newAccounts = [
            // Assets — Salary Advance Receivable (separate from patient receivables)
            [
                'code'         => '103100',
                'name'         => 'Salary Advance Receivable',
                'type'         => 'asset',
                'account_type' => 'receivable',
                'group_id'     => $groupIds['Receivables'] ?? null,
                'is_coa_only'  => true,
            ],
            // Assets — Insurance Receivable
            [
                'code'         => '103200',
                'name'         => 'Insurance & NHIF Receivable',
                'type'         => 'asset',
                'account_type' => 'receivable',
                'group_id'     => $groupIds['Receivables'] ?? null,
                'is_coa_only'  => true,
            ],
            // Assets — Prepaid Expenses
            [
                'code'         => '106000',
                'name'         => 'Prepaid Expenses',
                'type'         => 'asset',
                'account_type' => 'prepaid',
                'group_id'     => $groupIds['Receivables'] ?? null,
                'is_coa_only'  => true,
            ],

            // Liabilities — Tax Payable (VAT, WHT, etc.)
            [
                'code'         => '203000',
                'name'         => 'Tax Payable',
                'type'         => 'liability',
                'account_type' => 'payable',
                'group_id'     => $groupIds['Accrued Liabilities'] ?? null,
                'is_coa_only'  => true,
            ],
            // Liabilities — NHIF / Insurance Payable
            [
                'code'         => '204000',
                'name'         => 'NHIF & Insurance Payable',
                'type'         => 'liability',
                'account_type' => 'payable',
                'group_id'     => $groupIds['Accrued Liabilities'] ?? null,
                'is_coa_only'  => true,
            ],
            // Liabilities — Unearned Revenue / Patient Deposits
            [
                'code'         => '205000',
                'name'         => 'Patient Deposits & Advance Payments',
                'type'         => 'liability',
                'account_type' => 'payable',
                'group_id'     => $groupIds['Accrued Liabilities'] ?? null,
                'is_coa_only'  => true,
            ],

            // Revenue — Other Hospital Income
            [
                'code'         => '408000',
                'name'         => 'Other Operating Income',
                'type'         => 'revenue',
                'account_type' => 'revenue',
                'group_id'     => $groupIds['Other Income'] ?? null,
                'is_coa_only'  => true,
            ],
            // Revenue — Interest & Investment Income
            [
                'code'         => '409000',
                'name'         => 'Interest & Investment Income',
                'type'         => 'revenue',
                'account_type' => 'revenue',
                'group_id'     => $groupIds['Other Income'] ?? null,
                'is_coa_only'  => true,
            ],

            // Expenses — General & Administrative
            [
                'code'         => '508000',
                'name'         => 'General & Administrative Expenses',
                'type'         => 'expense',
                'account_type' => 'expense',
                'group_id'     => $groupIds['Admin & General Expenses'] ?? null,
                'is_coa_only'  => true,
            ],
            // Expenses — Professional Fees (consultants, legal, audit)
            [
                'code'         => '509000',
                'name'         => 'Professional & Consulting Fees',
                'type'         => 'expense',
                'account_type' => 'expense',
                'group_id'     => $groupIds['Admin & General Expenses'] ?? null,
                'is_coa_only'  => true,
            ],
            // Expenses — Insurance Expense
            [
                'code'         => '510000',
                'name'         => 'Insurance Expense',
                'type'         => 'expense',
                'account_type' => 'expense',
                'group_id'     => $groupIds['Admin & General Expenses'] ?? null,
                'is_coa_only'  => true,
            ],
            // Expenses — Training & Development
            [
                'code'         => '511000',
                'name'         => 'Staff Training & Development',
                'type'         => 'expense',
                'account_type' => 'expense',
                'group_id'     => $groupIds['Admin & General Expenses'] ?? null,
                'is_coa_only'  => true,
            ],
            // Expenses — Bad Debt / Write-off
            [
                'code'         => '512000',
                'name'         => 'Bad Debt Expense',
                'type'         => 'expense',
                'account_type' => 'expense',
                'group_id'     => $groupIds['Admin & General Expenses'] ?? null,
                'is_coa_only'  => true,
            ],
        ];

        foreach ($newAccounts as $acct) {
            DB::table('accounts')->updateOrInsert(
                ['code' => $acct['code']],
                array_merge($acct, [
                    'balance'         => 0.00,
                    'opening_balance' => 0.00,
                    'is_active'       => true,
                    'status'          => 'active',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ])
            );
        }

        // ─────────────────────────────────────────────────────────
        // 4. Ensure group_id is set for all COA accounts
        // ─────────────────────────────────────────────────────────
        $groupMap = [
            '103000' => $groupIds['Receivables']    ?? null,
            '103100' => $groupIds['Receivables']    ?? null,
            '103200' => $groupIds['Receivables']    ?? null,
            '104000' => $groupIds['Inventory']      ?? null,
            '104100' => $groupIds['Inventory']      ?? null,
            '105000' => $groupIds['Fixed Assets']   ?? null,
            '105100' => $groupIds['Fixed Assets']   ?? null,
            '201000' => $groupIds['Payables']       ?? null,
            '202000' => $groupIds['Payables']       ?? null,
            '301000' => $groupIds['Equity']         ?? null,
            '302000' => $groupIds['Equity']         ?? null,
            '401000' => $groupIds['Revenue']        ?? null,
            '402000' => $groupIds['Revenue']        ?? null,
            '403000' => $groupIds['Revenue']        ?? null,
            '404000' => $groupIds['Revenue']        ?? null,
            '405000' => $groupIds['Revenue']        ?? null,
            '406000' => $groupIds['Revenue']        ?? null,
            '407000' => $groupIds['Revenue']        ?? null,
            '501000' => $groupIds['Expenses']       ?? null,
            '502000' => $groupIds['Expenses']       ?? null,
            '503000' => $groupIds['Expenses']       ?? null,
            '504000' => $groupIds['Expenses']       ?? null,
            '505000' => $groupIds['Expenses']       ?? null,
            '506000' => $groupIds['Expenses']       ?? null,
            '507000' => $groupIds['Expenses']       ?? null,
            '101001' => $groupIds['Cash']           ?? null,
            '101002' => $groupIds['Cash']           ?? null,
        ];

        foreach ($groupMap as $code => $gid) {
            if ($gid) {
                DB::table('accounts')->where('code', $code)->update(['group_id' => $gid, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('accounts')->whereIn('code', [
            '103100','103200','106000','203000','204000','205000',
            '408000','409000','508000','509000','510000','511000','512000',
        ])->delete();

        DB::table('erp_account_groups')->whereIn('name', [
            'Accrued Liabilities','Loans & Long-term Liabilities','Other Income','Admin & General Expenses'
        ])->delete();
    }
};
