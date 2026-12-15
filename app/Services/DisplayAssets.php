<?php

namespace App\Services;

use App\Models\Display;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use App\Support\PerfectLumClient;
use App\Support\ViewerClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Asset planning belongs to the portal, never to CALTASKS or DISPLAYPREFS. */
final class DisplayAssets
{
    public const PAGES = ['inventory'=>'Asset Inventory', 'lifecycle'=>'Lifecycle & Warranty',
        'planning'=>'Replacement Planning', 'reports'=>'Asset Reports'];
    public const CURRENCIES = ['USD','EUR','GBP','SEK','NOK','DKK','CHF','CAD','AUD','NZD','JPY','CNY','HKD','SGD','IDR','INR','MYR','THB','KRW','AED','SAR','BRL','MXN','ZAR','PLN','CZK','TRY'];
    public const LABELS = [
        'warranty_end'=>'Warranty end date', 'guarantee_hours'=>'Backlight guarantee (hours)',
        'runtime_hours'=>'Backlight counter reading (hours)', 'runtime_date'=>'Counter reading date',
        'warranty_baseline_hours'=>'Counter at warranty start (hours)', 'warranty_start'=>'Warranty start date',
        'warranty_reference'=>'Warranty / counter reference', 'legacy_replacement_date'=>'Previous asset replacement plan', 'replacement_date'=>'Previous planned replacement date', 'display_expected_replacement_date'=>'Expected replacement date',
        'replacement_priority'=>'Replacement priority', 'replacement_reason'=>'Replacement reason',
        'replacement_budget'=>'Estimated replacement cost', 'currency'=>'Asset currency', 'service_notes'=>'Service notes',
    ];
    public const COLUMNS = [
        'inventory'=>['Display','Inventory number','Location','Installation date','Reported usage (hours)','Latest device state','Asset completeness'],
        'lifecycle'=>['Display','Purchase date','Installation date','Warranty end date','Backlight guarantee (hours)','Backlight runtime (hours)','Remaining backlight guarantee %'],
        'planning'=>['Display','Location','Planned replacement','Priority','Reason','Replacement budget','Review'],
        'reports'=>['Display','Location','Currency','Initial value','Current value','Replacement budget','Asset completeness'],
    ];

    public function query(ScopeAccess $scope)
    {
        return $scope->displays()->whereHas('workstation', PerfectLumClient::workstations(...));
    }

    public function requireDisplay(ScopeAccess $scope, int $id): Display
    {
        return $this->query($scope)->with(['workstation.workgroup.facility', 'workstation.preferences'=>fn($q)=>$q->where('name','appversion'), 'preferences'=>fn ($q) =>
            $q->whereIn('name',['InventoryNumber','Inventarnummer','InstalationDate'])])->findOrFail($id);
    }

    public function date(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^(\d{4})[.-](\d{2})[.-](\d{2})(?:[ T].*)?$/D', $value, $m)
            || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
        return "$m[1]-$m[2]-$m[3]";
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) && is_finite((float)$value) ? (float)$value : null;
    }

    public function warrantyRemaining(array $data): ?float
    {
        $hours=$this->number($data['runtime_hours']??null);
        $baseline=$this->number($data['warranty_baseline_hours']??null);
        $limit=$this->number($data['guarantee_hours']??null);
        $start=$this->date($data['warranty_start']??null);
        $read=$this->date($data['runtime_date']??null);
        if ($hours===null || $baseline===null || !$limit || $limit<=0 || !$start || !$read
            || $read<$start || $hours<$baseline || !trim($data['warranty_reference']??'')) return null;
        return round(max(0, min(100, 100 * (1 - ($hours-$baseline)/$limit))), 1);
    }

    /** Last received valid daily value; duplicates are not accumulated twice. */
    private function usage(array $ids): array
    {
        if (!$ids) return [];
        $latest=DB::table('display_hours')->whereIn('display_id',$ids)
            ->selectRaw('MAX(id) AS id')->groupBy('display_id')->groupByRaw('DATE(start)');
        // Aggregate in the database, so a long-running fleet does not load every
        // daily log into PHP. DISPLAYHOURS is seconds per day, not a hardware meter.
        $totals=DB::table('display_hours')->whereIn('id',$latest)->whereBetween('duration',[0,86400])
            ->whereRaw('DATE(start) >= ?', ['0001-01-01'])
            ->whereRaw('DATE(start) <= ?', [CarbonImmutable::now(ViewerClock::timezone())->toDateString()])
            ->groupBy('display_id')->selectRaw('display_id, SUM(duration) AS seconds, COUNT(*) AS days, MIN(DATE(start)) AS first_day, MAX(DATE(start)) AS last_day')->get();
        $result=[];
        foreach ($totals as $row) {
            $result[(int)$row->display_id]=['seconds'=>(float)$row->seconds,'days'=>(int)$row->days,
                'from'=>$row->first_day,'to'=>$row->last_day];
        }
        return $result;
    }

    public function present(Display $d, ?object $profile=null, ?array $usage=null): array
    {
        $meta=$profile ? (json_decode($profile->data,true)?:[]) : [];
        $preferences=$d->preferences->pluck('value','name');
        $facility=$d->workstation->workgroup->facility;
        $today=CarbonImmutable::now(ViewerClock::timezone())->toDateString();
        $install=$this->date($preferences->get('InstalationDate'));
        $purchase=$this->date($d->purchase_date);
        $replacement=$this->date($d->expected_replacement_date);
        $currency=app(AssetCurrency::class)->info($d,$meta);
        $warranty=$meta['warranty_end']??null;
        $inventory=trim($preferences->get('InventoryNumber')?:$preferences->get('Inventarnummer',''));
        $missing=[];
        foreach (['Inventory number'=>$inventory,'Installation date'=>$install,'Purchase date'=>$purchase,'Warranty end date'=>$warranty] as $label=>$value) {
            if (!$value) $missing[]=$label;
        }
        $review=[];
        if ($replacement && $replacement<=$today) $review[]='Replacement date reached';
        if ($warranty && $warranty<$today) $review[]='Warranty date passed';
        if ((int)$d->status===2) $review[]='Client reported an issue';
        $remaining=$this->warrantyRemaining($meta);
        if ($remaining!==null && $remaining<=0) $review[]='Recorded warranty hours used';
        if(!empty($meta['legacy_replacement_date']))$review[]='Previous replacement plan needs review';
        return ['id'=>(int)$d->id,'name'=>trim($d->manufacturer.' '.$d->model)?:'Display '.$d->id,
            'serial'=>$d->serial,'inventory'=>$inventory?:null,'location'=>$facility->name.' / '.$d->workstation->workgroup->name.' / '.$d->workstation->name,
            'facility'=>$facility->name,'installation_date'=>$install,'purchase_date'=>$purchase,
            'age_years'=>$install && $install<=$today ? round(CarbonImmutable::parse($install)->diffInDays(CarbonImmutable::parse($today))/365.25,1) : null,
            'initial_value'=>$d->initial_value,'current_value'=>$d->current_value,'expected_value'=>$d->expected_value,
            'annual_depreciation'=>$d->annual_straight_line,'monthly_depreciation'=>$d->monthly_straight_line,
            'existing_replacement_date'=>$this->date($d->expected_replacement_date),
            'replacement_date'=>$replacement,'replacement_priority'=>$meta['replacement_priority']??null,
            'replacement_reason'=>$meta['replacement_reason']??null,'replacement_budget'=>$meta['replacement_budget']??null,
            'currency'=>$currency['currency'],'facility_currency'=>$currency['facility_currency'],'recorded_currency'=>$currency['recorded_currency'],'warranty_end'=>$warranty,
            'warranty_state'=>$warranty ? ($warranty<$today?'Date passed':'Within dates') : 'Not configured',
            'guarantee_hours'=>$meta['guarantee_hours']??null,'runtime_hours'=>$meta['runtime_hours']??null,
            'remaining_percent'=>$remaining,'reported_usage'=>$usage ? round($usage['seconds']/3600,2) : null,
            'usage'=>$usage, 'device_state'=>match((int)$d->status){1=>'OK',2=>'Issue reported',default=>'Not reported'},
            'missing'=>$missing,'completeness'=>4-count($missing),'review'=>$review,
            'meta'=>$meta,'version'=>(int)($profile->version??0),
            'updated_at'=>$profile?->updated_at,
            'client_version'=>(string)$d->workstation->preferences->firstWhere('name','appversion')?->value];
    }

    public function listing(Request $request, ScopeAccess $scope): array
    {
        $filters=$request->validate(['search'=>'nullable|string|max:150','status'=>['nullable',Rule::in(['missing','warranty','replacement','issue'])],
            'sort'=>['nullable',Rule::in(['display','installation','warranty','replacement','usage'])], 'direction'=>['nullable',Rule::in(['asc','desc'])], 'page'=>'nullable|integer|min:1']);
        $selection=ScopeSelection::fromRequest($request,$scope);
        $query=$this->query($scope)->with(['workstation.workgroup.facility','workstation.preferences'=>fn($q)=>$q->where('name','appversion'),'preferences'=>fn ($q)=>$q->whereIn('name',['InventoryNumber','Inventarnummer','InstalationDate'])]);
        if ($selection['facility_id']) $query->whereHas('workstation.workgroup',fn($q)=>$q->where('facility_id',$selection['facility_id']));
        if ($selection['workgroup_id']) $query->whereHas('workstation',fn($q)=>$q->where('workgroup_id',$selection['workgroup_id']));
        if ($selection['workstation_id']) $query->where('workstation_id',$selection['workstation_id']);
        if ($search=trim($filters['search']??'')) {
            $query->where(function($q) use($search){
                foreach(['manufacturer','model','serial'] as $column) $q->orWhere($column,'like','%'.addcslashes($search,'%_\\').'%');
                $q->orWhereHas('preferences',fn($p)=>$p->whereIn('name',['InventoryNumber','Inventarnummer'])->where('value','like','%'.addcslashes($search,'%_\\').'%'));
            });
        }
        $displays=$query->orderBy('id')->limit(10001)->get();
        abort_if($displays->count()>10000,422,'Select a facility or narrow the search to at most 10,000 displays.');
        $profiles=DB::table('display_asset_profiles')->whereIn('display_id',$displays->modelKeys())->get()->keyBy('display_id');
        $usage=$this->usage($displays->modelKeys());
        $rows=$displays->map(fn($d)=>$this->present($d,$profiles->get($d->id),$usage[$d->id]??null))->filter(function($r) use($filters) {
            return match($filters['status']??'') {
                'missing'=>count($r['missing'])>0,'warranty'=>$r['warranty_state']==='Date passed',
                'replacement'=>in_array('Replacement date reached',$r['review'],true),'issue'=>$r['device_state']==='Issue reported',default=>true,
            };
        });
        $field=['display'=>'name','installation'=>'installation_date','warranty'=>'warranty_end','replacement'=>'replacement_date','usage'=>'reported_usage'][$filters['sort']??'display'];
        $direction=($filters['direction']??'asc')==='desc'?-1:1;
        $rows=$rows->sort(function($a,$b) use($field,$direction){
            if ($a[$field]===null || $b[$field]===null) return ($a[$field]===null)<=>($b[$field]===null) ?: $a['id']<=>$b['id'];
            return $direction*(is_numeric($a[$field])&&is_numeric($b[$field])?$a[$field]<=>$b[$field]:strnatcasecmp((string)$a[$field],(string)$b[$field])) ?: $a['id']<=>$b['id'];
        })->values();
        $budgets=[];$uncategorized=0;
        foreach($rows as $r) if($r['replacement_budget']!==null){if($r['currency'])$budgets[$r['currency']]=($budgets[$r['currency']]??0)+(float)$r['replacement_budget'];else$uncategorized++;}
        ksort($budgets);
        return ['rows'=>$rows,'selection'=>$selection,'summary'=>['total'=>$rows->count(),
            'missing'=>$rows->filter(fn($r)=>count($r['missing'])>0)->count(),
            'warranty'=>$rows->where('warranty_state','Date passed')->count(),
            'review'=>$rows->filter(fn($r)=>count($r['review'])>0)->count(),
            'budgets'=>$budgets,'unassigned_budgets'=>$uncategorized]];
    }

    public function detail(ScopeAccess $scope, int $id): array
    {
        $d=$this->requireDisplay($scope,$id);
        return $this->present($d,DB::table('display_asset_profiles')->where('display_id',$id)->first(),$this->usage([$id])[$id]??null);
    }

    public function save(Request $request, ScopeAccess $scope, int $id): void
    {
        $scope->authorizeWrite();$display=$this->requireDisplay($scope,$id);
        $rules=['version'=>'required|integer|min:0'];
        foreach(['warranty_end','runtime_date','warranty_start'] as $key)$rules[$key]='nullable|date_format:Y-m-d';
        foreach(['guarantee_hours','runtime_hours','warranty_baseline_hours'] as $key)$rules[$key]='nullable|numeric|min:0|max:10000000';
        $rules['guarantee_hours']='nullable|numeric|gt:0|max:10000000';
        $rules+=['replacement_budget'=>'nullable|numeric|min:0|max:9999999999.99',
            'currency'=>['nullable',Rule::in(self::CURRENCIES)],
            'replacement_priority'=>['nullable',Rule::in(['Low','Normal','High'])],
            'replacement_reason'=>'nullable|string|max:500','warranty_reference'=>'nullable|string|max:500','service_notes'=>'nullable|string|max:2000'];
        $data=$request->validate($rules);$version=(int)$data['version'];unset($data['version']);
        foreach($data as $k=>$v){if(is_string($v))$v=trim($v);$data[$k]=$v===''?null:$v;}
        DB::transaction(function() use($scope,$id,$version,$data){
            // Serialize metadata edits only. The lock is released before any response or I/O.
            $display=$this->query($scope)->with('workstation.workgroup')->whereKey($id)->lockForUpdate()->firstOrFail();
            $row=DB::table('display_asset_profiles')->where('display_id',$id)->first();
            abort_unless((int)($row->version??0)===$version,409,'This asset changed in another session. Reopen it before saving.');
            $before=$row?(json_decode($row->data,true)?:[]):[];$after=array_replace($before,$data);
            $currency=app(AssetCurrency::class)->info($display,$before);
            if(array_key_exists('currency',$data) && $data['currency']!==$currency['currency']) abort(409,'The currency changed. Reopen this asset before saving.');
            if(($after['replacement_budget']??null)!==null) {
                if(!$currency['currency']) throw ValidationException::withMessages(['currency'=>'Set the default asset currency in Facility settings before entering monetary values.']);
                $after['currency']=$currency['currency'];
            } else {
                if($currency['recorded_currency'])$after['currency']=$currency['recorded_currency'];
                else unset($after['currency']);
            }
            $fail=fn($field,$message)=>throw ValidationException::withMessages([$field=>$message]);
            if(($after['replacement_budget']??null)!==null && !($after['currency']??null))$fail('currency','Choose a currency for the replacement budget.');
            if(($after['runtime_hours']??null)!==null && (!($after['runtime_date']??null)||!($after['warranty_reference']??null)))$fail('runtime_date','Record the reading date and source/reference for a manual counter.');
            if(($after['runtime_date']??'')>CarbonImmutable::now(ViewerClock::timezone())->toDateString())$fail('runtime_date','A counter reading cannot be dated in the future.');
            if(($after['warranty_baseline_hours']??null)!==null && ($after['runtime_hours']??null)!==null && $after['warranty_baseline_hours']>$after['runtime_hours'])$fail('warranty_baseline_hours','The warranty baseline cannot exceed the recorded counter.');
            if(($after['warranty_start']??null)&&($after['warranty_end']??null)&&$after['warranty_start']>$after['warranty_end'])$fail('warranty_end','Warranty end must be on or after warranty start.');
            if(($after['runtime_date']??null)&&($after['warranty_start']??null)&&$after['runtime_date']<$after['warranty_start'])$fail('runtime_date','The reading must be on or after the warranty start.');
            if($before==$after)return;
            $now=now();$values=['data'=>json_encode($after,JSON_THROW_ON_ERROR),'version'=>$version+1,'updated_by'=>$scope->user()->id,'updated_at'=>$now];
            if($row)DB::table('display_asset_profiles')->where('display_id',$id)->update($values);
            else DB::table('display_asset_profiles')->insert(['display_id'=>$id,'created_at'=>$now]+$values);
            DB::table('display_asset_changes')->insert(['display_id'=>$id,'actor_id'=>$scope->user()->id,
                'before_data'=>json_encode($before,JSON_THROW_ON_ERROR),'after_data'=>json_encode($after,JSON_THROW_ON_ERROR),'created_at'=>$now]);
        });
    }

    public function cells(array $r, string $section): array
    {
        $date=fn($v)=>$v?CarbonImmutable::parse($v)->format('d M Y'):'Not configured';
        $num=fn($v)=>$v===null||$v===''?'Not configured':number_format((float)$v,2);
        $display=$r['name']."\n".($r['serial']?:'No serial reported');
        $money=$r['currency']?($r['currency'].' '):'Currency not set · ';
        $completeness=$r['completeness'].' / 4'.($r['missing']?' · Missing: '.implode(', ',$r['missing']):' complete');
        return match($section){
            'inventory'=>[$display,$r['inventory']?:'Not configured',$r['location'],$date($r['installation_date']),
                $r['reported_usage']===null?'Not reported':$num($r['reported_usage']).' h · '.$r['usage']['days'].' reported days',$r['device_state'],$completeness],
            'lifecycle'=>[$display,$date($r['purchase_date']),$date($r['installation_date']),$date($r['warranty_end']),$num($r['guarantee_hours']),
                $r['runtime_hours']===null?'Not reported':$num($r['runtime_hours']).' · Manual reading',
                $r['remaining_percent']===null?'Not available':$r['remaining_percent'].'% · At recorded reading'],
            'planning'=>[$display,$r['location'],$date($r['replacement_date']),$r['replacement_priority']?:'Not set',$r['replacement_reason']?:'Not configured',
                $r['replacement_budget']===null?'Not configured':$money.$num($r['replacement_budget']),$r['review']?implode(' · ',$r['review']):'No date or device flag'],
            'reports'=>[$display,$r['location'],$r['currency']?:'Not set',$num($r['initial_value']),$num($r['current_value']),$num($r['replacement_budget']),$completeness],
        };
    }
}
