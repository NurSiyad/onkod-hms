<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create fixed_asset_types table if not exists
        if (!Schema::hasTable('fixed_asset_types')) {
            Schema::create('fixed_asset_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('code')->nullable()->unique();
                $table->text('description')->nullable();
                $table->string('status')->default('active'); // active, inactive
                $table->timestamps();
            });

            // Seed default asset types
            $defaultTypes = [
                ['name' => 'Land', 'code' => 'land', 'description' => 'Non-depreciable land property'],
                ['name' => 'Buildings', 'code' => 'buildings', 'description' => 'Real estate and hospital buildings'],
                ['name' => 'Vehicles', 'code' => 'vehicle', 'description' => 'Transportation vehicles'],
                ['name' => 'Medical Equipment', 'code' => 'medical', 'description' => 'Clinical and therapeutic equipment'],
                ['name' => 'Furniture & Fixtures', 'code' => 'furniture', 'description' => 'Desks, beds, and office furniture'],
                ['name' => 'Computers & IT', 'code' => 'IT', 'description' => 'Servers, workstations, and network gear'],
                ['name' => 'Office Equipment', 'code' => 'office', 'description' => 'Printers, copiers, and appliances'],
                ['name' => 'Laboratory Equipment', 'code' => 'laboratory', 'description' => 'Diagnostic and lab equipment'],
                ['name' => 'Radiology Equipment', 'code' => 'radiology', 'description' => 'X-ray, MRI, and imaging machines'],
                ['name' => 'Ambulance Equipment', 'code' => 'ambulance', 'description' => 'Emergency response medical gear'],
                ['name' => 'Surgical Instruments', 'code' => 'surgical', 'description' => 'Operating theater equipment'],
                ['name' => 'Other Assets', 'code' => 'other', 'description' => 'Miscellaneous fixed assets'],
            ];

            foreach ($defaultTypes as $type) {
                DB::table('fixed_asset_types')->insert(array_merge($type, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // 2. Add is_depreciable and payment_account_id to fixed_assets if not present
        Schema::table('fixed_assets', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_assets', 'is_depreciable')) {
                $table->boolean('is_depreciable')->default(true)->after('useful_life');
            }
            if (!Schema::hasColumn('fixed_assets', 'payment_account_id')) {
                $table->foreignId('payment_account_id')->nullable()->after('vendor_id')->constrained('accounts')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fixed_assets', function (Blueprint $table) {
            if (Schema::hasColumn('fixed_assets', 'payment_account_id')) {
                $table->dropForeign(['payment_account_id']);
                $table->dropColumn('payment_account_id');
            }
            if (Schema::hasColumn('fixed_assets', 'is_depreciable')) {
                $table->dropColumn('is_depreciable');
            }
        });

        Schema::dropIfExists('fixed_asset_types');
    }
};
