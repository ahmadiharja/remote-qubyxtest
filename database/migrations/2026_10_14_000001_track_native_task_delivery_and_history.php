<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Receipts deliberately survive task deletion: old client echoes must
        // still receive a tombstone, including after a lost delete response.
        Schema::create('native_task_deliveries', function (Blueprint $table) {
            $table->unsignedInteger('task_id')->primary();
            $table->integer('display_id')->index();
            $table->integer('workstation_id')->index();
            $table->unsignedInteger('revision')->default(1);
            $table->string('fingerprint', 64);
            $table->text('payload');
            $table->text('superseded_next_runs');
            $table->boolean('deleted')->default(false);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('observed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('native_history_task_links', function (Blueprint $table) {
            $table->unsignedInteger('history_id')->primary();
            $table->unsignedInteger('task_id')->nullable()->index();
            $table->integer('display_id')->index();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('native_history_task_links');
        Schema::dropIfExists('native_task_deliveries');
    }
};
