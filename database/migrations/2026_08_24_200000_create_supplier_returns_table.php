<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Supplier Returns Header Table
        if (!Schema::hasTable('supplier_returns')) {
            Schema::create('supplier_returns', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('serial_number')->nullable()->unique();
                $table->string('return_number', 50)->unique();
                $table->enum('return_type', ['medicine', 'asset'])->default('medicine');
                $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
                $table->foreignId('purchase_invoice_id')->nullable()->constrained('purchase_invoices')->nullOnDelete();
                $table->foreignId('grn_id')->nullable()->constrained('goods_receipt_notes')->nullOnDelete();
                $table->date('return_date');
                $table->text('return_reason');
                $table->text('notes')->nullable();
                $table->enum('status', ['draft', 'completed', 'cancelled'])->default('draft');
                $table->decimal('total_value', 15, 2)->default(0.00);
                $table->foreignId('journal_entry_id')->nullable()->constrained('erp_journal_entries')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Supplier Return Items Table (for medicines/inventory items)
        if (!Schema::hasTable('supplier_return_items')) {
            Schema::create('supplier_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_return_id')->constrained('supplier_returns')->onDelete('cascade');
                $table->foreignId('inv_item_id')->constrained('inv_items')->onDelete('cascade');
                $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained('inv_warehouses')->nullOnDelete();
                $table->string('batch_number', 100)->nullable();
                $table->decimal('quantity_returned', 12, 2)->default(1.00);
                $table->decimal('unit_cost', 15, 2)->default(0.00);
                $table->decimal('total_value', 15, 2)->default(0.00);
                $table->foreignId('purchase_invoice_id')->nullable()->constrained('purchase_invoices')->nullOnDelete();
                $table->foreignId('grn_id')->nullable()->constrained('goods_receipt_notes')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Supplier Return Assets Table (for fixed assets)
        if (!Schema::hasTable('supplier_return_assets')) {
            Schema::create('supplier_return_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_return_id')->constrained('supplier_returns')->onDelete('cascade');
                $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->onDelete('cascade');
                $table->decimal('purchase_cost', 15, 2)->default(0.00);
                $table->decimal('accumulated_depreciation', 15, 2)->default(0.00);
                $table->decimal('net_book_value', 15, 2)->default(0.00);
                $table->decimal('return_value', 15, 2)->default(0.00);
                $table->foreignId('disposal_id')->nullable()->constrained('fixed_asset_disposals')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 4. Seed new permissions
        $permissions = [
            [
                'module' => 'procurement',
                'action' => 'View Supplier Returns',
                'slug' => 'supplier_returns.view',
                'description' => 'View supplier and vendor return records and details',
            ],
            [
                'module' => 'procurement',
                'action' => 'Manage Supplier Returns',
                'slug' => 'supplier_returns.manage',
                'description' => 'Create, edit, and complete supplier and vendor returns',
            ],
        ];

        foreach ($permissions as $p) {
            $existing = DB::table('permissions')->where('slug', $p['slug'])->first();
            if (!$existing) {
                $pId = DB::table('permissions')->insertGetId([
                    'module' => $p['module'],
                    'action' => $p['action'],
                    'slug' => $p['slug'],
                    'description' => $p['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Grant by default to admin and super_admin roles if available
                $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'admin', 'procurement_officer', 'inventory_manager'])->get();
                foreach ($roles as $role) {
                    DB::table('role_permission')->insertOrIgnore([
                        'role_id' => $role->id,
                        'permission_id' => $pId,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_return_assets');
        Schema::dropIfExists('supplier_return_items');
        Schema::dropIfExists('supplier_returns');
        DB::table('permissions')->whereIn('slug', ['supplier_returns.view', 'supplier_returns.manage'])->delete();
    }
};
