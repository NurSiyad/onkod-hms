<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 3 Step 1: Master Data ID Reuse Pool Table
 *
 * Stores the CURRENT available ID pool for eligible master-data entities.
 * Enforces uniqueness on (entity_type, reusable_id) to prevent duplicate
 * entries for the same ID in the available pool.
 *
 * Lifecycle:
 *  - RELEASE: Inserts (entity_type, reusable_id).
 *  - CLAIM:   Row is allocated and DELETED from this table within the atomic transaction.
 *  - Re-release: If the newly created entity is subsequently deleted with 0 history,
 *                the ID is inserted again with no unique constraint conflict.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('id_reuse_pool', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 120)->comment('Model class or morph alias of the master-data entity');
            $table->unsignedBigInteger('reusable_id')->comment('The released primary-key numeric ID available for reuse');
            $table->timestamp('released_at')->useCurrent()->comment('Timestamp when the ID was released back to the pool');
            $table->timestamps();

            // Enforce that an ID can only exist ONCE in the available pool at any given time
            $table->unique(['entity_type', 'reusable_id'], 'uniq_id_reuse_pool_entity_id');

            // Index for fast allocation lookups (e.g. ORDER BY reusable_id ASC or released_at ASC)
            $table->index(['entity_type', 'released_at'], 'idx_id_reuse_pool_entity_released');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_reuse_pool');
    }
};
