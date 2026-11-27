<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('operations_native_programs', fn (Blueprint $t) => $t->string('kind', 16)->default('qa'));
        Schema::table('operations_native_program_assignments', function (Blueprint $t) {
            $t->string('kind', 16)->default('qa');
            $t->dropUnique('native_program_scope');
            $t->unique(['facility_id', 'scope_type', 'scope_id', 'clinical_use', 'kind'], 'native_program_kind_scope');
        });
    }

    public function down(): void
    {
        // Two policy kinds can coexist at a scope; rollback requires a reviewed data migration.
        throw new RuntimeException('Keep the additive kind columns when rolling back application code.');
    }
};
