<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as IntMath;

/** Display-only allocation of existing journal amounts; never posts or alters accounting. */
final class ItemWiseLedger
{
    public static function allocate(string $amount,array $weights): array
    {
        $total=Exact::cents($amount,zero:true);$sum=IntMath::zero();
        foreach($weights as$w)$sum=$sum->plus(Exact::cents($w,zero:true));
        $out=[];$prefix=IntMath::zero();$allocated=IntMath::zero();
        foreach($weights as$i=>$w){$prefix=$prefix->plus(Exact::cents($w,zero:true));$next=$sum->isZero()?($i===count($weights)-1?$total:IntMath::zero()):$total->multipliedBy($prefix)->quotient($sum);$out[]=Exact::money($next->minus($allocated));$allocated=$next;}
        return$out;
    }
    public static function expand(array $entry,array $lines,string $opening):array
    {
        if(!$lines)return[[$entry],$entry['balance']];
        $weights=array_column($lines,'amount');$dr=self::allocate($entry['debit'],$weights);$cr=self::allocate($entry['credit'],$weights);$balance=Exact::cents($opening,signed:true,zero:true);$rows=[];
        foreach($lines as$i=>$line){$snapshot=is_string($line['snapshot']??null)?json_decode($line['snapshot'],true,512,JSON_THROW_ON_ERROR):($line['snapshot']??[]);$balance=$balance->plus(Exact::cents($dr[$i],zero:true))->minus(Exact::cents($cr[$i],zero:true));
            $rows[]=[...$entry,'lineNumber'=>$i+1,'itemDescription'=>$snapshot['description']??$line['description']??$entry['particulars'],'quantity'=>$line['quantity'],'rate'=>$line['rate'],'itemAmount'=>$line['amount'],'debit'=>$dr[$i],'credit'=>$cr[$i],'balance'=>Exact::money($balance),'displayParticulars'=>$snapshot['description']??$line['description']??$entry['particulars']];}
        if(Exact::money($balance)!==$entry['balance'])throw new ApiError(409,'ITEM_LEDGER_RECONCILIATION_FAILED');
        return[$rows,Exact::money($balance)];
    }
}
