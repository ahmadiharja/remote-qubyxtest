<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'facility_id')) {
            DB::statement('ALTER TABLE `users` MODIFY `facility_id` INT NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'facility_id')) {
            return;
        }

        $ids = DB::table('users')->whereNotNull('facility_id');
        if ($ids->min('facility_id') < -32768 || $ids->max('facility_id') > 32767) {
            throw new RuntimeException('Cannot shrink users.facility_id while values exceed SMALLINT range.');
        }

        DB::statement('ALTER TABLE `users` MODIFY `facility_id` SMALLINT NULL DEFAULT NULL');
    }
};
