<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Upms\{Database, SimpleV1};
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

/** Execute the real ledger projection against a query-recording, read-only fixture. */
final class LedgerPresentationTest extends TestCase
{
    public function test_item_presentation_keeps_journal_identity_order_amounts_and_date_filter_balances(): void
    {
        $pdo = new LedgerFixturePdo;
        $db = new Database;
        (new \ReflectionProperty(Database::class,'connection'))->setValue($db,$pdo);
        $service = new SimpleV1($db);
        $before = serialize($pdo->journal);
        $ledger = $service->ledger('1',[]);
        self::assertSame(['1','2','2','3','4','5'],array_column($ledger['records'],'documentId'));
        self::assertSame(['100.00','500.00','1100.00','850.00','950.00','900.00'],array_column($ledger['records'],'balance'));
        self::assertSame('1200.00',$ledger['debit']);
        self::assertSame('300.00',$ledger['credit']);
        self::assertSame('900.00',$ledger['closing']);
        self::assertSame('Original posted bottle',$ledger['records'][1]['displayParticulars']);
        self::assertSame('Second posted bottle',$ledger['records'][2]['displayParticulars']);
        self::assertSame('400.00',$ledger['records'][1]['debit']);
        self::assertSame('600.00',$ledger['records'][2]['debit']);
        self::assertSame($before,serialize($pdo->journal));
        self::assertCount(3,$pdo->queries); // party, journal, batched snapshots; never one query per item.
        $filtered=$service->ledger('1',['from'=>'2026-11-09','to'=>'2026-11-09']);
        self::assertSame('100.00',$filtered['opening']);
        self::assertSame('850.00',$filtered['closing']);
        self::assertCount(3,$filtered['records']);
        self::assertSame(['500.00','1100.00','850.00'],array_column($filtered['records'],'balance'));
        self::assertArrayNotHasKey('displayParticulars',$ledger['records'][3]);
        self::assertArrayNotHasKey('displayParticulars',$ledger['records'][4]);
    }
}

final class LedgerFixturePdo extends PDO
{
    public array $queries=[];
    public array $journal;
    public function __construct()
    {
        $this->journal=[];
        foreach ([['CLIENT_OPENING','2026-11-08','100.00','0.00'],['CHALLAN','2026-11-09','1000.00','0.00'],['CLIENT_PAYMENT','2026-11-09','0.00','250.00'],['FINANCIAL_REFUND','2026-11-10','100.00','0.00'],['OPENING_CORRECTION','2026-11-10','0.00','50.00']] as $i=>[$kind,$date,$dr,$cr]) {
            $this->journal[]=['id'=>(string)($i+1),'document_id'=>(string)($i+1),'date'=>$date,'kind'=>$kind,'official_number'=>'SYN-'.($i+1),'payload'=>json_encode($kind==='CHALLAN'?['customChallanNumber'=>'01']:[]),'particulars'=>'Original '.$kind,'debit'=>$dr,'credit'=>$cr];
        }
    }
    public function prepare(string $query,array $options=[]): PDOStatement|false
    {
        TestCase::assertStringStartsWith('SELECT ',$query);
        $this->queries[]=$query;
        $rows=str_contains($query,'v1_parties')?[['id'=>'1','kind'=>'CLIENT','opening_verified'=>1]]:(str_contains($query,'v1_lines')?array_map(fn($name,$amount)=>['document_id'=>'2','snapshot'=>json_encode(['description'=>$name]),'quantity'=>'1','rate'=>$amount,'amount'=>$amount],['Original posted bottle','Second posted bottle'],['400.00','600.00']):$this->journal);
        return new LedgerFixtureStatement($rows);
    }
}

final class LedgerFixtureStatement extends PDOStatement
{
    public function __construct(private array $rows) {}
    public function execute(?array $params=null): bool { return true; }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array { return $this->rows; }
    public function columnCount(): int { return 0; }
}
