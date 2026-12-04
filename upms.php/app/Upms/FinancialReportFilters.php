<?php
declare(strict_types=1);
namespace App\Upms;

final class FinancialReportFilters
{
    public static function text(array $f, string $key, string $default = ''): string
    {
        $v = $f[$key] ?? $default;
        if (!is_string($v) || mb_strlen($v) > 200) { throw new ApiError(400, 'INVALID_REPORT_FILTER'); }
        return trim($v);
    }
    public static function choice(array $f, string $key, array $choices, string $default = ''): string
    {
        $v = self::text($f, $key, $default);
        if (!in_array($v, $choices, true)) { throw new ApiError(400, 'INVALID_REPORT_FILTER'); }
        return $v;
    }
    public static function dates(array $f): array
    {
        $dates = ['from' => self::text($f, 'from'), 'to' => self::text($f, 'to') ?: SimpleV1::today()];
        foreach ($dates as $v) {
            if ($v === '') { continue; }
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v) || !$d || $d->format('Y-m-d') !== $v) { throw new ApiError(400, 'INVALID_REPORT_DATES'); }
        }
        if ($dates['from'] !== '' && $dates['from'] > $dates['to']) { throw new ApiError(400, 'INVALID_DATE_RANGE'); }
        return $dates;
    }
}
