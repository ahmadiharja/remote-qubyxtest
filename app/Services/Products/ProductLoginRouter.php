<?php

namespace App\Services\Products;

use App\Models\User;

final class ProductLoginRouter
{
    public const KEYS = ['perfectlum', 'perfectchroma'];

    public function __construct(private readonly ProductAuthorization $authorization)
    {
    }

    /** Existing unmapped Lum users retain the legacy workspace until a reviewed backfill. */
    public function isUnmappedLegacy(User $user): bool
    {
        return !$user->registration_product
            && !$this->authorization->hasRecordedAccess($user);
    }

    public function authorizedProducts(User $user): array
    {
        return array_values(array_filter(self::KEYS, fn (string $key) =>
            $this->authorization->decide($user, $key, 'workspace:view')->allowed));
    }

    public function destination(User $user, ?string $requestedProduct = null, ?string $intendedUrl = null): string
    {
        $modalUrl=\App\Support\ModalNavigation::intended($intendedUrl);
        if($modalUrl && $requestedProduct!=='perfectchroma'
            && (($this->isUnmappedLegacy($user) && $user->platform!=='perfectchroma') || in_array('perfectlum',$this->authorizedProducts($user),true))) return $modalUrl;
        if ($this->isUnmappedLegacy($user) && !in_array($requestedProduct, self::KEYS, true)) {
            return url('dashboard');
        }

        $allowed = $this->authorizedProducts($user);
        if (in_array($requestedProduct, self::KEYS, true)) {
            return in_array($requestedProduct, $allowed, true)
                ? $this->dashboardUrl($requestedProduct)
                : route('product.activation', $requestedProduct);
        }

        if (count($allowed) === 1) {
            return $this->dashboardUrl($allowed[0]);
        }
        if (count($allowed) > 1) {
            $path = parse_url((string) $intendedUrl, PHP_URL_PATH);
            if (is_string($path) && preg_match('~^/workspaces/(perfectlum|perfectchroma)$~', $path, $matches)
                && in_array($matches[1], $allowed, true)) {
                return $this->dashboardUrl($matches[1]);
            }

            if ($path === '/dashboard' && in_array('perfectlum', $allowed, true)) {
                return $this->dashboardUrl('perfectlum');
            }

            $preferred = in_array($user->registration_product, $allowed, true)
                ? $user->registration_product : $allowed[0];
            return $this->dashboardUrl($preferred);
        }

        $context = in_array($user->registration_product, self::KEYS, true)
            ? $user->registration_product : 'perfectlum';
        return route('product.activation', $context);
    }

    private function dashboardUrl(string $product): string
    {
        return $product === 'perfectlum' ? url('dashboard') : route('product.workspace', $product);
    }
}
