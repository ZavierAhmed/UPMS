<?php
// Read-only native staging comparison; never creates drafts or financial records.
declare(strict_types=1);ini_set('zend.exception_ignore_args','1');ini_set('display_errors','0');
try{
 $home='/home/tsn6az96j3v7';if(PHP_SAPI!=='cli'||gethostname()!=='sg2plzcpnl508885.prod.sin2.secureserver.net')throw new RuntimeException('HOST_REJECTED');
 $state=json_decode(file_get_contents($home.'/upms-private/uat5/latest.json'),true,64,JSON_THROW_ON_ERROR);$root=$state['release'];if(!str_starts_with($root,$home.'/upms-releases/uat5/')||realpath($root)!==$root)throw new RuntimeException('STAGING_RELEASE_REJECTED');
 require $root.'/private/backend/vendor/autoload.php';$app=require $root.'/private/backend/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
 $db=$app->make(App\Upms\Database::class);if($db->pdo()->query('SELECT DATABASE()')->fetchColumn()!=='upms_stage_43')throw new RuntimeException('STAGING_BINDING_REJECTED');
 $result=$db->readTransaction(function()use($db){
  $v1=new App\Upms\SimpleV1($db);$items=$v1->items();$stock=App\Upms\StockReport::assemble($items,[]);$expected=Brick\Math\BigInteger::zero();foreach($items as $i)if($i['verified']&&Brick\Math\BigInteger::of($i['quantity'])->compareTo(0)>0)$expected=$expected->plus($i['quantity']);
  if($stock['summary']['availableQuantity']!==(string)$expected)throw new RuntimeException('STOCK_QUANTITY_MISMATCH');foreach($stock['records'] as $r)if($r['unitCost']!==null||$r['costValue']!==null)throw new RuntimeException('UNVERIFIED_COST_INVENTED');
  foreach($db->rows('SELECT s.item_id,s.quantity,COALESCE(SUM(j.delta),0) journal_quantity FROM v1_stock s LEFT JOIN v1_stock_journal j ON j.item_id=s.item_id GROUP BY s.item_id,s.quantity') as $row)if(Brick\Math\BigInteger::of($row['quantity'])->compareTo($row['journal_quantity'])!==0)throw new RuntimeException('STOCK_JOURNAL_MISMATCH');
  $reports=new App\Upms\OutstandingBalances($db);$today=App\Upms\SimpleV1::today();$comparisons=0;
  foreach([['to'=>$today,'hideZero'=>'0'],['from'=>substr($today,0,8).'01','to'=>$today,'hideZero'=>'0']] as $f){$r=$reports->generate($f);foreach($r['records'] as $row){$detail=$v1->ledger($row['id'],$f);foreach(['opening','debit','credit','closing'] as $k)if($detail[$k]!==$row[$k])throw new RuntimeException('DETAILED_LEDGER_MISMATCH');$comparisons++;}}
  return ['passed'=>true,'schema'=>'upms_stage_43','stockQuantityMatchesInventory'=>true,'stockJournalMatchesInventory'=>true,'unknownCostsNotInvented'=>true,'ledgerComparisons'=>$comparisons,'allTimeAndPeriodLedgersMatch'=>true,'unverifiedCostItems'=>$stock['summary']['missingCostItems'],'databaseWrites'=>0,'financialPosts'=>0];
 });echo json_encode($result,JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){echo json_encode(['passed'=>false,'code'=>preg_match('/^[A-Z][A-Z0-9_]+$/D',$e->getMessage())?$e->getMessage():'NATIVE_REPORT_CHECK_FAILED','exception'=>get_class($e)]).PHP_EOL;exit(1);}
