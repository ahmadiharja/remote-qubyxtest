<?php
namespace App\Http\Controllers;
use App\Services\Administration\{LoginCode,Settings};
use App\Support\SessionActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
final class EmailCodeController extends Controller {
 private function available():void{$s=app(Settings::class);$v=$s->read();abort_unless($s->enabled() && in_array($v['login_mode'],['both','otp'],true) && $s->verified($v),404);}
 public function show(Request $r){$this->available();return response()->view('administration.code',['challenge'=>$r->session()->has('login_challenge')])->header('Cache-Control','no-store');}
 public function send(Request $r,LoginCode $codes){$this->available();$d=$r->validate(['email'=>'required|email|max:150']);$codes->issue($r,$d['email']);return redirect('/login/code')->with('code_notice','If this email belongs to an active account, a sign-in code has been sent.');}
 public function verify(Request $r,LoginCode $codes){
  $this->available();$d=$r->validate(['code'=>'required|digits:6']);$u=$codes->consume($r,$d['code']);
  if(!$u)return back()->withErrors(['code'=>'Code is invalid or expired. Request a new code if needed.']);
  $intent=$r->session()->get('product_registration_intent');Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
  Auth::login($u);SessionActivity::establish($r,$u);$r->session()->put('platform',$u->platform==='perfectchroma'?'perfectchroma':'perfectlum');
  return redirect(app(\App\Services\Products\ProductLoginRouter::class)->destination($u,$intent));
 }
}
