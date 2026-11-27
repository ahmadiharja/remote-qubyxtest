<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_agent_installations', function (Blueprint $table) {
            $table->id();
            $table->uuid('installation_uuid')->unique();
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id')->index();
            $table->char('token_hash', 64)->unique();
            $table->string('version', 80)->nullable();
            $table->json('capabilities')->nullable();
            $table->json('inventory')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedInteger('desired_revision')->default(0);
            $table->char('desired_hash', 64)->nullable();
            $table->json('desired_payload')->nullable();
            $table->unsignedInteger('issued_revision')->default(0);
            $table->unsignedInteger('observed_revision')->default(0);
            $table->char('observed_hash', 64)->nullable();
            $table->json('policy_ack')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('operations_enrollment_grants', function (Blueprint $table) {
            $table->id();
            $table->char('grant_hash', 64)->unique();
            $table->unsignedBigInteger('facility_id');
            $table->unsignedBigInteger('workgroup_id');
            $table->unsignedBigInteger('workstation_id')->nullable();
            $table->string('proposed_name', 120)->nullable();
            $table->unsignedBigInteger('issued_by');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['facility_id', 'expires_at']);
        });

        Schema::create('operations_remote_actions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id')->index();
            $table->unsignedBigInteger('display_id')->nullable();
            $table->string('action_type', 40);
            $table->string('idempotency_key', 80);
            $table->char('payload_hash', 64);
            $table->json('payload');
            $table->string('transport', 20);
            $table->string('state', 32);
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('legacy_task_id')->nullable();
            $table->boolean('cancel_requested')->default(false);
            $table->unsignedTinyInteger('delivery_attempts')->default(0);
            $table->timestamp('lease_until')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['facility_id', 'idempotency_key'], 'operations_action_idempotency');
            $table->index(['workstation_id', 'state', 'expires_at'], 'operations_action_delivery');
        });

        Schema::create('operations_action_transitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('action_id')->index();
            $table->string('state', 32);
            $table->string('source', 24);
            $table->string('note', 240)->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('operations_agent_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installation_id');
            $table->string('result_id', 80);
            $table->char('payload_hash', 64);
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id');
            $table->unsignedBigInteger('display_id')->index();
            $table->string('kind', 24);
            $table->string('test_key', 64)->nullable();
            $table->string('result', 24);
            $table->decimal('measured_value', 14, 4)->nullable();
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->unsignedInteger('policy_version')->nullable();
            $table->timestamp('observed_at');
            $table->timestamp('received_at');
            $table->unique(['installation_id', 'result_id'], 'operations_result_idempotency');
            $table->index(['display_id', 'kind', 'observed_at'], 'operations_result_display_time');
        });

        Schema::create('operations_incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->index();
            $table->string('kind', 40);
            $table->string('severity', 16);
            $table->string('subject_type', 32);
            $table->unsignedBigInteger('subject_id');
            $table->char('fingerprint', 64)->unique();
            $table->string('state', 20)->default('open');
            $table->string('summary', 240);
            $table->string('evidence_type', 32)->nullable();
            $table->unsignedBigInteger('evidence_id')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->unsignedBigInteger('acknowledged_by')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('acknowledgement_note')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
            $table->index(['facility_id', 'state', 'last_seen_at'], 'operations_incident_scope_state');
        });

        Schema::create('operations_widget_preferences', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->json('widgets');
            $table->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        foreach (['operations_widget_preferences', 'operations_incidents', 'operations_agent_results', 'operations_action_transitions', 'operations_remote_actions', 'operations_enrollment_grants', 'operations_agent_installations'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
