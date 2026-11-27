<?php
namespace App\Services\Administration;
use Illuminate\Support\Facades\{Artisan,DB,Http};
use RuntimeException;
use ZipArchive;
final class Updater {
 public function directory():string{return storage_path('app/private-updates');}
 public function current():string{return trim(file_get_contents(base_path('version.txt')));}
 public function envelope(string $json):array {
  if(strlen($json)>131072)throw new RuntimeException('Manifest too large');
  $e=json_decode($json,true,32,JSON_THROW_ON_ERROR);
  $payload=base64_decode($e['payload'] ?? '',true);$sig=base64_decode($e['signature'] ?? '',true);
  $key=@file_get_contents(config('remote_admin.public_key'));
  if(!$key || !$payload || !$sig || openssl_verify($payload,$sig,$key,OPENSSL_ALGO_SHA256)!==1)throw new RuntimeException('Release signature is invalid');
  $m=json_decode($payload,true,32,JSON_THROW_ON_ERROR);
  if(($m['product'] ?? '')!=='remoteqa' || !preg_match('/\A\d+\.\d+\.\d+\z/',$m['version'] ?? '') || strtotime($m['expires_at'] ?? '')<time())throw new RuntimeException('Release is invalid or expired');
  return $m;
 }
 private function download(string $url,int $limit):string {
  $base=parse_url(config('remote_admin.manifest_url'));$u=parse_url($url);
  if(($u['scheme'] ?? '')!=='https' || ($u['host'] ?? '')!==($base['host'] ?? '') || isset($u['user']) || isset($u['pass']) || ($u['port'] ?? 443)!==443)throw new RuntimeException('Release URL is not trusted');
  $r=Http::connectTimeout(10)->timeout(45)->withOptions(['allow_redirects'=>false,'on_stats'=>null,'progress'=>function($total,$received)use($limit){if($total>$limit || $received>$limit)throw new RuntimeException('Download limit exceeded');}])->get($url);
  if(!$r->successful() || strlen($r->body())>$limit)throw new RuntimeException('Download failed');
  return $r->body();
 }
 public function online():string {
  $feed=$this->envelope($this->download(config('remote_admin.manifest_url'),131072));
  if(($feed['kind'] ?? '')!=='channel' || !is_int($feed['size'] ?? null) || $feed['size']>config('remote_admin.max_package_bytes'))throw new RuntimeException('Invalid update channel');
  if(version_compare($feed['version'],$this->current(),'<=') )throw new RuntimeException('Application is up to date. Installed version '.$this->current().'.',304);
  $bytes=$this->download($feed['url'],config('remote_admin.max_package_bytes'));
  if(strlen($bytes)!==$feed['size'] || !hash_equals($feed['sha256'] ?? '',hash('sha256',$bytes)))throw new RuntimeException('Package checksum mismatch');
  $id=$this->stage($bytes);$release=$this->inspect($id);
  if($release['version']!==$feed['version'])throw new RuntimeException('Channel/package version mismatch');
  return $id;
 }
 public function stage(string $bytes):string {
  if(strlen($bytes)>config('remote_admin.max_package_bytes'))throw new RuntimeException('Package too large');
  $id=bin2hex(random_bytes(16));$dir=$this->directory().'/'.$id;
  if(!is_dir($dir) && !mkdir($dir,0700,true))throw new RuntimeException('Update storage unavailable');
  file_put_contents($dir.'/package.zip',$bytes,LOCK_EX);@chmod($dir.'/package.zip',0600);
  try{$this->inspect($id);}catch(\Throwable $e){@unlink($dir.'/package.zip');@rmdir($dir);throw $e;}return $id;
 }
 public function location(string $id):string {if(!preg_match('/\A[a-f0-9]{32}\z/',$id))throw new RuntimeException('Invalid update identifier');return $this->directory().'/'.$id;}
 private function allowed(string $file):bool {
  return !str_contains($file,'..') && !str_contains($file,'\\') && !str_contains($file,':')
   && (bool)preg_match('~\A(?:version\.txt|(?:app|routes|config|resources/views|public/assets|database/migrations)/[a-zA-Z0-9_./-]+)\z~',$file)
   && !str_contains($file,'//') && !str_contains($file,'/.') && !str_ends_with($file,'/');
 }
 public function inspect(string $id):array {
  $dir=$this->location($id);$z=new ZipArchive;
  if($z->open($dir.'/package.zip')!==true)throw new RuntimeException('Cannot open package');
  try{
   $stat=$z->statName('release.json');if(!$stat || $stat['size']>131072)throw new RuntimeException('Missing signed manifest');
   $m=$this->envelope($z->getFromName('release.json'));
   if(($m['kind'] ?? '')!=='release' || ($m['from_version'] ?? '')!==$this->current() || !version_compare($m['version'],$this->current(),'>') || version_compare(PHP_VERSION,$m['min_php'] ?? '99','<'))throw new RuntimeException('Release is not compatible with this version/runtime');
   if(!is_array($m['files'] ?? null) || count($m['files'])<1 || count($m['files'])>500 || $z->numFiles!==count($m['files'])+1)throw new RuntimeException('Package file list mismatch');
   $total=0;$names=[];
   for($i=0;$i<$z->numFiles;$i++){
    $st=$z->statIndex($i);$file=$st['name'];if(isset($names[$file]))throw new RuntimeException('Duplicate ZIP entry');$names[$file]=true;
    $opsys=0;$attributes=0;$z->getExternalAttributesIndex($i,$opsys,$attributes);
    if(($attributes>>16 & 0170000)===0120000)throw new RuntimeException('Symlinks are forbidden');
    if($file==='release.json')continue;
    if(!$this->allowed($file) || !isset($m['files'][$file]) || $st['size']>10*1024*1024 || ($st['encryption_method'] ?? 0)!==0)throw new RuntimeException('Unsupported package file');
    // Even signed releases must not introduce executable uploads into public assets.
    if(str_starts_with($file,'public/assets/') && (!in_array(strtolower(pathinfo($file,PATHINFO_EXTENSION)),['css','js','json','png','jpg','jpeg','webp','gif','svg','ico','woff','woff2','ttf','eot','map'],true) || \App\Support\SafeUploads::unsafeFilename(basename($file))))throw new RuntimeException('Unsupported public asset');
    $total+=$st['size'];if($total>40*1024*1024)throw new RuntimeException('Expanded package too large');
    if(!hash_equals($m['files'][$file]['sha256'] ?? '',hash('sha256',$z->getFromIndex($i))))throw new RuntimeException('File checksum mismatch');
    if(str_starts_with($file,'database/migrations/') && ($m['files'][$file]['before'] ?? null)!==null)throw new RuntimeException('Existing migrations cannot be rewritten');
   }
   if(!isset($m['files']['version.txt']) || trim($z->getFromName('version.txt'))!==$m['version'])throw new RuntimeException('Missing version marker');
   return $m;
  }finally{$z->close();}
 }
 private function safeTarget(string $root,string $relative):string {
  $root=realpath($root);if(!$root)throw new RuntimeException('Missing target root');
  $path=$root;
  foreach(explode('/',$relative) as $part){$path.='/'.$part;if(is_link($path))throw new RuntimeException('Target contains a symlink');}
  return $path;
 }
 private function targets(string $file):array {
  $targets=[$this->safeTarget(base_path(),$file)];
  $publicRoot=config('remote_admin.public_path') ?: public_path();
  if(str_starts_with($file,'public/assets/') && realpath($publicRoot)!==realpath(base_path('public'))) $targets[]=$this->safeTarget($publicRoot,substr($file,7));
  return array_unique($targets);
 }
 private function snapshotDatabase(string $path):void {
  $pdo=DB::connection()->getPdo();$gzip=gzopen($path,'wb6');if(!$gzip)throw new RuntimeException('Cannot back up database');
  $size=0;$buffered=$pdo->getAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);$pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
  $write=function($s)use($gzip,&$size){$size+=strlen($s);if($size>config('remote_admin.max_backup_bytes',4*1024*1024*1024) || gzwrite($gzip,$s)===false)throw new RuntimeException('Database backup limit exceeded');};
  try{
   $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
   $write("-- RemoteQA table/data snapshot; restore only to a separate empty database.\nSET FOREIGN_KEY_CHECKS=0;\n");
   $tables=$pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);
   foreach($tables as $table){
    $quoted='`'.str_replace('`','``',$table).'`';$create=$pdo->query('SHOW CREATE TABLE '.$quoted)->fetch(\PDO::FETCH_NUM);$write($create[1].";\n");
    $rows=$pdo->query('SELECT * FROM '.$quoted);
    while($row=$rows->fetch(\PDO::FETCH_ASSOC)){$columns=implode(',',array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',array_keys($row)));$values=implode(',',array_map(fn($v)=>$v===null?'NULL':$pdo->quote((string)$v),array_values($row)));$write('INSERT INTO '.$quoted.' ('.$columns.') VALUES ('.$values.");\n");}
   }
   $write("SET FOREIGN_KEY_CHECKS=1;\n-- Snapshot complete\n");$pdo->commit();
  }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}finally{$pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,$buffered);gzclose($gzip);@chmod($path,0600);}
 }
 private function clearCaches():void {
  // Deleted compiled Blade files may still be cached by PHP-FPM for the next request.
  if(function_exists('opcache_invalidate'))foreach(glob(config('view.compiled').'/*.php') ?: [] as $view)opcache_invalidate($view,true);
  Artisan::call('view:clear');Artisan::call('route:clear');Artisan::call('config:clear');
 }
 private function atomic(string $path,string $bytes):void {
  if(!is_dir(dirname($path)) && !mkdir(dirname($path),0755,true))throw new RuntimeException('Cannot create target directory');
  $tmp=$path.'.remoteqa-'.bin2hex(random_bytes(6));if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException('Cannot write update');
  @chmod($tmp,0644);if(!rename($tmp,$path))throw new RuntimeException('Cannot publish update');if(function_exists('opcache_invalidate'))opcache_invalidate($path,true);
 }
 public function apply(string $id,?int $admin):void {
  if(\App\Support\IntegrationSafety::enabled())throw new RuntimeException('Automatic updates are disabled while this isolated integration is under test.');
  $dir=$this->location($id);$mutex=fopen($this->directory().'/apply.lock','c');
  if(!$mutex || !flock($mutex,LOCK_EX|LOCK_NB))throw new RuntimeException('Another update is running');
  $journal=[];$changed=[];$down=false;$migrations=false;
  try{
   if(is_file($dir.'/applied.json'))throw new RuntimeException('Update already applied');
   $m=$this->inspect($id);$zip=new ZipArchive;$zip->open($dir.'/package.zip');
   foreach($m['files'] as $file=>$hashes){foreach($this->targets($file) as $target){
    $actual=is_file($target)?hash_file('sha256',$target):null;if($actual!==($hashes['before'] ?? null))throw new RuntimeException('Existing file differs from release baseline: '.$file);
    $journal[]=['target'=>$target,'before'=>$actual,'after'=>$hashes['sha256'],'backup'=>count($journal).'.bak','file'=>$file];
   }}
   foreach($journal as $j)if($j['before']!==null && !copy($j['target'],$dir.'/'.$j['backup']))throw new RuntimeException('File backup failed');
   file_put_contents($dir.'/journal.json',json_encode($journal,JSON_PRETTY_PRINT),LOCK_EX);
   $this->snapshotDatabase($dir.'/database.sql.gz');
   if(Artisan::call('down',['--retry'=>10])!==0)throw new RuntimeException('Maintenance mode unavailable');$down=true;
   foreach($journal as $j){$this->atomic($j['target'],$zip->getFromName($j['file']));$changed[]=$j;}
   $migrations=(bool)array_filter(array_keys($m['files']),fn($f)=>str_starts_with($f,'database/migrations/'));
   if($migrations && Artisan::call('migrate',['--force'=>true,'--no-interaction'=>true])!==0)throw new RuntimeException('Migration failed; manual recovery required');
   $this->clearCaches();
   file_put_contents($dir.'/applied.json',json_encode(['version'=>$m['version'],'at'=>now()->toIso8601String(),'migrations'=>$migrations]),LOCK_EX);
   app(Settings::class)->audit('update.applied',$admin,['id'=>$id,'version'=>$m['version'],'migrations'=>$migrations]);
   Artisan::call('up');$down=false;$zip->close();
  }catch(\Throwable $e){
   // Restore code only. Never automatically restore a database over newer customer writes.
   foreach(array_reverse($changed) as $j){if($j['before']!==null)$this->atomic($j['target'],file_get_contents($dir.'/'.$j['backup']));else @unlink($j['target']);}
   if($down && !$migrations){$this->clearCaches();Artisan::call('up');}
   file_put_contents($dir.'/failure.json',json_encode(['at'=>now()->toIso8601String(),'manual_schema_review'=>$migrations]),LOCK_EX);
   throw $e;
  }finally{flock($mutex,LOCK_UN);fclose($mutex);}
 }

 public function status():array {
  $path=$this->directory().'/status.json';
  return is_file($path)?(json_decode(file_get_contents($path),true)?:[]):[];
 }
 public function scheduled(bool $automatic=false):array {
  if(!is_dir($this->directory()))mkdir($this->directory(),0700,true);
  $mutex=fopen($this->directory().'/check.lock','c');
  if(!$mutex || !flock($mutex,LOCK_EX|LOCK_NB))return ['state'=>'busy','message'=>'An update check is already running.'];
  $result=['checked_at'=>now()->toIso8601String(),'installed_version'=>$this->current()];
  try{
   $previous=$this->status();$id=null;$release=null;
   if(!empty($previous['package_id'])){
    try{$release=$this->inspect($previous['package_id']);$id=$previous['package_id'];}catch(\Throwable $e){$id=null;}
   }
   if(!$id){$id=$this->online();$release=$this->inspect($id);}
   $result+=['package_id'=>$id,'version'=>$release['version'],'state'=>'ready','message'=>'A verified update is ready to install.'];
   $migrations=(bool)array_filter(array_keys($release['files']),fn($f)=>str_starts_with($f,'database/migrations/'));
   if($automatic && !\App\Support\IntegrationSafety::enabled() && !$migrations){
    $this->apply($id,null);$result['state']='installed';$result['message']='Verified update installed.';$result['installed_version']=$this->current();unset($result['package_id']);
   }elseif($automatic){$result['message']=$migrations?'Database changes require administrator review.':'Update verified. Installation is paused while staging isolation is enabled.';}
  }catch(\Throwable $e){
   $result['state']=$e->getCode()===304?'current':'failed';
   $result['message']=$e->getCode()===304?'The application is up to date.':'The update could not be installed or verified. Check the release feed, package and release baseline.';
   app(Settings::class)->audit('update.check_'.$result['state']);
  }finally{
   file_put_contents($this->directory().'/status.json',json_encode($result),LOCK_EX);@chmod($this->directory().'/status.json',0600);
   flock($mutex,LOCK_UN);fclose($mutex);
  }
  return $result;
 }
 public function latestRollback():?string {
  $latest=null;$at='';
  foreach(glob($this->directory().'/*/applied.json') ?: [] as $file){
   $dir=dirname($file);$m=json_decode(file_get_contents($file),true);
   if(is_file($dir.'/rolled-back.json') || !is_array($m) || ($m['migrations'] ?? true) || ($m['version'] ?? '')!==$this->current())continue;
   if(($m['at'] ?? '')>$at){$at=$m['at'];$latest=basename($dir);}
  }
  return $latest;
 }
 public function rollback(string $id,int $admin):void {
  if(\App\Support\IntegrationSafety::enabled())throw new RuntimeException('Automatic updates are disabled while this isolated integration is under test.');
  $dir=$this->location($id);$m=json_decode(file_get_contents($dir.'/applied.json'),true);
  if($m['migrations'] || $this->current()!==$m['version'])throw new RuntimeException('This release needs manual recovery review');
  $mutex=fopen($this->directory().'/apply.lock','c');if(!$mutex || !flock($mutex,LOCK_EX|LOCK_NB))throw new RuntimeException('Another update is running');
  try{
   $journal=json_decode(file_get_contents($dir.'/journal.json'),true);
   foreach($journal as $j){if(!in_array($j['target'],$this->targets($j['file']),true) || !is_file($j['target']) || hash_file('sha256',$j['target'])!==$j['after'])throw new RuntimeException('Files changed after update');
    if($j['before']!==null && hash_file('sha256',$dir.'/'.$j['backup'])!==$j['before'])throw new RuntimeException('Backup checksum mismatch');}
   Artisan::call('down',['--retry'=>10]);
   foreach(array_reverse($journal) as $j){if($j['before']!==null)$this->atomic($j['target'],file_get_contents($dir.'/'.$j['backup']));else unlink($j['target']);}
   $this->clearCaches();
   file_put_contents($dir.'/rolled-back.json',json_encode(['at'=>now()->toIso8601String()]));
   app(Settings::class)->audit('update.rolled_back',$admin,['id'=>$id]);Artisan::call('up');
  }finally{flock($mutex,LOCK_UN);fclose($mutex);}
 }
}
