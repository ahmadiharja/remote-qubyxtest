<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if(!Schema::hasTable('installation_admins')) Schema::create('installation_admins',function(Blueprint $t){$t->id();$t->string('name',100);$t->string('email',150)->unique();$t->string('password');$t->boolean('active')->default(true);$t->timestamps();});
  Schema::create('remote_admin_settings',function(Blueprint $t){$t->unsignedInteger('id')->primary();$t->longText('payload');$t->unsignedInteger('revision')->default(1);$t->timestamps();});
  Schema::create('remote_admin_audits',function(Blueprint $t){$t->id();$t->unsignedBigInteger('admin_id')->nullable();$t->string('action',80);$t->text('details')->nullable();$t->timestamp('created_at')->nullable();});
  Schema::create('remote_login_codes',function(Blueprint $t){$t->string('id',64)->primary();$t->unsignedBigInteger('user_id')->nullable()->index();$t->string('session_hash',64);$t->string('code_hash',64);$t->unsignedTinyInteger('attempts')->default(0);$t->timestamp('expires_at')->index();$t->timestamp('consumed_at')->nullable();$t->timestamp('created_at');});
 }
 public function down(): void {Schema::dropIfExists('remote_login_codes');Schema::dropIfExists('remote_admin_audits');Schema::dropIfExists('remote_admin_settings'); /* Never drop a possibly pre-existing installation administrator table. */}
};
