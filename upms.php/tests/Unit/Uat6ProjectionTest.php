<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Upms\{ApiError,HistoricalMoney,HistoricalStock,ItemWiseLedger};
use PHPUnit\Framework\TestCase;

final class Uat6ProjectionTest extends TestCase
{
    public function test_backdated_money_must_cover_every_later_effective_balance():void
    {
        $events=[['id'=>'1','date'=>'2026-01-01','delta'=>'100.00'],['id'=>'2','date'=>'2026-01-03','delta'=>'-90.00']];HistoricalMoney::check($events,'2026-01-02','-10.00');$this->addToAssertionCount(1);$this->expectException(ApiError::class);$this->expectExceptionMessage('MONEY_HISTORICAL_NEGATIVE');HistoricalMoney::check($events,'2026-01-02','-10.01');
    }
    public function test_discount_and_immediate_payment_allocation_preserves_every_cent():void
    {
        $this->assertSame(['0.33','0.33','0.34'],ItemWiseLedger::allocate('1.00',['1.00','1.00','1.00']));
        $entry=['debit'=>'3.00','credit'=>'9.99','balance'=>'-6.99'];$lines=[];for($i=0;$i<3;$i++)$lines[]=['snapshot'=>['description'=>'Item '.($i+1)],'quantity'=>'1','rate'=>'4.00','amount'=>'4.00'];
        [$rows,$closing]=ItemWiseLedger::expand($entry,$lines,'0.00');$this->assertCount(3,$rows);$this->assertSame('-6.99',$closing);$this->assertSame(['1.00','1.00','1.00'],array_column($rows,'debit'));$this->assertSame(['3.33','3.33','3.33'],array_column($rows,'credit'));$this->assertSame(['-2.33','-4.66','-6.99'],array_column($rows,'balance'));
    }
    public function test_zero_value_lines_do_not_duplicate_journal_amounts():void
    {
        $this->assertSame(['0.00','0.00','0.01'],ItemWiseLedger::allocate('0.01',['0','0','0']));
        $this->assertSame(['0.00','0.01'],ItemWiseLedger::allocate('0.01',['1','2']));
    }
    public function test_backdated_stock_must_remain_nonnegative_through_future_events():void
    {
        $events=[['id'=>'1','date'=>'2026-01-01','delta'=>'100'],['id'=>'2','date'=>'2026-01-03','delta'=>'-90']];
        HistoricalStock::check($events,'2026-01-02','-10');$this->addToAssertionCount(1);
        $this->expectException(ApiError::class);$this->expectExceptionMessage('HISTORICAL_STOCK_NEGATIVE');HistoricalStock::check($events,'2026-01-02','-11');
    }
    public function test_new_same_day_stock_sorts_after_retained_events():void
    {
        $this->expectException(ApiError::class);HistoricalStock::check([['id'=>'1','date'=>'2026-01-02','delta'=>'-10']],'2026-01-02','20');
    }
}
