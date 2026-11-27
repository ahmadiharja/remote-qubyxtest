<?php
namespace App\Services;

use App\Models\Workstation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Three-way comparison of settings; received-at is never treated as client edit time. */
class PreferenceConflictService
{
    private const STATES = 'workstation_preference_sync_states';
    private const CONFLICTS = 'workstation_preference_conflicts';

    public function enabled(): bool { return (bool) config('preference_conflicts.enabled', false); }

    public function groups(): array
    {
        $groups = [
            'white_level' => ['WhiteLevel', 'SetWhiteLevel'],
            'black_level' => ['BlackLevel', 'SetBlackLevel'],
            'white_point' => ['AdjustColorTemperature', 'ColorTemperatureAdjustment', 'ColorTemperature', 'ColorX', 'ColorY'],
            'response' => ['CalibrationPresents', 'CalibrationType', 'Gamma'],
            'gamut' => ['gamut_name', 'AdjustGamut'],
            'qa_regulation' => ['UsedRegulation', 'UsedClassification', 'UsedRegulationForLastScheduling', 'UsedClassificationForLastScheduling', 'bodyRegion', 'AutoDailyTests'],
        ];
        foreach (['Facility','Department','Room','ResponsiblePersonName','ResponsiblePersonAddress','ResponsiblePersonCity','ResponsiblePersonEmail','ResponsiblePersonPhoneNumber','WorkstationName','Language','DataBaseSynchronizationInterval','RemindMinutes','backupPeriod','UseScheduler','UpdateSoftwareAutomaticaly','units','LumUnits','AmbientLight','AmbientStable','AutoSwitchOffDisplay','PutDisplaysToEnergySaveMode','StartEnergySaveMode','EndEnergySaveMode','CreateICCICMProfile'] as $name) $groups[$name] = [$name];
        return $groups;
    }

    public function ignoredKeys(Workstation $ws): array
    {
        if (!config('preference_conflicts.policy_keys', false)) return [];
        $keys = DB::table('operations_native_keys')->where('workstation_id', $ws->id)->pluck('name')->all();
        // Staging's central regulation and native scheduling retain their existing ownership rules.
        return array_values(array_unique(array_merge($keys, $this->groups()['qa_regulation'], ['UseScheduler'])));
    }

    private function applicable(Workstation $ws): bool
    {
        return $this->enabled() && strtolower((string) ($ws->getAttribute('app') ?: 'perfectlum')) === 'perfectlum';
    }

    private function scalar($value): string { return is_bool($value) ? ($value ? 'true' : 'false') : (string) ($value ?? ''); }
    private function decode($value): array { return $value ? (json_decode($value, true, 512, JSON_THROW_ON_ERROR) ?: []) : []; }
    private function encode(array $value): string { ksort($value); return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE); }
    private function normalized(string $key, $value): string
    {
        $value = $this->scalar($value);
        if (in_array($key, ['SetWhiteLevel','SetBlackLevel','AdjustColorTemperature','AdjustGamut','AutoDailyTests','UseScheduler','CreateICCICMProfile','UpdateSoftwareAutomaticaly','AutoSwitchOffDisplay','PutDisplaysToEnergySaveMode'], true)) {
            $bool = strtolower(trim($value));
            if (in_array($bool, ['true','1','on','yes'], true)) return 'true';
            if (in_array($bool, ['false','0','off','no'], true)) return 'false';
        }
        if (in_array($key, ['WhiteLevel','BlackLevel','ColorTemperature','ColorX','ColorY','Gamma','AmbientLight'], true) && is_numeric($value)) return sprintf('%.12g', (float) $value);
        return $value;
    }
    private function same(string $key, $a, $b): bool { return $this->normalized($key, $a) === $this->normalized($key, $b); }
    private function matches(array $actual, array $expected): bool
    {
        foreach ($expected as $key => $value) if (!array_key_exists($key, $actual) || !$this->same($key, $actual[$key], $value)) return false;
        return true;
    }
    private function values(Collection $rows, array $keys): array
    {
        $values = [];
        foreach ($rows as $row) if (in_array($row->name, $keys, true) && !array_key_exists($row->name, $values)) $values[$row->name] = $this->scalar($row->value);
        return $values;
    }
    private function saveState(int $ws, string $group, array $baseline, bool $pending, int $revision, $existing, ?array $outbound = null): void
    {
        $outbound = $pending ? ($outbound ?? $this->decode($existing->outbound_keys ?? null)) : [];
        $outbound = array_values(array_unique($outbound));sort($outbound);
        $data = ['baseline'=>$this->encode($baseline),'outbound_keys'=>json_encode($outbound),'awaiting_ack'=>$pending ? 1 : 0,'web_revision'=>$revision];
        if ($existing && (string)$existing->baseline === $data['baseline'] && (string)$existing->outbound_keys === $data['outbound_keys'] && (int)$existing->awaiting_ack === $data['awaiting_ack'] && (int)$existing->web_revision === $revision) return;
        $data['updated_at'] = now();
        if ($existing) DB::table(self::STATES)->where('id', $existing->id)->update($data);
        else DB::table(self::STATES)->insert($data + ['workstation_id'=>$ws,'setting_group'=>$group,'created_at'=>now()]);
    }

    /** Caller holds the workstation row lock. Capture the baseline BEFORE a web write. */
    public function beforeWebChange(Workstation $ws, string $name): void
    {
        if (!$this->applicable($ws)) return;
        foreach ($this->groups() as $group => $keys) {
            if (!in_array($name, $keys, true) || array_intersect($keys, $this->ignoredKeys($ws))) continue;
            $state = DB::table(self::STATES)->where('workstation_id',$ws->id)->where('setting_group',$group)->first();
            $baseline = $state ? $this->decode($state->baseline) : $this->values($ws->preferences()->orderBy('id')->get(),$keys);
            $outbound=array_merge($this->decode($state->outbound_keys ?? null),[$name]);
            $this->saveState($ws->id,$group,$baseline,true,(int)($state->web_revision ?? 0)+1,$state,$outbound);
            break;
        }
    }

    /** Called under the same workstation lock as PREFERENCES; mutates only the allowed input/outbound rows. */
    public function reconcile(Workstation $ws, Collection $rows, array &$incoming, array $ignored = []): array
    {
        if (!$this->applicable($ws)) return [];
        $ignored = array_merge($ignored,$this->ignoredKeys($ws));
        $states = DB::table(self::STATES)->where('workstation_id',$ws->id)->get()->keyBy('setting_group');
        $open = DB::table(self::CONFLICTS)->where('workstation_id',$ws->id)->where('status','open')->orderBy('id')->get()->keyBy('setting_group');
        $blocked = [];
        foreach ($this->groups() as $group => $keys) {
            if (array_intersect($keys,$ignored)) continue;
            $current = $this->values($rows,$keys);
            $received = [];
            foreach ($keys as $key) if (array_key_exists($key,$incoming) && (is_scalar($incoming[$key]) || $incoming[$key] === null)) $received[$key]=$this->scalar($incoming[$key]);
            $state = $states->get($group);
            $pending = (bool)($state->awaiting_ack ?? false) || $rows->contains(fn($row)=>in_array($row->name,$keys,true) && (int)$row->sync===0);
            $conflict = $open->get($group);
            $outbound=array_merge($this->decode($state->outbound_keys ?? null),$rows->filter(fn($row)=>in_array($row->name,$keys,true)&&(int)$row->sync===0)->pluck('name')->all());
            if (!$state && !$received && !$pending && !$conflict) continue;
            // A pre-existing pending write has no reliable baseline: preserve differing client data for review.
            $baseline = $state ? $this->decode($state->baseline) : ($pending ? [] : $current);
            $proposal = array_replace($baseline,$received);
            $bothChanged = false;
            foreach ($received as $key=>$value) {
                if ((!array_key_exists($key,$current) || !$this->same($key,$value,$current[$key]))
                    && (!array_key_exists($key,$baseline) || !$this->same($key,$value,$baseline[$key]))) $bothChanged=true;
            }
            $converged = $received && $current && $this->matches($proposal,$current);
            if ($conflict && $converged) {
                DB::table(self::CONFLICTS)->where('id',$conflict->id)->update(['status'=>'resolved','resolution'=>'converged','resolved_at'=>now(),'updated_at'=>now()]);
                $conflict=null;
            }
            if ($conflict || ($pending && $bothChanged && !$converged)) {
                // Preserve every distinct proposal; a newer observed proposal supersedes, never erases, its predecessor.
                $client = $conflict ? array_replace($this->decode($conflict->client_values),$received) : $proposal;
                $fingerprint=hash('sha256',$this->encode($current).'|'.$this->encode($client));
                if (!$conflict || $conflict->fingerprint !== $fingerprint) {
                    if ($conflict) DB::table(self::CONFLICTS)->where('id',$conflict->id)->update(['status'=>'superseded','updated_at'=>now()]);
                    DB::table(self::CONFLICTS)->insert(['workstation_id'=>$ws->id,'setting_group'=>$group,'baseline_values'=>$this->encode($baseline),'web_values'=>$this->encode($current),'client_values'=>$this->encode($client),'fingerprint'=>$fingerprint,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
                }
                foreach ($keys as $key) { $blocked[]=$key; unset($incoming[$key]); }
                $this->saveState($ws->id,$group,$baseline,true,(int)($state->web_revision ?? 0),$state,$outbound);
                continue;
            }
            if ($pending && !$converged) {
                // Delivery is not acknowledgement. Retry the same desired values; do not accept a stale echo.
                foreach ($received as $key=>$value) if (array_key_exists($key,$current) && $this->same($key,$value,$current[$key])) $baseline[$key]=$value;
                foreach ($rows as $row) if (in_array($row->name,$outbound,true)) $row->sync=0;
                foreach ($keys as $key) unset($incoming[$key]);
                $this->saveState($ws->id,$group,$baseline,true,(int)($state->web_revision ?? 0),$state,$outbound);
            } else {
                $this->saveState($ws->id,$group,$proposal,false,(int)($state->web_revision ?? 0),$state);
            }
        }
        return array_values(array_unique($blocked));
    }

    private function groupLabel(string $group): string
    {
        return ['white_level'=>'Maximum luminance','black_level'=>'Minimum luminance','white_point'=>'White point','response'=>'Calibration response','gamut'=>'Gamut','qa_regulation'=>'QA regulation'][$group] ?? preg_replace('/(?<!^)([A-Z])/', ' $1', $group);
    }

    public function review(Workstation $ws): array
    {
        if (!$this->applicable($ws)) return [];
        $rows=$ws->preferences()->orderBy('id')->get();$ignored=$this->ignoredKeys($ws);
        $states=DB::table(self::STATES)->where('workstation_id',$ws->id)->get()->keyBy('setting_group');
        $result=[];
        foreach (DB::table(self::CONFLICTS)->where('workstation_id',$ws->id)->where('status','open')->orderBy('id')->get() as $record) {
            $keys=$this->groups()[$record->setting_group] ?? [];$web=$this->values($rows,$keys);$client=$this->decode($record->client_values);
            $result[]=['id'=>$record->id,'group'=>$record->setting_group,'label'=>$this->groupLabel($record->setting_group),'web'=>$web,'client'=>$client,'baseline'=>$this->decode($record->baseline_values),'web_revision'=>(int)($states->get($record->setting_group)->web_revision ?? 0),'web_hash'=>hash('sha256',$this->encode($web)),'observed_at'=>$record->created_at,'policy_managed'=>(bool)array_intersect($keys,$ignored),'client_complete'=>!array_diff(array_keys($web),array_keys($client))];
        }
        return $result;
    }

    /** Explicit selection only; caller holds workstation lock and checks account scope. */
    public function resolve(Workstation $ws, int $id, string $choice, int $revision, string $webHash, int $actor): void
    {
        abort_unless($this->applicable($ws),404);
        $review=collect($this->review($ws))->firstWhere('id',$id);abort_unless($review,409,'This conflict has already changed. Reload the review.');
        abort_if($review['policy_managed'],409,'These settings are managed by a policy. Review the policy assignment.');
        abort_unless($review['web_revision']===$revision && hash_equals($review['web_hash'],$webHash),409,'Web settings changed while this review was open. Reload before choosing.');
        abort_unless(in_array($choice,['web','client'],true),422);
        if ($choice==='client') {
            abort_unless($review['client_complete'],409,'Wait for the complete client settings before applying this group.');
            foreach ($review['client'] as $name=>$value) {
                if (in_array($name,['WhiteLevel','BlackLevel','ColorTemperature','ColorTemperatureAdjustment'],true) && trim($value)==='') throw ValidationException::withMessages(['conflict'=>'The client sent an empty calibration target. Review that setting manually.']);
                if ($ws->preferences()->where('name',$name)->count()>1) throw ValidationException::withMessages(['conflict'=>'Duplicate setting rows must be reviewed first.']);
                $ws->updatePreference($name,$value);
            }
        }
        $state=DB::table(self::STATES)->where('workstation_id',$ws->id)->where('setting_group',$review['group'])->first();
        // Remember the last client proposal so a delayed retry does not immediately recreate the same conflict.
        $selected=$choice==='client'?$review['client']:$review['web'];
        $outbound=$this->decode($state->outbound_keys ?? null);
        foreach($selected as $name=>$value) if(!array_key_exists($name,$review['client'])||!$this->same($name,$value,$review['client'][$name]))$outbound[]=$name;
        $this->saveState($ws->id,$review['group'],$review['client'],true,(int)($state->web_revision ?? 0)+1,$state,$outbound);
        DB::table('workstation_preferences')->where('workstation_id',$ws->id)->whereIn('name',array_unique($outbound))->update(['sync'=>0]);
        DB::table(self::CONFLICTS)->where('id',$id)->update(['status'=>'resolved','resolution'=>$choice,'resolved_by'=>$actor,'resolved_at'=>now(),'updated_at'=>now()]);
    }
}
