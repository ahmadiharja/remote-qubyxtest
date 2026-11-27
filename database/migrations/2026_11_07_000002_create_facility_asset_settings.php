<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('facility_asset_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('facility_id')->primary();
            $table->string('currency', 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('facility_asset_settings'); }
};
