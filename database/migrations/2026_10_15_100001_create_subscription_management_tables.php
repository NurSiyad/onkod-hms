<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the Customer Subscription Management tables.
     * All tables use the `sub_` prefix to keep them clearly scoped
     * and separate from the existing HMS billing/patient tables.
     */
    public function up(): void
    {
        // ── 1. Customer Organisations ──────────────────────────────────────────
        Schema::create('sub_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');                              // Organisation name
            $table->string('contact_person')->nullable();        // Primary contact person
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('registration_number')->nullable();   // Reg / Tax / company number
            $table->enum('status', ['active', 'inactive'])->default('active');
            // Optional: link to an HMS user account for customer-facing "My Subscription" view
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
            $table->index('status');
        });

        // ── 2. Subscription Plans ──────────────────────────────────────────────
        Schema::create('sub_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('features')->nullable();               // Free-text list of features
            $table->enum('billing_period', [
                'monthly', 'quarterly', 'semi_annual', 'annual', 'custom'
            ])->default('monthly');
            $table->decimal('default_price', 15, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('is_active');
        });

        // ── 3. Customer Subscriptions ──────────────────────────────────────────
        // Each row is one subscription period.  Renewals create a NEW row
        // (preserving full history) while previous rows remain intact.
        Schema::create('sub_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('sub_customers')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('sub_plans')->restrictOnDelete();
            $table->decimal('agreed_price', 15, 2);            // Price negotiated for this period
            $table->enum('billing_period', [
                'monthly', 'quarterly', 'semi_annual', 'annual', 'custom'
            ])->default('monthly');
            $table->date('start_date');
            $table->date('expiry_date');
            // Stored status tracks Suspended only; Active/Expiring Soon/Expired are derived
            $table->enum('stored_status', ['active', 'suspended'])->default('active');
            $table->boolean('is_current')->default(true);      // Only one per customer can be current
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('renewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('renewed_at')->nullable();
            $table->timestamps();

            $table->index('customer_id');
            $table->index('plan_id');
            $table->index('is_current');
            $table->index('expiry_date');
            $table->index('stored_status');
        });

        // ── 4. Subscription Payment Records ───────────────────────────────────
        Schema::create('sub_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('sub_customers')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('sub_subscriptions')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);                  // Must be > 0 (enforced in controller)
            $table->date('payment_date');
            $table->enum('payment_method', [
                'cash', 'bank_transfer', 'cheque', 'mobile_money', 'other'
            ])->default('cash');
            $table->string('reference_number')->nullable();     // Receipt / bank reference
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();                              // created_at = audit timestamp

            $table->index('customer_id');
            $table->index('subscription_id');
            $table->index('payment_date');
        });
    }

    /**
     * Reverse the migrations.
     * Safe rollback: only drops newly created tables, never touches existing ones.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_payments');
        Schema::dropIfExists('sub_subscriptions');
        Schema::dropIfExists('sub_plans');
        Schema::dropIfExists('sub_customers');
    }
};
