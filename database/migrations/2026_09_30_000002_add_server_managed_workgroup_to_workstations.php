<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workstations') && !Schema::hasColumn('workstations', 'workgroup_managed_by_server')) {
            Schema::table('workstations', function (Blueprint $table) {
                $table->boolean('workgroup_managed_by_server')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workstations') && Schema::hasColumn('workstations', 'workgroup_managed_by_server')) {
            Schema::table('workstations', function (Blueprint $table) {
                $table->dropColumn('workgroup_managed_by_server');
            });
        }
    }
};
