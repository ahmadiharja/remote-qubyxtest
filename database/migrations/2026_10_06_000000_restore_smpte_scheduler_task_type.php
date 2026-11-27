<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('task_types')->where('key', 'sur')->exists()) {
            DB::table('task_types')->insert([
                'key' => 'sur',
                'title' => 'SMPTE US Rad',
                // CALTASKS transmits the string key. No verified legacy numeric mapping exists.
                'client_id' => -1,
                'ord' => 12,
                'status' => 1,
            ]);
        }
    }

    public function down(): void
    {
        if (!DB::table('tasks')->where('type', 'sur')->exists()) {
            DB::table('task_types')->where('key', 'sur')->where('client_id', -1)->delete();
        }
    }
};
