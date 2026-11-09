<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('pharmacy_sales', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'tax_percent')) {
                $table->decimal('tax_percent', 5, 2)->default(0)->after('paid_amount');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'sale_date')) {
                $table->dateTime('sale_date')->nullable()->after('invoice_number');
            }
            if (!Schema::hasColumn('pharmacy_sales', 'status')) {
                $table->string('status')->default('completed')->after('sale_date');
            }
        });

        Schema::table('pharmacy_sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_sale_items', 'price')) {
                $table->renameColumn('price', 'unit_price');
            }
            if (Schema::hasColumn('pharmacy_sale_items', 'total')) {
                $table->renameColumn('total', 'subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            $table->dropColumn(['tax_amount', 'discount_amount', 'paid_amount', 'tax_percent', 'sale_date', 'status']);
        });

        Schema::table('pharmacy_sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('pharmacy_sale_items', 'unit_price')) {
                $table->renameColumn('unit_price', 'price');
            }
            if (Schema::hasColumn('pharmacy_sale_items', 'subtotal')) {
                $table->renameColumn('subtotal', 'total');
            }
        });
    }
};
