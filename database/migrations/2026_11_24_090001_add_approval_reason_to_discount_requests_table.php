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
        Schema::table('discount_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('discount_requests', 'approval_reason')) {
                $table->text('approval_reason')->nullable()->after('rejection_reason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('discount_requests', function (Blueprint $table) {
            if (Schema::hasColumn('discount_requests', 'approval_reason')) {
                $table->dropColumn('approval_reason');
            }
        });
    }
};
