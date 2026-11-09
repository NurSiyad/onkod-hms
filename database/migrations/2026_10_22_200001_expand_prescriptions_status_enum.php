<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Item 3 fix — Expand prescriptions.status enum to include all statuses used by
 * PharmacySaleController and the prescriptions view.
 *
 * ORIGINAL enum: ('active', 'dispensed', 'cancelled')
 * EXPANDED enum: ('active', 'dispensed', 'partially_dispensed', 'completed', 'cancelled')
 *
 * This is a non-destructive ALTER TABLE. No existing rows are modified.
 * 'partially_dispensed' and 'completed' were already used in PHP validation and view code
 * but rejected by MySQL strict mode, causing a SQLSTATE[01000] Data truncated error.
 *
 * Safe to run on local/dev databases. Do NOT run against a production database without
 * first verifying that no existing rows contain values outside the new enum set.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Use a raw SQL ALTER TABLE to expand the enum safely.
        // Laravel's Schema::table / $table->enum() on an existing column would require
        // dropping and recreating the column, which risks data loss. Raw SQL ALTER TABLE
        // MODIFY COLUMN is non-destructive and preserves all existing rows.
        DB::statement("
            ALTER TABLE prescriptions
            MODIFY COLUMN status ENUM('active', 'dispensed', 'partially_dispensed', 'completed', 'cancelled')
            NOT NULL DEFAULT 'active'
        ");
    }

    public function down(): void
    {
        // Revert to original enum — any rows containing the added values will be
        // set to the column's default ('active') by MySQL during the downgrade.
        // This is intentional: the down() migration is only for development rollback.
        DB::statement("
            ALTER TABLE prescriptions
            MODIFY COLUMN status ENUM('active', 'dispensed', 'cancelled')
            NOT NULL DEFAULT 'active'
        ");
    }
};
