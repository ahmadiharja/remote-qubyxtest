<?php

namespace App\Services;

use App\Models\Display;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class DisplayLuminanceSettings
{
    public function validated(array $input): array
    {
        $validated = Validator::make($input, [
            'limit' => ['nullable', 'numeric', 'min:0', 'max:'.(($input['unit'] ?? '') === 'percent' ? '100' : '1000000')],
            'unit' => ['nullable', 'in:absolute,percent', 'required_with:limit'],
        ])->validate();

        $value = isset($validated['limit']) && $validated['limit'] !== '' ? (float) $validated['limit'] : null;

        return ['limit' => $value, 'unit' => $value === null ? null : $validated['unit']];
    }

    public function save(Display $display, array $settings): void
    {
        $service = app(SyncAlertService::class);
        $service->ensureState($display);
        DB::transaction(function () use ($display, $settings, $service) {
            // Retain sync's state-before-display lock order and no-history-email behavior.
            DB::table('display_sync_states')->where('display_id', $display->id)->lockForUpdate()->first();
            $old = DB::table('display_alert_settings')->where('display_id', $display->id)->first();
            $value = $settings['limit'];
            $unit = $settings['unit'];
            // An unconfigured display stays unconfigured; saving adds no default record.
            if (!$old && $value === null) {
                return;
            }
            if ($old && $old->luminance_unit === $unit && (($old->luminance_limit === null && $value === null)
                || ($old->luminance_limit !== null && $value !== null && (float) $old->luminance_limit === $value))) {
                return;
            }
            DB::table('display_alert_settings')->updateOrInsert(['display_id' => $display->id], [
                'luminance_limit' => $value, 'luminance_unit' => $unit,
                'created_at' => $old?->created_at ?? now(), 'updated_at' => now(),
            ]);
            $service->resetLuminance($display, $value === null ? 'disabled' : 'pending');
        });
    }
}
