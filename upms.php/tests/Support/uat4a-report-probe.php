<?php
declare(strict_types=1);
// CLI-only read projection and recovery probe, restricted to the guarded local test engine.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__.'/../../vendor/autoload.php';
$input=json_decode(stream_get_contents(STDIN),true,64,JSON_THROW_ON_ERROR);
$private=realpath(dirname(__DIR__,3).'/tmp/php-runtime');
$env=realpath($input['envPath']);
if (!$private || !$env || !str_starts_with($env,$private.DIRECTORY_SEPARATOR)) { throw new RuntimeException('PRIVATE_TEST_ENV_REQUIRED'); }
if (!empty($input['baseline'])) {
    $source=realpath($private.'/uat4a-baseline/SimpleV1.php');
    if (!$source) { throw new RuntimeException('BASELINE_SOURCE_REQUIRED'); }
    require $source;
}
$app=require __DIR__.'/../../bootstrap/app.php';$app->useEnvironmentPath(dirname($env));$app->loadEnvironmentFrom(basename($env));$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$schema=config('upms.database');$runtime=config('upms.username');
if (config('upms.host')!=='127.0.0.1'||(string)config('upms.port')!=='3330'||!preg_match('/^upms_test_php_money_[0-9]+(?:_restore)?$/D',$schema)||config('upms.production_profile')) { throw new RuntimeException('ISOLATED_UAT4A_ONLY'); }
foreach (['owner-uat-binding.json','uath1-owner-binding.json'] as $name) { if (json_decode(file_get_contents($private.'/'.$name),true)['schema']===$schema) { throw new RuntimeException('OWNER_TARGET_REJECTED'); } }
if (($input['action']??'reports')==='recovery') {
    $pdo=new PDO('mysql:host=127.0.0.1;port=3330;dbname='.$schema.';charset=utf8mb4','php2_test_admin',$input['adminPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    App\Upms\MoneySchema::assertIsolated($pdo);
    $snapshot=App\Upms\ChequeRecovery::capture($pdo,$runtime);$kp=sodium_crypto_box_keypair();$cipher=App\Upms\ChequeRecovery::encrypt($snapshot,sodium_crypto_box_publickey($kp));
    file_put_contents(dirname($env).'/uat4a-backup.sealed',$cipher,LOCK_EX);
    $tests=[];foreach (['wrong-recipient','tampered-ciphertext'] as $type) { try { $bad=$cipher;if($type==='tampered-ciphertext')$bad[100]=chr(ord($bad[100])^1);App\Upms\ChequeRecovery::decrypt($bad,$type==='wrong-recipient'?sodium_crypto_box_keypair():$kp);$tests[$type]=false; } catch(Throwable) { $tests[$type]=true; } }
    $snapshot=App\Upms\ChequeRecovery::decrypt(file_get_contents(dirname($env).'/uat4a-backup.sealed'),$kp);sodium_memzero($kp);
    $target='upms_test_php_money_'.time().random_int(10000,99999).'_restore';$pdo->exec('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $restore=new PDO('mysql:host=127.0.0.1;port=3330;dbname='.$target.';charset=utf8mb4','php2_test_admin',$input['adminPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    $result=App\Upms\ChequeRecovery::restoreIsolated($restore,$snapshot,$runtime);
    $reader='u4ar_'.time().random_int(1000,9999);$readerPassword=bin2hex(random_bytes(24));
    $pdo->exec("CREATE USER '".$reader."'@'localhost' IDENTIFIED BY '".$readerPassword."'");
    $pdo->exec('GRANT SELECT ON `'.str_replace('_','\\_',$target).'`.* TO \''.$reader.'\'@\'localhost\'');
    $readerEnv=dirname($env).'/restored-reader.env';$text=file_get_contents($env);
    foreach (['UPMS_DB_DATABASE'=>$target,'UPMS_DB_USERNAME'=>$reader,'UPMS_DB_PASSWORD'=>$readerPassword] as $key=>$value) { $text=preg_replace('/^'.$key.'=.*$/m',$key.'='.$value,$text); }
    file_put_contents($readerEnv,$text,LOCK_EX);unset($readerPassword,$text);
    echo json_encode(['target'=>$target,'readerEnv'=>$readerEnv,'result'=>$result,'negativeTests'=>$tests,'cipherSha256'=>hash('sha256',$cipher)],JSON_THROW_ON_ERROR);exit;
}
if (($input['action']??'reports')==='readiness') {
    $db=new App\Upms\Database;$checks=['laborClassificationEnabled'=>App\Upms\LaborExtensionSchema::enabled()];
    foreach ([App\Upms\ExpenseSchema::class,App\Upms\MoneySchema::class,App\Upms\LaborExtensionSchema::class,App\Upms\EmployeeHaftaSchema::class,App\Upms\ChequeSchema::class] as $class) { try { $class::ready($db);$checks[$class]='passed'; } catch(Throwable $e) { $checks[$class]=$e->getMessage(); } }
    echo json_encode($checks,JSON_THROW_ON_ERROR);exit;
}
$db=new App\Upms\Database;$service=new App\Upms\SimpleV1($db);$reports=[];
foreach ($input['parties'] as $id) { $reports[(string)$id]=$db->readTransaction(fn()=>$service->ledger((string)$id,[])); }
echo json_encode($reports,JSON_THROW_ON_ERROR);
