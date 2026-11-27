<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('native_task_deliveries', function (Blueprint $table) {
            // Execution evidence survives a later stop-only delivery revision.
            // observed_at still describes receipt of the current revision.
            $table->unsignedBigInteger('last_observed_lastrun')->default(0);
            $table->timestamp('execution_observed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('native_task_deliveries', fn (Blueprint $table) =>
            $table->dropColumn(['last_observed_lastrun', 'execution_observed_at']));
    }
};
