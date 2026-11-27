<?php

namespace App\Services\Operations;

use App\Models\Workstation;

/** Templates come from this client's advertised values, never from a medical tolerance guess. */
final class NativePolicyLibrary
{
    public function templates(Workstation $station): array
    {
        if (strtolower(trim((string) $station->app)) !== 'perfectlum') return [];
        $mapper = app(NativePolicyMapper::class); $catalog = $mapper->catalogs($station); $items = [];
        foreach ($catalog['UsedRegulation'] ?? [] as $regulation => $label) {
            foreach ($catalog[$regulation] ?? [] as $class => $classLabel) {
                $definition = $mapper->validateDefinition('qa', ['regulation' => (string) $regulation,
                    'classification' => (string) $class, 'auto_daily_tests' => false], []);
                $this->add($items, $station, 'qa', $label.' · '.$classLabel, $definition);
            }
        }
        foreach ($catalog['CalibrationType'] ?? [] as $response => $label) {
            $settings = ['response' => (string) $response, 'gamma' => $response === 'Gamma' ? 2.2 : null,
                'gamut' => 'native', 'icc' => false, 'white_mode' => 'native', 'black_mode' => 'native',
                'temperature_mode' => 'native', 'template_origin' => 'custom'];
            $definition = $mapper->validateDefinition('calibration', $settings, ['type' => 'none']);
            $this->add($items, $station, 'calibration', ($response === 'Gamma' ? 'Gamma 2.2' : $label).' · native targets', $definition);
        }
        return $items;
    }

    private function add(array &$items, Workstation $station, string $kind, string $name, array $definition): void
    {
        if (!app(NativePolicyMapper::class)->forWorkstation($station, $kind, $definition)['ok']) return;
        $key = hash('sha256', json_encode([$kind, $definition], JSON_UNESCAPED_SLASHES));
        $definition['library_key'] = $key;
        $items[$key] = ['key' => $key, 'kind' => $kind, 'name' => $name, 'definition' => $definition];
    }
}
