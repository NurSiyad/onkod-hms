<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->string('category')->nullable()->after('name');
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->text('conclusion')->nullable()->after('result_summary');
            $table->text('recommendation')->nullable()->after('conclusion');
        });

        Schema::table('lab_report_test', function (Blueprint $table) {
            $table->string('result_value')->nullable()->after('lab_test_id');
            $table->string('normal_range')->nullable()->after('result_value');
            $table->text('remarks')->nullable()->after('normal_range');
            $table->text('interpretation')->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        Schema::table('lab_reports', function (Blueprint $table) {
            $table->dropColumn(['conclusion', 'recommendation']);
        });

        Schema::table('lab_report_test', function (Blueprint $table) {
            $table->dropColumn(['result_value', 'normal_range', 'remarks', 'interpretation']);
        });
    }
};
