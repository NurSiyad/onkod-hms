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
        Schema::table('sub_plans', function (Blueprint $table) {
            $table->unsignedInteger('user_limit')->default(10)->after('default_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sub_plans', function (Blueprint $table) {
            $table->dropColumn('user_limit');
        });
    }
};
