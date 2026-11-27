<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('display_alert_settings', function (Blueprint $table) {
            $table->unsignedInteger('display_id')->primary();
            $table->decimal('luminance_limit', 12, 4)->nullable();
            $table->string('luminance_unit', 16)->nullable();
            $table->timestamps();
        });
        Schema::create('display_sync_states', function (Blueprint $table) {
            $table->unsignedInteger('display_id')->primary();
            $table->unsignedBigInteger('live_after');
            $table->unsignedBigInteger('history_watermark')->default(0);
            $table->integer('history_status')->nullable();
            $table->integer('threshold_status')->nullable();
            $table->integer('luminance_status')->nullable();
            $table->text('threshold_errors')->nullable();
            $table->text('luminance_evidence')->nullable();
            $table->unsignedBigInteger('luminance_watermark')->default(0);
            $table->unsignedBigInteger('transition_sequence')->default(0);
            $table->timestamps();
        });
        Schema::create('sync_notification_deliveries', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('event_key', 191);
            $table->string('status', 16);
            $table->timestamps();
        });
        // Deliberately no seeded thresholds or retrospective notifications.
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_notification_deliveries');
        Schema::dropIfExists('display_sync_states');
        Schema::dropIfExists('display_alert_settings');
    }
};
