<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('release_welcome_dismissals', function (Blueprint $table) {
            $table->id();
            // Existing installations use different integer widths for users.id.
            $table->unsignedBigInteger('user_id');
            $table->string('release_id', 120);
            $table->timestamp('dismissed_at');
            $table->unique(['user_id', 'release_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_welcome_dismissals');
    }
};
