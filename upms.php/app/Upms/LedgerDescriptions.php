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
            $descriptions[] = $name.' ('.$number.')';
        }
        return $descriptions ? implode("\n", $descriptions) : $fallback.' ('.$number.')';
    }
}
