<?php

namespace App\Services\Operations;

use App\Support\ViewerClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read-only widget evidence; uses the same legacy clock decoder as reports. */
final class WidgetHistory
{
    public function records(Collection $displays, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $byId = $displays->keyBy('id');
        if ($byId->isEmpty()) return collect();
        $records = collect();
        // +/- 48 h includes native wall-clock epochs before exact decoding.
        DB::table('histories')->whereIn('display_id', $byId->keys())->whereNull('deleted_at')
            ->whereBetween('time', [$from->timestamp - 172800, $to->timestamp + 172800])
            ->select(['id','display_id','time','header','type','name','result','disabled'])
            ->orderBy('id')->chunkById(250, function ($batch) use (&$records, $byId, $from, $to) {
                foreach ($batch as $row) {
                    $display = $byId[$row->display_id];
                    $at = ViewerClock::historyTimestamp($row, $display->workstation?->workgroup?->facility?->timezone ?: 'UTC');
                    if ($at < $from->timestamp || $at > $to->timestamp) continue;
                    $local = CarbonImmutable::createFromTimestampUTC($at)->setTimezone($from->timezone);
                    $records->push((object) [
                        'id'=>(int)$row->id, 'display_id'=>(int)$row->display_id,
                        'display'=>trim($display->manufacturer.' '.$display->model).' ('.$display->serial.')',
                        'at'=>$at, 'day'=>$local->toDateString(), 'time'=>$local->format('d M Y H:i'),
                        'type'=>(int)$row->type, 'name'=>trim((string)$row->name) ?: $this->taskName((int)$row->type),
                        'result'=>$row->disabled ? 'excluded' : match((int)$row->result) {2=>'pass',3=>'failed',4=>'skipped',5=>'canceled',default=>'unknown'},
                    ]);
                }
            });
        return $records->sortByDesc(fn($row)=>sprintf('%020d-%020d',$row->at,$row->id))->values();
    }

    public function groups(Collection $records): Collection
    {
        return $records->groupBy(fn($row)=>json_encode([$row->day,$row->name,$row->result]))
            ->map(function ($items) {
                $first=$items->first();
                return (object)['day'=>$first->day,'category'=>$first->name,'result'=>$first->result,
                    'total'=>$items->count(),'sample_id'=>$first->id,'source'=>'PerfectLum history','at'=>$first->at];
            })->sortByDesc('at')->values();
    }

    public function usage(Collection $displays): array
    {
        if ($displays->isEmpty()) return [];
        $out=[]; $expected=$displays->count();
        DB::table('display_hours')->whereIn('display_id',$displays->pluck('id'))
            ->orderByDesc('start')->orderByDesc('updated_at')->orderByDesc('id')
            ->select(['id','display_id','start','duration','updated_at'])
            ->chunk(250,function($rows) use (&$out,$expected) {
                foreach($rows as $row) {
                    if(isset($out[$row->display_id])) continue;
                    $date=substr((string)$row->start,0,10);
                    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) continue;
                    [$y,$m,$d]=array_map('intval',explode('-',$date));
                    if(!checkdate($m,$d,$y)) continue;
                    $out[$row->display_id]=['duration'=>is_numeric($row->duration) && (float)$row->duration>=0 ? (float)$row->duration/3600 : null,
                        'date'=>$date,'reported_at'=>$row->updated_at];
                }
                return count($out)<$expected;
            });
        return $out;
    }

    private function taskName(int $type): string
    {
        return match($type) {2=>'Calibration',3=>'Calibration Conformance',11=>'Display Luminance Conformance',71=>'QA Summary',default=>'Display Test'};
    }
}
