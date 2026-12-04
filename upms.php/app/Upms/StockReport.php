<?php
declare(strict_types=1);
namespace App\Upms;
use Brick\Math\BigInteger as N;

/** Read-only quantity projection. No verified cost basis exists in the V1 schema. */
final class StockReport
{
    public static function filters(array $f): array
    {
        if (array_diff(array_keys($f), ['q','item','quality','colour','available','sort'])) { throw new ApiError(400, 'INVALID_REPORT_FILTER'); }
        return ['q'=>FinancialReportFilters::text($f,'q'),'item'=>FinancialReportFilters::text($f,'item'),'quality'=>FinancialReportFilters::text($f,'quality'),'colour'=>FinancialReportFilters::text($f,'colour'),
            'available'=>FinancialReportFilters::choice($f,'available',['0','1'],'1'),'sort'=>FinancialReportFilters::choice($f,'sort',['name','quantity-asc','quantity-desc','value-asc','value-desc'],'name')];
    }
    public static function assemble(array $items, array $input): array
    {
        $f = self::filters($input); $rows = []; $quantity = N::zero(); $selling = N::zero();
        $available = $missingCost = $missingSelling = $unverified = 0;
        foreach ($items as $i) {
            $identity = implode(' ', [$i['code'],$i['description'],$i['quality'],$i['colour'],$i['packing']]);
            if (($f['q'] !== '' && !str_contains(mb_strtolower($identity),mb_strtolower($f['q']))) || ($f['item'] !== '' && (string)$i['id'] !== $f['item'])
                || ($f['quality'] !== '' && $i['quality'] !== $f['quality']) || ($f['colour'] !== '' && $i['colour'] !== $f['colour'])) { continue; }
            $verified = (bool)$i['verified']; $qty = $verified ? N::of($i['quantity']) : null;
            if (!$verified) { $unverified++; }
            if ($f['available'] === '1' && (!$verified || $qty->compareTo(0) <= 0)) { continue; }
            $rate = $i['selling_price'] ?? null;
            $rate = is_string($rate) && preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D',$rate) && Exact::cents($rate,zero:true)->compareTo(0) > 0 ? Exact::money(Exact::cents($rate)) : null;
            $estimate = $qty !== null && $rate !== null ? Exact::money($qty->multipliedBy(Exact::cents($rate))) : null;
            if ($qty !== null && $qty->compareTo(0) > 0) {
                $available++; $missingCost++; $quantity = $quantity->plus($qty);
                if ($estimate !== null) { $selling = $selling->plus(Exact::cents($estimate,zero:true)); } else { $missingSelling++; }
            }
            $rows[] = ['id'=>(string)$i['id'],'code'=>$i['code'],'description'=>$i['description'],'quality'=>$i['quality'],'colour'=>$i['colour'],'packing'=>$i['packing'],
                'active'=>(bool)$i['active'],'verified'=>$verified,'quantity'=>$qty === null ? null : (string)$qty,'unitCost'=>null,'costValue'=>$qty !== null && $qty->isZero() ? '0.00' : null,'sellingRate'=>$rate,'sellingValue'=>$estimate];
        }
        usort($rows, static function($a,$b) use($f): int {
            $field = str_starts_with($f['sort'],'quantity') ? 'quantity' : (str_starts_with($f['sort'],'value') ? 'costValue' : null);
            if ($field) {
                if ($a[$field] === null || $b[$field] === null) { return ($a[$field] === null ? 1 : 0) <=> ($b[$field] === null ? 1 : 0) ?: strcmp($a['code'],$b['code']); }
                $n = $field === 'quantity' ? N::of($a[$field])->compareTo($b[$field]) : Exact::cents($a[$field],zero:true)->compareTo(Exact::cents($b[$field],zero:true));
                if ($n) { return str_ends_with($f['sort'],'desc') ? -$n : $n; }
            }
            return strcasecmp($a['description'],$b['description']) ?: strcmp($a['code'],$b['code']);
        });
        return ['filters'=>$f,'records'=>$rows,'summary'=>['availableItems'=>$available,'availableQuantity'=>(string)$quantity,'verifiedCostValue'=>'0.00','inventoryCostValue'=>$missingCost || $unverified ? null : '0.00',
            'missingCostItems'=>$missingCost,'unverifiedStockItems'=>$unverified,'costComplete'=>$missingCost === 0 && $unverified === 0,'estimatedSellingValue'=>Exact::money($selling),'missingSellingPrices'=>$missingSelling,'sellingComplete'=>$missingSelling === 0 && $unverified === 0],
            'valuationMethod'=>'Unavailable: no verified inventory cost ledger. Purchase rates, selling prices and labour are not substituted for complete stock cost.',
            'identityNote'=>'Bottle type and size are retained in the existing item description; quality, colour and packing identify stock variants.'];
    }
}
