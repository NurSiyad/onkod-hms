<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('status');
            $table->text('address')->nullable()->after('photo');
            $table->string('emergency_contact_name')->nullable()->after('address');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->decimal('basic_salary', 12, 2)->default(0)->after('emergency_contact_phone');
            $table->date('joining_date')->nullable()->after('basic_salary');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern'])->default('full_time')->after('joining_date');
            $table->unsignedBigInteger('shift_id')->nullable()->after('employment_type');
            $table->string('nssf_number')->nullable()->after('shift_id');
            $table->string('nhif_number')->nullable()->after('nssf_number');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn([
                'photo', 'address', 'emergency_contact_name', 'emergency_contact_phone',
                'basic_salary', 'joining_date', 'employment_type', 'shift_id',
                'nssf_number', 'nhif_number',
            ]);
        });
    }
};
