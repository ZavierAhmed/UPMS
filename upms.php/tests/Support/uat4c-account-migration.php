<?php
declare(strict_types=1);
// CLI-only read projection and recovery probe, restricted to the guarded local test engine.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__.'/../../vendor/autoload.php';
$input=json_decode(stream_get_contents(STDIN),true,64,JSON_THROW_ON_ERROR);
$private=realpath(dirname(__DIR__,3).'/tmp/php-runtime');
$env=realpath($input['envPath']);
if (!$private || !$env || !str_starts_with($env,$private.DIRECTORY_SEPARATOR)) { throw new RuntimeException('PRIVATE_TEST_ENV_REQUIRED'); }
$app=require __DIR__.'/../../bootstrap/app.php';$app->useEnvironmentPath(dirname($env));$app->loadEnvironmentFrom(basename($env));$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$schema=config('upms.database');$runtime=config('upms.username');
if (config('upms.host')!=='127.0.0.1'||(string)config('upms.port')!=='3330'||!preg_match('/^upms_test_php_money_[0-9]+(?:_restore)?$/D',$schema)||config('upms.production_profile')) { throw new RuntimeException('ISOLATED_UAT4A_ONLY'); }
foreach (['owner-uat-binding.json','uath1-owner-binding.json'] as $name) { if (json_decode(file_get_contents($private.'/'.$name),true)['schema']===$schema) { throw new RuntimeException('OWNER_TARGET_REJECTED'); } }
try {
 $pdo=new PDO('mysql:host=127.0.0.1;port=3330;dbname='.$schema.';charset=utf8mb4','php2_test_admin',$input['adminPassword'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 App\Upms\MoneySchema::assertIsolated($pdo);
 $previous=null;$path=config('upms.money_account_creation_evidence');$pin=config('upms.money_account_creation_evidence_sha256');
 if (is_string($path)&&is_file($path)&&is_string($pin)&&hash_equals($pin,hash_file('sha256',$path))) { $previous=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR); }
 $proof=App\Upms\MoneyAccountCreation::install($pdo,$runtime,'mac_'.substr($runtime,9),$previous);
 echo json_encode($proof,JSON_THROW_ON_ERROR);
} catch(Throwable $e) {
 file_put_contents(dirname($env).'/creation-migration-error.json',json_encode(['type'=>get_class($e),'message'=>$e->getMessage()],JSON_THROW_ON_ERROR));
 echo json_encode(['passed'=>false,'error'=>'ACCOUNT_MIGRATION_FAILED','sqlState'=>$e->getCode()],JSON_THROW_ON_ERROR);exit(1);
}
