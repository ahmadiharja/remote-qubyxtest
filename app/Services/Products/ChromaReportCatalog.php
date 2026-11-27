<?php

namespace App\Services\Products;

/** Native report types are different from CALTASKS client_id values. */
final class ChromaReportCatalog
{
    public const TYPES = [
        'cal'=>'Calibration', 'con'=>'Conformance', 'awl'=>'Luminance calibration',
        'vwl'=>'Luminance conformance', 'vun'=>'Uniformity conformance', 'dtp'=>'Display test pattern',
    ];

    public static function describe(object $row): ?array
    {
        $name=mb_strtolower(trim((string)$row->name));
        if (preg_match('/mqsa|everlight|smpte|tg18|din\b|ny pdm|full black|online visual|medical/', $name)) return null;
        if ((int)$row->type===31) return null; // ICC metadata has its own display tab.
        $key=match(true) {
            str_contains($name,'luminance conformance')=>'vwl',
            str_contains($name,'luminance calibration')=>'awl',
            str_contains($name,'uniformity conformance'),str_contains($name,'verify uniformity')=>'vun',
            str_contains($name,'display test pattern')=>'dtp',
            (int)$row->type===3=>'con',
            (int)$row->type===2=>'cal',
            default=>null,
        };
        return $key ? ['taskType'=>$key,'label'=>self::TYPES[$key],
            'category'=>$key==='cal'?'calibration':'scheduler',
            'kind'=>['cal'=>'calibration','con'=>'conformance'][$key]??$key] : null;
    }

    public static function text($value): string
    {
        return html_entity_decode(strip_tags(is_scalar($value)?(string)$value:''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function logoData(): ?string
    {
        $path=public_path('assets/remoteqa/perfectchroma-official.svg');
        if(!is_file($path))return null;
        $document=new \DOMDocument;
        if(!$document->loadXML(file_get_contents($path),LIBXML_NONET))return null;
        $svg=$document->documentElement;
        // php-svg-lib does not reliably scale millimetre dimensions against
        // this CorelDRAW viewBox. Use its own coordinate dimensions for PDF.
        $box=preg_split('/[\s,]+/',trim($svg->getAttribute('viewBox')));
        if(count($box)===4&&is_numeric($box[2])&&is_numeric($box[3])){
            $svg->setAttribute('width',$box[2]);$svg->setAttribute('height',$box[3]);
        }
        return 'data:image/svg+xml;base64,'.base64_encode($document->saveXML($svg));
    }

    public static function sections(array $steps): array
    {
        $sections=[];
        foreach ($steps as $step) {
            if (!is_array($step)) continue;
            $scores=[];$questions=[];$graphs=[];
            foreach ((array)($step['scores']??[]) as $score) {
                if (!is_array($score)) continue;
                $answer=(string)($score['answer']??'');
                $scores[]=['name'=>self::text($score['name']??''),'measured'=>self::text($score['measured']??''),
                    'limit'=>self::text($score['limit']??''),'status'=>$answer==='1'?'Passed':($answer==='0'?'Outside limits':'Reported')];
            }
            foreach ((array)($step['questions']??[]) as $question) {
                if (!is_array($question)) continue;
                $answer=self::text($question['answer']??'');$lower=strtolower(trim($answer));
                $reverse=in_array(strtolower((string)($question['reverse']??'')),['yes','1','true'],true);
                $status=in_array($lower,['yes','no'],true)?(($lower==='yes')!==$reverse?'Passed':'Outside limits'):'Reported';
                $questions[]=['name'=>self::text($question['text']??$question['name']??''),'answer'=>$answer,'status'=>$status];
            }
            foreach ((array)($step['graphs']??[]) as $graph) {
                if (!is_array($graph)) continue;
                $svg=self::graphSvg($graph);
                if ($svg) $graphs[]=['name'=>self::text($graph['name']??'Measurements'),'image'=>'data:image/svg+xml;base64,'.base64_encode($svg)];
            }
            if ($scores||$questions||$graphs) $sections[]=['name'=>self::text($step['name']??'Results'),'scores'=>$scores,'questions'=>$questions,'graphs'=>$graphs];
        }
        return $sections;
    }

    private static function graphSvg(array $graph): ?string
    {
        $lines=[];$xs=[];$ys=[];
        foreach (array_slice((array)($graph['lines']??[]),0,12) as $line) {
            if (!is_array($line)) continue;
            $points=[];
            foreach (array_slice((array)($line['points']??[]),0,2000) as $point) {
                if (!is_array($point)||!is_numeric($point['x']??null)||!is_numeric($point['y']??null)) continue;
                $x=(float)$point['x'];$y=(float)$point['y'];
                if (!is_finite($x)||!is_finite($y)) continue;
                $points[]=[$x,$y];$xs[]=$x;$ys[]=$y;
            }
            if ($points) $lines[]=['points'=>$points,'name'=>self::text($line['name']??'Series')];
        }
        if (!$lines) return null;
        $minX=min($xs);$minY=min($ys);$dx=max($xs)-$minX?:1;$dy=max($ys)-$minY?:1;
        $xml=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_XML1,'UTF-8');
        $svg='<svg xmlns="http://www.w3.org/2000/svg" width="680" height="280" viewBox="0 0 680 280"><rect width="680" height="280" fill="#fff"/><path d="M55 20V225H660" fill="none" stroke="#9aabb5"/>';
        for ($i=0;$i<5;$i++) {
            $y=225-$i*51;$v=round($minY+$dy*$i/4,3);
            $svg.='<path d="M55 '.$y.'H660" stroke="#e5eaed"/><text x="49" y="'.($y+4).'" text-anchor="end" font-family="sans-serif" font-size="10" fill="#455b6c">'.$xml($v).'</text>';
        }
        $colors=['#2375bd','#d68a33','#418863','#965da8'];
        foreach($lines as $i=>$line){
            $points=implode(' ',array_map(fn($p)=>round(55+($p[0]-$minX)/$dx*605,2).','.round(225-($p[1]-$minY)/$dy*205,2),$line['points']));
            $color=$colors[$i%4];
            $svg.='<polyline points="'.$points.'" fill="none" stroke="'.$color.'" stroke-width="2"/><text x="'.(55+($i%4)*150).'" y="'.(258+intdiv($i,4)*11).'" font-family="sans-serif" font-size="10" fill="'.$color.'">'.$xml(mb_substr($line['name'],0,24)).'</text>';
        }
        $svg.='<text x="55" y="242" font-family="sans-serif" font-size="10">'.$xml(round($minX,3)).'</text><text x="660" y="242" text-anchor="end" font-family="sans-serif" font-size="10">'.$xml(round($minX+$dx,3)).'</text></svg>';
        return $svg;
    }
}
