<?php

declare(strict_types=1);
namespace App\Upms;

/** Schema-free, immutable document payload; never creates inventory line references. */
final class NonStockPurchase
{
    public static function is(array $p): bool { return ($p['kind'] ?? '') === 'PURCHASE' && ($p['nonStock'] ?? false) === true; }
    public static function prepare(array $p): array
    {
        if (!self::is($p)) {
            if (isset($p['nonStockLines']) || isset($p['paymentAmount']) || ($p['nonStock'] ?? false)) { throw new ApiError(400, 'NON_STOCK_PURCHASE_ONLY'); }
            return $p;
        }
        if ($p['lines'] || count($p['nonStockLines'] ?? []) < 1 || count($p['nonStockLines']) > 100) { throw new ApiError(400, 'NON_STOCK_LINES_REQUIRED'); }
        $total = Exact::cents('0', zero:true);
        foreach ($p['nonStockLines'] as $i => &$line) {
            if (!is_string($line['description'] ?? null) || trim($line['description']) === '' || mb_strlen($line['description']) > 500 || isset($line['itemId'])) { throw new ApiError(400, 'NON_STOCK_DESCRIPTION_REQUIRED'); }
            $qty = Exact::integer($line['quantity']);
            $rate = V1Input::cents($line['rate'], 'nonStockLines.'.$i.'.rate');
            $line['quantity'] = (string)$qty; $line['rate'] = Exact::money($rate);
            $line['amount'] = Exact::money($qty->multipliedBy($rate));
            $total = $total->plus($qty->multipliedBy($rate));
        }
        unset($line);
        $summary = Pricing::discount($total, $p['discountMode'], $p['discountValue']);
        $payment = Exact::cents($p['paymentAmount'] ?? '0', zero:true);
        if ($payment->compareTo(Exact::cents($summary['total'])) > 0) { V1Input::field('paymentAmount', 'Payment cannot exceed purchase total.'); }
        if (!$payment->isZero() && !config('upms.money_accounts_enabled', false)) { throw new ApiError(409, 'MONEY_FEATURE_REQUIRED'); }
        $p['paymentAmount'] = Exact::money($payment); $p['paidImmediately'] = !$payment->isZero();
        $p['purchaseSummary'] = $summary;
        return $p;
    }
    public static function total(array $p): string { return self::prepare($p)['purchaseSummary']['total']; }
    public static function description(array $p): string
    {
        return implode("\n", array_map(fn($l) => $l['description'].' ('.$p['reference'].")\nQty: ".$l['quantity'].' × Rs. '.$l['rate'], $p['nonStockLines']));
    }
}
