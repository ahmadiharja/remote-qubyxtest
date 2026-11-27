<?php
namespace App\Http\Controllers;
use App\Services\Administration\{Settings,Updater};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Mail};
use Illuminate\Validation\Rule;
final class RemoteAdministrationController extends Controller {
 public function login(){abort_unless(config('remote_admin.enabled'),404);return response()->view('administration.login')->header('Cache-Control','no-store');}
 public function authenticate(Request $r,Settings $settings){
  abort_unless($settings->enabled(),404);$d=$r->validate(['email'=>'required|email|max:150','password'=>'required|string|max:255']);
  $a=DB::table('installation_admins')->where('email',mb_strtolower(trim($d['email'])))->first();
  $ok=Hash::check($d['password'],$a->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
  if(!$a || !$a->active || !$ok)return back()->withErrors(['email'=>'Email or password is incorrect.']);
  $r->session()->invalidate();$r->session()->regenerateToken();$r->session()->put(['remote_admin_id'=>$a->id,'remote_admin_fingerprint'=>hash('sha256',$a->password),'remote_admin_seen'=>time()]);
  $settings->audit('admin.signed_in',$a->id);return redirect('/installation');
 }
 private function reauthenticate(Request $r):int {
  $r->validate(['current_password'=>'required|string|max:255']);$a=$r->attributes->get('remote_admin');
  abort_unless(Hash::check($r->input('current_password'),$a->password),422,'Administrator password is incorrect.');return $a->id;
 }
 public function index(Request $r,Settings $settings,Updater $updater){
  $s=$settings->read();$verified=$settings->verified($s);if($s['smtp'])unset($s['smtp']['password']);
  $staged=null;if($id=($r->session()->get('update_staged') ?: ($updater->status()['package_id'] ?? null))){try{$staged=$updater->inspect($id);$r->session()->put('update_staged',$id);}catch(\Throwable $e){$r->session()->forget('update_staged');}}
  return response()->view('administration.settings',['settings'=>$s,'verified'=>$verified,'staged'=>$staged,'version'=>$updater->current(),'admin'=>$r->attributes->get('remote_admin'),'events'=>DB::table('remote_admin_audits')->orderByDesc('id')->limit(12)->get(),'lastUpdate'=>$updater->latestRollback(),'section'=>in_array($r->query('section'),['branding','email','access','products','updates','activity'],true)?$r->query('section'):'branding','presentation'=>app(\App\Services\Administration\ProductPresentation::class),'updateStatus'=>$updater->status()])->header('Cache-Control','no-store');
 }
 public function smtp(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);$d=$r->validate(['revision'=>'required|integer|min:0','host'=>'required|regex:/\A[a-zA-Z0-9.-]+\z/|max:253','port'=>'required|integer|between:1,65535','security'=>['required',Rule::in(['starttls','smtps'])],'username'=>'required|string|max:150','smtp_password'=>'nullable|string|max:255','from'=>'required|email|max:150','from_name'=>'required|string|max:100']);
  $s=$settings->read();if($s['login_mode']==='otp')return back()->withErrors(['smtp'=>'Switch login to password or both before changing SMTP, to keep a working sign-in method.']);
  $password=$d['smtp_password'] ?? ($s['smtp']['password'] ?? null);if(!$password)return back()->withErrors(['smtp_password'=>'SMTP password is required.']);
  $s['smtp']=array_intersect_key($d,array_flip(['host','port','security','username','from','from_name']))+['password'=>$password];
  $s['smtp_verified']=null;$s['smtp_tested_at']=null;$s['login_mode']='password';$settings->write($s,(int)$d['revision']);
  $settings->audit('smtp.saved',$admin);return back()->with('status','SMTP saved encrypted. Send a test before enabling mail and OTP.');
 }
 public function testMail(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);$d=$r->validate(['recipient'=>'required|email|max:150']);$s=$settings->read();abort_unless($s['smtp'],422,'Configure SMTP first.');
  try{$settings->configureMailer($s['smtp'],'remoteqa_test');$sent=Mail::mailer('remoteqa_test')->raw('This is the requested QUBYX RemoteQA SMTP test. No action is required. Sent at '.now()->toIso8601String(),fn($m)=>$m->to($d['recipient'])->subject('RemoteQA SMTP test'));
   if(!$sent)throw new \RuntimeException('Mail transport did not send the test.');
   $s['smtp_verified']=$settings->fingerprint($s['smtp']);$s['smtp_tested_at']=now()->toIso8601String();$settings->write($s,$s['revision']);$settings->audit('smtp.test_accepted',$admin);
  }catch(\Throwable $e){$settings->audit('smtp.test_failed',$admin);return back()->withErrors(['smtp'=>'SMTP test failed. Check host, TLS mode, credentials and sender permissions. No password or raw SMTP transcript is logged.']);}
  return back()->with('status','SMTP server accepted the test. Please check the recipient inbox/spam folder. This confirms SMTP acceptance, not inbox delivery.');
 }
 public function access(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);$d=$r->validate(['revision'=>'required|integer|min:0','login_mode'=>['required',Rule::in(['password','both','otp'])],'signup'=>'required|boolean']);$s=$settings->read();
  if($d['login_mode']!=='password' && !$settings->verified($s))return back()->withErrors(['login_mode'=>'A successful SMTP test is required before enabling OTP.']);
  $s['login_mode']=$d['login_mode'];$s['signup']=(bool)$d['signup'];$settings->write($s,(int)$d['revision']);$settings->audit('access.updated',$admin,['login_mode'=>$s['login_mode'],'signup'=>$s['signup']]);return back()->with('status','Login and registration settings saved. Native client sync credentials remain unchanged.');
 }
 public function stage(Request $r,Updater $updater){
  $this->reauthenticate($r);
  try{if($r->hasFile('package')){$r->validate(['package'=>'required|file|max:20480|extensions:zip|mimes:zip']);$id=$updater->stage(file_get_contents($r->file('package')->getRealPath()));}else{$id=$updater->online();}$r->session()->put('update_staged',$id);}
  catch(\Throwable $e){if($e->getCode()===304)return back()->with('status',$e->getMessage());return back()->withErrors(['update'=>'Update rejected: '.$e->getMessage()]);}
  return back()->with('status','Signature and file checks passed. Review the release before installing.');
 }
 public function apply(Request $r,Updater $updater){
  $admin=$this->reauthenticate($r);$id=$r->session()->get('update_staged');abort_unless($id,409,'Check an update first.');
  try{$updater->apply($id,$admin);$r->session()->forget('update_staged');$r->session()->put('update_applied',$id);}
  catch(\Throwable $e){return back()->withErrors(['update'=>'Update could not finish: '.$e->getMessage()]);}
  return back()->with('status','Application update installed. PHP and hosting configuration were not changed.');
 }
 public function rollback(Request $r,Updater $updater){
  $admin=$this->reauthenticate($r);$id=$updater->latestRollback();abort_unless($id,409);
  try{$updater->rollback($id,$admin);$r->session()->forget('update_applied');}catch(\Throwable $e){return back()->withErrors(['update'=>$e->getMessage()]);}
  return back()->with('status','Previous application files restored. Database was not restored or reset.');
 }

 public function branding(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);
  $d=$r->validate(['revision'=>'required|integer|min:0','brand'=>['required',Rule::in(['portal','perfectlum','perfectchroma'])],
   'name'=>'required|string|max:60','company'=>'nullable|string|max:80','accent'=>'required|regex:/\A#[0-9a-fA-F]{6}\z/',
   'logo'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:2048','icon'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:1024',
   'reset_logo'=>'nullable|boolean','reset_icon'=>'nullable|boolean']);
  $s=$settings->read();abort_unless($s['revision']===(int)$d['revision'],409,'Configuration changed. Reload the page.');
  $key=$d['brand'];$brand=$s['branding'][$key]??[];
  $brand['name']=$d['name'];$brand['accent']=$d['accent'];
  if($key==='portal')$brand['company']=($d['company']??null)?:'QUBYX';
  foreach(['logo','icon'] as $asset){
   if($r->boolean('reset_'.$asset))unset($brand[$asset]);
   if($r->hasFile($asset))$brand[$asset]=\App\Support\SafeUploads::image($r->file($asset),'assets/branding',$asset);
  }
  $s['branding'][$key]=$brand;$settings->write($s,(int)$d['revision']);$settings->audit('branding.saved',$admin,['product'=>$key]);
  return redirect('/installation?section=branding&brand='.$key)->with('status','Branding saved.');
 }
 public function products(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);$d=$r->validate(['revision'=>'required|integer|min:0','mode'=>['required',Rule::in(['coming_soon','available','after_update'])],
   'release_version'=>['nullable','required_if:mode,after_update','regex:/\A\d+\.\d+\.\d+\z/']]);
  $s=$settings->read();$s['products']['perfectchroma']=['mode'=>$d['mode'],'release_version'=>$d['mode']==='after_update'?$d['release_version']:null];
  $settings->write($s,(int)$d['revision']);$settings->audit('product.availability_saved',$admin,['product'=>'perfectchroma','mode'=>$d['mode']]);
  return back()->with('status','PerfectChroma availability saved. Existing data and product permissions are unchanged.');
 }
 public function updates(Request $r,Settings $settings){
  $admin=$this->reauthenticate($r);$d=$r->validate(['revision'=>'required|integer|min:0','mode'=>['required',Rule::in(['manual','check','automatic'])]]);
  $s=$settings->read();$s['updates']=['mode'=>$d['mode']];$settings->write($s,(int)$d['revision']);$settings->audit('update.preference_saved',$admin,['mode'=>$d['mode']]);
  return back()->with('status','Update preferences saved.');
 }
 public function logout(Request $r){$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/installation/login');}
}
