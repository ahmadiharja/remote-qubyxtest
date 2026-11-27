<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void { app(\App\Services\ReconcileAssetDates::class)->run(); }
    // Keep user edits and the audit trail during code rollback. Do not reverse data.
    public function down(): void {}
};
