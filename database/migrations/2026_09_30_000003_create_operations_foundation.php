<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('source', 64);
            $table->string('event_type', 64);
            $table->string('subject_type', 64);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('summary', 240);
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['facility_id', 'occurred_at'], 'operations_events_facility_time');
            $table->index(['subject_type', 'subject_id'], 'operations_events_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_events');
    }
};
