<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cost Centers table
        Schema::create('fin_cost_centers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('department'); // department, project, service
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('fin_cost_centers')->onDelete('set null');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        // 2. Add cost_center_id to erp_journal_lines (non-breaking addition)
        Schema::table('erp_journal_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_center_id')->nullable()->after('description');
            $table->foreign('cost_center_id')->references('id')->on('fin_cost_centers')->onDelete('set null');
        });

        // 3. Budgets table
        Schema::create('fin_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('budget_number')->unique();
            $table->string('name');
            $table->enum('budget_type', ['annual', 'quarterly', 'monthly', 'project', 'department'])->default('annual');
            $table->unsignedBigInteger('fiscal_year_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_amount', 18, 2)->default(0.00);
            $table->enum('status', ['draft', 'active', 'closed', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('fiscal_year_id')->references('id')->on('erp_fiscal_years')->onDelete('set null');
            $table->foreign('cost_center_id')->references('id')->on('fin_cost_centers')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        // 4. Budget Lines table (per account)
        Schema::create('fin_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('account_id');
            $table->string('description')->nullable();
            $table->decimal('budgeted_amount', 18, 2)->default(0.00);
            $table->unsignedTinyInteger('month')->nullable(); // 1-12 for monthly budgets
            $table->unsignedTinyInteger('quarter')->nullable(); // 1-4 for quarterly budgets
            $table->timestamps();

            $table->foreign('budget_id')->references('id')->on('fin_budgets')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fin_budget_lines');
        Schema::dropIfExists('fin_budgets');

        Schema::table('erp_journal_lines', function (Blueprint $table) {
            $table->dropForeign(['cost_center_id']);
            $table->dropColumn('cost_center_id');
        });

        Schema::dropIfExists('fin_cost_centers');
    }
};
