<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->enum('account_type', ['cash', 'bank', 'mobile_money', 'income', 'expense'])
                  ->default('cash')->after('type');
            $table->string('account_number')->nullable()->after('account_type');
            $table->string('bank_name')->nullable()->after('account_number');
            $table->text('description')->nullable()->after('bank_name');
            $table->boolean('is_active')->default(true)->after('balance');
        });

        Schema::table('account_transactions', function (Blueprint $table) {
            $table->decimal('balance_after', 12, 2)->nullable()->after('amount');
            $table->unsignedBigInteger('transfer_to_account_id')->nullable()->after('balance_after');
            $table->string('category')->nullable()->after('transfer_to_account_id');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['account_type', 'account_number', 'bank_name', 'description', 'is_active']);
        });
        Schema::table('account_transactions', function (Blueprint $table) {
            $table->dropColumn(['balance_after', 'transfer_to_account_id', 'category']);
        });
    }
};
