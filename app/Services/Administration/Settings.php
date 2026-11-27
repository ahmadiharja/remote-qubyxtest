<?php
namespace App\Services\Administration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
final class Settings {
 public function enabled():bool{return (bool)config('remote_admin.enabled');}
 public function read():array{
  $defaults=['login_mode'=>'password','signup'=>true,'smtp'=>null,'smtp_verified'=>null,'smtp_tested_at'=>null,'branding'=>[],'products'=>[],'updates'=>['mode'=>'manual'],'revision'=>0];
  if(!$this->enabled())return $defaults;
  $r=DB::table('remote_admin_settings')->where('id',1)->first();
  return array_merge($defaults,$r?json_decode(Crypt::decryptString($r->payload),true,512,JSON_THROW_ON_ERROR):[],['revision'=>$r?->revision ?? 0]);
 }
 public function write(array $settings,int $revision):void {
  DB::transaction(function()use($settings,$revision){
   $r=DB::table('remote_admin_settings')->where('id',1)->lockForUpdate()->first();
   abort_unless(($r?->revision ?? 0)===$revision,409,'Configuration changed. Reload the page.');
   unset($settings['revision']);
   DB::table('remote_admin_settings')->updateOrInsert(['id'=>1],['payload'=>Crypt::encryptString(json_encode($settings)),'revision'=>$revision+1,'updated_at'=>now(),'created_at'=>$r?->created_at ?? now()]);
  });
 }
 public function fingerprint(?array $smtp):?string{return $smtp?hash('sha256',json_encode($smtp)):null;}
 public function verified(array $s):bool{return !empty($s['smtp']) && hash_equals((string)$s['smtp_verified'],(string)$this->fingerprint($s['smtp']));}
 public function configureMailer(array $smtp,string $name='remoteqa'):void {
  config(['mail.mailers.'.$name=>['transport'=>'smtp','scheme'=>$smtp['security']==='smtps'?'smtps':'smtp','host'=>$smtp['host'],'port'=>(int)$smtp['port'],'username'=>$smtp['username'],'password'=>$smtp['password'],'timeout'=>15,'require_tls'=>true,'auto_tls'=>true],
   'mail.from'=>['address'=>$smtp['from'],'name'=>$smtp['from_name']]]);
  Mail::purge($name);
 }
 public function applyMail():void {
  if(!$this->enabled())return;
  $s=$this->read();if(!$this->verified($s))return;
  $this->configureMailer($s['smtp']);config(['mail.default'=>'remoteqa']);
 }
 public function audit(string $action,?int $admin=null,array $details=[]):void {
  DB::table('remote_admin_audits')->insert(['admin_id'=>$admin,'action'=>$action,'details'=>json_encode($details),'created_at'=>now()]);
 }
}
