<?php

namespace App\Http\Controllers;

use App\Exports\WorkspaceTableExport;
use App\Services\DisplayAssets;
use App\Services\Operations\ScopeAccess;
use App\Support\ViewerClock;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

final class DisplayAssetsController extends Controller
{
    public function index(Request $request, DisplayAssets $assets, string $section = 'inventory')
    {
        abort_unless(isset(DisplayAssets::PAGES[$section]),404);
        $scope=ScopeAccess::fromRequest($request);
        $data=$assets->listing($request,$scope);
        $page=min(max(1,(int)$request->input('page',1)),max(1,(int)ceil($data['rows']->count()/25)));
        $rows=new LengthAwarePaginator($data['rows']->forPage($page,25),$data['rows']->count(),25,$page,
            ['path'=>$request->url(),'query'=>$request->query()]);
        return response()->view('assets.index', $data+[
            'assets'=>$assets,'records'=>$rows,'section'=>$section,'columns'=>DisplayAssets::COLUMNS[$section],
            'title'=>DisplayAssets::PAGES[$section],'activeMenu'=>DisplayAssets::PAGES[$section],
            'hideOperationsHeading'=>true,'scope'=>$scope,'timezone'=>ViewerClock::timezone(),
            'facilities'=>$scope->facilities()->orderBy('name')->get(['id','name']),
        ])->header('Cache-Control','private, no-store');
    }

    public function show(Request $request, DisplayAssets $assets, int $id)
    {
        $scope=ScopeAccess::fromRequest($request);
        $record=$assets->detail($scope,$id);
        $changes=DB::table('display_asset_changes')->where('display_id',$id)->orderByDesc('id')->limit(20)->get();
        return response()->view('assets.detail',compact('record','scope','changes'))
            ->header('Cache-Control','private, no-store');
    }

    public function update(Request $request, DisplayAssets $assets, int $id)
    {
        $assets->save($request,ScopeAccess::fromRequest($request),$id);
        return response()->json(['message'=>'Asset details saved.'])->header('Cache-Control','private, no-store');
    }

    public function export(Request $request, DisplayAssets $assets, string $section)
    {
        abort_unless(isset(DisplayAssets::PAGES[$section]),404);
        $request->validate(['format'=>'required|in:xlsx,pdf','columns'=>'nullable|string|max:100']);
        $data=$assets->listing($request,ScopeAccess::fromRequest($request));
        $keys=$request->filled('columns')?explode(',',$request->input('columns')):array_map(fn($i)=>'c'.$i,range(0,6));
        abort_unless(count($keys)>0 && count($keys)<=7 && count(array_unique($keys))===count($keys),422,'Choose valid columns.');
        foreach($keys as $key)abort_unless(preg_match('/^c[0-6]$/D',$key),422,'Unknown export column.');
        $indices=array_map(fn($k)=>(int)substr($k,1),$keys);
        $report=['eyebrow'=>'Assets','title'=>DisplayAssets::PAGES[$section],
            'subtitle'=>'Filtered asset records · Reported usage is daily client data, not lifetime backlight hours. Currency is recorded per asset.',
            'generatedAt'=>now()->setTimezone(ViewerClock::timezone())->format('d M Y H:i').' · '.ViewerClock::timezone(),
            'total'=>$data['rows']->count(),'columns'=>array_map(fn($i)=>DisplayAssets::COLUMNS[$section][$i],$indices),
            'rows'=>$data['rows']->map(function($r) use($assets,$section,$indices){$cells=$assets->cells($r,$section);return array_map(fn($i)=>$cells[$i],$indices);})->all()];
        $name='assets-'.$section.'-'.now()->format('Ymd-His');
        $response=$request->input('format')==='xlsx'?Excel::download(new WorkspaceTableExport($report),$name.'.xlsx')
            :app(ReportsController::class)->exportPdf($name,[],'reports.table_pdf',$report);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
