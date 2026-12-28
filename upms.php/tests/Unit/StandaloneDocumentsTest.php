<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Upms\{ApiError,StandaloneDocuments};
use PHPUnit\Framework\TestCase;

final class StandaloneDocumentsTest extends TestCase
{
    private function input(bool $gst,string $kind='BILL'):object {return(object)['kind'=>$kind,'date'=>'2026-01-15','recipient'=>'Manual recipient','address'=>'Manual address','gstIncluded'=>$gst,'lines'=>[(object)['itemId'=>'1','description'=>'Custom description','quantity'=>'3','rate'=>'12.25']],'additionalEntries'=>[(object)['description'=>'Previous balance','amount'=>'100.01']]];}
    private function item(string $id):array{return['id'=>$id,'active'=>true,'description'=>'Original item name','code'=>'ITEM1','version'=>3,'selling_price'=>'999.00'];}
    public function test_gst_is_wording_only_and_item_prices_are_never_used_as_entered_prices():void
    {
        $a=StandaloneDocuments::input($this->input(true),$this->item(...));$b=StandaloneDocuments::input($this->input(false),$this->item(...));$this->assertSame('136.76',$a['total']);$this->assertSame($a['total'],$b['total']);$this->assertSame($a['lines'],$b['lines']);$this->assertSame('Including GST',$a['gstLabel']);$this->assertSame('Excluding GST',$b['gstLabel']);$this->assertSame('12.25',$a['lines'][0]['rate']);$this->assertSame('Original item name',$a['lines'][0]['itemName']);
    }
    public function test_quotation_is_rate_only_and_has_no_accounting_total():void
    {
        $input=$this->input(false,'QUOTATION');unset($input->additionalEntries,$input->lines[0]->quantity);$r=StandaloneDocuments::input($input,$this->item(...));$this->assertNull($r['total']);$this->assertArrayNotHasKey('quantity',$r['lines'][0]);$this->assertSame('12.25',$r['lines'][0]['rate']);
    }
    public function test_party_links_or_financial_fields_are_rejected():void
    {
        $input=$this->input(true);$input->partyId='1';$this->expectException(ApiError::class);StandaloneDocuments::input($input,$this->item(...));
    }
    public function test_quotation_optional_size_and_minimum_quantity_are_snapshot_text_only():void
    {
        $input=$this->input(false,'QUOTATION');unset($input->additionalEntries,$input->lines[0]->quantity);
        $input->lines[0]->size='500 ml';$input->lines[0]->minimumQuantity='1,000 pieces';
        $a=StandaloneDocuments::input($input,$this->item(...));$input->gstIncluded=true;$b=StandaloneDocuments::input($input,$this->item(...));
        $this->assertSame('500 ml',$a['lines'][0]['size']);$this->assertSame('1,000 pieces',$a['lines'][0]['minimumQuantity']);$this->assertSame($a['lines'],$b['lines']);$this->assertNull($b['total']);
        unset($input->lines[0]->size,$input->lines[0]->minimumQuantity);$legacy=StandaloneDocuments::input($input,$this->item(...));$this->assertSame('',$legacy['lines'][0]['size']);$this->assertSame('',$legacy['lines'][0]['minimumQuantity']);
    }
    public function test_negative_total_is_rejected_without_rounding():void
    {
        $input=$this->input(true);$input->additionalEntries[0]->amount='-1000';$this->expectException(ApiError::class);StandaloneDocuments::input($input,$this->item(...));
    }
    public function test_bill_optional_metadata_preserves_zero_and_does_not_change_amounts():void
    {
        $input=$this->input(true);$before=StandaloneDocuments::input($input,$this->item(...));$input->lines[0]->size='500 ml';$input->lines[0]->minimumQuantity='0';$after=StandaloneDocuments::input($input,$this->item(...));
        $this->assertSame('0',$after['lines'][0]['minimumQuantity']);$this->assertSame('500 ml',$after['lines'][0]['size']);$this->assertSame($before['total'],$after['total']);$this->assertSame($before['lines'][0]['amount'],$after['lines'][0]['amount']);$this->assertSame($before['additionalEntries'],$after['additionalEntries']);
    }
}
