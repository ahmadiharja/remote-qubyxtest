<?php

namespace App\Support;

final class IntegrationSafety
{
    public static function enabled(): bool { return (bool) config('integration_safety.enabled'); }

    public static function permitsUser(int $id): bool
    {
        if (!self::enabled() || in_array($id, config('integration_safety.user_ids', []), true)) return true;
        if (!config('email_otp.enabled') || !config('email_otp.test_registration')) return false;
        $emails = config('email_otp.test_recipients', []);
        if (!$emails) return false;
        return \App\Models\User::where('id', $id)->where('status', 1)->where('enabled', 1)
            ->whereIn('registration_product', ['perfectlum', 'perfectchroma'])
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $emails)->exists();
    }

    public static function permitsWebUser(int $id): bool
    {
        if (!self::enabled() || !config('integration_safety.open_web_access', false)) {
            return self::permitsUser($id);
        }

        // Open the staging portal to existing active accounts only.
        // Desktop sync and other allowlisted operations still use permitsUser().
        return $id > 0 && \App\Models\User::query()
            ->whereKey($id)->where('status', 1)->where('enabled', 1)->whereNull('deleted_at')->exists();
    }

    public static function openProductTesting(): bool
    {
        if (!self::enabled() || !app()->environment('staging') || !config('integration_safety.open_product_testing')) {
            return false;
        }

        self::verifyDatabase();

        return true;
    }

    public static function permitsAuthUser(int $id): bool
    {
        return self::openProductTesting() ? self::permitsWebUser($id) : self::permitsUser($id);
    }

    public static function permitsWorkstation(int $id): bool
    {
        return !self::enabled() || in_array($id, config('integration_safety.workstation_ids', []), true);
    }

    public static function permitsTask(int $id): bool
    {
        return !self::enabled() || $id >= (int) config('integration_safety.task_min_id', PHP_INT_MAX);
    }

    public static function permitsNativeKey(string $key): bool
    {
        return !self::enabled() || \App\Models\Workstation::query()
            ->whereIn('id', config('integration_safety.workstation_ids', []))
            ->where('workstation_key', $key)->exists();
    }

    public static function perfectLumSyncOpenedAt(): ?string
    {
        if (!self::enabled() || !app()->environment('staging') || !config('integration_safety.open_perfectlum_sync')) {
            return null;
        }

        $cutoff = (string) config('integration_safety.open_perfectlum_sync_from');
        if (!preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $cutoff)) {
            return null;
        }
        self::verifyDatabase();

        return $cutoff;
    }

    public static function verifyDatabase(): void
    {
        if (!self::enabled()) return;
        $name = config('database.connections.'.config('database.default').'.database');
        $expected = (string) config('integration_safety.database');
        if (!app()->environment(['staging', 'testing']) || $expected === '' || $name !== $expected
            || $name === 'u331423122_qbxinfo') {
            throw new \RuntimeException('Integration refused: unexpected environment or database.');
        }
    }
}
