<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Phase 6: Requirement 3 — Dedicated Database-Backed Atomic Sequence Table
 *
 * Implements Option A from the Phase 5 independent audit:
 * Provides a dedicated singleton table `radiology_sequences` with a single row (id = 1)
 * holding `current_number`.
 *
 * Atomic increment is achieved via MySQL atomic row update:
 *   UPDATE radiology_sequences SET current_number = LAST_INSERT_ID(current_number + 1) WHERE id = 1
 * followed by:
 *   SELECT LAST_INSERT_ID() as val
 * on the exact same database connection / session.
 *
 * Counter Initialization:
 * Scans `radiology_requests` for the maximum existing numeric suffix in `request_number`
 * matching 'RAD-XXXXX'. If records exist (e.g. RAD-00026), current_number is initialized
 * to 26 so the next allocated serial will be RAD-00027.
 * If no records exist, current_number is initialized to 0 (so the first allocation is RAD-00001).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('radiology_sequences')) {
            Schema::create('radiology_sequences', function (Blueprint $table) {
                $table->unsignedInteger('id')->primary();
                $table->unsignedBigInteger('current_number')->default(0);
                $table->timestamps();
            });
        }

        // Initialize or synchronize the singleton row (id = 1)
        // Find maximum existing sequence from radiology_requests
        $maxNum = 0;
        if (Schema::hasTable('radiology_requests')) {
            $latest = DB::selectOne(
                "SELECT MAX(CAST(SUBSTRING(request_number, 5) AS UNSIGNED)) AS max_num " .
                "FROM radiology_requests WHERE request_number REGEXP '^RAD-[0-9]+$'"
            );
            if ($latest && $latest->max_num !== null) {
                $maxNum = (int)$latest->max_num;
            }
        }

        // Insert or update singleton row 1 without reducing an existing higher counter
        $existing = DB::table('radiology_sequences')->where('id', 1)->first();
        if (!$existing) {
            DB::table('radiology_sequences')->insert([
                'id'             => 1,
                'current_number' => $maxNum,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        } else {
            if ((int)$existing->current_number < $maxNum) {
                DB::table('radiology_sequences')->where('id', 1)->update([
                    'current_number' => $maxNum,
                    'updated_at'     => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_sequences');
    }
};
