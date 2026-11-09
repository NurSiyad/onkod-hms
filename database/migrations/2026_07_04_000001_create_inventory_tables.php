<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. WAREHOUSES ────────────────────────────────────────────────────────
        Schema::create('inv_warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('warehouse_code')->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->foreign('manager_id')->references('id')->on('users')->onDelete('set null');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // ─── 2. ITEM CATEGORIES ───────────────────────────────────────────────────
        Schema::create('inv_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreign('parent_id')->references('id')->on('inv_categories')->onDelete('set null');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        // ─── 3. ITEM MASTER ───────────────────────────────────────────────────────
        Schema::create('inv_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->unique();
            $table->string('barcode')->nullable()->index();
            $table->string('name');
            $table->string('generic_name')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->foreign('category_id')->references('id')->on('inv_categories')->onDelete('set null');
            $table->string('brand')->nullable();
            $table->string('manufacturer')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
            // Link to medicines table for pharma items
            $table->unsignedBigInteger('medicine_id')->nullable()->unique();
            $table->foreign('medicine_id')->references('id')->on('medicines')->onDelete('set null');
            $table->decimal('reorder_level', 12, 4)->default(0);
            $table->decimal('min_stock', 12, 4)->default(0);
            $table->decimal('max_stock', 12, 4)->default(0);
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('average_cost', 12, 4)->default(0);
            $table->decimal('selling_price', 12, 2)->nullable();
            $table->boolean('expiry_tracking')->default(false);
            $table->boolean('batch_tracking')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'name']);
        });

        // ─── 4. WAREHOUSE STOCK LEVELS ────────────────────────────────────────────
        Schema::create('inv_warehouse_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->foreign('warehouse_id')->references('id')->on('inv_warehouses')->onDelete('cascade');
            $table->unsignedBigInteger('item_id');
            $table->foreign('item_id')->references('id')->on('inv_items')->onDelete('cascade');
            $table->string('batch_number')->nullable();
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('quantity', 12, 4)->default(0);
            $table->decimal('reserved_quantity', 12, 4)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->timestamps();
            // One record per warehouse + item + batch combination
            $table->unique(['warehouse_id', 'item_id', 'batch_number']);
            $table->index(['expiry_date']);
        });

        // ─── 5. STOCK MOVEMENTS (Immutable Audit Trail) ───────────────────────────
        Schema::create('inv_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_number')->unique();
            $table->unsignedBigInteger('warehouse_id');
            $table->foreign('warehouse_id')->references('id')->on('inv_warehouses');
            $table->unsignedBigInteger('item_id');
            $table->foreign('item_id')->references('id')->on('inv_items');
            $table->string('batch_number')->nullable();
            $table->enum('movement_type', [
                'opening',
                'stock_in',
                'stock_out',
                'adjustment',
                'transfer_in',
                'transfer_out',
                'return_in',
                'return_out',
                'damaged',
                'expired',
            ]);
            $table->decimal('quantity', 12, 4);  // positive = in, negative = out
            $table->decimal('before_quantity', 12, 4)->default(0);
            $table->decimal('after_quantity', 12, 4)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_value', 12, 4)->default(0);
            // Polymorphic reference to source (GoodsReceiptNote, PharmacySale, InvStockRequest, etc.)
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['warehouse_id', 'item_id', 'movement_type']);
            $table->index(['reference_type', 'reference_id']);
        });

        // ─── 6. INTERNAL STOCK REQUESTS ───────────────────────────────────────────
        Schema::create('inv_stock_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            $table->unsignedBigInteger('warehouse_id');
            $table->foreign('warehouse_id')->references('id')->on('inv_warehouses');
            $table->unsignedBigInteger('requested_by');
            $table->foreign('requested_by')->references('id')->on('users');
            $table->enum('status', ['draft', 'submitted', 'approved', 'issued', 'rejected', 'cancelled'])
                  ->default('draft');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->foreign('issued_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        // ─── 7. STOCK REQUEST ITEMS ───────────────────────────────────────────────
        Schema::create('inv_stock_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_request_id');
            $table->foreign('stock_request_id')->references('id')->on('inv_stock_requests')->onDelete('cascade');
            $table->unsignedBigInteger('item_id');
            $table->foreign('item_id')->references('id')->on('inv_items');
            $table->decimal('requested_quantity', 12, 4);
            $table->decimal('issued_quantity', 12, 4)->nullable();
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ─── 8. STOCK TRANSFERS ───────────────────────────────────────────────────
        Schema::create('inv_stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique();
            $table->unsignedBigInteger('from_warehouse_id');
            $table->foreign('from_warehouse_id')->references('id')->on('inv_warehouses');
            $table->unsignedBigInteger('to_warehouse_id');
            $table->foreign('to_warehouse_id')->references('id')->on('inv_warehouses');
            $table->unsignedBigInteger('requested_by');
            $table->foreign('requested_by')->references('id')->on('users');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->enum('status', ['draft', 'approved', 'completed', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // ─── 9. STOCK TRANSFER ITEMS ──────────────────────────────────────────────
        Schema::create('inv_stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_transfer_id');
            $table->foreign('stock_transfer_id')->references('id')->on('inv_stock_transfers')->onDelete('cascade');
            $table->unsignedBigInteger('item_id');
            $table->foreign('item_id')->references('id')->on('inv_items');
            $table->string('batch_number')->nullable();
            $table->decimal('quantity', 12, 4);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inv_stock_transfer_items');
        Schema::dropIfExists('inv_stock_transfers');
        Schema::dropIfExists('inv_stock_request_items');
        Schema::dropIfExists('inv_stock_requests');
        Schema::dropIfExists('inv_stock_movements');
        Schema::dropIfExists('inv_warehouse_stock');
        Schema::dropIfExists('inv_items');
        Schema::dropIfExists('inv_categories');
        Schema::dropIfExists('inv_warehouses');
    }
};
