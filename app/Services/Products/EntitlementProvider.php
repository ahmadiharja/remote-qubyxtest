<?php

namespace App\Services\Products;

use Carbon\CarbonInterface;

/**
 * Returns a decision from server-verified records. A future licensing adapter
 * may populate or verify those records without changing workspace policies.
 */
interface EntitlementProvider
{
    public function check(int $facilityId, int $productId, string $capability, CarbonInterface $at): ProductAccessDecision;
}
