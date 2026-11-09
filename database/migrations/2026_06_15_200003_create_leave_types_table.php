<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('days_per_year')->default(0);
            $table->boolean('carry_forward')->default(false);
            $table->boolean('paid')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Seed default leave types
        DB::table('leave_types')->insert([
            ['name' => 'Annual Leave',    'days_per_year' => 21, 'carry_forward' => true,  'paid' => true,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Sick Leave',      'days_per_year' => 10, 'carry_forward' => false, 'paid' => true,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Emergency Leave', 'days_per_year' => 5,  'carry_forward' => false, 'paid' => true,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Unpaid Leave',    'days_per_year' => 30, 'carry_forward' => false, 'paid' => false, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Maternity Leave', 'days_per_year' => 90, 'carry_forward' => false, 'paid' => true,  'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
