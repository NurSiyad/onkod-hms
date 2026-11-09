<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asset Categories
        Schema::create('fixed_asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->foreignId('asset_account_id')->constrained('accounts')->onDelete('restrict');
            $table->foreignId('accum_depreciation_account_id')->constrained('accounts')->onDelete('restrict');
            $table->foreignId('depreciation_expense_account_id')->constrained('accounts')->onDelete('restrict');
            $table->string('status')->default('active'); // active, inactive
            $table->timestamps();
        });

        // 2. Asset Register
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_number')->unique();
            $table->string('name');
            $table->foreignId('category_id')->constrained('fixed_asset_categories')->onDelete('restrict');
            $table->string('asset_type'); // medical, laboratory, radiology, furniture, office, IT, vehicle, ambulance, surgical, other
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('barcode_or_qr')->nullable();
            $table->date('purchase_date');
            $table->decimal('purchase_cost', 15, 2);
            $table->decimal('salvage_value', 15, 2)->default(0.00);
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('set null');
            $table->string('supplier_name')->nullable();
            $table->decimal('current_value', 15, 2);
            $table->integer('useful_life'); // in years
            $table->string('depreciation_method')->default('straight_line');
            $table->string('status')->default('active'); // active, in_use, available, under_maintenance, damaged, disposed, lost, retired
            $table->date('warranty_start')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->text('warranty_details')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->foreignId('assigned_staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('assigned_to')->nullable(); // department, staff, ward, bed, ambulance, room
            $table->unsignedBigInteger('assigned_id')->nullable(); // polymorphic or generic reference
            $table->string('assigned_location')->nullable(); // e.g. room description
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();
        });

        // 3. Asset Assignments
        Schema::create('fixed_asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
            $table->string('assigned_to'); // department, staff, ward, bed, ambulance, room
            $table->unsignedBigInteger('assigned_id')->nullable();
            $table->string('assigned_location')->nullable();
            $table->date('assigned_date');
            $table->date('returned_date')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Asset Transfers
        Schema::create('fixed_asset_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
            $table->string('from_type')->nullable(); // department, staff, room, warehouse
            $table->unsignedBigInteger('from_id')->nullable();
            $table->string('from_location')->nullable();
            $table->string('to_type');
            $table->unsignedBigInteger('to_id')->nullable();
            $table->string('to_location')->nullable();
            $table->date('transfer_date');
            $table->text('reason')->nullable();
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 5. Asset Maintenances
        Schema::create('fixed_asset_maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('maintenance_number')->unique();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
            $table->string('maintenance_type'); // preventive, corrective, emergency
            $table->foreignId('technician_staff_id')->nullable()->constrained('staff')->onDelete('set null');
            $table->string('technician_name')->nullable();
            $table->date('scheduled_date');
            $table->date('completion_date')->nullable();
            $table->decimal('cost', 15, 2)->default(0.00);
            $table->string('status')->default('scheduled'); // scheduled, in_progress, completed, closed
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();
        });

        // 6. Asset Depreciations Run Logs
        Schema::create('fixed_asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
            $table->foreignId('period_id')->constrained('erp_accounting_periods')->onDelete('restrict');
            $table->date('depreciation_date');
            $table->decimal('amount', 15, 2);
            $table->foreignId('journal_entry_id')->nullable()->constrained('erp_journal_entries')->onDelete('set null');
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();
        });

        // 7. Asset Disposals
        Schema::create('fixed_asset_disposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
            $table->string('disposal_method'); // sale, scrap, donation, write_off
            $table->date('disposal_date');
            $table->decimal('proceeds', 15, 2)->default(0.00);
            $table->decimal('net_book_value', 15, 2);
            $table->decimal('gain_loss', 15, 2);
            $table->foreignId('payment_account_id')->nullable()->constrained('accounts')->onDelete('restrict');
            $table->foreignId('journal_entry_id')->nullable()->constrained('erp_journal_entries')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_asset_disposals');
        Schema::dropIfExists('fixed_asset_depreciations');
        Schema::dropIfExists('fixed_asset_maintenances');
        Schema::dropIfExists('fixed_asset_transfers');
        Schema::dropIfExists('fixed_asset_assignments');
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('fixed_asset_categories');
    }
};
