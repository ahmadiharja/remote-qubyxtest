<?php

namespace App\Services\Administration;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** Presentation and web availability only; never changes client credentials or entitlements. */
final class ProductPresentation
{
    public const PRODUCTS = ['perfectlum', 'perfectchroma'];

    public function configuration(): array
    {
        if (!config('remote_admin.enabled') || !Schema::hasTable('remote_admin_settings')) return [];
        return app(Settings::class)->read();
    }

    public function brand(string $key): array
    {
        $defaults = match ($key) {
            'perfectlum' => ['name'=>'PerfectLum', 'logo'=>'assets/remoteqa/perfectlum-official.svg', 'icon'=>'assets/images/perfectlum_circle.png', 'accent'=>'#00a9e8'],
            'perfectchroma' => ['name'=>'PerfectChroma', 'logo'=>'assets/remoteqa/perfectchroma-official.svg', 'icon'=>'assets/chroma/favicon.svg', 'accent'=>'#8c65df'],
            default => ['name'=>'RemoteQA', 'company'=>'QUBYX', 'logo'=>'assets/images/qubyx-logo.png', 'icon'=>'assets/remoteqa/mark.svg', 'accent'=>'#2846cc'],
        };
        $saved = $this->configuration()['branding'][$key] ?? [];
        return array_merge($defaults, array_filter($saved, fn ($v) => is_string($v) && $v !== ''));
    }

    public function available(string $product): bool
    {
        if ($product !== 'perfectchroma' || !config('remote_admin.enabled')
            || \App\Support\IntegrationSafety::openProductTesting()) return true;
        $setting = $this->configuration()['products']['perfectchroma'] ?? ['mode'=>config('remote_admin.chroma_status', 'coming_soon')];
        if (($setting['mode'] ?? '') === 'available') return true;
        $minimum = $setting['release_version'] ?? '';
        return ($setting['mode'] ?? '') === 'after_update'
            && preg_match('/\A\d+\.\d+\.\d+\z/', $minimum)
            && version_compare(app(Updater::class)->current(), $minimum, '>=');
    }

    public function availableForWorkspace(string $product, Request $request): bool
    {
        if ($this->available($product)) return true;

        $previewUserId = (int) config('multi_product.chroma_preview_user_id');
        return $product === 'perfectchroma'
            && app()->environment('staging')
            && $previewUserId > 0
            && $request->hasSession()
            && (int) $request->session()->get('id') === $previewUserId;
    }

    private function allowsPilotReport(string $product, Request $request): bool
    {
        if ($product !== 'perfectchroma' || !app()->environment('staging')
            || !config('chroma_sync_pilot.enabled') || !$request->isMethod('GET') || !$request->hasSession()
            || !$request->routeIs('product.workspace', 'product.chroma.reports.show',
                'product.chroma.reports.pdf', 'product.chroma.reports.export')) {
            return false;
        }

        $userId = (int) $request->session()->get('id');
        if ($userId <= 0 || $userId !== (int) config('chroma_sync_pilot.user_id')
            || !\App\Support\IntegrationSafety::permitsUser($userId)) {
            return false;
        }

        $user = \App\Models\User::find($userId);
        $station = \App\Models\Workstation::find((int) config('chroma_sync_pilot.workstation_id'));
        // The usual workspace authorization still checks the account, grant and facility.
        return $user && $user->status && $user->enabled && !$user->deleted_at && $station
            && \App\Services\Products\ChromaSyncPilot::forRequest($user, (string) $station->workstation_key) !== null;
    }

    private function allowsPilotControls(string $product, Request $request): bool
    {
        if ($product !== 'perfectchroma' || !app()->environment('staging') || !$request->hasSession()) {
            return false;
        }

        $targets = $request->isMethod('POST') && $request->routeIs('product.chroma.targets.update');
        $schedule = ($request->isMethod('GET') && $request->routeIs('product.chroma.tasks.index'))
            || ($request->isMethod('POST') && $request->routeIs('product.chroma.tasks.store'))
            || ($request->isMethod('POST') && $request->routeIs('product.chroma.tasks.update'));
        $userId = (int) $request->session()->get('id');
        if ((!$targets && !$schedule) || $userId <= 0 || $userId !== (int) config('chroma_sync_pilot.user_id')) {
            return false;
        }

        $user = \App\Models\User::find($userId);
        if (!$user || !$user->status || !$user->enabled || $user->deleted_at) {
            return false;
        }

        $pilot = \App\Services\Products\ChromaSyncPilot::forWebRequest($user, (int) $request->route('workstation'));
        return $pilot && ($targets ? $pilot->allowsGammaTargets() : $pilot->scheduleDisplayId() !== null);
    }

    public function intercept(Request $request): mixed
    {
        $product = (string) ($request->route('product') ?: $request->route('platform'));
        if (!$product && preg_match('~^(?:register|workspaces|account/activation|select-platform)/(perfectchroma)(?:/|$)~', $request->path(), $m)) $product = $m[1];
        if ($product !== 'perfectchroma' || $this->available($product)) return null;
        if ($this->allowsPilotReport($product, $request) || $this->allowsPilotControls($product, $request)) return null;
        if ($request->is('workspaces/perfectchroma', 'workspaces/perfectchroma/*', 'select-platform/perfectchroma', 'account/activation/perfectchroma')
            && $this->availableForWorkspace($product, $request)) {
            return null;
        }
        if (!$request->isMethod('GET') || $request->expectsJson()) {
            return response()->json(['message'=>'PerfectChroma is coming soon.', 'code'=>'product_coming_soon'], 409)->header('Cache-Control', 'no-store');
        }
        return response()->view('product.coming-soon', ['product'=>$product, 'brand'=>$this->brand($product)])
            ->header('Cache-Control', 'no-store');
    }
}
