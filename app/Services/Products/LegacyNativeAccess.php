<?php

namespace App\Services\Products;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LegacyNativeAccess
{
    public function product(User $user, string $key): ?string
    {
        if (!config('multi_product.legacy_native_compatibility', true) || $user->registration_product
            || !$user->status || !$user->enabled || $user->deleted_at
            || !Schema::hasTable('legacy_native_registrations')
            || DB::table('member_product_grants')->where('user_id', $user->id)->exists()) return null;
        $row = DB::table('legacy_native_registrations as legacy')
            ->join('workstations as w', 'w.id', '=', 'legacy.workstation_id')
            ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('legacy.facility_id', (int) $user->facility_id)->where('g.facility_id', (int) $user->facility_id)
            ->where('legacy.workstation_key_hash', hash('sha256', $key))->where('w.workstation_key', $key)
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectchroma'])
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at')->first(['legacy.product']);
        return $row?->product === 'perfectchroma' ? 'perfectchroma' : null;
    }
}
