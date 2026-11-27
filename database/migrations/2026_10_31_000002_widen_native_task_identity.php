<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Native IDs share the 32-bit range of client_id; the old duplicate
        // taskId column was narrower and could reject an otherwise valid sync.
        Schema::table('tasks', fn (Blueprint $table) => $table->unsignedInteger('taskId')->nullable()->default(0)->change());
    }

    public function down(): void
    {
        // Retain the wider identity range: narrowing could truncate saved IDs.
    }
};
