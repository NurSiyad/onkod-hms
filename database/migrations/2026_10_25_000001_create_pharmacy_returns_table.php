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
        // 1. Pharmacy Returns Header Table
        if (!Schema::hasTable('pharmacy_returns')) {
            Schema::create('pharmacy_returns', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('serial_number')->nullable()->unique();
                $table->string('return_number', 50)->unique();
                $table->foreignId('pharmacy_sale_id')->constrained('pharmacy_sales')->onDelete('restrict');
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->date('return_date');
                $table->text('return_reason')->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['pending', 'completed', 'rejected'])->default('completed');
                $table->decimal('subtotal', 15, 2)->default(0.00);
                $table->decimal('discount_amount', 15, 2)->default(0.00);
                $table->decimal('tax_amount', 15, 2)->default(0.00);
                $table->decimal('total_amount', 15, 2)->default(0.00);
                $table->decimal('refund_amount', 15, 2)->default(0.00);
                $table->foreignId('refund_account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->enum('refund_type', ['none', 'cash', 'bank', 'credit'])->default('none');
                $table->foreignId('journal_entry_id')->nullable()->constrained('erp_journal_entries')->nullOnDelete();
                $table->foreignId('payment_transaction_id')->nullable()->constrained('account_transactions')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Pharmacy Return Items Table
        if (!Schema::hasTable('pharmacy_return_items')) {
            Schema::create('pharmacy_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pharmacy_return_id')->constrained('pharmacy_returns')->onDelete('cascade');
                $table->foreignId('pharmacy_sale_item_id')->constrained('pharmacy_sale_items')->onDelete('cascade');
                $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
                $table->foreignId('inv_item_id')->nullable()->constrained('inv_items')->nullOnDelete();
                $table->decimal('quantity', 12, 2)->default(1.00);
                $table->decimal('unit_price', 15, 2)->default(0.00);
                $table->decimal('subtotal', 15, 2)->default(0.00);
                $table->decimal('unit_cost', 15, 4)->default(0.0000);
                $table->enum('condition', ['sellable', 'damaged', 'expired'])->default('sellable');
                $table->string('batch_number', 100)->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('reason', 255)->nullable();
                $table->timestamps();
            });
        }

        // 3. Seed new return permission
        $permSlug = 'pharmacy_sales.return';
        $existing = DB::table('permissions')->where('slug', $permSlug)->first();
        if (!$existing) {
            $pId = DB::table('permissions')->insertGetId([
                'module'      => 'Pharmacy POS & Sales',
                'action'      => 'Return',
                'slug'        => $permSlug,
                'description' => 'Process pharmacy customer returns and refunds',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Grant by default to admin, super_admin, pharmacist
            $roles = DB::table('roles')->whereIn('slug', ['super_admin', 'admin', 'pharmacist'])->get();
            foreach ($roles as $role) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id'       => $role->id,
                    'permission_id' => $pId,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_return_items');
        Schema::dropIfExists('pharmacy_returns');
        DB::table('permissions')->where('slug', 'pharmacy_sales.return')->delete();
    }
};
