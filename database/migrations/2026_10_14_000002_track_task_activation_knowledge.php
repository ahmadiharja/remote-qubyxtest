<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->boolean('activation_known')->default(true));
        // Historical client-origin records have no evidence that the activation
        // flag was transmitted. Preserve their data without assuming enabled.
        DB::table('tasks')->where('client_id', '>', 0)->whereNull('user_id')
            ->whereNotIn('id', DB::table('native_task_deliveries')->select('task_id'))
            ->update(['activation_known' => false]);
    }

    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn('activation_known'));
    }
};
