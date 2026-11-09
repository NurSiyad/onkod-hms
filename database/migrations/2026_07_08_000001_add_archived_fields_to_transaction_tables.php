<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $tables = [
        'appointments',
        'bills',
        'expenses',
        'pharmacy_sales',
        'lab_reports',
        'radiology_requests',
        'admissions',
        'vital_signs',
        'erp_journal_entries'
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (!Schema::hasColumn($table->getTable(), 'is_archived')) {
                        $table->boolean('is_archived')->default(false)->index();
                    }
                    if (!Schema::hasColumn($table->getTable(), 'archived_at')) {
                        $table->timestamp('archived_at')->nullable();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (Schema::hasColumn($table->getTable(), 'is_archived')) {
                        $table->dropColumn('is_archived');
                    }
                    if (Schema::hasColumn($table->getTable(), 'archived_at')) {
                        $table->dropColumn('archived_at');
                    }
                });
            }
        }
    }
};
