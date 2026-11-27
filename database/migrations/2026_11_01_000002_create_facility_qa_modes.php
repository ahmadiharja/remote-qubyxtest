<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('operations_qa_modes', function (Blueprint $t) {
            $t->unsignedBigInteger('facility_id')->primary();
            $t->string('mode', 16)->default('classic');
            $t->unsignedInteger('version')->default(0);
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->timestamps();
        });
        Schema::create('operations_qa_mode_tasks', function (Blueprint $t) {
            $t->unsignedBigInteger('task_id')->primary();
            $t->unsignedBigInteger('facility_id')->index();
            $t->unsignedBigInteger('workstation_id')->index();
            $t->longText('snapshot');
            $t->boolean('requires_ack')->default(false);
            $t->timestamp('paused_at');
            $t->timestamp('resumed_at')->nullable();
        });
        // No backfill: existing facilities default to Classic without altering their data.
    }
    public function down(): void {
        Schema::dropIfExists('operations_qa_mode_tasks');
        Schema::dropIfExists('operations_qa_modes');
    }
};
