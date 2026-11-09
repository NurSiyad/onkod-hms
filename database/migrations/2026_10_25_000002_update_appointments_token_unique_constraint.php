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
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_date_token_unique');
            $table->unique(['appointment_date', 'staff_id', 'token_card_no'], 'appointments_date_staff_token_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_date_staff_token_unique');
            $table->unique(['appointment_date', 'token_card_no'], 'appointments_date_token_unique');
        });
    }
};
