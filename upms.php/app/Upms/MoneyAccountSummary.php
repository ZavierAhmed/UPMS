<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as N;

final class MoneyAccountSummary
{
    public function __construct(private readonly Database $db){}
    public function report(array $filters):array
    {
        if(array_diff(array_keys($filters),['from','to','accountId']))throw new ApiError(400,'INVALID_INPUT');
        $dateFilters=array_filter(array_intersect_key($filters,array_flip(['from','to'])),fn($v)=>$v!=='');V1Input::reportFilters($dateFilters);
        if(!empty($filters['from'])&&!empty($filters['to'])&&$filters['from']>$filters['to'])throw new ApiError(400,'INVALID_DATE_RANGE');
        if(!empty($filters['accountId'])&&!preg_match('/^[1-9][0-9]*$/D',$filters['accountId']))throw new ApiError(400,'INVALID_INPUT');
        if(!(new MoneyAccounts($this->db))->reconciliation()['matched'])throw new ApiError(409,'MONEY_RECONCILIATION_REQUIRED');
        $accounts=$this->db->rows('SELECT id,name,type FROM money_accounts ORDER BY id');$rows=[];$totals=array_fill_keys(['opening','incoming','outgoing','closing','externalIncoming','externalOutgoing'],N::zero());$complete=true;
        foreach($accounts as$a){if(!empty($filters['accountId'])&&(string)$a['id']!==$filters['accountId'])continue;
            $events=$this->db->rows('SELECT m.delta,b.date,b.kind,b.id,original.kind originalKind FROM money_movements m JOIN money_batches b ON b.id=m.batch_id LEFT JOIN money_batches original ON original.id=b.corrects_id WHERE m.account_id=? ORDER BY b.date,b.id',[(string)$a['id']]);
            $opening=$in=$out=$externalIn=$externalOut=N::zero();$verified=false;$coverage=null;
            foreach($events as$e){if(!empty($filters['to'])&&$e['date']>$filters['to'])continue;$n=Exact::cents($e['delta'],signed:true,zero:true);
                if($e['kind']==='OPENING'){$verified=true;$coverage=$e['date'];$opening=$opening->plus($n);continue;}
                if(!empty($filters['from'])&&$e['date']<$filters['from']){$opening=$opening->plus($n);continue;}
                $internal=$e['kind']==='TRANSFER'||($e['kind']==='REVERSAL'&&$e['originalKind']==='TRANSFER');
                if($n->isNegative()){$out=$out->plus($n->negated());if(!$internal)$externalOut=$externalOut->plus($n->negated());}else{$in=$in->plus($n);if(!$internal)$externalIn=$externalIn->plus($n);}
            }
            $closing=$opening->plus($in)->minus($out);$values=compact('opening','closing');$values+=['incoming'=>$in,'outgoing'=>$out,'externalIncoming'=>$externalIn,'externalOutgoing'=>$externalOut];
            $r=['id'=>(string)$a['id'],'name'=>$a['name'],'type'=>$a['type'],'verified'=>$verified,'coverageStart'=>$coverage];
            foreach($values as$k=>$v){$r[$k]=$verified?Exact::money($v):null;$totals[$k]=$totals[$k]->plus($v);}
            $complete=$complete&&$verified;$rows[]=$r;
        }
        if(!empty($filters['accountId'])&&!$rows)throw new ApiError(404,'MONEY_ACCOUNT_NOT_FOUND');
        if(empty($filters['accountId'])){$totals['incoming']=$totals['externalIncoming'];$totals['outgoing']=$totals['externalOutgoing'];}
        return['records'=>$rows,'totals'=>array_map(fn($v)=>$complete?Exact::money($v):null,$totals),'verified'=>$complete,'reconciliationMatched'=>true,'coverage'=>'An in-range first verified opening is shown as opening capital; no earlier holdings are inferred. Per-account flows include transfers. Overall external flows exclude internal transfers; closing position is the sum of account balances.','filters'=>$filters];
    }
}
