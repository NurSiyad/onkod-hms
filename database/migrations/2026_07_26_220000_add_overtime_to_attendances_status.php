<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Extend status ENUM in attendances table to include 'overtime'
        DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('present','absent','late','half_day','leave','holiday','early_departure','overtime') NOT NULL DEFAULT 'present'");
    }

    public function down(): void
    {
        DB::statement("UPDATE attendances SET status = 'present' WHERE status = 'overtime'");
        DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('present','absent','late','half_day','leave','holiday','early_departure') NOT NULL DEFAULT 'present'");
    }
};
