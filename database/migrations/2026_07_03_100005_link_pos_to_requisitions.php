<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add requisition_id to purchase_orders after purchase_requisitions table exists
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'requisition_id')) {
                $table->foreignId('requisition_id')->nullable()->after('vendor_id')
                      ->constrained('purchase_requisitions')->onDelete('set null');
            }
        });

        // Also add converted_to_po_id FK now that purchase_orders exists
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->foreignId('converted_to_po_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['requisition_id']);
            $table->dropColumn('requisition_id');
        });
    }
};
