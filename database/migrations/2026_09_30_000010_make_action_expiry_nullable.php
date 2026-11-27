<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_remote_actions', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Historical legacy rows have no delivery deadline. A rollback needs
        // a non-null value for the old schema, without rewriting their state.
        DB::table('operations_remote_actions')->whereNull('expires_at')->update(['expires_at' => now()]);
        Schema::table('operations_remote_actions', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable(false)->change();
        });
    }
};
