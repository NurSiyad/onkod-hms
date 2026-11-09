<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('admission_id')->nullable()->after('appointment_id')->constrained()->onDelete('set null');
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->foreignId('admission_id')->nullable()->after('appointment_id')->constrained()->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['admission_id']);
            $table->dropColumn('admission_id');
        });
        Schema::table('lab_reports', function (Blueprint $table) {
            $table->dropForeign(['admission_id']);
            $table->dropColumn('admission_id');
        });
    }
};
