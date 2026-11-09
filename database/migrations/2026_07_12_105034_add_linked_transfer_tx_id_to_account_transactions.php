<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('account_transactions', function (Blueprint $table) {
            // Nullable self-referencing foreign key that links the two sides of a fund transfer.
            // When a transfer is created, each side's transaction stores the ID of the other side here.
            $table->unsignedBigInteger('linked_transfer_tx_id')->nullable()->after('transfer_to_account_id');
            $table->foreign('linked_transfer_tx_id')
                  ->references('id')
                  ->on('account_transactions')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_transactions', function (Blueprint $table) {
            $table->dropForeign(['linked_transfer_tx_id']);
            $table->dropColumn('linked_transfer_tx_id');
        });
    }
};
