<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_native_schedule_targets', function (Blueprint $table) {
            $table->boolean('paused_disabled')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('operations_native_schedule_targets', function (Blueprint $table) {
            $table->dropColumn('paused_disabled');
        });
    }
};
