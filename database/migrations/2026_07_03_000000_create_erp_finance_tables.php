<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create erp_account_groups
        Schema::create('erp_account_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // 2. Extend accounts table
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('id');
            $table->unsignedBigInteger('parent_id')->nullable()->after('name');
            $table->unsignedBigInteger('group_id')->nullable()->after('parent_id');
            $table->decimal('opening_balance', 15, 2)->default(0.00)->after('balance');
            $table->string('status')->default('active')->after('opening_balance'); // active, inactive, locked
            $table->boolean('is_coa_only')->default(false)->after('is_active');

            $table->foreign('parent_id')->references('id')->on('accounts')->onDelete('set null');
            $table->foreign('group_id')->references('id')->on('erp_account_groups')->onDelete('set null');
        });

        // 3. Create erp_fiscal_years
        Schema::create('erp_fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('open'); // open, closed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        // 4. Create erp_accounting_periods
        Schema::create('erp_accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fiscal_year_id');
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('open'); // open, closed
            $table->timestamps();

            $table->foreign('fiscal_year_id')->references('id')->on('erp_fiscal_years')->onDelete('cascade');
        });

        // 5. Create erp_journal_entries
        Schema::create('erp_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number')->unique();
            $table->date('entry_date');
            $table->unsignedBigInteger('fiscal_period_id');
            $table->text('description')->nullable();
            $table->string('source_module')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->boolean('is_manual')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('fiscal_period_id')->references('id')->on('erp_accounting_periods')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        // 6. Create erp_journal_lines
        Schema::create('erp_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('account_id');
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign('journal_entry_id')->references('id')->on('erp_journal_entries')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_journal_lines');
        Schema::dropIfExists('erp_journal_entries');
        Schema::dropIfExists('erp_accounting_periods');
        Schema::dropIfExists('erp_fiscal_years');

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['group_id']);
            $table->dropColumn(['code', 'parent_id', 'group_id', 'opening_balance', 'status', 'is_coa_only']);
        });

        Schema::dropIfExists('erp_account_groups');
    }
};
