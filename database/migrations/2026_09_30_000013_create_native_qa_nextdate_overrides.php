<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_native_qa_nextdate_overrides', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id')->unique();
            $table->unsignedBigInteger('facility_id')->index();
            $table->unsignedBigInteger('workstation_id');
            $table->unsignedBigInteger('policy_id');
            $table->unsignedInteger('policy_version');
            $table->unsignedBigInteger('requested_nextdate');
            $table->string('state', 24);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_native_qa_nextdate_overrides');
    }
};
