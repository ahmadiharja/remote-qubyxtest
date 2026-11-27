<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('operations_id_sequences')->insert([
            'name' => 'tasks', 'next_id' => ((int) DB::table('tasks')->max('id')) + 1,
        ]);
    }

    public function down(): void
    {
        DB::table('operations_id_sequences')->where('name', 'tasks')->delete();
    }
};
