<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->time('clock_in_time')->nullable()->after('employment_type');
            $table->time('clock_out_time')->nullable()->after('clock_in_time');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn(['clock_in_time', 'clock_out_time']);
        });
    }
};
