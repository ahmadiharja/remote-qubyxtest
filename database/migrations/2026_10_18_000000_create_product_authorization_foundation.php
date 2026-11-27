<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->boolean('public_sync_enabled')->default(false);
            $table->timestamps();
        });

        DB::table('products')->insert([
            ['key' => 'perfectlum', 'name' => 'PerfectLum', 'active' => true, 'public_sync_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'perfectchroma', 'name' => 'PerfectChroma', 'active' => true, 'public_sync_enabled' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('users', function (Blueprint $table) {
            // Onboarding context only. Never use this field as an authorization grant.
            $table->string('registration_product', 32)->nullable();
        });

        // Existing users.id and facilities.id are INT UNSIGNED; users.facility_id is INT.
        Schema::create('product_entitlement_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('facility_id');
            $table->foreignId('product_id')->constrained('products');
            $table->string('kind', 32); // license, trial, administrator, legacy_remote_access
            $table->string('status', 16)->default('pending'); // pending, verified, rejected, revoked
            $table->string('reference_hash', 64)->nullable();
            $table->unsignedInteger('verified_by_user_id')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['facility_id', 'product_id', 'status'], 'product_sources_scope_idx');
        });

        Schema::create('facility_product_entitlements', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('facility_id');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('source_id')->constrained('product_entitlement_sources');
            $table->string('status', 16)->default('pending');
            $table->json('capabilities');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['facility_id', 'product_id'], 'facility_product_unique');
        });

        Schema::create('member_product_grants', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('facility_id');
            $table->foreignId('product_id')->constrained('products');
            $table->string('status', 16)->default('pending');
            $table->json('capabilities');
            $table->unsignedInteger('granted_by_user_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'facility_id', 'product_id'], 'member_product_unique');
            $table->index(['facility_id', 'product_id', 'status'], 'member_product_scope_idx');
        });

        Schema::create('product_authorization_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('facility_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products');
            $table->string('product_key', 32);
            $table->string('capability', 64);
            $table->string('decision', 8); // allow or deny
            $table->string('reason', 48);
            $table->timestamp('created_at');
            $table->index(['facility_id', 'product_key', 'created_at'], 'product_audits_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_authorization_audits');
        Schema::dropIfExists('member_product_grants');
        Schema::dropIfExists('facility_product_entitlements');
        Schema::dropIfExists('product_entitlement_sources');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('registration_product'));
        Schema::dropIfExists('products');
    }
};
