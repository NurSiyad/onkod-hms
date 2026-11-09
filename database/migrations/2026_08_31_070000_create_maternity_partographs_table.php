<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('maternity_partographs')) {
            Schema::create('maternity_partographs', function (Blueprint $table) {
                $table->id();
                $table->string('partograph_number')->unique();
                $table->foreignId('maternity_id')->nullable()->constrained('maternities')->onDelete('cascade');
                $table->foreignId('patient_id')->constrained('patients')->onDelete('restrict');
                $table->foreignId('admission_id')->nullable()->constrained('admissions')->onDelete('set null');
                $table->foreignId('doctor_id')->nullable()->constrained('staff')->onDelete('set null');
                $table->foreignId('midwife_id')->nullable()->constrained('staff')->onDelete('set null');
                
                $table->dateTime('start_time')->comment('Time active labour monitoring started');
                $table->dateTime('rupture_of_membranes_time')->nullable();
                $table->decimal('initial_cervix_dilation', 4, 1)->default(4.0);
                $table->enum('status', ['in_progress', 'completed', 'delivered', 'emergency_cesarean', 'transferred', 'cancelled'])->default('in_progress');
                $table->text('clinical_notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('maternity_partograph_observations')) {
            Schema::create('maternity_partograph_observations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partograph_id')->constrained('maternity_partographs')->onDelete('cascade');
                $table->dateTime('recorded_at');
                
                // Fetal Condition
                $table->unsignedSmallInteger('fetal_heart_rate')->nullable()->comment('Beats per min, normal 120-160');
                $table->string('amniotic_fluid', 20)->nullable()->comment('I=Intact, C=Clear, M=Meconium, B=Blood, A=Absent');
                $table->string('moulding', 20)->nullable()->comment('0=None, +=Sutures apposed, ++=Overlap reducible, +++=Overlap irreducible');
                
                // Labour Progress
                $table->decimal('cervix_dilation', 4, 1)->nullable()->comment('Cervical dilation in cm (0-10)');
                $table->unsignedSmallInteger('fetal_head_descent')->nullable()->comment('Fifths of head palpable above pelvic brim (5/5 to 0/5)');
                $table->unsignedSmallInteger('contractions_count')->nullable()->comment('Contractions per 10 minutes (1-5)');
                $table->enum('contractions_duration', ['mild', 'moderate', 'strong'])->nullable()->comment('mild <20s, moderate 20-40s, strong >40s');
                $table->unsignedSmallInteger('contractions_intensity_seconds')->nullable();
                
                // Maternal Condition
                $table->unsignedSmallInteger('pulse')->nullable()->comment('Maternal pulse rate bpm');
                $table->unsignedSmallInteger('systolic_bp')->nullable();
                $table->unsignedSmallInteger('diastolic_bp')->nullable();
                $table->decimal('temperature', 4, 2)->nullable()->comment('Maternal temp in Celsius');
                $table->string('urine_protein', 20)->nullable();
                $table->string('urine_glucose', 20)->nullable();
                $table->string('urine_acetone', 20)->nullable();
                $table->unsignedSmallInteger('urine_volume_ml')->nullable();
                
                // Interventions & Medication
                $table->decimal('oxytocin_units', 5, 2)->nullable();
                $table->unsignedSmallInteger('oxytocin_drops_per_min')->nullable();
                $table->string('iv_fluids')->nullable();
                $table->text('drugs_given')->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('staff')->onDelete('set null');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maternity_partograph_observations');
        Schema::dropIfExists('maternity_partographs');
    }
};
