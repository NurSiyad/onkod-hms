<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->boolean('is_released')->default(false)->after('status');
            $table->timestamp('released_at')->nullable()->after('is_released');
            $table->foreignId('released_by')->nullable()->after('released_at')->constrained('users')->nullOnDelete();

            $table->index(['is_released', 'bill_id'], 'idx_rad_released_billed');
        });
    }

    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropIndex('idx_rad_released_billed');
            $table->dropForeign(['released_by']);
            $table->dropColumn(['is_released', 'released_at', 'released_by']);
        });
    }
};
