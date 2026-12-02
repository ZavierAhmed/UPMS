<?php
// Private staging-only deployment helper. Send over authenticated SSH stdin; never publish.
declare(strict_types=1);
ini_set('zend.exception_ignore_args','1');ini_set('display_errors','0');umask(0077);
const U4_HOME='/home/tsn6az96j3v7';
const U4_PRIVATE=U4_HOME.'/upms-private/p43/stage43';
const U4_OLD=U4_HOME.'/upms-releases/p44/stage-uat-c0751b83c1ca';
const U4_WEB=U4_HOME.'/public_html/dashboard';
const U4_SOURCE='bfd7520bd4a5a336839be5b6988c62cf8caf15ea';
function ensure4(bool $yes,string $code):void{if(!$yes)throw new RuntimeException($code);}
function save4(string $path,array|string $data):void{$bytes=is_array($data)?json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR):$data;ensure4(!is_link($path)&&file_put_contents($path,$bytes)===strlen($bytes)&&chmod($path,0600),'PRIVATE_WRITE_FAILED');}
function profile4(string $name):array{
 $file=U4_PRIVATE.'/'.$name;$raw=json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
 ensure4(($raw['schema']??'')==='upms_stage_43'&&($raw['privateRoot']??'')===U4_PRIVATE&&in_array($raw['user']??'',['upms_r43','upms_i43','upms_g43','upms_b43'],true),'STAGING_PROFILE_REJECTED');
 return App\Upms\ProductionProfile::load($file,$raw['mode']);
}
function connect4(string $name):PDO{$c=profile4($name);$p=App\Upms\ProductionConnection::connect($c);ensure4($p->query('SELECT DATABASE()')->fetchColumn()==='upms_stage_43'&&$p->query('SELECT CURRENT_USER()')->fetchColumn()===$c['account'],'STAGING_IDENTITY_REJECTED');return $p;}
function tree4(string $root):array{$files=[];foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $f){ensure4(!$f->isLink(),'SYMLINK_REJECTED');if($f->isFile())$files[substr($f->getPathname(),strlen($root)+1)]=hash_file('sha256',$f->getPathname());}ksort($files);return $files;}
function snapshot4(PDO $p,PDO $guard):array{
 $s=['schema'=>'upms_stage_43','engine'=>$p->query('SELECT VERSION()')->fetchColumn()];
 $p->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
 try{
 foreach($p->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){ensure4((bool)preg_match('/^[a-z0-9_]+$/D',$table),'TABLE_REJECTED');$rows=[];foreach($p->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC) as $r){ksort($r);$rows[]=hash('sha256',serialize($r));}sort($rows);$s['tables'][$table]=['count'=>count($rows),'sha256'=>hash('sha256',implode("\n",$rows))];}
 $s['partyBalances']=$p->query('SELECT p.id,p.kind,COALESCE(SUM(j.debit-j.credit),0) balance FROM v1_parties p LEFT JOIN v1_party_journal j ON j.party_id=p.id GROUP BY p.id,p.kind ORDER BY p.id')->fetchAll(PDO::FETCH_ASSOC);
 $s['moneyBalances']=$p->query('SELECT a.id,COALESCE(SUM(m.delta),0) balance FROM money_accounts a LEFT JOIN money_movements m ON m.account_id=a.id GROUP BY a.id ORDER BY a.id')->fetchAll(PDO::FETCH_ASSOC);
 $s['inventory']=$p->query('SELECT * FROM v1_stock ORDER BY item_id')->fetchAll(PDO::FETCH_ASSOC);
 $s['postedCounts']=$p->query("SELECT kind,COUNT(*) count FROM v1_documents WHERE status='POSTED' GROUP BY kind ORDER BY kind")->fetchAll(PDO::FETCH_ASSOC);
 $p->rollBack();}catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
 $s['guards']=$guard->query('SELECT TRIGGER_NAME,ACTION_STATEMENT,DEFINER,SQL_MODE,CHARACTER_SET_CLIENT,COLLATION_CONNECTION,DATABASE_COLLATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll(PDO::FETCH_ASSOC);
 ensure4(count($s['tables'])===47&&count($s['guards'])===133,'SCHEMA_GUARD_COUNT_REJECTED');
 $s['runtimeGrants']=array_map(fn($v)=>preg_replace('/ IDENTIFIED .*/i',' [redacted]',$v),$p->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));return $s;
}
try{
 ensure4(PHP_SAPI==='cli'&&gethostname()==='sg2plzcpnl508885.prod.sin2.secureserver.net','HOST_REJECTED');
 $prod=json_decode(file_get_contents(U4_HOME.'/upms-private/p43/production-v2/runtime.json'),true);
 ensure4(($prod['schema']??'')==='upms_v2'&&($prod['privateRoot']??'')!==U4_PRIVATE,'PRODUCTION_SEPARATION_REJECTED');unset($prod);
 ensure4(realpath(U4_WEB)===U4_WEB&&realpath(U4_PRIVATE)===U4_PRIVATE&&realpath(U4_OLD)===U4_OLD,'PATH_REJECTED');
 $env=file_get_contents(U4_OLD.'/private/backend/.env');preg_match_all('/^UPMS_PRODUCTION_PROFILE=(.*)$/m',$env,$bindings);ensure4(count($bindings[1])===1&&trim($bindings[1][0])===U4_PRIVATE.'/runtime.json','ACTIVE_STAGING_PROFILE_REJECTED');unset($env);
 require U4_OLD.'/private/backend/vendor/autoload.php';
 $p=connect4('runtime.json');$g=connect4('definer.recovery.json');
 $action=getenv('UAT4D_ACTION')?:'inspect';
 if($action==='inspect'){$s=snapshot4($p,$g);echo json_encode(['passed'=>true,'schema'=>$s['schema'],'engine'=>$s['engine'],'tables'=>count($s['tables']),'guards'=>count($s['guards']),'snapshotSha256'=>hash('sha256',json_encode($s)),'productionConnections'=>0]);exit;}
 if(in_array($action,['prepare','switch','verify','rollback'],true)){ensure4(getenv('UAT4D_RELEASE_HELPER')===U4_HOME.'/upms-private/uat4d/release.php'&&!is_link(getenv('UAT4D_RELEASE_HELPER')),'PRIVATE_RELEASE_HELPER_REJECTED');require getenv('UAT4D_RELEASE_HELPER');exit;}
 ensure4($action==='backup','ACTION_REJECTED');
 ensure4(hash_file('sha256',U4_WEB.'/.htaccess')==='5020ab8776e3ca089de1231e368211327bd7596ef795414fa8f418468a993875','STAGING_ROUTING_CHANGED');
 $base=U4_HOME.'/upms-private/uat4d';ensure4(!is_link($base),'BACKUP_ROOT_REJECTED');if(!is_dir($base))ensure4(mkdir($base,0700),'BACKUP_ROOT_FAILED');
 $dir=$base.'/backup-'.gmdate('YmdHis');ensure4(!file_exists($dir)&&mkdir($dir,0700),'BACKUP_DIRECTORY_FAILED');
 $s=snapshot4($p,$g);save4($dir.'/before.json',$s);
 $runtime=profile4('runtime.json');$proof=App\Upms\CumulativeProduction::privateEvidence($runtime,'cumulativeEvidence');
 $reader=connect4('backup.recovery.json');$snapshot=App\Upms\ProductionRecoveryV2::capture($reader,$g,$proof['accounts'],$runtime['backupAccount']);
 $key=file_get_contents(U4_PRIVATE.'/synthetic-backup.key');ensure4(strlen($key)===SODIUM_CRYPTO_BOX_KEYPAIRBYTES,'STAGING_BACKUP_KEY_REJECTED');
 $cipher=App\Upms\ProductionRecoveryV2::encrypt($snapshot,sodium_crypto_box_publickey($key));save4($dir.'/database.upmsbk',$cipher);
 $decoded=App\Upms\ProductionRecoveryV2::decrypt(file_get_contents($dir.'/database.upmsbk'),$key);ensure4(count($decoded['tables'])===47,'BACKUP_DECRYPTION_FAILED');unset($snapshot,$decoded,$key,$cipher);
 $s['installerGrants']=array_map(fn($v)=>preg_replace('/ IDENTIFIED .*/i',' [redacted]',$v),connect4('installer.uat-maintenance.json')->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));
 $s['guardGrants']=array_map(fn($v)=>preg_replace('/ IDENTIFIED .*/i',' [redacted]',$v),$g->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));save4($dir.'/definitions-and-grants.json',$s);
 $proc=proc_open(['/bin/tar','-czf',$dir.'/release-config-web.tar.gz','-C',U4_HOME,'upms-releases/p44/stage-uat-c0751b83c1ca','upms-private/p43/stage43','public_html/dashboard'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);ensure4(proc_close($proc)===0,'PRIVATE_TAR_BACKUP_FAILED');ensure4(chmod($dir.'/release-config-web.tar.gz',0600),'BACKUP_PERMISSION_FAILED');
 $files=[];foreach(['database.upmsbk','release-config-web.tar.gz','before.json','definitions-and-grants.json'] as $f){ensure4(is_readable($dir.'/'.$f)&&filesize($dir.'/'.$f)>0,'BACKUP_UNREADABLE');$files[$f]=['bytes'=>filesize($dir.'/'.$f),'sha256'=>hash_file('sha256',$dir.'/'.$f)];}
 $state=['backup'=>$dir,'source'=>U4_SOURCE,'oldRelease'=>U4_OLD,'web'=>U4_WEB,'oldRoutingSha256'=>hash_file('sha256',U4_WEB.'/.htaccess'),'webHashes'=>tree4(U4_WEB),'files'=>$files,'databaseBackupAuthenticated'=>true,'tables'=>47,'guards'=>133,'engine'=>$s['engine'],'creationEnabled'=>false];save4($dir.'/receipt.json',$state);save4($base.'/latest.json',$state);echo json_encode(['passed'=>true,'backup'=>$dir,'files'=>$files,'tables'=>47,'guards'=>133,'databaseBackupAuthenticated'=>true,'productionModified'=>false],JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){echo json_encode(['passed'=>false,'code'=>preg_match('/^[A-Z][A-Z0-9_]+$/D',$e->getMessage())?$e->getMessage():'STAGING_OPERATION_FAILED','exception'=>get_class($e)]).PHP_EOL;exit(1);}
