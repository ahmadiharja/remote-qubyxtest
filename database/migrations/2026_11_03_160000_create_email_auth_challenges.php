<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_auth_challenges', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('purpose', 16);
            $table->string('product', 24)->nullable();
            $table->string('email_key', 64)->index();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('session_hash', 64)->index();
            $table->string('code_hash', 64)->nullable();
            $table->text('payload')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_auth_challenges');
    }
};
