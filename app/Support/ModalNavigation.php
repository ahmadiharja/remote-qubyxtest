<?php

namespace App\Support;

final class ModalNavigation
{
    public static function intended(?string $value): ?string
    {
        if(!$value || str_starts_with($value,'//'))return null;
        $parts=parse_url($value);if($parts===false)return null;
        $origin=parse_url(config('app.url'));
        if(isset($parts['host']) && (strtolower($parts['host'])!==strtolower($origin['host']??'')
            || ($parts['port']??null)!==($origin['port']??null)
            || ($parts['scheme']??'')!==($origin['scheme']??'')))return null;
        $path=$parts['path']??'';parse_str($parts['query']??'',$query);
        $mapping=['display-settings'=>'display','facility-info'=>'facility','workgroups-info'=>'workgroup','workstations-info'=>'workstation','application-settings'=>'workstation','histories'=>'history'];
        if(preg_match('~^/(display-settings|facility-info|workgroups-info|workstations-info|application-settings|histories)/([1-9][0-9]*)/?$~',$path,$match)) {
            return self::url($mapping[$match[1]],$match[2],$match[1]==='display-settings'?'settings':($match[1]==='application-settings'?'edit':null));
        }
        $pages=['facilities-management'=>'facility','workgroups-management'=>'workgroup','workstations-management'=>'workstation','displays-management'=>'display','history-reports'=>'history'];
        $type=$pages[ltrim($path,'/')]??null;
        if(!$type || ($query['modal_type']??'')!==$type || !filter_var($query['modal_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]))return null;
        $tab=in_array($query['modal_tab']??null,['overview','history','settings','edit'],true)?$query['modal_tab']:null;
        return self::url($type,$query['modal_id'],$tab);
    }

    public static function url(string $type, int|string $id, ?string $tab=null, bool $mobile=false): string
    {
        $path=match($type){'facility'=>'facilities-management','workgroup'=>'workgroups-management',
            'workstation'=>'workstations-management','display'=>'displays-management','history'=>'history-reports',
            default=>throw new \InvalidArgumentException('Unknown modal type')};
        if($mobile && $type!=='history')$path='m/'.match($type){'facility'=>'facilities','workgroup'=>'workgroups','workstation'=>'workstations','display'=>'displays'};
        return url($path).'?'.http_build_query(array_filter(['modal_type'=>$type,'modal_id'=>(int)$id,'modal_tab'=>$tab],fn($v)=>$v!==null));
    }
}
