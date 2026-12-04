<?php
// UAT-5 explicitly authorizes non-mutating production hosting compatibility checks.
declare(strict_types=1);ini_set('zend.exception_ignore_args','1');ini_set('display_errors','0');
try{
 if(PHP_SAPI!=='cli'||gethostname()!=='sg2plzcpnl508885.prod.sin2.secureserver.net')throw new RuntimeException('HOST_REJECTED');
 $home='/home/tsn6az96j3v7';$state=json_decode(file_get_contents($home.'/upms-private/uat4d/latest.json'),true,64,JSON_THROW_ON_ERROR);$release=$state['release'];
 if(!str_starts_with($release,$home.'/upms-releases/uat4d/'))throw new RuntimeException('STAGING_RELEASE_REJECTED');
 require $release.'/private/backend/vendor/autoload.php';$result=['readOnly'=>true,'databaseWrites'=>0,'productionWrites'=>0,'php'=>PHP_VERSION,'activeStagingRelease'=>$release];
 foreach(['staging'=>['stage43','upms_stage_43',['runtime.json','installer.uat-maintenance.json','definer.recovery.json']],'production'=>['production-v2','upms_v2',['runtime.json','installer.initialize.json']]] as $kind=>[$sub,$schema,$files]){
  foreach($files as $file){$path=$home.'/upms-private/p43/'.$sub.'/'.$file;$raw=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
   if(($raw['schema']??'')!==$schema||($raw['privateRoot']??'')!==dirname($path))throw new RuntimeException('DATABASE_SCOPE_REJECTED');
   $profile=App\Upms\ProductionProfile::load($path,$raw['mode']);$p=App\Upms\ProductionConnection::connect($profile);
   if($p->query('SELECT DATABASE()')->fetchColumn()!==$schema)throw new RuntimeException('DATABASE_IDENTITY_REJECTED');
   $result[$kind][$file]=['schema'=>$schema,'user'=>$profile['account'],'engine'=>$p->query('SELECT VERSION()')->fetchColumn(),'grants'=>array_map(fn($v)=>preg_replace('/ IDENTIFIED .*/i',' [redacted]',$v),$p->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN))];
   if($kind==='staging'&&$file==='runtime.json')$result['stagingAuthorizationExpiry']=$raw['hostedStagingUatExpiresUtc'];
   if($kind==='staging'&&$file==='definer.recovery.json'){$result['stagingGuards']=$p->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()')->fetchColumn();$result['stagingRoutines']=$p->query('SELECT ROUTINE_NAME,SECURITY_TYPE,DEFINER FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_ASSOC);}
  }
 }
 foreach(['get_restrictions','list_databases'] as $function){$proc=proc_open(['/usr/bin/uapi','--output=json','Mysql',$function],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$raw=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);$answer=json_decode($raw,true)['result']??[];$result['cpanel'][$function]['status']=$answer['status']??null;if($function==='get_restrictions')$result['cpanel'][$function]['data']=$answer['data']??null;else foreach(($answer['data']??[]) as $db)if(in_array($db['database']??'',['upms_stage_43','upms_v2'],true))$result['cpanel'][$function]['databases'][]=['database'=>$db['database'],'users'=>$db['users']];}
 echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
}catch(Throwable $e){echo json_encode(['passed'=>false,'code'=>preg_match('/^[A-Z][A-Z0-9_]+$/D',$e->getMessage())?$e->getMessage():'READ_ONLY_COMPATIBILITY_FAILED','exception'=>get_class($e)]).PHP_EOL;exit(1);}
