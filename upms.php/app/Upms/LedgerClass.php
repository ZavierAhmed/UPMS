<?php
declare(strict_types=1);
namespace App\Upms;

/** Never invent GST classification for legacy records or change a correction's source class. */
final class LedgerClass
{
    public static function resolve(Database $db,array $document,int $depth=0):string
    {
        if($depth>5)throw new ApiError(409,'LEDGER_CLASS_SOURCE_CYCLE');
        $p=is_string($document['payload']??null)?SimpleV1::payload($document):($document['payload']??[]);
        if(in_array($document['kind']??'',['CLIENT_CHEQUE_RETURN','VENDOR_CHEQUE_RETURN','CHALLAN_RETURN','FINANCIAL_REFUND','PAYMENT_REVERSAL','OPENING_CORRECTION'],true)){
            $id=$p['originalId']??$p['correctsId']??$document['corrects_id']??null;
            if($id){$source=$db->one('SELECT kind,payload,corrects_id FROM v1_documents WHERE id=? AND status=\'POSTED\'',[$id]);if(!$source)throw new ApiError(409,'LEDGER_CLASS_SOURCE_MISSING');return self::resolve($db,$source,$depth+1);}
        }
        return in_array($p['ledgerType']??'',['GST','NON_GST'],true)?$p['ledgerType']:'UNCLASSIFIED';
    }
}
