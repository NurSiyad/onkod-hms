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
        Schema::table('inv_categories', function (Blueprint $table) {
            $table->boolean('is_pharma')->default(false)->after('status')
                ->comment('True for medicine/pharmaceutical categories — controls Medicine Inventory visibility.');
        });

        // Seed the known pharmaceutical categories by their canonical names.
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
        Schema::table('inv_categories', function (Blueprint $table) {
            $table->dropColumn('is_pharma');
        });
    }
};
