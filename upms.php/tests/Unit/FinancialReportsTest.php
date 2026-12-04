<?php
namespace Tests\Unit;
use App\Upms\{StockReport,OutstandingBalances,ApiError};
use Tests\TestCase;
final class FinancialReportsTest extends TestCase
{
 private function fixture():array{return json_decode(file_get_contents(__DIR__.'/../fixtures/uat5-reports.json'),true);}
 public function test_stock_uses_current_catalog_prices_and_keeps_unknown_values_unavailable():void{
  $x=$this->fixture();$r=StockReport::assemble($x['items'],[]);
  self::assertCount(2,$r['records']);self::assertSame('105',$r['summary']['availableQuantity']);self::assertSame('250.00',$r['summary']['estimatedSellingValue']);self::assertSame(1,$r['summary']['missingSellingPrices']);self::assertSame(1,$r['summary']['unverifiedStockItems']);self::assertNull($r['records'][1]['sellingRate']);self::assertNull($r['records'][1]['sellingValue']);self::assertArrayNotHasKey('unitCost',$r['records'][0]);
  $updated=$x['items'];$updated[0]['selling_price']='75.00';$updated[0]['quantity']='5000';$updated[1]['selling_price']='1.01';$r=StockReport::assemble($updated,[]);self::assertSame('375000.00',$r['records'][0]['sellingValue']);self::assertSame('375005.05',$r['summary']['estimatedSellingValue']);self::assertSame(0,$r['summary']['missingSellingPrices']);self::assertSame('2.50',$x['items'][0]['selling_price']);
  foreach([null,'0.00'] as $price){$item=$x['items'][0];$item['selling_price']=$price;$r=StockReport::assemble([$item],[]);self::assertNull($r['records'][0]['sellingValue']);self::assertSame(1,$r['summary']['missingSellingPrices']);}
 }
 public function test_stock_zero_unverified_filters_sorting_and_exact_totals():void{
  $x=$this->fixture();$r=StockReport::assemble($x['items'],['available'=>'0','sort'=>'quantity-desc']);self::assertCount(4,$r['records']);self::assertSame(['1','2','3','4'],array_column($r['records'],'id'));self::assertNull($r['records'][3]['quantity']);self::assertNull($r['records'][3]['sellingValue']);self::assertSame('0.00',$r['records'][2]['sellingValue']);
  $r=StockReport::assemble($x['items'],['q'=>'can','quality'=>'B','colour'=>'Black']);self::assertSame(['2'],array_column($r['records'],'id'));self::assertSame('5',$r['summary']['availableQuantity']);self::assertSame('0.00',$r['summary']['estimatedSellingValue']);
  $items=$x['items'];$items[1]['selling_price']='75.00';foreach(['value-desc'=>['2','1'],'price-desc'=>['2','1'],'value-asc'=>['1','2'],'price-asc'=>['1','2']] as $sort=>$ids){self::assertSame($ids,array_column(StockReport::assemble($items,['sort'=>$sort])['records'],'id'));}
  self::assertSame(['1'],array_column(StockReport::assemble($items,['item'=>'1'])['records'],'id'));
  $item=$x['items'][0];$item['quantity']='900719925474099';$item['selling_price']='0.01';$r=StockReport::assemble([$item],[]);self::assertSame('9007199254740.99',$r['summary']['estimatedSellingValue']);
 }
 public function test_opening_period_advances_returns_receipts_corrections_and_future_cutoff():void{
  $x=$this->fixture();$r=OutstandingBalances::assemble($x['parties'],$x['journal'],$x['filters']);self::assertSame($x['expectedSummary'],$r['summary']);$rows=array_column($r['records'],null,'id');self::assertSame('100.00',$rows['1']['opening']);self::assertSame('55.00',$rows['1']['debit']);self::assertSame('30.00',$rows['1']['credit']);self::assertSame('125.00',$rows['1']['closing']);self::assertSame('Payable',$rows['3']['status']);self::assertSame('Receivable',$rows['4']['status']);
  $all=OutstandingBalances::assemble($x['parties'],$x['journal'],['to'=>'2026-12-04']);self::assertSame('0.00',$all['records'][0]['opening']);self::assertSame('45.00',$all['summary']['net']);
 }
 public function test_hidden_zero_does_not_hide_unverified_coverage_and_filters_use_sign():void{
  $x=$this->fixture();$r=OutstandingBalances::assemble($x['parties'],$x['journal'],[...$x['filters'],'hideZero'=>'0']);self::assertCount(6,$r['records']);self::assertFalse($r['summary']['complete']);
  $r=OutstandingBalances::assemble($x['parties'],$x['journal'],[...$x['filters'],'kind'=>'VENDOR','direction'=>'Receivable']);self::assertCount(1,$r['records']);self::assertSame('4',$r['records'][0]['id']);self::assertSame('35.00',$r['summary']['receivable']);
  $p=$x['parties'][0];$p['opening_date']='2026-12-05';$r=OutstandingBalances::assemble([$p],[],['to'=>'2026-12-04']);self::assertSame(1,$r['summary']['unverifiedParties']);
 }
 public function test_classifications_are_separate_obligations_without_netting():void{
  $p=['id'=>'8','name'=>'Classified client','kind'=>'CLIENT','opening_verified'=>1,'classifications'=>['GST','NON_GST']];$rows=[['party_id'=>'8','date'=>'2026-12-01','debit'=>'10.00','credit'=>'0.00','classification'=>'GST'],['party_id'=>'8','date'=>'2026-12-01','debit'=>'0.00','credit'=>'5.00','classification'=>'NON_GST']];
  $r=OutstandingBalances::assemble([$p],$rows,['to'=>'2026-12-04'],['UNCLASSIFIED','GST','NON_GST']);self::assertCount(2,$r['records']);self::assertSame('10.00',$r['summary']['receivable']);self::assertSame('5.00',$r['summary']['payable']);self::assertSame(1,$r['summary']['parties']);
  $r=OutstandingBalances::assemble([$p],$rows,['to'=>'2026-12-04','classification'=>'GST'],['UNCLASSIFIED','GST','NON_GST']);self::assertSame('10.00',$r['summary']['net']);
 }
 public function test_invalid_dates_and_unavailable_classifications_are_rejected():void{
  foreach([['from'=>'2026-02-30'],['from'=>'2026-12-05','to'=>'2026-12-04'],['classification'=>'GST']] as $f){try{OutstandingBalances::assemble([],[],$f);self::fail('Expected report filter rejection');}catch(ApiError $e){self::assertSame(400,$e->status);}}
 }
}
