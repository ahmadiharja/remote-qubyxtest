<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->boolean('managed_default')->default(false);
            // NULL values may repeat, but an active default occupies its kind.
            // Derive this from the actual row so direct writes cannot bypass it.
            $table->string('active_managed_kind', 24)->nullable()
                ->virtualAs('CASE WHEN managed_default = 1 AND archived_at IS NULL THEN kind ELSE NULL END');
            $table->unique('active_managed_kind', 'operations_one_active_managed_kind');
        });
    }

    public function down(): void
    {
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->dropUnique('operations_one_active_managed_kind');
            $table->dropColumn(['active_managed_kind', 'managed_default']);
        });
    }
};
