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
        // 1. Create lab_test_categories table
        if (!Schema::hasTable('lab_test_categories')) {
            Schema::create('lab_test_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('code', 50)->nullable();
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Add nullable category_id to lab_tests table
        if (Schema::hasTable('lab_tests') && !Schema::hasColumn('lab_tests', 'category_id')) {
            Schema::table('lab_tests', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('name')
                    ->constrained('lab_test_categories')
                    ->onDelete('set null');
            });
        }

        // 3. Reconcile & seed existing distinct categories from lab_tests
        $existingCategories = DB::table('lab_tests')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('category')
            ->distinct()
            ->get();

        foreach ($existingCategories as $row) {
            $rawName = trim((string)$row->category);
            if ($rawName === '') {
                continue;
            }

            // Check case-insensitive match to prevent duplicate records
            $existingId = DB::table('lab_test_categories')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawName)])
                ->value('id');

            if (!$existingId) {
                $cleanCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawName), 0, 10));
                $existingId = DB::table('lab_test_categories')->insertGetId([
                    'name'        => $rawName,
                    'code'        => $cleanCode ?: null,
                    'description' => 'Migrated from legacy lab test category',
                    'sort_order'  => 0,
                    'is_active'   => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            // Backfill lab_tests with this category
            DB::table('lab_tests')
                ->whereNull('category_id')
                ->whereRaw('LOWER(TRIM(category)) = ?', [strtolower($rawName)])
                ->update(['category_id' => $existingId]);
        }

        // 4. Seed standard categories from the historical datalist if not already present
        $standardCategories = [
            'HEMATOLOGY'             => 'HEM',
            'BIOCHEMISTRY'           => 'BIOCHEM',
            'LIVER FUNCTION TESTS'   => 'LFT',
            'KIDNEY FUNCTION TESTS'  => 'KFT',
            'URINE ANALYSIS'         => 'URINE',
            'STOOL TESTS'            => 'STOOL',
        ];

        $sort = 10;
        foreach ($standardCategories as $catName => $code) {
            $alreadyExists = DB::table('lab_test_categories')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($catName)])
                ->exists();

            if (!$alreadyExists) {
                DB::table('lab_test_categories')->insert([
                    'name'        => $catName,
                    'code'        => $code,
                    'description' => 'Standard laboratory category',
                    'sort_order'  => $sort,
                    'is_active'   => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
            $sort += 10;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_tests') && Schema::hasColumn('lab_tests', 'category_id')) {
            Schema::table('lab_tests', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            });
        }

        Schema::dropIfExists('lab_test_categories');
    }
};
