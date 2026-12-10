<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Employer Organizations
        if (!Schema::hasTable('insurance_organizations')) {
            Schema::create('insurance_organizations', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 255);
                $table->string('contact_person', 100)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Insurance Companies / Providers
        if (!Schema::hasTable('insurance_providers')) {
            Schema::create('insurance_providers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 255);
                $table->string('contact_person', 100)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->unsignedBigInteger('receivable_account_id')->nullable(); // Default GL 103200 or 103000
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('receivable_account_id')->references('id')->on('accounts')->onDelete('set null');
            });
        }

        // 3. Insurance Coverage Agreements / Plans
        if (!Schema::hasTable('insurance_plans')) {
            Schema::create('insurance_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('insurance_provider_id');
                $table->unsignedBigInteger('organization_id')->nullable(); // Employer organization
                $table->string('plan_name', 255);
                $table->string('plan_code', 100)->nullable();
                $table->string('coverage_type', 50)->default('partial'); // full (100%), partial, zero (0%)
                $table->decimal('default_coverage_percent', 5, 2)->default(80.00); // e.g. 80% insurer, 20% patient copay
                $table->decimal('default_copay_amount', 10, 2)->default(0.00); // Fixed copay
                $table->decimal('annual_limit', 12, 2)->default(0.00); // 0 = unlimited
                $table->boolean('is_unlimited')->default(true);
                $table->text('coverage_rules_json')->nullable(); // Category-specific rules (e.g. lab: 90%, pharmacy: 70%, consultation: 100%)
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('insurance_provider_id')->references('id')->on('insurance_providers')->onDelete('restrict');
                $table->foreign('organization_id')->references('id')->on('insurance_organizations')->onDelete('set null');
            });
        }

        // 4. Patient Insurance Cards / Policies
        if (!Schema::hasTable('patient_insurances')) {
            Schema::create('patient_insurances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('patient_id');
                $table->unsignedBigInteger('insurance_provider_id');
                $table->unsignedBigInteger('insurance_plan_id');
                $table->string('policy_number', 100);
                $table->string('card_number', 100)->nullable();
                $table->string('member_relationship', 50)->default('self'); // self, spouse, child, other
                $table->string('principal_member_name', 255)->nullable();
                $table->decimal('annual_limit', 12, 2)->default(0.00);
                $table->boolean('is_unlimited')->default(true);
                $table->decimal('utilized_amount', 12, 2)->default(0.00);
                $table->date('valid_from');
                $table->date('valid_to');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['patient_id', 'is_active']);
                $table->foreign('patient_id')->references('id')->on('patients')->onDelete('restrict');
                $table->foreign('insurance_provider_id')->references('id')->on('insurance_providers')->onDelete('restrict');
                $table->foreign('insurance_plan_id')->references('id')->on('insurance_plans')->onDelete('restrict');
            });
        }

        // 5. Insurance Claims
        if (!Schema::hasTable('insurance_claims')) {
            Schema::create('insurance_claims', function (Blueprint $table) {
                $table->id();
                $table->string('claim_number', 100)->unique();
                $table->unsignedBigInteger('bill_id')->nullable();
                $table->unsignedBigInteger('pharmacy_sale_id')->nullable();
                $table->unsignedBigInteger('insurance_provider_id');
                $table->unsignedBigInteger('patient_insurance_id');
                $table->decimal('total_bill_amount', 10, 2);
                $table->decimal('patient_copay_amount', 10, 2);
                $table->decimal('claim_amount', 10, 2); // Insurer share
                $table->decimal('adjudicated_amount', 10, 2)->default(0.00); // Approved by payer
                $table->decimal('remitted_amount', 10, 2)->default(0.00); // Actual cash paid
                $table->decimal('disallowed_amount', 10, 2)->default(0.00);
                $table->decimal('disputed_amount', 10, 2)->default(0.00);
                $table->decimal('patient_transferred_amount', 10, 2)->default(0.00);
                $table->decimal('written_off_amount', 10, 2)->default(0.00);
                $table->enum('status', [
                    'draft',
                    'submitted',
                    'partially_adjudicated',
                    'adjudicated',
                    'partially_remitted',
                    'settled',
                    'disputed',
                    'rejected',
                    'cancelled'
                ])->default('draft');
                $table->date('submission_date')->nullable();
                $table->date('adjudication_date')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamps();

                $table->index('status');
                $table->foreign('bill_id')->references('id')->on('bills')->onDelete('restrict');
                $table->foreign('pharmacy_sale_id')->references('id')->on('pharmacy_sales')->onDelete('restrict');
                $table->foreign('insurance_provider_id')->references('id')->on('insurance_providers')->onDelete('restrict');
                $table->foreign('patient_insurance_id')->references('id')->on('patient_insurances')->onDelete('restrict');
            });
        }

        // 6. Insurance Claim Remittances (Actual cash payment from payer)
        if (!Schema::hasTable('insurance_claim_remittances')) {
            Schema::create('insurance_claim_remittances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('insurance_claim_id');
                $table->string('remittance_reference', 100);
                $table->date('remittance_date');
                $table->decimal('remitted_amount', 10, 2);
                $table->unsignedBigInteger('bank_account_id'); // Payment method account
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamps();

                $table->foreign('insurance_claim_id')->references('id')->on('insurance_claims')->onDelete('restrict');
                $table->foreign('bank_account_id')->references('id')->on('accounts')->onDelete('restrict');
                $table->foreign('journal_entry_id')->references('id')->on('erp_journal_entries')->onDelete('set null');
            });
        }

        // 7. Add is_insured & patient_insurance_id to bills if missing
        if (!Schema::hasColumn('bills', 'is_insured')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->boolean('is_insured')->default(false)->after('payment_method');
                $table->unsignedBigInteger('patient_insurance_id')->nullable()->after('is_insured');
                $table->decimal('patient_copay', 10, 2)->default(0.00)->after('patient_insurance_id');
                $table->decimal('insurer_share', 10, 2)->default(0.00)->after('patient_copay');

                $table->foreign('patient_insurance_id')->references('id')->on('patient_insurances')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bills', 'is_insured')) {
            Schema::table('bills', function (Blueprint $table) {
                $table->dropForeign(['patient_insurance_id']);
                $table->dropColumn(['is_insured', 'patient_insurance_id', 'patient_copay', 'insurer_share']);
            });
        }
        Schema::dropIfExists('insurance_claim_remittances');
        Schema::dropIfExists('insurance_claims');
        Schema::dropIfExists('patient_insurances');
        Schema::dropIfExists('insurance_plans');
        Schema::dropIfExists('insurance_providers');
        Schema::dropIfExists('insurance_organizations');
    }
};
