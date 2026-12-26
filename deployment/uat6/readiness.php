<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);ini_set('display_errors','0');ini_set('zend.exception_ignore_args','1');
require __DIR__.'/vendor/autoload.php';$app=require __DIR__.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try{
 $expected=$argv[1]??'base';if(!in_array($expected,['base','uat6'],true))throw new RuntimeException('READINESS_MODE_REQUIRED');if(App\Upms\Uat6Schema::enabled()!==($expected==='uat6'))throw new RuntimeException('READINESS_FEATURE_STATE_REJECTED');
 $db=$app->make(App\Upms\Database::class);$pdo=$db->pdo();$pdo->exec('SET SESSION TRANSACTION READ ONLY');App\Upms\Schema::verify($db);App\Upms\MoneySchema::ready($db);App\Upms\ChequeSchema::ready($db);$financial=(new App\Upms\SimpleV1($db))->reconciliation();$money=(new App\Upms\MoneyAccounts($db))->reconciliation();$cheques=App\Upms\ChequeReconciliation::run((new App\Upms\Cheques($db))->data());
 if(!$financial['matched']||!$money['matched']||!$cheques['matched']||!App\Upms\MoneyAccountCreation::available())throw new RuntimeException('FINANCIAL_READINESS_REJECTED');
 if($expected==='uat6'){App\Upms\Uat6Schema::ready($db);if(!(new App\Upms\Uat6VendorCheques($db))->reconcile()['matched'])throw new RuntimeException('VENDOR_CHEQUE_READINESS_REJECTED');(new App\Upms\StandaloneDocuments($db))->signaturePath(config('upms.uat6_signature_sha256'));}
 $profile=App\Upms\ProductionProfile::load(config('upms.production_profile'));echo json_encode(['passed'=>true,'mode'=>$expected,'guardedConnection'=>true,'financialReconciliation'=>true,'moneyReconciliation'=>true,'chequeReconciliation'=>true,'accountSignedHistoryPreserved'=>true,'accountCreationAvailable'=>true,'authorizationExpiresUtc'=>$profile['hostedStagingUatExpiresUtc'],'writes'=>0],JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){echo json_encode(['passed'=>false,'code'=>substr($e->getMessage(),0,180)],JSON_THROW_ON_ERROR).PHP_EOL;exit(1);}
