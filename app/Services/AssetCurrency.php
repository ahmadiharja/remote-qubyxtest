<?php

namespace App\Services;

use App\Models\Display;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Web asset values only; never changes client calibration/sync preferences. */
final class AssetCurrency
{
    public const MONEY = ['initial_value','current_value','expected_value','annual_straight_line','monthly_straight_line'];

    public function facility(int $id): ?string
    {
        $request=request();$key='asset.facility_currency.'.$id;
        if($request->attributes->has($key))return $request->attributes->get($key);
        // Compatibility with isolated fixtures and installations before migration.
        $currency=Schema::hasTable('facility_asset_settings')
            ? DB::table('facility_asset_settings')->where('facility_id',$id)->value('currency') : null;
        $request->attributes->set($key,$currency);return $currency;
    }

    public function saveFacility(Request $request, int $id): void
    {
        if (!$request->has('asset_currency')) return;
        $data=$request->validate(['asset_currency'=>['nullable',Rule::in(DisplayAssets::CURRENCIES)]]);
        DB::table('facility_asset_settings')->updateOrInsert(['facility_id'=>$id],
            ['currency'=>$data['asset_currency']?:null,'updated_at'=>now(),'created_at'=>now()]);
        $request->attributes->set('asset.facility_currency.'.$id,$data['asset_currency']?:null);
    }

    public function info(Display $display, ?array $metadata=null): array
    {
        if ($metadata===null) {
            $metadata=Schema::hasTable('display_asset_profiles')
                ? json_decode(DB::table('display_asset_profiles')->where('display_id',$display->id)->value('data')??'{}',true) : [];
        }
        $default=$this->facility((int)$display->workstation->workgroup->facility_id);
        $recorded=$metadata['currency']??null;
        return ['currency'=>$recorded?:$default,'facility_currency'=>$default,'recorded_currency'=>$recorded];
    }

    /** Called inside the existing display-save transaction. No I/O under lock. */
    public function recordFinancialSave(Display $display, Request $request): void
    {
        $changed=false;$hasAmount=false;
        foreach(self::MONEY as $field) {
            if (!$request->has($field)) continue;
            $value=$request->input($field);
            if ($value===null || $value==='') continue;
            $hasAmount=true;
            if (!is_numeric($display->{$field}) || (float)$display->{$field} !== (float)$value) $changed=true;
        }
        if (!$hasAmount) return;
        // Assets and financial saves take locks in the same order: display, profile.
        Display::whereKey($display->id)->lockForUpdate()->firstOrFail();
        $profile=Schema::hasTable('display_asset_profiles') ? DB::table('display_asset_profiles')->where('display_id',$display->id)->lockForUpdate()->first() : null;
        $before=$profile?(json_decode($profile->data,true)?:[]):[];
        $info=$this->info($display,$before);
        if ($changed && !$info['currency']) throw ValidationException::withMessages(['asset_currency'=>'Set the default asset currency in Facility settings before entering monetary values.']);
        if (!$info['currency'] || $info['recorded_currency']) return;
        // A stale open form must never relabel a value after facility currency changed.
        if ($request->has('asset_currency') && $request->input('asset_currency')!==$info['currency']) abort(409,'The facility currency changed. Reopen display settings before saving.');
        if (!Schema::hasTable('display_asset_profiles')) return;
        $after=$before+['currency'=>$info['currency']];$now=now();
        $values=['data'=>json_encode($after,JSON_THROW_ON_ERROR),'version'=>(int)($profile->version??0)+1,
            'updated_by'=>$request->session()->get('id'),'updated_at'=>$now];
        if($profile)DB::table('display_asset_profiles')->where('display_id',$display->id)->update($values);
        else DB::table('display_asset_profiles')->insert(['display_id'=>$display->id,'created_at'=>$now]+$values);
        DB::table('display_asset_changes')->insert(['display_id'=>$display->id,'actor_id'=>$request->session()->get('id'),
            'before_data'=>json_encode($before),'after_data'=>json_encode($after),'created_at'=>$now]);
    }
}
