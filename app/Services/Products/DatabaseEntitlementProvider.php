<?php

namespace App\Services\Products;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseEntitlementProvider implements EntitlementProvider
{
    public function check(int $facilityId, int $productId, string $capability, CarbonInterface $at): ProductAccessDecision
    {
        $entitlement = DB::table('facility_product_entitlements')
            ->where('facility_id', $facilityId)->where('product_id', $productId)->first();

        if (!$entitlement) {
            return ProductAccessDecision::deny('entitlement_missing');
        }
        if ($entitlement->status !== 'active' || $entitlement->revoked_at !== null) {
            return ProductAccessDecision::deny('entitlement_inactive');
        }
        if (($entitlement->starts_at && $at->lessThan($entitlement->starts_at))
            || ($entitlement->expires_at && !$at->lessThan($entitlement->expires_at))) {
            return ProductAccessDecision::deny('entitlement_outside_validity');
        }

        $source = DB::table('product_entitlement_sources')->where('id', $entitlement->source_id)
            ->where('facility_id', $facilityId)->where('product_id', $productId)->first();
        if (!$source || $source->status !== 'verified' || !$source->verified_at
            || ($source->kind === 'administrator' && !$source->verified_by_user_id)
            || ($source->expires_at && !$at->lessThan($source->expires_at))) {
            return ProductAccessDecision::deny('source_not_verified');
        }

        $capabilities = json_decode((string) $entitlement->capabilities, true);
        return is_array($capabilities) && in_array($capability, $capabilities, true)
            ? ProductAccessDecision::allow()
            : ProductAccessDecision::deny('entitlement_capability_missing');
    }
}
