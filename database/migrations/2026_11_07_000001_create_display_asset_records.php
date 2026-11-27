<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Web-only metadata. No changes to native display IDs, sync or history.
        Schema::create('display_asset_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('display_id')->primary();
            $table->json('data');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('updated_by');
            $table->timestamps();
        });
        Schema::create('display_asset_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('display_id')->index();
            $table->unsignedBigInteger('actor_id');
            $table->json('before_data');
            $table->json('after_data');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_asset_changes');
        Schema::dropIfExists('display_asset_profiles');
    }
};
