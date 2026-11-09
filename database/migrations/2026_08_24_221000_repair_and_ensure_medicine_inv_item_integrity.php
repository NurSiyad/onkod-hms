<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Repair any orphan inv_items where medicine_id references a non-existent medicine
        $orphanInvItems = DB::select("
            SELECT i.id, i.item_code, i.name, i.medicine_id, i.purchase_price, i.selling_price, i.unit_id, i.category_id
            FROM inv_items i
            LEFT JOIN medicines m ON i.medicine_id = m.id
            WHERE i.medicine_id IS NOT NULL AND m.id IS NULL
        ");

        foreach ($orphanInvItems as $item) {
            $unit = $item->unit_id ? DB::table('units')->where('id', $item->unit_id)->first() : null;
            $category = $item->category_id ? DB::table('inv_categories')->where('id', $item->category_id)->first() : null;

            // Reconstruct the missing medicine record with exact historical ID
            DB::table('medicines')->insert([
                'id'                  => $item->medicine_id,
                'name'                => $item->name,
                'category'            => $category ? $category->name : 'General',
                'unit'                => $unit ? $unit->name : 'pcs',
                'unit_id'             => $item->unit_id ?? 1,
                'price'               => $item->selling_price ?? round(($item->purchase_price ?? 0) * 1.2, 2),
                'cost'                => $item->purchase_price ?? 0,
                'average_cost'        => $item->purchase_price ?? 0,
                'stock'               => 0,
                'low_stock_threshold' => 10,
                'status'              => 1,
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        // 2. Ensure medicines table AUTO_INCREMENT is strictly higher than any existing medicine_id
        $maxMedId = DB::table('medicines')->max('id');
        $maxInvMedId = DB::table('inv_items')->whereNotNull('medicine_id')->max('medicine_id');
        $highestId = max((int)$maxMedId, (int)$maxInvMedId, 0);
        $nextAutoIncrement = $highestId + 1;

        if ($nextAutoIncrement > 1) {
            DB::statement("ALTER TABLE `medicines` AUTO_INCREMENT = {$nextAutoIncrement}");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe no-op on rollback to preserve data integrity
    }
};
