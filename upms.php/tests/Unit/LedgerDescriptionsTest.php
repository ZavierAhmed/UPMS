<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Upms\LedgerDescriptions;
use PHPUnit\Framework\TestCase;

final class LedgerDescriptionsTest extends TestCase
{
    public function test_snapshot_names_and_custom_number_preserve_duplicate_lines_and_input(): void
    {
        $d = ['kind'=>'CHALLAN','official_number'=>'DC-2026-0056','payload'=>['customChallanNumber'=>'01'],'total'=>'109500.00'];
        $lines = [['snapshot'=>'{"description":"1 LTR MG"}'],['snapshot'=>['description'=>'700 ML SHELL']],['snapshot'=>['description'=>'1 LTR MG']]];
        $before = serialize([$d,$lines]);
        self::assertSame("1 LTR MG (01)\n700 ML SHELL (01)\n1 LTR MG (01)", LedgerDescriptions::challan($d,$lines,'Delivery Challan DC-2026-0056'));
        self::assertSame($before, serialize([$d,$lines]));
    }

    public function test_automatic_number_and_long_historical_name(): void
    {
        $name = str_repeat('Original posted bottle ',30);
        self::assertSame($name.' (DC-2026-0056)', LedgerDescriptions::challan(['kind'=>'CHALLAN','official_number'=>'DC-2026-0056'],[['snapshot'=>['description'=>$name]]],'Recorded'));
    }

    public function test_missing_or_partial_evidence_retains_recorded_description_and_number(): void
    {
        $d = ['kind'=>'CHALLAN','official_number'=>'DC-001','payload'=>['customChallanNumber'=>'01']];
        foreach ([[],[['snapshot'=>'invalid']], [['snapshot'=>['description'=>'Known']],['snapshot'=>[]]]] as $lines) {
            self::assertSame('Recorded description (01)', LedgerDescriptions::challan($d,$lines,'Recorded description'));
        }
    }

    public function test_posted_quantity_and_selling_rate_are_exact_and_grouped(): void
    {
        $d=['kind'=>'CHALLAN','official_number'=>'DC-1','payload'=>['customChallanNumber'=>'01']];
        $lines=[['snapshot'=>['description'=>'1 LTR MG'],'quantity'=>'500','rate'=>'75.00'],['snapshot'=>['description'=>'700 ML SHELL'],'quantity'=>'1000','rate'=>'72.00']];
        self::assertSame("1 LTR MG (01)\nQty: 500 × Rs. 75.00\n700 ML SHELL (01)\nQty: 1,000 × Rs. 72.00", LedgerDescriptions::challan($d,$lines,'Recorded'));
    }

    public function test_unrelated_transactions_remain_verbatim(): void
    {
        foreach (['CLIENT_PAYMENT','CHALLAN_RETURN','FINANCIAL_REFUND','CLIENT_OPENING','VENDOR_PAYMENT'] as $kind) {
            self::assertSame('Original description',LedgerDescriptions::challan(['kind'=>$kind],[],'Original description'));
        }
    }
}
