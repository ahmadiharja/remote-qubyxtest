<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_id_sequences', function (Blueprint $table) {
            $table->string('name', 40)->primary();
            $table->unsignedBigInteger('next_id');
        });
        DB::table('operations_id_sequences')->insert([
            'name' => 'workstations', 'next_id' => ((int) DB::table('workstations')->max('id')) + 1,
        ]);
        Schema::table('operations_agent_results', function (Blueprint $table) {
            $table->index(['display_id', 'kind', 'test_key', 'observed_at'], 'operations_result_latest_test');
        });
    }

    public function down(): void
    {
        Schema::table('operations_agent_results', function (Blueprint $table) {
            $table->dropIndex('operations_result_latest_test');
        });
        Schema::dropIfExists('operations_id_sequences');
    }
};
