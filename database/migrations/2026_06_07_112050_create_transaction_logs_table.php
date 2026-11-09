<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->morphs('model'); // e.g. Expense, Bill, AccountTransaction
            $table->text('old_value')->nullable(); // JSON representation of old state
            $table->text('new_value')->nullable(); // JSON representation of new state
            $table->foreignId('edited_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_logs');
    }
};
