<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** One-time preservation of plans entered before Assets shared the display date. */
final class ReconcileAssetDates
{
    public function run(): array
    {
        $counts=['copied'=>0,'same'=>0,'conflict'=>0,'invalid'=>0];
        foreach(DB::table('display_asset_profiles')->orderBy('display_id')->pluck('display_id') as $id) {
            DB::transaction(function()use($id,&$counts){
                $display=DB::table('displays')->where('id',$id)->lockForUpdate()->first();
                $profile=DB::table('display_asset_profiles')->where('display_id',$id)->lockForUpdate()->first();
                $before=$profile?(json_decode($profile->data,true)?:[]):[];
                $legacy=$before['replacement_date']??null;
                if(!$display || !$legacy)return;
                $date=app(DisplayAssets::class)->date($legacy);
                if(!$date){$counts['invalid']++;return;}
                $current=app(DisplayAssets::class)->date($display->expected_replacement_date);
                $after=$before;unset($after['replacement_date']);
                if(!$display->expected_replacement_date) {
                    DB::table('displays')->where('id',$id)->update(['expected_replacement_date'=>$date]);
                    $counts['copied']++;$next=$date;
                } elseif($current===$date) {$counts['same']++;$next=$current;}
                else {$after['legacy_replacement_date']=$legacy;$counts['conflict']++;$next=$display->expected_replacement_date;}
                DB::table('display_asset_profiles')->where('display_id',$id)->update(['data'=>json_encode($after,JSON_THROW_ON_ERROR),'version'=>$profile->version+1,'updated_at'=>now()]);
                DB::table('display_asset_changes')->insert(['display_id'=>$id,'actor_id'=>0,
                    'before_data'=>json_encode($before+['display_expected_replacement_date'=>$display->expected_replacement_date]),
                    'after_data'=>json_encode($after+['display_expected_replacement_date'=>$next]),'created_at'=>now()]);
            });
        }
        return $counts;
    }
}
