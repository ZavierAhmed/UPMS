<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
ini_set('display_errors','stderr');ini_set('zend.exception_ignore_args','1');
require __DIR__.'/../../vendor/autoload.php';
$c=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$private=realpath(dirname(__DIR__,3).'/tmp/php-runtime');$env=realpath($c['envPath']);
if(!$env||!str_starts_with($env,$private.DIRECTORY_SEPARATOR))throw new RuntimeException('UAT6_PRIVATE_FIXTURE_REQUIRED');
$app=require __DIR__.'/../../bootstrap/app.php';$app->useEnvironmentPath(dirname($env));$app->loadEnvironmentFrom(basename($env));$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$schema=config('upms.database');$runtime=config('upms.username');if(config('upms.production_profile')||config('upms.host')!=='127.0.0.1'||(string)config('upms.port')!=='3330'||!preg_match('/^upms_test_php_money_[0-9]+(?:_restore)?$/D',$schema))throw new RuntimeException('UAT6_ISOLATED_TARGET_REQUIRED');
$p=new PDO('mysql:host=127.0.0.1;port=3330;dbname='.$schema.';charset=utf8mb4','php2_test_admin',$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);App\Upms\MoneySchema::assertIsolated($p);
if($c['action']==='up'){
 config(['upms.uat6_enabled'=>false]);$before=App\Upms\SharedHostingMigration::snapshot($p);App\Upms\ChequeGuards::verify($p,$runtime);
 $oldGrants=$p->query('SELECT role_code,permission_code FROM role_permissions')->fetchAll(PDO::FETCH_NUM);$oldPermissions=$p->query('SELECT code FROM permissions')->fetchAll(PDO::FETCH_COLUMN);
 $proof=App\Upms\Uat6Schema::migrate($p,$p,$runtime,'up');$after=App\Upms\SharedHostingMigration::snapshot($p);foreach(['permissions','role_permissions']as$t){unset($before[$t],$after[$t]);}if($before!==$after)throw new RuntimeException('UAT6_EXISTING_ROWS_CHANGED');
 $newGrants=$p->query('SELECT role_code,permission_code FROM role_permissions')->fetchAll(PDO::FETCH_NUM);foreach($oldGrants as$row)if(!in_array($row,$newGrants,true))throw new RuntimeException('UAT6_EXISTING_GRANT_REMOVED');if(array_diff($oldPermissions,$p->query('SELECT code FROM permissions')->fetchAll(PDO::FETCH_COLUMN)))throw new RuntimeException('UAT6_EXISTING_PERMISSION_REMOVED');
 config(['upms.uat6_enabled'=>true]);$cheques=App\Upms\ChequeGuards::verify($p,$runtime);$cheques+=['chequePlanHash'=>App\Upms\ChequeSchema::hash(),'runtime'=>$runtime.'@localhost','targetHash'=>App\Upms\CleanInitialization::target($p)];
 echo json_encode(['passed'=>true,'extension'=>$proof,'cheques'=>$cheques,'baseRowsUnchanged'=>true]);exit;
}
if($c['action']==='down'){echo json_encode(App\Upms\Uat6Schema::migrate($p,$p,$runtime,'down'));exit;}
if($c['action']==='snapshot'){echo json_encode(App\Upms\SharedHostingMigration::snapshot($p));exit;}
if(in_array($c['action'],['backup-restore','backup-validate'],true)){
 $snapshot=App\Upms\Uat6Recovery::capture($p,$p,$runtime,synthetic:true);$keypair=sodium_crypto_box_keypair();$cipher=App\Upms\Uat6Recovery::encrypt($snapshot,sodium_crypto_box_publickey($keypair));$restored=App\Upms\Uat6Recovery::decrypt($cipher,$keypair);if($restored!==$snapshot)throw new RuntimeException('UAT6_BACKUP_ROUNDTRIP_CHANGED');
 if($c['action']==='backup-validate'){$bad=$snapshot;$bad['tables']['uat6_vendor_cheque_events']['rows'][0]['reason'].=' altered';$rejected=false;try{App\Upms\Uat6Recovery::validate($bad);}catch(Throwable){$rejected=true;}if(!$rejected)throw new RuntimeException('UAT6_EVENT_TAMPER_ACCEPTED');$bad=$snapshot;$bad['privateSignatureAssets']=[];$rejected=false;try{App\Upms\Uat6Recovery::validate($bad);}catch(Throwable){$rejected=true;}if(!$rejected)throw new RuntimeException('UAT6_SIGNATURE_OMISSION_ACCEPTED');sodium_memzero($keypair);echo json_encode(['passed'=>true,'tables'=>count($snapshot['tables']),'eventTamperRejected'=>true,'signatureOmissionRejected'=>true,'authenticatedRoundtrip'=>true]);exit;}
 $target='upms_test_php_money_'.(string)(int)(microtime(true)*1000).'_restore';$exists=$p->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');$exists->execute([$target]);if($exists->fetchColumn())throw new RuntimeException('FRESH_RESTORE_SCHEMA_REQUIRED');$p->exec('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$q=new PDO('mysql:host=127.0.0.1;port=3330;dbname='.$target.';charset=utf8mb4','php2_test_admin',$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $result=App\Upms\Uat6Recovery::restoreSynthetic($q,$q,$restored,$runtime);$cipher[20]=chr(ord($cipher[20])^1);$tampered=false;try{App\Upms\Uat6Recovery::decrypt($cipher,$keypair);}catch(Throwable){$tampered=true;}if(!$tampered)throw new RuntimeException('UAT6_BACKUP_TAMPER_ACCEPTED');sodium_memzero($keypair);$result+=['authenticatedEncryption'=>true,'ciphertextTamperRejected'=>true,'signatureAssetsRetained'=>count($snapshot['privateSignatureAssets']),'productionContacted'=>false];echo json_encode($result);exit;
}
throw new RuntimeException('UAT6_ACTION_INVALID');
