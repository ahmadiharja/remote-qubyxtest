<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('workstation_preference_sync_states',function(Blueprint $t){
            $t->bigIncrements('id');$t->unsignedInteger('workstation_id');$t->string('setting_group',80);
            $t->longText('baseline');$t->text('outbound_keys')->nullable();$t->boolean('awaiting_ack')->default(false);$t->unsignedBigInteger('web_revision')->default(0);$t->timestamps();
            $t->unique(['workstation_id','setting_group'],'wpss_workstation_group');
        });
        Schema::create('workstation_preference_conflicts',function(Blueprint $t){
            $t->bigIncrements('id');$t->unsignedInteger('workstation_id');$t->string('setting_group',80);
            $t->longText('baseline_values');$t->longText('web_values');$t->longText('client_values');$t->string('fingerprint',64);
            $t->string('status',20)->default('open');$t->string('resolution',20)->nullable();$t->unsignedInteger('resolved_by')->nullable();$t->timestamp('resolved_at')->nullable();$t->timestamps();
            $t->index(['workstation_id','status'],'wpc_workstation_status');
        });
    }
    public function down(): void {
        throw new RuntimeException('Conflict evidence is retained. Disable PREFERENCE_CONFLICTS_ENABLED for code rollback; do not delete these tables automatically.');
    }
};
