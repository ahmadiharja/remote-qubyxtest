<?php

namespace App\Http\Controllers;

use App\Services\Operations\ScopeAccess;
use App\Services\Products\ChromaReportCatalog;
use App\Services\Products\ChromaWorkspace;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

final class ChromaReportsController extends Controller
{
    public function show(Request $request,ChromaWorkspace $workspace,string $product,int $history)
    {
        $data=$this->data($request,$workspace,$product,$history);
        return response()->json(['report'=>$data['history'],'sections'=>ChromaReportCatalog::sections($data['history']['steps'])])
            ->header('Cache-Control','private, no-store');
    }

    public function pdf(Request $request,ChromaWorkspace $workspace,string $product,int $history)
    {
        $data=$this->data($request,$workspace,$product,$history);
        return $this->document($data,'perfectchroma-report-'.$history.'.pdf',false);
    }

    public function export(Request $request,ChromaWorkspace $workspace,string $product)
    {
        $format=$request->query('format','csv');abort_unless(in_array($format,['csv','xlsx','pdf'],true),422);
        $copy=clone $request;$copy->query->remove('history');
        $data=$this->data($copy,$workspace,$product,null,true);
        if ($request->has('columns') || $format==='xlsx') {
            $labels=['Report','Display','Performed','Result','Linked task'];
            $selection=$request->input('columns','c0,c1,c2,c3,c4');
            abort_unless(is_string($selection)&&strlen($selection)<=40,422,'Invalid report columns.');
            $columns=explode(',',$selection);
            abort_if(count($columns)!==count(array_unique($columns))||!in_array('c0',$columns,true)||array_diff($columns,['c0','c1','c2','c3','c4']),422,'Invalid report columns.');
            $displays=collect($data['displays'])->keyBy('id');
            $rows=collect($data['historyExport'])->map(function($row)use($displays,$columns){
                $d=$displays->get($row['displayid'],[]);$task=$row['task'];
                $secondary=($d['SerialNumber']??'')!==($d['Model']??'')?($d['SerialNumber']??''):($d['Manufacturer']??'');
                $date=str_replace([' · client time',' · stored time fallback'],['',' (stored)'],$row['date']);
                $result=['2'=>'Passed','3'=>'Review','4'=>'Skipped','5'=>'Cancelled'][(string)$row['result']]??'Not reported';
                $cells=[($row['label']??$row['name']).' #'.$row['id'],($d['Model']??'Display '.$row['displayid'])."\n".$secondary,
                    $date,$result,$task?'#'.$task['id']."\n".self::schedule($task['scheduleType']):'—'];
                return array_map(fn($key)=>$cells[(int)substr($key,1)],$columns);
            })->values()->all();
            abort_if(count($rows)>10000,422,'Narrow the filters to export at most 10,000 records.');
            $report=['eyebrow'=>'PerfectChroma','title'=>'PerfectChroma History & Reports',
                'subtitle'=>'Matching records in the current visible column order. Times: '.$data['source']['timezone'].'.',
                'generatedAt'=>now()->setTimezone($data['source']['timezone'])->format('d M Y H:i'),
                'total'=>count($rows),'columns'=>array_map(fn($key)=>$labels[(int)substr($key,1)],$columns),'rows'=>$rows];
            $response=$format==='pdf'
                ?Pdf::loadView('product.chroma.table-export-pdf',['report'=>$report,'logo'=>ChromaReportCatalog::logoData()])
                    ->setPaper('a4','landscape')->setOptions(['isRemoteEnabled'=>false,'defaultFont'=>'DejaVu Sans'])->download('perfectchroma-history.pdf')
                :\Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\WorkspaceTableExport($report),'perfectchroma-history.xlsx');
            $response->headers->set('Cache-Control','private, no-store');return $response;
        }
        if ($format==='pdf') return $this->document($data,'perfectchroma-history.pdf',true);
        $displays=collect($data['displays'])->keyBy('id');
        $safe=static function($value): string {
            $text=ChromaReportCatalog::text($value);
            return preg_match('/^[\s\x00-\x1f]*[=+@-]/u',$text)?"'".$text:$text;
        };
        return response()->streamDownload(function()use($data,$displays,$safe){
            $stream=fopen('php://output','w');fwrite($stream,"\xEF\xBB\xBF");
            fputcsv($stream,['Report ID','Report','Category','Display','Serial','Workstation','Workgroup','Performed','Date source','Result','Linked task','Schedule'],',','"','');
            foreach($data['historyExport'] as $row){
                $d=$displays->get($row['displayid'],[]);$task=$row['task'];
                $values=[$row['id'],$row['name'],ucfirst($row['category']),$d['Model']??'',$d['SerialNumber']??'',
                    $data['workstation']['WorkstationName'],$data['workstation']['workgroupName'],$row['date'],$row['dateSource'],
                    self::result($row['result']),$task?'#'.$task['id']:'No linked task',$task?self::schedule($task['scheduleType']):''];
                fputcsv($stream,array_map($safe,$values),',','"','');
            }
            fclose($stream);
        },'perfectchroma-history.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }

    private function data(Request $request,ChromaWorkspace $workspace,string $product,?int $history=null,bool $export=false): array
    {
        abort_unless($product==='perfectchroma',404);
        $scope=ScopeAccess::fromRequest($request);$scope->authorizeRead();
        $copy=clone $request;
        if($history!==null)$copy->query->set('history',(string)$history);
        return $workspace->data($scope->user(),$copy,$export);
    }

    private function document(array $data,string $filename,bool $list)
    {
        $pdf=Pdf::loadView('product.chroma.report-pdf',[
            'data'=>$data,'list'=>$list,'sections'=>$list?[]:ChromaReportCatalog::sections($data['history']['steps']),
            'logo'=>ChromaReportCatalog::logoData(),
            'printedAt'=>now()->setTimezone($data['source']['timezone'])->format('d M Y H:i T'),
        ])->setPaper('a4',$list?'landscape':'portrait')->setOptions(['isRemoteEnabled'=>false,'defaultFont'=>'DejaVu Sans']);
        return $pdf->download($filename)->header('Cache-Control','private, no-store');
    }

    public static function result($result): string
    {
        return ['2'=>'Passed','3'=>'Outside limits','4'=>'Skipped','5'=>'Cancelled'][(string)$result]??'Not reported';
    }

    public static function schedule($type): string
    {
        return ['Start-up','Once','Daily','Weekly','Monthly','Quarterly','Semiannually','Annually'][(int)$type]??'Not reported';
    }
}
