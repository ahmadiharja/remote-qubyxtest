<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ReleaseWelcome
{
    public static function active(?CarbonImmutable $at = null): ?array
    {
        if (!config('release_welcome.enabled')) {
            return null;
        }

        $id = trim((string) config('release_welcome.id', ''));
        $startsAt = trim((string) config('release_welcome.starts_at', ''));
        $duration = (int) config('release_welcome.duration_months', 1);

        if ($id === '' || $startsAt === '' || $duration < 1) {
            return null;
        }

        try {
            $start = CarbonImmutable::parse($startsAt);
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        }

        $end = $start->addMonthsNoOverflow($duration);
        $now = $at ?? CarbonImmutable::now();

        if ($now->lt($start) || $now->gte($end)) {
            return null;
        }

        return [
            'id' => $id,
            'starts_at' => $start,
            'ends_at' => $end,
            'title' => (string) config('release_welcome.title', ''),
            'intro' => (string) config('release_welcome.intro', ''),
            'changes' => (array) config('release_welcome.changes', []),
        ];
    }

    public static function sessionKey(string $id): string
    {
        return 'release_welcome_seen_' . sha1($id);
    }

    public static function forUser(Request $request, int $userId): ?array
    {
        $release = self::active();

        if (!$release || $request->session()->get(self::sessionKey($release['id']))) {
            return null;
        }

        if (!Schema::hasTable('release_welcome_dismissals')) {
            return null;
        }

        $dismissed = DB::table('release_welcome_dismissals')
            ->where('user_id', $userId)
            ->where('release_id', $release['id'])
            ->exists();

        return $dismissed ? null : $release;
    }
}
