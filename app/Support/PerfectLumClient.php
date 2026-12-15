<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/** Product identity for read-only reporting. Task capabilities are verified separately. */
final class PerfectLumClient
{
    private const NAME = 'perfectlum';

    public static function matches(?string $app): bool
    {
        $name = strtolower(trim((string) $app));
        return $name === self::NAME || str_starts_with($name, self::NAME.' ');
    }

    /** Match versions and vendor editions while keeping the product name a whole word. */
    public static function workstations(Builder $query): void
    {
        $query->where(function (Builder $product) {
            $product->whereRaw('LOWER(TRIM(workstations.app)) = ?', [self::NAME])
                ->orWhereRaw('LOWER(TRIM(workstations.app)) LIKE ?', [self::NAME.' %']);

            // Older stations may identify the client only through appname.
            // Never override an explicit workstation product with a stale preference.
            if (Schema::hasTable('workstation_preferences')) {
                $product->orWhere(function (Builder $legacy) {
                    $legacy->whereRaw("COALESCE(TRIM(workstations.app), '') = ''")
                        ->whereHas('preferences', fn (Builder $pref) => $pref->where('name', 'appname')
                            ->whereRaw('(LOWER(TRIM(value)) = ? OR LOWER(TRIM(value)) LIKE ?)', [self::NAME, self::NAME.' %']));
                });
            }
        });
    }
}
