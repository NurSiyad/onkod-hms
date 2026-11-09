<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add asset_cash and asset_bank to the erp_account_groups type ENUM.
     */
    public function up(): void
    {
        // MySQL: ALTER TABLE to expand the ENUM
        DB::statement("ALTER TABLE `erp_account_groups` MODIFY `type` ENUM('asset','liability','equity','revenue','expense','asset_cash','asset_bank') NOT NULL");
    }

    public function down(): void
    {
        // Revert to original ENUM (will fail if rows with new values exist)
        DB::statement("ALTER TABLE `erp_account_groups` MODIFY `type` ENUM('asset','liability','equity','revenue','expense') NOT NULL");
    }
};
