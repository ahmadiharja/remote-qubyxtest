<?php
namespace Tests\Feature;
use App\Services\Administration\{Settings,LoginCode,Updater};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema,Hash,Mail,File};
use Illuminate\Http\Request;
use Illuminate\Session\{Store,ArraySessionHandler};
use Tests\TestCase;
class RemoteAdministrationTest extends TestCase {
 private string $dir;private $privateKey;
 protected function setUp():void {
  parent::setUp();config(['remote_admin.enabled'=>true]);
  (require database_path('migrations/2026_10_28_100000_create_remote_administration.php'))->up();
  Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->boolean('status')->default(1);$t->boolean('enabled')->default(1);});
  DB::table('installation_admins')->insert(['id'=>1,'name'=>'Installer','email'=>'install@example.test','password'=>Hash::make('Admin-Password-2026!'),'active'=>1]);
  $this->dir=sys_get_temp_dir().'/remoteqa-admin-test-'.bin2hex(random_bytes(6));mkdir($this->dir,0700,true);
  $this->app->useStoragePath($this->dir);file_put_contents($this->dir.'/openssl.cnf', "[req]\ndistinguished_name = dn\n[dn]\n");$this->privateKey=openssl_pkey_new(['private_key_bits'=>2048,'config'=>$this->dir.'/openssl.cnf']);
  file_put_contents($this->dir.'/public.pem',openssl_pkey_get_details($this->privateKey)['key']);config(['remote_admin.public_key'=>$this->dir.'/public.pem']);
 }
 protected function tearDown():void {
  (require database_path('migrations/2026_10_28_100000_create_remote_administration.php'))->down();Schema::dropIfExists('installation_admins');Schema::dropIfExists('users');File::deleteDirectory($this->dir);parent::tearDown();
 }
 private function login():void{$this->post('/installation/login',['email'=>'install@example.test','password'=>'Admin-Password-2026!'])->assertRedirect('/installation')->assertSessionMissing('id');}
 private function smtp():array{return ['host'=>'smtp.example.test','port'=>465,'security'=>'smtps','username'=>'mail@example.test','password'=>'not-a-real-smtp-password','from'=>'mail@example.test','from_name'=>'QA'];}
 private function request():Request{$r=Request::create('/login/code','POST');$s=new Store('otp',new ArraySessionHandler(120));$s->start();$r->setLaravelSession($s);return $r;}
 public function test_admin_is_separate_and_cannot_skip_reauthentication():void{
  $this->withSession(['role'=>'super'])->get('/installation')->assertRedirect('/installation/login');
  $this->flushSession();$this->login();$this->get('/installation?section=email')->assertOk()->assertSee('SMTP email');
  $this->post('/installation/access',['revision'=>0,'login_mode'=>'password','signup'=>0])->assertSessionHasErrors('current_password');
  $this->assertDatabaseCount('remote_admin_settings',0);
 }
 public function test_configuration_is_encrypted_and_stale_revision_is_rejected():void{
  $s=app(Settings::class);$v=$s->read();$v['smtp']=$this->smtp();$s->write($v,0);
  $raw=DB::table('remote_admin_settings')->value('payload');$this->assertStringNotContainsString('not-a-real-smtp-password',$raw);$this->assertSame($v['smtp'],$s->read()['smtp']);
  $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$s->write($v,0);
 }
 public function test_otp_cannot_be_enabled_without_verified_smtp():void{
  $this->login();$this->post('/installation/access',['current_password'=>'Admin-Password-2026!','revision'=>0,'login_mode'=>'otp','signup'=>1])->assertSessionHasErrors('login_mode');
  $this->assertSame('password',app(Settings::class)->read()['login_mode']);$this->get('/login/code')->assertNotFound();
 }
 public function test_otp_only_blocks_password_and_signup_but_not_native_sync_routes():void{
  $s=app(Settings::class);$v=$s->read();$v['smtp']=$this->smtp();$v['smtp_verified']=$s->fingerprint($v['smtp']);$v['login_mode']='otp';$v['signup']=false;$s->write($v,0);
  $this->postJson('/login',['email'=>'any','password'=>'anything'])->assertJsonPath('success',0)->assertJsonPath('msg','Use the email sign-in code.');
  $this->get('/signup')->assertForbidden();$this->post('/register/perfectchroma',[])->assertForbidden();
  $this->get('/installation/login')->assertOk();$this->get('/login/code')->assertOk();
  $native=app(\App\Http\Middleware\RemoteAccessPolicy::class)->handle(Request::create('/api/sync','POST'),fn()=>response('native handler reached',203));$this->assertSame(203,$native->status());
 }
 public function test_code_is_hashed_session_bound_and_single_use():void{
  config(['email_otp.defer_delivery'=>false]);
  DB::table('users')->insert(['id'=>1,'name'=>'User','email'=>'code@example.test','password'=>'hashed','status'=>1,'enabled'=>1]);
  $code=null;Mail::shouldReceive('raw')->once()->andReturnUsing(function($text)use(&$code){preg_match('/code is: (\d{6})/',$text,$m);$code=$m[1];});
  $r=$this->request();$service=app(LoginCode::class);$service->issue($r,'code@example.test');
  $row=DB::table('remote_login_codes')->first();$this->assertNotSame($code,$row->code_hash);
  $other=$this->request();$other->session()->put('login_challenge',$row->id);$this->assertNull($service->consume($other,$code));
  $this->assertSame(1,$service->consume($r,$code)->id);$this->assertNull($service->consume($r,$code));
 }
 public function test_five_wrong_attempts_expiry_and_disabled_user_fail_closed():void{
  DB::table('users')->insert(['id'=>1,'name'=>'User','email'=>'attempt@example.test','password'=>'hashed','status'=>1,'enabled'=>1]);
  $r=$this->request();$r->session()->put('login_challenge','test');$service=app(LoginCode::class);
  DB::table('remote_login_codes')->insert(['id'=>'test','user_id'=>1,'session_hash'=>hash('sha256',$r->session()->getId()),'code_hash'=>$service->hash('test','123456'),'expires_at'=>now()->addMinutes(10),'created_at'=>now()]);
  for($i=0;$i<5;$i++)$this->assertNull($service->consume($r,'000000'));
  $this->assertNull($service->consume($r,'123456'));
  DB::table('remote_login_codes')->update(['attempts'=>0,'expires_at'=>now()->subMinute()]);$this->assertNull($service->consume($r,'123456'));
  DB::table('remote_login_codes')->update(['expires_at'=>now()->addMinute()]);DB::table('users')->update(['enabled'=>0]);$this->assertNull($service->consume($r,'123456'));
 }
 public function test_unknown_email_gets_challenge_without_mail_or_account_creation():void{
  Mail::shouldReceive('raw')->never();$r=$this->request();app(LoginCode::class)->issue($r,'unknown@example.test');
  $this->assertNotEmpty($r->session()->get('login_challenge'));$this->assertDatabaseCount('remote_login_codes',0);$this->assertDatabaseCount('users',0);
 }
 private function signed(array $payload):string{$raw=json_encode($payload);openssl_sign($raw,$sig,$this->privateKey,OPENSSL_ALGO_SHA256);return json_encode(['payload'=>base64_encode($raw),'signature'=>base64_encode($sig)]);}
 private function package(array $files,?array $before=null):string{
  $list=[];foreach($files as $p=>$bytes)$list[$p]=['sha256'=>hash('sha256',$bytes),'before'=>$before[$p]??null];
  $m=['product'=>'remoteqa','kind'=>'release','version'=>'9.9.9','from_version'=>app(Updater::class)->current(),'min_php'=>'8.2.0','expires_at'=>now()->addDay()->toIso8601String(),'files'=>$list];
  $z=new \ZipArchive;$path=$this->dir.'/test.zip';$z->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE);$z->addFromString('release.json',$this->signed($m));foreach($files as $p=>$bytes)$z->addFromString($p,$bytes);$z->close();return file_get_contents($path);
 }
 public function test_online_check_reports_current_version_without_downloading_package():void{
  $u=app(Updater::class);config(['remote_admin.manifest_url'=>'https://updates.example.test/stable.json']);
  \Illuminate\Support\Facades\Http::fake(['https://updates.example.test/stable.json'=>\Illuminate\Support\Facades\Http::response($this->signed(['product'=>'remoteqa','kind'=>'channel','version'=>$u->current(),'expires_at'=>now()->addDay()->toIso8601String(),'size'=>100]))]);
  $this->expectExceptionCode(304);$u->online();
 }
 public function test_smtp_configuration_requires_tls_and_uses_selected_transport():void{
  $s=app(Settings::class);$smtp=$this->smtp();$s->configureMailer($smtp);$this->assertTrue(config('mail.mailers.remoteqa.require_tls'));$this->assertSame('smtps',config('mail.mailers.remoteqa.scheme'));
  $smtp['security']='starttls';$smtp['port']=587;$s->configureMailer($smtp);$this->assertTrue(config('mail.mailers.remoteqa.require_tls'));$this->assertSame('smtp',config('mail.mailers.remoteqa.scheme'));
 }
 public function test_signed_package_passes_and_tampered_signature_fails():void{
  $u=app(Updater::class);$id=$u->stage($this->package(['version.txt'=>'9.9.9','resources/views/test.blade.php'=>'Test']));$this->assertSame('9.9.9',$u->inspect($id)['version']);
  $this->expectException(\RuntimeException::class);$u->envelope(json_encode(['payload'=>base64_encode('{}'),'signature'=>base64_encode('invalid')]));
 }
 public function test_signed_path_traversal_is_rejected():void{
  $this->expectException(\RuntimeException::class);app(Updater::class)->stage($this->package(['version.txt'=>'9.9.9','app/../../.env'=>'bad']));
 }
 public function test_signed_secret_or_dependency_overwrite_is_rejected():void{
  $this->expectException(\RuntimeException::class);app(Updater::class)->stage($this->package(['version.txt'=>'9.9.9','vendor/test.php'=>'bad']));
 }
 public function test_expired_and_untrusted_manifest_are_rejected():void{
  $this->expectException(\RuntimeException::class);app(Updater::class)->envelope($this->signed(['product'=>'remoteqa','version'=>'1.2.2','expires_at'=>now()->subDay()->toIso8601String()]));
 }
 public function test_existing_migration_cannot_be_rewritten():void{
  $this->expectException(\RuntimeException::class);app(Updater::class)->stage($this->package(['version.txt'=>'9.9.9','database/migrations/2026_old.php'=>'bad'],['database/migrations/2026_old.php'=>str_repeat('a',64)]));
 }
}
