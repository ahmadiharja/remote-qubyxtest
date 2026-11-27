<?php
namespace App\Services\Administration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
final class LoginCode {
 public function issue(Request $r,string $email):void {
  $email=mb_strtolower(trim($email));$key='otp-email:'.hash('sha256',$email);
  abort_if(RateLimiter::tooManyAttempts($key,1),429,'Wait one minute before requesting another code.');RateLimiter::hit($key,60);
  $hour='otp-hour:'.hash('sha256',$email);abort_if(RateLimiter::tooManyAttempts($hour,5),429,'Too many requests. Try again later.');RateLimiter::hit($hour,3600);
  DB::table('remote_login_codes')->where('expires_at','<',now()->subDay())->delete();
  $id=Str::random(48);$code=(string)random_int(100000,999999);$matches=User::whereRaw('LOWER(email) = ?',[$email])->where('enabled',1)->where('status',1)->limit(2)->get();$user=$matches->count()===1 ? $matches->first() : null;
  if($user && \App\Support\IntegrationSafety::permitsUser((int)$user->id)){
   DB::transaction(function()use($user,$id,$code,$r){
    DB::table('remote_login_codes')->where('user_id',$user->id)->whereNull('consumed_at')->update(['consumed_at'=>now()]);
    DB::table('remote_login_codes')->insert(['id'=>$id,'user_id'=>$user->id,'session_hash'=>hash('sha256',$r->session()->getId()),'code_hash'=>$this->hash($id,$code),'attempts'=>0,'expires_at'=>now()->addMinutes(10),'created_at'=>now()]);
   });
   $deliver=function()use($email,$code,$id){
    try {Mail::raw("Your QUBYX RemoteQA sign-in code is: $code\n\nIt expires in 10 minutes and can be used once. If you did not request this, ignore this message.",fn($m)=>$m->to($email)->subject('Your RemoteQA sign-in code'));}
    catch(\Throwable $e){DB::table('remote_login_codes')->where('id',$id)->update(['consumed_at'=>now()]);app(Settings::class)->audit('otp.delivery_failed',null);}
   };
   if(config('email_otp.defer_delivery',true))app()->terminating($deliver);else $deliver();
  }
  // Identical page/session shape whether an eligible account exists or not.
  $r->session()->put('login_challenge',$id);
 }
 public function hash(string $id,string $code):string{return hash_hmac('sha256',$id.'|'.$code,(string)config('app.key'));}
 public function consume(Request $r,string $code):?User {
  return DB::transaction(function()use($r,$code){
   $q=DB::table('remote_login_codes')->where('id',$r->session()->get('login_challenge',''));$row=$q->lockForUpdate()->first();
   if(!$row || $row->consumed_at || $row->attempts>=5 || strtotime($row->expires_at)<=time() || !hash_equals($row->session_hash,hash('sha256',$r->session()->getId())))return null;
   $q->update(['attempts'=>$row->attempts+1]);
   if(!hash_equals($row->code_hash,$this->hash($row->id,$code)))return null;
   $q->update(['consumed_at'=>now()]);
   $user=User::where('id',$row->user_id)->where('status',1)->where('enabled',1)->first();
   return $user && \App\Support\IntegrationSafety::permitsUser((int)$user->id) ? $user : null;
  });
 }
}
