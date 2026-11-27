<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Availability reported by the selected clients, not inferred from a version number. */
final class NativeTaskCapabilities
{
    public function supportsTg18Qc(array $displayIds): bool
    {
        return $this->reportedForDisplays($displayIds)['tg18Qc'];
    }

    /** A task is reported for the selection when every selected workstation lists it. */
    public function reportedForDisplays(array $displayIds): array
    {
        $unreported = ['tg18Qc' => false, 'icc' => false];
        $ids = array_values(array_unique(array_map('intval', $displayIds)));
        if (!$ids || min($ids) <= 0) return $unreported;
        $displays = DB::table('displays as d')
            ->join('workstations as w', 'w.id', '=', 'd.workstation_id')
            ->whereIn('d.id', $ids)->whereNull('d.deleted_at')->whereNull('w.deleted_at')
            ->where('d.is_deleted', 0)->get(['d.id','d.workstation_id']);
        if ($displays->count() !== count($ids)) return $unreported;
        $stationIds = $displays->pluck('workstation_id')->unique();
        $catalogs = DB::table('settings_names')->whereIn('workstation_id', $stationIds)
            ->where('setting_name', 'taskName')->pluck('setting_value', 'workstation_id');
        $reported = ['tg18Qc' => true, 'icc' => true];
        foreach ($stationIds as $id) {
            $map = json_decode((string)($catalogs[$id] ?? ''), true);
            if (!is_array($map)) return $unreported;
            $iccLabel = $map['icc'] ?? null;
            $reported['icc'] = $reported['icc'] && is_string($iccLabel) && trim($iccLabel) !== '';
            $reported['tg18Qc'] = $reported['tg18Qc'] && ($map['tqq'] ?? null) === 'TG18-QC QA Test';
        }
        return $reported;
    }

    /** Catalogs belong to the selected workstation, never to a guessed version or another product. */
    public function manualCatalogsForDisplays(array $displayIds): array
    {
        $out = ['status'=>'unavailable', 'message'=>'Select an active PerfectLum display.', 'clients'=>[],
            'validScope'=>false, 'productVerified'=>false, 'otherProduct'=>false, 'catalogs'=>[]];
        $ids = array_values(array_unique(array_map('intval', $displayIds)));
        if (!$ids || min($ids) <= 0) return $out;
        $columns = ['d.id','d.workstation_id','w.name'];
        if (Schema::hasColumn('workstations', 'app')) $columns[] = 'w.app';
        $rows = DB::table('displays as d')->join('workstations as w','w.id','=','d.workstation_id')
            ->whereIn('d.id',$ids)->whereNull('d.deleted_at')->where('d.is_deleted',0)->whereNull('w.deleted_at')->get($columns);
        if ($rows->count() !== count($ids)) return $out;
        $stations = $rows->unique('workstation_id')->values();
        $preferences = Schema::hasTable('workstation_preferences') ? DB::table('workstation_preferences')
            ->whereIn('workstation_id',$stations->pluck('workstation_id'))->whereIn('name',['appname','appversion'])
            ->get()->groupBy('workstation_id') : collect();
        $catalogRows = DB::table('settings_names')->whereIn('workstation_id',$stations->pluck('workstation_id'))
            ->whereIn('setting_name',['taskName','schedtestpattern','schedtype','DaysOfWeek','WeekOfMonth','Monthes'])->get()->groupBy('workstation_id');
        $keys = ['tasks'=>'taskName','patterns'=>'schedtestpattern','schedules'=>'schedtype',
            'weekdays'=>'DaysOfWeek','weeks'=>'WeekOfMonth','months'=>'Monthes'];
        $maps = array_fill_keys(array_keys($keys), []);
        $out['validScope'] = true; $out['productVerified'] = true;
        foreach ($stations as $station) {
            $prefs = ($preferences[$station->workstation_id] ?? collect())->pluck('value','name');
            $application = trim((string) ($station->app ?? ''));
            if ($application==='') $application = trim((string)($prefs['appname'] ?? ''));
            $isPerfectLum = strcasecmp($application,'PerfectLum') === 0;
            $out['productVerified'] = $out['productVerified'] && $isPerfectLum;
            $out['otherProduct'] = $out['otherProduct'] || ($application !== '' && !$isPerfectLum);
            $out['clients'][] = ['id'=>(int)$station->workstation_id, 'name'=>(string)$station->name,
                'application'=>$application ?: null, 'version'=>trim((string)($prefs['appversion'] ?? '')) ?: null];
            $raw = ($catalogRows[$station->workstation_id] ?? collect())->pluck('setting_value','setting_name');
            foreach ($keys as $key=>$nativeName) {
                // A catalog from PerfectChroma cannot authorize PerfectLum tasks, even with matching task keys.
                $maps[$key][] = $isPerfectLum ? $this->catalogOptions($nativeName,$raw[$nativeName] ?? null) : null;
            }
        }
        $missingAny = false;
        foreach ($maps as $key=>$values) {
            $known = array_values(array_filter($values,fn($map)=>$map !== null));
            $options = $known ? $known[0] : null;
            foreach (array_slice($known,1) as $map) $options = array_intersect_key($options,$map);
            $missing = count($values)-count($known);$missingAny = $missingAny || $missing > 0;
            $out['catalogs'][$key] = ['verified'=>$missing===0,'missing'=>$missing,'reported'=>count($known),'options'=>$options];
        }
        $out['status'] = !$out['productVerified'] ? 'unavailable' : ($missingAny ? 'partial' : 'verified');
        $out['message'] = !$out['productVerified']
            ? ($out['otherProduct'] ? 'Select PerfectLum workstations only. Catalogs from other applications cannot be used here.' : 'The client application has not been reported. Sync PerfectLum before creating a task.')
            : ($missingAny ? 'Some client catalogs have not been reported. Unverified options use the existing server catalog; they are not confirmed by every selected client.' : 'Options follow the capabilities reported by the selected PerfectLum clients.');
        return $out;
    }

    /** A missing catalog is unknown. A known catalog omitting an option is explicit non-reporting. */
    public function manualChoiceState(array $compatibility, string $catalog, string $key, bool $retainExisting = false): array
    {
        $entry = $compatibility['catalogs'][$catalog] ?? ['options'=>null,'missing'=>1,'verified'=>false];
        $options = $entry['options'];
        $state = ['state'=>'verified','disabled'=>false,'reason'=>'Reported by every selected client.'];
        if (!($compatibility['validScope'] ?? false) || !($compatibility['productVerified'] ?? false)) {
            $state = ['state'=>($compatibility['otherProduct'] ?? false) ? 'unavailable' : 'unverified','disabled'=>true,'reason'=>$compatibility['message'] ?? 'The client application is unverified.'];
        } elseif ($options !== null && !array_key_exists($key,$options)) {
            $state = ['state'=>'not_reported','disabled'=>true,'reason'=>'This option is not listed in one or more selected clients’ catalogs.'];
        } elseif (!($entry['verified'] ?? false)) {
            $state = ['state'=>'unverified','disabled'=>false,'reason'=>'This option has not been confirmed by every selected client.'];
        }
        // ICC was historically offered by the server but is absent from observed native catalogs.
        if ($catalog==='tasks' && $key==='icc' && $state['state']!=='verified') $state['disabled']=true;
        if ($retainExisting && $state['state']!=='verified') {
            $state['disabled']=false;$state['state']='retained';
            $state['reason']='Existing task value retained. The latest client catalog does not confirm this option.';
        }
        return $state;
    }

    private function catalogOptions(string $name, mixed $raw): ?array
    {
        if (!is_string($raw) || trim($raw)==='') return null;
        $map = json_decode($raw,true);
        if (json_last_error() !== JSON_ERROR_NONE) $map = app(NativeSettingsCatalog::class)->parse($name,$raw)['options'];
        if (!is_array($map) || !$map) return null;
        foreach ($map as $code=>$label) {
            if (trim((string)$code)==='' || !is_string($label) || trim($label)==='') return null;
        }
        $max = match($name) {'DaysOfWeek'=>7,'WeekOfMonth'=>5,'Monthes'=>12,default=>null};
        if ($max !== null) {
            foreach(array_keys($map) as $code) if (!in_array((string)$code,array_map('strval',range(1,$max)),true)) return null;
        }
        return $map;
    }

}
