<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('prescription_number')->nullable()->unique()->after('id');
        });

        // Generate RX numbers for existing prescriptions
        $prescriptions = DB::table('prescriptions')->orderBy('id')->get();
        foreach ($prescriptions as $i => $rx) {
            DB::table('prescriptions')->where('id', $rx->id)->update([
                'prescription_number' => 'RX-' . str_pad($i + 1, 5, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn('prescription_number');
        });
    }
};
