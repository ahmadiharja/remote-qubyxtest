<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class RemoteAdministrator {
 public function handle(Request $r,Closure $next){
  abort_unless(config('remote_admin.enabled'),404);
  $a=DB::table('installation_admins')->where('id',$r->session()->get('remote_admin_id'))->first();
  if(!$a || !$a->active || !hash_equals(hash('sha256',$a->password),(string)$r->session()->get('remote_admin_fingerprint')) || time()-(int)$r->session()->get('remote_admin_seen')>1800){
   $r->session()->forget(['remote_admin_id','remote_admin_fingerprint','remote_admin_seen']);
   return $r->expectsJson()?response()->json(['message'=>'Administrator login required'],401):redirect('/installation/login');
  }
  $r->session()->put('remote_admin_seen',time());$r->attributes->set('remote_admin',$a);
  return $next($r);
 }
}
