<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Creates the "Open Balances" equity account (code 303000) if it does not already exist,
     * then reclassifies any journal lines posted to Retained Earnings (302000)
     * specifically as opening-balance entries to point to the new account instead.
     */
    public function up(): void
    {
        // ── 1. Create Open Balances account (idempotent) ─────────────────────
        $existing = DB::table('accounts')->where('code', '303000')->first();

        if (!$existing) {
            $openBalancesId = DB::table('accounts')->insertGetId([
                'name'            => 'Open Balances',
                'code'            => '303000',
                'type'            => 'equity',
                'account_type'    => 'equity',
                'group_id'        => 7,        // Equity group
                'is_coa_only'     => 1,
                'is_active'       => 1,
                'status'          => 'active',
                'balance'         => 0.00,
                'opening_balance' => 0.00,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        } else {
            $openBalancesId = $existing->id;
        }

        // ── 2. Migrate historical opening-balance journal lines ───────────────
        // Identify opening-balance entries: source_module = 'opening_balance' OR ref starts with 'OPB-'
        $retainedId = DB::table('accounts')->where('code', '302000')->value('id');

        if (!$retainedId || !$openBalancesId) {
            return;
        }

        $opbEntryIds = DB::table('erp_journal_entries')
            ->where(function ($q) {
                $q->where('source_module', 'opening_balance')
                  ->orWhere('reference_number', 'like', 'OPB-%');
            })
            ->pluck('id');

        if ($opbEntryIds->isNotEmpty()) {
            DB::table('erp_journal_lines')
                ->whereIn('journal_entry_id', $opbEntryIds)
                ->where('account_id', $retainedId)
                ->update(['account_id' => $openBalancesId, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $openBalancesId = DB::table('accounts')->where('code', '303000')->value('id');
        $retainedId     = DB::table('accounts')->where('code', '302000')->value('id');

        if ($openBalancesId && $retainedId) {
            $opbEntryIds = DB::table('erp_journal_entries')
                ->where(function ($q) {
                    $q->where('source_module', 'opening_balance')
                      ->orWhere('reference_number', 'like', 'OPB-%');
                })
                ->pluck('id');

            if ($opbEntryIds->isNotEmpty()) {
                DB::table('erp_journal_lines')
                    ->whereIn('journal_entry_id', $opbEntryIds)
                    ->where('account_id', $openBalancesId)
                    ->update(['account_id' => $retainedId, 'updated_at' => now()]);
            }
        }

        // Deactivate (don't delete) the Open Balances account on rollback
        DB::table('accounts')
            ->where('code', '303000')
            ->update(['is_active' => 0, 'updated_at' => now()]);
    }
};
