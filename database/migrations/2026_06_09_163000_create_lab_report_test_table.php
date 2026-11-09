<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_report_test', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_report_id')->constrained()->onDelete('cascade');
            $table->foreignId('lab_test_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        // Data migration: Copy existing singular test associations
        $reports = DB::table('lab_reports')->whereNotNull('lab_test_id')->get();
        foreach ($reports as $report) {
            DB::table('lab_report_test')->insert([
                'lab_report_id' => $report->id,
                'lab_test_id'   => $report->lab_test_id,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_report_test');
    }
};
