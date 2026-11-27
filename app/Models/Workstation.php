<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Workstation extends Model
{
    use HasFactory;
    use \Staudenmeir\EloquentHasManyDeep\HasRelationships;
    
    protected $table='workstations';
    protected $guarded = [];
    public $timestamps = false;
    public $incrementing = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->id = ((int) static::max('id')) + 1;
            }
        });
    }

    // Data relationship
    public function workgroup() {
        return $this->belongsTo('App\Models\Workgroup');
    }

    public function displays() {
        return $this->hasMany('App\Models\Display');
    }
    
    public function tasks()
    {
        return $this->hasManyDeep('App\Models\Task', ['App\Models\Display']);
    }

    public function qatasks()
    {
        return $this->hasManyDeep('App\Models\QATask', ['App\Models\Display']);
    }

    public function preferences(){
        return $this->hasMany('App\Models\WorkstationPreference');
    }

    public function settings_names(){
        return $this->hasMany('App\Models\SettingsName');
    }

    public function histories() {
        return $this->hasManyThrough('App\Models\History', 'App\Models\Display');
    }

    public function preference($name) {
        $pref = $this->preferences()->where('name', $name)->first();
        return ($pref != null ? $pref->value : '');
    }

    public function getSleepTimeAttribute() {
        if ($this->preference('PutDisplaysToEnergySaveMode') != 'true') {
            return 'Off';
        }

        return $this->preference('StartEnergySaveMode').' - '.$this->preference('EndEnergySaveMode');
    }
    
    public function getLinkAttribute() {
        return "<a href='".\App\Support\ModalNavigation::url('workstation', $this->id)."'>{$this->name}</a>";
    }
    public function getLastConnectedAttribute() {
        $timezone = $this->workgroup?->facility?->timezone ?? config('app.timezone', 'UTC');   
        return Carbon::parse($this->attributes['last_connected'])->setTimezone($timezone)->format('Y-m-d H:i:s');
    }

    public function getClientVersionAttribute() {
        $version = $this->preference('appversion');
        return $this->preference('appname') . ($version?"({$version})":"");
    }

    public function setting($name) {
        $setting = $this->settings_names()->where('setting_name', $name)->first();
        return ($setting != null ? $setting->setting_value : '');
    }

    public function getRegulationName($regulationId) {
        $setting = json_decode($this->setting('UsedRegulation'), true);
        return (is_array($setting) && isset($setting[$regulationId]))?$setting[$regulationId]:'';
    }

    public function getClassificationName($regulationId, $classId) {
        $setting = json_decode($this->setting($regulationId), true);
        
        return (is_array($setting) && isset($setting[$classId]))?$setting[$classId]:'';
    }

    public function settingOptions(string $name): array
    {
        $decoded = json_decode($this->setting($name), true);
        return is_array($decoded) ? $decoded : [];
    }

    public function normalizeSettingOptionKey(string $settingName, $incoming, string $fallback = ''): string
    {
        $options = $this->settingOptions($settingName);
        $candidate = trim((string) $incoming);

        if ($candidate === '') {
            return $fallback;
        }

        if (array_key_exists($candidate, $options)) {
            return (string) $candidate;
        }

        foreach ($options as $key => $label) {
            if (trim((string) $label) === $candidate) {
                return (string) $key;
            }
        }

        $needle = mb_strtolower($candidate);
        foreach ($options as $key => $label) {
            if (mb_strtolower(trim((string) $label)) === $needle || mb_strtolower(trim((string) $key)) === $needle) {
                return (string) $key;
            }
        }

        return $fallback;
    }

    public function firstSettingOptionKey(string $settingName, string $fallback = ''): string
    {
        $options = $this->settingOptions($settingName);
        if (empty($options)) {
            return $fallback;
        }

        $keys = array_keys($options);
        return isset($keys[0]) ? (string) $keys[0] : $fallback;
    }

    // Update workstation preference, 
    // Return false if unchanged
    public function updatePreference($pref_name, $value, $force = false) {
        return DB::transaction(function () use ($pref_name, $value, $force) {
            static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();
            $matches = WorkstationPreference::query()->where('workstation_id', $this->id)
                ->where('name', $pref_name)->orderBy('id')->get();
            if ($matches->count() > 1 && in_array($pref_name, [
                'CalibrationPresents', 'CalibrationType', 'Gamma', 'gamut_name', 'AdjustGamut', 'CreateICCICMProfile',
                'SetWhiteLevel', 'WhiteLevel', 'SetBlackLevel', 'BlackLevel', 'AdjustColorTemperature',
                'ColorTemperatureAdjustment', 'ColorTemperature', 'ColorX', 'ColorY', 'UsedRegulation',
                'UsedClassification', 'UsedRegulationForLastScheduling', 'UsedClassificationForLastScheduling',
                'bodyRegion', 'AutoDailyTests',
            ], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['preference' => 'Duplicate native setting rows must be reviewed before editing '.$pref_name.'.']);
            }
            $pref = $matches->first() ?? new WorkstationPreference(['workstation_id' => $this->id, 'name' => $pref_name]);
            if (!$force && $pref->exists && (string) $pref->value === (string) $value && $pref->value !== null) return false;
            if (!$pref->exists || (string)$pref->value !== (string)$value) {
                app(\App\Services\PreferenceConflictService::class)->beforeWebChange($this, $pref_name);
            }
            $pref->value = $value;
            $pref->sync = 0;
            $pref->save();
            $owned = Schema::hasTable('operations_native_keys')
                ? DB::table('operations_native_keys')->where('workstation_id', $this->id)->where('name', $pref_name)->first()
                : null;
            if ($owned && (string) $owned->owned_value !== (string) $value) {
                DB::table('operations_native_targets')->where('workstation_id', $this->id)->where('kind', $owned->kind)
                    ->update(['state' => 'conflict', 'reason' => 'Web settings changed '.$pref_name, 'updated_at' => now()]);
            }
            return true;
        }, 3);
    }

    public function addToListPreference($pref_name, $value) {
        $setting = WorkstationPreference::firstOrNew(['name' => $pref_name, 'workstation_id' => $this->id]);
        $old = $setting->value;
        $setting_values = explode('|', $setting->value);
        
        if (!in_array($value, $setting_values)) {
            $setting_values[] = $value;
        }

        $setting->value = implode('|', $setting_values);
        if ($setting->value != $old) {
            $setting->sync = 0;
            $setting->save();
            return true;
        }

        return false;
    }
}
