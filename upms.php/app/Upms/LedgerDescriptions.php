<?php

declare(strict_types=1);

namespace App\Upms;

/** Read-only presentation of immutable posted line snapshots. */
final class LedgerDescriptions
{
    public static function challan(array $document, array $lines, string $fallback): string
    {
        if (($document['kind'] ?? '') !== 'CHALLAN') {
            return $fallback;
        }
        $number = ChallanNumbers::display($document);
        $descriptions = [];
        foreach ($lines as $line) {
            $snapshot = $line['snapshot'] ?? [];
            if (is_string($snapshot)) {
                $snapshot = json_decode($snapshot, true);
            }
            $name = is_array($snapshot) ? ($snapshot['description'] ?? '') : '';
            // Partial evidence must not make a challan appear to contain fewer items.
            if (!is_string($name) || trim($name) === '') {
                return $fallback.' ('.$number.')';
            }
            $detail = $name.' ('.$number.')';
            if (is_string($line['quantity'] ?? null) && is_string($line['rate'] ?? null)
                && preg_match('/^[0-9]+(?:\.[0-9]+)?$/D', $line['quantity']) && preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D', $line['rate'])) {
                $parts = explode('.', $line['quantity']);
                $qty = preg_replace('/\B(?=(?:[0-9]{3})+(?![0-9]))/', ',', $parts[0]).(isset($parts[1]) ? '.'.rtrim($parts[1], '0') : '');
                $qty = rtrim($qty, '.');
                $rate = explode('.', $line['rate']);
                $detail .= "\nQty: ".$qty.' × Rs. '.$rate[0].'.'.str_pad($rate[1] ?? '', 2, '0');
            }
            $descriptions[] = $detail;
        }
        return $descriptions ? implode("\n", $descriptions) : $fallback.' ('.$number.')';
    }
}
