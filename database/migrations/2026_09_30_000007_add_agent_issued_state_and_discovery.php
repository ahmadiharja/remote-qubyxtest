<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('operations_id_sequences')->insert([
            'name' => 'displays', 'next_id' => ((int) DB::table('displays')->max('id')) + 1,
        ]);
        Schema::create('operations_issued_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installation_id');
            $table->unsignedInteger('revision');
            $table->char('hash', 64);
            $table->timestamp('issued_at');
            $table->unique(['installation_id', 'revision'], 'operations_issued_revision');
        });
        Schema::create('operations_issued_policy_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installation_id');
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('display_id');
            $table->string('kind', 24);
            $table->unsignedBigInteger('policy_id');
            $table->unsignedInteger('policy_version');
            $table->unique(['installation_id', 'revision', 'display_id', 'kind'], 'operations_issued_target');
            $table->index(['installation_id', 'display_id', 'kind', 'policy_id', 'policy_version'], 'operations_issued_result_auth');
        });
        Schema::create('operations_agent_display_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workstation_id');
            $table->string('device_key', 120);
            $table->unsignedBigInteger('display_id')->unique();
            $table->boolean('internal_sensor')->nullable();
            $table->timestamp('last_seen_at');
            $table->timestamps();
            $table->unique(['workstation_id', 'device_key'], 'operations_device_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_agent_display_mappings');
        Schema::dropIfExists('operations_issued_policy_targets');
        Schema::dropIfExists('operations_issued_states');
        DB::table('operations_id_sequences')->where('name', 'displays')->delete();
    }
};
