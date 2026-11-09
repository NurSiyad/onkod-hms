<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Maternities / Pregnancy Records ──────────────────────────────
        if (!Schema::hasTable('maternities')) {
            Schema::create('maternities', function (Blueprint $table) {
                $table->id();
                $table->string('maternity_number')->unique();
                $table->foreignId('patient_id')->constrained('patients')->onDelete('restrict');
                $table->foreignId('admission_id')->nullable()->constrained('admissions')->onDelete('set null');
                
                // Obstetric history
                $table->unsignedSmallInteger('gravida')->default(1)->comment('Total number of pregnancies');
                $table->unsignedSmallInteger('para')->default(0)->comment('Number of viable births');
                $table->unsignedSmallInteger('abortions')->default(0)->comment('Number of miscarriages/abortions');
                $table->unsignedSmallInteger('living_children')->default(0);
                
                // Current Pregnancy Details
                $table->date('lmp')->nullable()->comment('Last Menstrual Period');
                $table->date('edd')->nullable()->comment('Estimated Date of Delivery');
                $table->decimal('gestational_age_weeks', 4, 1)->nullable();
                $table->string('blood_group', 10)->nullable();
                
                // Clinical Care Team
                $table->foreignId('attending_doctor_id')->nullable()->constrained('staff')->onDelete('set null');
                $table->foreignId('attending_midwife_id')->nullable()->constrained('staff')->onDelete('set null');
                
                // Risk Assessment
                $table->enum('risk_level', ['low', 'moderate', 'high'])->default('low');
                $table->text('risk_factors')->nullable();
                $table->text('notes')->nullable();
                
                // Status
                $table->enum('status', ['active', 'delivered', 'aborted', 'transferred', 'closed'])->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
            });
        }

        // ── 2. Antenatal Care (ANC) Visits ─────────────────────────────────
        if (!Schema::hasTable('maternity_anc_visits')) {
            Schema::create('maternity_anc_visits', function (Blueprint $table) {
                $table->id();
                $table->string('visit_number')->unique();
                $table->foreignId('maternity_id')->constrained('maternities')->onDelete('cascade');
                $table->foreignId('patient_id')->constrained('patients')->onDelete('restrict');
                $table->date('visit_date');
                $table->decimal('gestational_age_weeks', 4, 1)->nullable();
                
                // Vitals & Clinical Measurements
                $table->decimal('weight', 5, 2)->nullable()->comment('Weight in kg');
                $table->unsignedSmallInteger('systolic_bp')->nullable();
                $table->unsignedSmallInteger('diastolic_bp')->nullable();
                $table->decimal('fundal_height', 4, 1)->nullable()->comment('Fundal height in cm');
                $table->unsignedSmallInteger('fetal_heart_rate')->nullable()->comment('FHR in bpm');
                $table->string('fetal_movement')->nullable();
                $table->string('fetal_presentation')->nullable();
                
                // Lab checks
                $table->string('urine_protein', 20)->nullable();
                $table->string('urine_sugar', 20)->nullable();
                $table->decimal('hemoglobin', 4, 1)->nullable()->comment('Hb in g/dL');
                
                // Next Appointment & Staff
                $table->date('next_visit_date')->nullable();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->onDelete('set null')->comment('Doctor or Nurse');
                $table->foreignId('midwife_id')->nullable()->constrained('staff')->onDelete('set null')->comment('Midwife');
                
                // Notes & Treatment
                $table->text('clinical_notes')->nullable();
                $table->text('treatment_prescribed')->nullable();
                
                // Billing linkage
                $table->decimal('charges', 10, 2)->default(0.00);
                $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
                $table->enum('payment_status', ['unpaid', 'paid', 'exempt'])->default('unpaid');
                
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
            });
        }

        // ── 3. Labour & Delivery Records ────────────────────────────────────
        if (!Schema::hasTable('maternity_deliveries')) {
            Schema::create('maternity_deliveries', function (Blueprint $table) {
                $table->id();
                $table->string('delivery_number')->unique();
                $table->foreignId('maternity_id')->constrained('maternities')->onDelete('cascade');
                $table->foreignId('patient_id')->constrained('patients')->onDelete('restrict');
                $table->foreignId('admission_id')->nullable()->constrained('admissions')->onDelete('set null');
                
                $table->dateTime('labour_start_time')->nullable();
                $table->dateTime('delivery_date');
                $table->string('delivery_type', 100)->default('Normal Vaginal Delivery');
                
                // Delivery Team
                $table->foreignId('attending_doctor_id')->nullable()->constrained('staff')->onDelete('set null');
                $table->foreignId('attending_midwife_id')->nullable()->constrained('staff')->onDelete('set null');
                $table->foreignId('anesthetist_id')->nullable()->constrained('staff')->onDelete('set null');
                
                // Procedure Details
                $table->boolean('episiotomy')->default(false);
                $table->string('perineal_tear', 50)->nullable()->default('None');
                $table->decimal('blood_loss_ml', 6, 1)->nullable();
                $table->string('placenta_delivery_mode', 50)->nullable()->default('Spontaneous');
                $table->boolean('placenta_complete')->default(true);
                
                $table->text('complications')->nullable();
                $table->text('notes')->nullable();
                $table->enum('delivery_status', ['successful', 'complicated', 'referred'])->default('successful');
                
                // Billing linkage
                $table->decimal('charges', 10, 2)->default(0.00);
                $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
                
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
            });
        }

        // ── 4. Newborn Records ──────────────────────────────────────────────
        if (!Schema::hasTable('maternity_newborns')) {
            Schema::create('maternity_newborns', function (Blueprint $table) {
                $table->id();
                $table->string('newborn_number')->unique();
                $table->foreignId('delivery_id')->constrained('maternity_deliveries')->onDelete('cascade');
                $table->foreignId('maternity_id')->constrained('maternities')->onDelete('cascade');
                $table->foreignId('mother_id')->constrained('patients')->onDelete('restrict');
                $table->foreignId('patient_id')->nullable()->constrained('patients')->onDelete('set null')->comment('Official Hospital Patient ID if registered');
                
                $table->string('baby_name')->nullable();
                $table->enum('gender', ['male', 'female', 'other'])->default('male');
                $table->dateTime('birth_date_time');
                $table->decimal('birth_weight_kg', 4, 2)->nullable()->comment('Weight in kg');
                $table->decimal('birth_length_cm', 4, 1)->nullable()->comment('Length in cm');
                $table->decimal('head_circumference_cm', 4, 1)->nullable()->comment('Head circ in cm');
                
                // APGAR Scores
                $table->unsignedTinyInteger('apgar_score_1min')->nullable();
                $table->unsignedTinyInteger('apgar_score_5min')->nullable();
                $table->unsignedTinyInteger('apgar_score_10min')->nullable();
                $table->decimal('gestational_age_at_birth', 4, 1)->nullable();
                
                $table->string('cry_status', 50)->nullable()->default('Immediate Vigorous');
                $table->boolean('resuscitation_done')->default(false);
                $table->text('birth_defects')->nullable();
                $table->string('vaccines_given')->nullable()->comment('e.g. BCG, OPV-0, Vitamin K');
                $table->text('clinical_notes')->nullable();
                $table->enum('health_status', ['healthy', 'in_nicu', 'under_observation', 'critical', 'deceased'])->default('healthy');
                
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
            });
        }

        // ── 5. Seed Permissions for Maternal & Child Module ──────────────────
        $now = now();
        $permissions = [
            ['module' => 'Maternity', 'action' => 'View',              'slug' => 'maternity.view',     'description' => 'View Maternal & Child module, dashboard, and pregnancy records.'],
            ['module' => 'Maternity', 'action' => 'Create',            'slug' => 'maternity.create',   'description' => 'Register mothers and create maternity/pregnancy records.'],
            ['module' => 'Maternity', 'action' => 'Edit',              'slug' => 'maternity.edit',     'description' => 'Edit pregnancy records and update maternal details.'],
            ['module' => 'Maternity', 'action' => 'Delete',            'slug' => 'maternity.delete',   'description' => 'Delete maternity, ANC, delivery, or newborn records.'],
            ['module' => 'Maternity', 'action' => 'Antenatal Care',    'slug' => 'maternity.anc',      'description' => 'Manage Antenatal Care (ANC) visits and observations.'],
            ['module' => 'Maternity', 'action' => 'Labour & Delivery', 'slug' => 'maternity.delivery', 'description' => 'Record and manage labour, delivery, and midwife delivery notes.'],
            ['module' => 'Maternity', 'action' => 'Newborn Registry',  'slug' => 'maternity.newborn',  'description' => 'Register newborn babies, birth metrics, and patient creation.'],
            ['module' => 'Maternity', 'action' => 'Reports',           'slug' => 'maternity.reports',  'description' => 'Access and export maternal and newborn clinical reports.'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maternity_newborns');
        Schema::dropIfExists('maternity_deliveries');
        Schema::dropIfExists('maternity_anc_visits');
        Schema::dropIfExists('maternities');

        DB::table('permissions')->where('module', 'Maternity')->delete();
    }
};
