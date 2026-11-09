<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Create units table
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        // Seed common units from existing medicine data + defaults
        $existingUnits = DB::table('medicines')
            ->whereNotNull('unit')
            ->where('unit', '!=', '')
            ->pluck('unit')
            ->unique()
            ->values();

        $defaultUnits = collect(['Tablet', 'Capsule', 'Bottle', 'Injection', 'Pack', 'Box', 'Tube', 'Syrup', 'Cream', 'Sachet']);
        $allUnits = $defaultUnits->merge($existingUnits)->unique()->values();

        foreach ($allUnits as $unitName) {
            DB::table('units')->insertOrIgnore([
                'name'       => ucfirst(strtolower($unitName)),
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Add unit_id FK to medicines (nullable)
        Schema::table('medicines', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')->nullable()->after('unit');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
        });

        // Map existing unit string values to unit_id
        $units = DB::table('units')->get()->keyBy(fn($u) => strtolower($u->name));
        $medicines = DB::table('medicines')->get();

        foreach ($medicines as $medicine) {
            $key = strtolower($medicine->unit ?? '');
            if (isset($units[$key])) {
                DB::table('medicines')->where('id', $medicine->id)->update([
                    'unit_id' => $units[$key]->id,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn('unit_id');
        });
        Schema::dropIfExists('units');
    }
};
