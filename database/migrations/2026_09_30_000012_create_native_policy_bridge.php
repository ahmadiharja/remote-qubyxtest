<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->boolean('native_mode')->default(false)->index();
        });
        Schema::create('operations_native_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id');
            $table->string('kind', 24);
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->unsignedInteger('policy_version')->nullable();
            $table->unsignedBigInteger('assignment_id')->nullable();
            $table->char('desired_hash', 64)->nullable();
            $table->string('state', 40);
            $table->string('reason', 240)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->timestamps();
            $table->unique(['workstation_id', 'kind'], 'operations_native_target_slot');
        });

        Schema::create('operations_native_keys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workstation_id');
            $table->string('kind', 24);
            $table->string('name', 100);
            $table->boolean('baseline_exists');
            $table->text('baseline_value')->nullable();
            $table->text('owned_value');
            $table->text('observed_value')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->timestamps();
            $table->unique(['workstation_id', 'name'], 'operations_native_owned_key');
        });

        Schema::create('operations_native_schedule_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id');
            $table->unsignedBigInteger('display_id');
            $table->unsignedBigInteger('policy_id');
            $table->unsignedInteger('policy_version');
            $table->unsignedBigInteger('task_id')->nullable();
            $table->string('state', 40);
            $table->string('reason', 240)->nullable();
            $table->timestamps();
            $table->unique(['workstation_id', 'display_id'], 'operations_native_cal_schedule_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_native_schedule_targets');
        Schema::dropIfExists('operations_native_keys');
        Schema::dropIfExists('operations_native_targets');
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->dropColumn('native_mode');
        });
    }
};
