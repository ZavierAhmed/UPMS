<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as IntMath;

/** Replays date-ordered stock without modifying retained events. Same-day new events sort last. */
final class HistoricalStock
{
    public static function check(array $events,string $date,string $delta):void
    {
        $events[]=['date'=>$date,'delta'=>$delta,'id'=>'18446744073709551615'];
        usort($events,fn($a,$b)=>strcmp($a['date'],$b['date'])?:\Brick\Math\BigInteger::of((string)$a['id'])->compareTo((string)$b['id']));
        $balance=IntMath::zero();foreach($events as$e){$balance=$balance->plus(Exact::integer((string)$e['delta'],signed:true,zero:true));if($balance->isNegative())throw new ApiError(409,'HISTORICAL_STOCK_NEGATIVE',publicMessage:'This effective date would leave negative stock on '.$e['date'].'. Choose a valid date or use the authorized correction workflow.');}
    }
}
