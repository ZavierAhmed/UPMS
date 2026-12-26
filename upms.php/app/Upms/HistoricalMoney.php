<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as N;

/** Date-order safety check; immutable creation-order audit snapshots are retained. */
final class HistoricalMoney
{
    public static function check(array $events,?string $date=null,?string $delta=null):void
    {
        if($date!==null)$events[]=['id'=>'18446744073709551615','date'=>$date,'delta'=>$delta];
        usort($events,fn($a,$b)=>strcmp($a['date'],$b['date'])?:N::of((string)$a['id'])->compareTo((string)$b['id']));$balance=N::zero();
        foreach($events as$e){$balance=$balance->plus(Exact::cents($e['delta'],signed:true,zero:true));if($balance->isNegative())throw new ApiError(409,'MONEY_HISTORICAL_NEGATIVE',publicMessage:'This effective date would leave negative funds on '.$e['date'].'. No deficit override is available.');}
    }
}
