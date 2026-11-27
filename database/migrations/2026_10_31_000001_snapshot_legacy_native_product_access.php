<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('legacy_native_registrations', function (Blueprint $table) {
            $table->unsignedInteger('workstation_id')->primary();
            $table->unsignedInteger('facility_id')->index();
            $table->string('product', 32);
            $table->string('workstation_key_hash', 64);
            $table->timestamp('imported_at');
        });
        // Preserve only existing active Chroma registrations. This is compatibility
        // evidence, not a license/entitlement grant or permission to register new PCs.
        DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at')
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectchroma'])
            ->whereNotNull('w.workstation_key')->orderBy('w.id')
            ->select(['w.id', 'w.workstation_key', 'g.facility_id'])->chunk(200, function ($rows) {
                foreach ($rows as $row) {
                    if (trim((string) $row->workstation_key) === '') continue;
                    DB::table('legacy_native_registrations')->insert([
                        'workstation_id' => $row->id, 'facility_id' => $row->facility_id,
                        'product' => 'perfectchroma', 'workstation_key_hash' => hash('sha256', (string) $row->workstation_key),
                        'imported_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void { Schema::dropIfExists('legacy_native_registrations'); }
};
