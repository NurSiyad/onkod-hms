<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL requires ALTER TABLE to modify ENUM values
        DB::statement("ALTER TABLE `appointments` MODIFY COLUMN `status` ENUM('pending','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Revert: set any in_progress back to confirmed before removing
        DB::statement("UPDATE `appointments` SET `status` = 'confirmed' WHERE `status` = 'in_progress'");
        DB::statement("ALTER TABLE `appointments` MODIFY COLUMN `status` ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }
};
