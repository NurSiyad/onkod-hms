<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 3 Step 1: Master Data ID Reuse Immutable Audit Log Table
 *
 * Stores an append-only, immutable historical record of all ID lifecycle events
 * (RELEASE, CLAIM, VOID) across eligible master-data entities.
 *
 * Design Guarantees:
 *  - Append-Only: Every event inserts a new row; existing events are never overwritten.
 *  - Repeated Lifecycle Support: No unique constraint on (entity_type, reusable_id),
 *    allowing infinite Release -> Claim -> Release -> Claim audit trails.
 *  - Attribution Preservation: Actor identity is stored as a frozen snapshot
 *    (actor_id, actor_name, actor_email, actor_role) without cascading foreign keys,
 *    preventing historical audit loss if a user is subsequently deactivated or deleted.
 *  - Correlation: correlation_id allows tracing paired events across distributed transactions.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('id_reuse_audit_log', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 120)->comment('Model class or morph alias of the master-data entity');
            $table->unsignedBigInteger('reusable_id')->comment('The primary-key numeric ID associated with this event');
            $table->enum('event_type', ['release', 'claim', 'void'])->comment('Lifecycle event type: release, claim, or void');

            // Actor attribution snapshot (frozen values ensure immutability without cascade hazards)
            $table->unsignedBigInteger('actor_id')->nullable()->comment('User ID of the actor performing the action');
            $table->string('actor_name', 150)->nullable()->comment('Frozen snapshot of actor full name at time of event');
            $table->string('actor_email', 150)->nullable()->comment('Frozen snapshot of actor email at time of event');
            $table->string('actor_role', 100)->nullable()->comment('Frozen snapshot of actor primary role at time of event');

            // Audit metadata and payload snapshot
            $table->string('reason', 500)->nullable()->comment('Administrative reason for release, claim, or void');
            $table->json('entity_snapshot')->nullable()->comment('Frozen JSON snapshot of entity attributes before release or on claim');
            $table->string('correlation_id', 64)->nullable()->comment('Unique correlation ID / UUID linking related transaction events');

            // Timestamps
            $table->timestamp('occurred_at')->useCurrent()->comment('Exact timestamp when the lifecycle event occurred');
            $table->timestamps();

            // Query indexes for historical auditing and traceability
            $table->index(['entity_type', 'reusable_id'], 'idx_id_reuse_audit_entity_id');
            $table->index(['entity_type', 'occurred_at'], 'idx_id_reuse_audit_entity_time');
            $table->index('correlation_id', 'idx_id_reuse_audit_correlation');
            $table->index('actor_id', 'idx_id_reuse_audit_actor');
            $table->index('event_type', 'idx_id_reuse_audit_event_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('id_reuse_audit_log');
    }
};
