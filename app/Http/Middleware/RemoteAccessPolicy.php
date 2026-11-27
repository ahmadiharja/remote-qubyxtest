<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Services\Administration\Settings;
final class RemoteAccessPolicy {
 public function handle(Request $r,Closure $next){
  $service=app(Settings::class);
  if($service->enabled()){
   $s=$service->read();
   if(!$s['signup'] && $r->is('signup','create-account','register/*','m/signup','m/create-account','api/register')) abort(403,'Registration is disabled. Contact your administrator.');
   if($s['login_mode']==='otp' && $r->isMethod('post') && $r->is('login','m/login')) return response()->json(['success'=>0,'msg'=>'Use the email sign-in code.','next'=>'']);
  }
  if ($r->is('select-platform/perfectchroma')) {
   if ($response=app(\App\Services\Administration\ProductPresentation::class)->intercept($r)) return $response;
  }
  return $next($r);
 }
}
