<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('task_types')->where('key', 'tqq')->exists()) {
            DB::table('task_types')->insert([
                'key'=>'tqq', 'title'=>'TG18-QC QA Test',
                // Native CALTASKS uses the advertised string key; no numeric ID is assumed.
                'client_id'=>-1, 'ord'=>13, 'status'=>1,
            ]);
        }
    }

    public function down(): void
    {
        if (!DB::table('tasks')->where('type', 'tqq')->exists()) {
            DB::table('task_types')->where('key','tqq')->where('client_id',-1)->delete();
        }
    }
};
