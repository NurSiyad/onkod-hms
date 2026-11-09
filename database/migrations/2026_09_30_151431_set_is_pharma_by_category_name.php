<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Deployment-safe migration to ensure pharmaceutical categories are flagged
        // by canonical name rather than database-specific auto-increment IDs.
        \DB::table('inv_categories')
            ->whereIn('name', [
                'Medicines & Pharmaceuticals',
                'Antibiotics',
            ])
            ->update(['is_pharma' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe down migration: reset the seeded categories if rolled back.
        \DB::table('inv_categories')
            ->whereIn('name', [
                'Medicines & Pharmaceuticals',
                'Antibiotics',
            ])
            ->update(['is_pharma' => false]);
    }
};
