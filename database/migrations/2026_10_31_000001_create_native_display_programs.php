<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_native_programs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('facility_id')->index();
            $t->string('name', 120); $t->text('description')->nullable();
            $t->unsignedInteger('latest_version')->default(0);
            $t->unsignedBigInteger('created_by'); $t->timestamps();
        });
        Schema::create('operations_native_program_revisions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('program_id'); $t->unsignedInteger('version');
            $t->json('definition'); $t->unsignedBigInteger('created_by'); $t->timestamp('created_at');
            $t->unique(['program_id', 'version'], 'native_program_revision');
        });
        Schema::create('operations_native_program_assignments', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('facility_id')->index();
            $t->string('scope_type', 24); $t->unsignedBigInteger('scope_id'); $t->string('clinical_use', 32)->default('*');
            $t->unsignedBigInteger('program_id'); $t->unsignedInteger('version');
            $t->unsignedBigInteger('created_by'); $t->timestamps();
            $t->unique(['facility_id', 'scope_type', 'scope_id', 'clinical_use'], 'native_program_scope');
        });
        Schema::create('operations_native_program_targets', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('facility_id')->index();
            $t->unsignedBigInteger('workstation_id')->index(); $t->unsignedBigInteger('display_id');
            $t->string('task_type', 12); $t->unsignedBigInteger('program_id'); $t->unsignedInteger('version');
            $t->unsignedBigInteger('assignment_id'); $t->string('desired_hash', 64);
            $t->unsignedBigInteger('task_id')->nullable()->index();
            $t->string('state', 32); $t->string('reason', 240);
            $t->timestamp('sent_at')->nullable(); $t->timestamps();
            $t->unique(['display_id', 'task_type'], 'native_program_display_task');
        });
    }

    public function down(): void
    {
        // Does not restore preferences or retract native work already delivered.
        Schema::dropIfExists('operations_native_program_targets');
        Schema::dropIfExists('operations_native_program_assignments');
        Schema::dropIfExists('operations_native_program_revisions');
        Schema::dropIfExists('operations_native_programs');
    }
};
