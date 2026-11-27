<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_incidents', function (Blueprint $table) {
            $table->char('evidence_hash', 64)->nullable()->after('evidence_id');
        });
        Schema::create('operations_reconciliations', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->primary();
            $table->timestamp('observed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_reconciliations');
        Schema::table('operations_incidents', function (Blueprint $table) {
            $table->dropColumn('evidence_hash');
        });
    }
};
