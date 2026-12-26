<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Upms\{Uat6Receipts,Uat6Schema};
use PHPUnit\Framework\TestCase;
final class Uat6ReceiptsTest extends TestCase
{
    public function test_archive_receipt_requires_exact_retained_snapshot_and_actor():void
    {
        $snapshot='{"recipient":"Synthetic"}';$hash=hash('sha256',$snapshot);$id='12345678-1234-4234-8234-123456789abc';
        $r=(object)['documentArchiveVersion'=>Uat6Schema::VERSION,'id'=>$id,'kind'=>'BILL','reference'=>'B-TEST','snapshotHash'=>$hash];
        $rows=[['id'=>$id,'actor_id'=>'1','kind'=>'BILL','reference'=>'B-TEST','snapshot'=>$snapshot,'snapshot_hash'=>$hash]];
        self::assertTrue(Uat6Receipts::document($r,'1',$rows));self::assertFalse(Uat6Receipts::document($r,'2',$rows));
        $rows[0]['snapshot'].=' ';self::assertFalse(Uat6Receipts::document($r,'1',$rows));self::assertFalse(Uat6Receipts::document($r,'1',[]));
        $r->unexpected=true;self::assertFalse(Uat6Receipts::document($r,'1',$rows));
    }
    public function test_cheque_receipt_requires_exact_event_and_linked_documents():void
    {
        $r=(object)['vendorChequeVersion'=>Uat6Schema::VERSION,'id'=>'1','eventId'=>'2','state'=>'CLEARED','vendorDocumentId'=>'20','clientDocumentId'=>'21'];
        $events=[['id'=>'2','cheque_id'=>'1','actor_id'=>'3','type'=>'CLEARED','vendor_document_id'=>'20','client_document_id'=>'21']];
        self::assertTrue(Uat6Receipts::cheque($r,'3',$events));self::assertFalse(Uat6Receipts::cheque($r,'4',$events));$r->clientDocumentId='22';self::assertFalse(Uat6Receipts::cheque($r,'3',$events));
    }
}
