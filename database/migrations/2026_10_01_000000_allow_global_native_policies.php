<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NULL identifies a reusable, super-admin-owned native policy. Existing
        // rows retain their Facility ownership and permissions.
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->nullable()->change();
        });
        Schema::table('operations_events', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Refuse to silently assign global policies or audit events to a
        // random Facility during rollback.
        if (\Illuminate\Support\Facades\DB::table('operations_policies')->whereNull('facility_id')->exists()
            || \Illuminate\Support\Facades\DB::table('operations_events')->whereNull('facility_id')->exists()) {
            throw new \RuntimeException('Remove global policies and events before rolling back this migration.');
        }
        Schema::table('operations_events', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->nullable(false)->change();
        });
        Schema::table('operations_policies', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->nullable(false)->change();
        });
    }
};
