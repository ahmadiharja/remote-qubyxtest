<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_remote_actions', function (Blueprint $table) {
            $table->unsignedBigInteger('lease_installation_id')->nullable()->after('lease_until');
            $table->char('lease_token_hash', 64)->nullable()->after('lease_installation_id');
        });
    }

    public function down(): void
    {
        Schema::table('operations_remote_actions', function (Blueprint $table) {
            $table->dropColumn(['lease_installation_id', 'lease_token_hash']);
        });
    }
};
