<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item 10: Add birth_order and birth_condition to maternity_newborns.
 * Item 11: Add episiotomy_repair_status to maternity_deliveries.
 *
 * Safe additive migration — no existing columns are modified.
 * Existing records will receive the column default values.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Item 10: Newborn birth order and condition ────────────────────────────
        if (Schema::hasTable('maternity_newborns')) {
            Schema::table('maternity_newborns', function (Blueprint $table) {
                if (!Schema::hasColumn('maternity_newborns', 'birth_order')) {
                    $table->tinyInteger('birth_order')->unsigned()->default(1)->after('baby_name')
                          ->comment('Birth order for multiple births: 1 = first born, 2 = second, etc.');
                }
                if (!Schema::hasColumn('maternity_newborns', 'birth_condition')) {
                    $table->string('birth_condition', 50)->default('Alive-Healthy')->after('birth_order')
                          ->comment('Clinical condition at birth: Alive-Healthy, Alive-Distressed, Stillbirth, etc.');
                }
                if (!Schema::hasColumn('maternity_newborns', 'birth_condition_other')) {
                    $table->string('birth_condition_other', 255)->nullable()->after('birth_condition')
                          ->comment('Free-text detail when birth_condition is "Other".');
                }
            });
        }

        // ── Item 11: Delivery episiotomy repair status ────────────────────────────
        if (Schema::hasTable('maternity_deliveries')) {
            Schema::table('maternity_deliveries', function (Blueprint $table) {
                if (!Schema::hasColumn('maternity_deliveries', 'episiotomy_repair_status')) {
                    $table->string('episiotomy_repair_status', 50)->nullable()->after('episiotomy')
                          ->comment('Repair status when episiotomy was performed: Repaired, Not Repaired, Referred, etc.');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('maternity_newborns')) {
            Schema::table('maternity_newborns', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('maternity_newborns', 'birth_condition_other')) {
                    $cols[] = 'birth_condition_other';
                }
                if (Schema::hasColumn('maternity_newborns', 'birth_condition')) {
                    $cols[] = 'birth_condition';
                }
                if (Schema::hasColumn('maternity_newborns', 'birth_order')) {
                    $cols[] = 'birth_order';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('maternity_deliveries')) {
            Schema::table('maternity_deliveries', function (Blueprint $table) {
                if (Schema::hasColumn('maternity_deliveries', 'episiotomy_repair_status')) {
                    $table->dropColumn('episiotomy_repair_status');
                }
            });
        }
    }
};
