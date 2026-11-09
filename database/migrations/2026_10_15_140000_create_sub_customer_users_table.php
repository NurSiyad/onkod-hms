<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sub_customer_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('sub_customers')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['customer_id', 'user_id'], 'sub_cust_user_unique');
        });

        // Safely migrate existing single-user assignments without data loss
        if (Schema::hasTable('sub_customers') && Schema::hasColumn('sub_customers', 'user_id')) {
            $existing = DB::table('sub_customers')->whereNotNull('user_id')->get();
            $now = now();
            foreach ($existing as $c) {
                // Ensure target user still exists
                $userExists = DB::table('users')->where('id', $c->user_id)->exists();
                if ($userExists) {
                    DB::table('sub_customer_users')->insertOrIgnore([
                        'customer_id' => $c->id,
                        'user_id'     => $c->user_id,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_customer_users');
    }
};
