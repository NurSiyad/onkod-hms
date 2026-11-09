<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL: ALTER COLUMN to extend enum
        DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('present','absent','late','half_day','leave','holiday','early_departure') NOT NULL DEFAULT 'present'");
    }

    public function down(): void
    {
        // First convert any early_departure records to present to avoid data loss
        DB::statement("UPDATE attendances SET status = 'present' WHERE status = 'early_departure'");
        DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('present','absent','late','half_day','leave','holiday') NOT NULL DEFAULT 'present'");
    }
};
