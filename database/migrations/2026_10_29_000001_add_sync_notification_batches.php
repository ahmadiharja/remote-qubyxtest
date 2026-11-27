<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sync_notification_batches', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->unsignedInteger('workstation_id')->index();
            $table->unsignedInteger('facility_id');
            $table->unsignedInteger('open_key')->nullable()->unique();
            $table->string('status', 24)->default('pending');
            $table->unsignedBigInteger('ready_at');
            $table->unsignedBigInteger('not_after');
            $table->string('lease_owner', 36)->nullable();
            $table->unsignedBigInteger('lease_until')->nullable();
            $table->unsignedInteger('messages_sent')->default(0);
            $table->unsignedInteger('messages_failed')->default(0);
            $table->timestamps();
            $table->index(['status', 'ready_at']);
        });
        Schema::create('sync_notification_items', function (Blueprint $table) {
            $table->string('event_key', 191)->primary();
            $table->string('batch_id', 36)->index();
            $table->unsignedInteger('display_id');
            $table->unsignedInteger('history_id')->nullable();
            $table->string('kind', 16);
            $table->text('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_notification_items');
        Schema::dropIfExists('sync_notification_batches');
    }
};
