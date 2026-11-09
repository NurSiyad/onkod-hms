<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add credit_limit and soft delete to vendors
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'credit_limit')) {
                $table->decimal('credit_limit', 12, 2)->default(0)->after('balance_due');
            }
            if (!Schema::hasColumn('vendors', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        // 2. Expand purchase_orders status enum and add currency
        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('draft','approved','sent','partial','received','closed','cancelled') NOT NULL DEFAULT 'draft'");

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'currency')) {
                $table->string('currency', 3)->default('USD')->after('notes');
            }
            if (!Schema::hasColumn('purchase_orders', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('created_by')
                      ->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('purchase_orders', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('credit_limit');
        });

        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('draft','sent','received','partial','cancelled') NOT NULL DEFAULT 'draft'");

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['approved_by', 'approved_at', 'currency']);
        });
    }
};
