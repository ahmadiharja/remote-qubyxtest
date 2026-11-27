<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->index();
            $table->string('kind', 24);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('current_version')->default(1);
            $table->unsignedBigInteger('created_by');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['facility_id', 'kind', 'archived_at'], 'operations_policies_scope');
        });

        Schema::create('operations_policy_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->unsignedInteger('version');
            $table->json('definition');
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at');
            $table->unique(['policy_id', 'version']);
        });

        Schema::create('operations_policy_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id');
            $table->unsignedBigInteger('policy_id');
            $table->string('kind', 24);
            $table->string('scope_type', 24);
            $table->unsignedBigInteger('scope_id');
            $table->string('clinical_use', 32)->default('*');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->unique(['facility_id', 'kind', 'scope_type', 'scope_id', 'clinical_use'], 'operations_assignment_target');
            $table->index(['policy_id', 'scope_type', 'scope_id'], 'operations_assignment_policy');
        });

        Schema::create('operations_display_uses', function (Blueprint $table) {
            $table->unsignedBigInteger('display_id')->primary();
            $table->unsignedBigInteger('facility_id')->index();
            $table->string('clinical_use', 32);
            $table->unsignedBigInteger('selected_by');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_display_uses');
        Schema::dropIfExists('operations_policy_assignments');
        Schema::dropIfExists('operations_policy_revisions');
        Schema::dropIfExists('operations_policies');
    }
};
