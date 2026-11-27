<?php

namespace App\Services\Products;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ProductAuthorization
{
    public function __construct(private readonly EntitlementProvider $entitlements)
    {
    }

    public function decide(
        User $user,
        string $productKey,
        string $capability,
        ?int $facilityId = null,
        ?ChromaSyncPilot $nativePilot = null,
        bool $chromaPreview = false,
    ): ProductAccessDecision
    {
        $facilityId ??= (int) $user->facility_id;
        $product = DB::table('products')->where('key', $productKey)->first();
        $allowPrivateSync = $productKey === 'perfectchroma' && $capability === 'remote:sync'
            && ($nativePilot?->authorizes($user, $facilityId)
                || ($chromaPreview && $facilityId === (int) $user->facility_id && ChromaClientConnection::group($user)));
        $decision = $this->evaluate($user, $product, $facilityId, $capability, $allowPrivateSync);

        DB::table('product_authorization_audits')->insert([
            'user_id' => $user->id,
            'facility_id' => $facilityId ?: null,
            'product_id' => $product?->id,
            'product_key' => mb_substr($productKey, 0, 32),
            'capability' => mb_substr($capability, 0, 64),
            'decision' => $decision->allowed ? 'allow' : 'deny',
            'reason' => $decision->allowed && $allowPrivateSync
                ? ($chromaPreview ? 'chroma_connection_preview' : 'chroma_sync_pilot') : $decision->reason,
            'created_at' => now(),
        ]);

        return $decision;
    }

    public function hasRecordedAccess(User $user): bool
    {
        return DB::table('member_product_grants')->where('user_id', $user->id)->exists();
    }

    private function evaluate(
        User $user,
        ?object $product,
        int $facilityId,
        string $capability,
        bool $allowPrivateSync,
    ): ProductAccessDecision
    {
        if (!$user->status || !$user->enabled || $user->deleted_at) {
            return ProductAccessDecision::deny('account_inactive');
        }
        if (!$product || !$product->active) {
            return ProductAccessDecision::deny('product_unavailable');
        }
        if ($capability === 'remote:sync' && !$product->public_sync_enabled && !$allowPrivateSync) {
            return ProductAccessDecision::deny('sync_not_available');
        }
        if ($facilityId <= 0 || (int) $user->facility_id !== $facilityId
            || !DB::table('facilities')->where('id', $facilityId)->whereNull('deleted_at')->exists()) {
            return ProductAccessDecision::deny('facility_mismatch');
        }

        $entitlement = $this->entitlements->check($facilityId, (int) $product->id, $capability, now());
        // Open staging testing fills missing access records only. A recorded denial still applies.
        $stagingAccess = ($capability === 'workspace:view'
                || ($capability === 'remote:sync' && $allowPrivateSync && $product->key === 'perfectchroma'))
            && \App\Support\IntegrationSafety::openProductTesting();
        if (!$entitlement->allowed && !($stagingAccess && $entitlement->reason === 'entitlement_missing')) {
            return $entitlement;
        }

        $grant = DB::table('member_product_grants')->where('user_id', $user->id)
            ->where('facility_id', $facilityId)->where('product_id', $product->id)->first();
        if (!$grant && $stagingAccess) {
            return new ProductAccessDecision(true, 'staging_product_testing');
        }
        if (!$grant || $grant->status !== 'active' || $grant->revoked_at !== null) {
            return ProductAccessDecision::deny('member_grant_missing');
        }
        $at = now();
        if (($grant->starts_at && $at->lessThan($grant->starts_at))
            || ($grant->expires_at && !$at->lessThan($grant->expires_at))) {
            return ProductAccessDecision::deny('member_grant_outside_validity');
        }
        $capabilities = json_decode((string) $grant->capabilities, true);
        return is_array($capabilities) && in_array($capability, $capabilities, true)
            ? ($entitlement->allowed ? ProductAccessDecision::allow() : new ProductAccessDecision(true, 'staging_product_testing'))
            : ProductAccessDecision::deny('member_capability_missing');
    }
}
