<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create radiology_service_types table
        Schema::create('radiology_service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // 2. Insert default service types
        $defaultTypes = [
            ['name' => 'X-Ray', 'code' => 'xray', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ultrasound', 'code' => 'ultrasound', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'CT Scan', 'code' => 'ct_scan', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'MRI', 'code' => 'mri', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'ECG', 'code' => 'ecg', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Echo', 'code' => 'echo', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Other', 'code' => 'other', 'status' => true, 'created_at' => now(), 'updated_at' => now()],
        ];
        DB::table('radiology_service_types')->insert($defaultTypes);

        // 3. Modify service_type in radiology_requests to be a string instead of enum
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->string('service_type')->default('xray')->change();
            
            // 4. Add result columns
            $table->text('result_summary')->nullable()->after('impression');
            $table->text('recommendations')->nullable()->after('result_summary');
            $table->text('result_notes')->nullable()->after('recommendations');
        });
    }

    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropColumn(['result_summary', 'recommendations', 'result_notes']);
        });

        Schema::dropIfExists('radiology_service_types');
    }
};
