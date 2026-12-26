<?php
declare(strict_types=1);
namespace App\Upms;

/** Typed receipts bind new command identities to immutable retained evidence. */
final class Uat6Receipts
{
    public static function document(object $r,string $actor,array $rows):bool
    {
        $keys=array_keys(get_object_vars($r));sort($keys);if($keys!==['documentArchiveVersion','id','kind','reference','snapshotHash']||$r->documentArchiveVersion!==Uat6Schema::VERSION||!is_string($r->id)||!preg_match('/^[a-f0-9-]{36}$/D',$r->id))return false;
        $matching=array_values(array_filter($rows,fn($row)=>$row['id']===$r->id));if(count($matching)!==1)return false;$row=$matching[0];return(string)$row['actor_id']===$actor&&$row['reference']===$r->reference&&$row['kind']===$r->kind&&$row['snapshot_hash']===$r->snapshotHash&&hash_equals($row['snapshot_hash'],hash('sha256',$row['snapshot']));
    }
    public static function cheque(object $r,string $actor,array $events):bool
    {
        $keys=array_keys(get_object_vars($r));sort($keys);if($keys!==['clientDocumentId','eventId','id','state','vendorChequeVersion','vendorDocumentId']||$r->vendorChequeVersion!==Uat6Schema::VERSION||!is_string($r->id)||!is_string($r->eventId)||!preg_match('/^[1-9][0-9]*$/D',$r->id)||!preg_match('/^[1-9][0-9]*$/D',$r->eventId))return false;
        $matching=array_values(array_filter($events,fn($e)=>(string)$e['id']===$r->eventId));if(count($matching)!==1)return false;$e=$matching[0];return(string)$e['actor_id']===$actor&&(string)$e['cheque_id']===$r->id&&$e['type']===$r->state&&($e['vendor_document_id']===null?null:(string)$e['vendor_document_id'])===$r->vendorDocumentId&&($e['client_document_id']===null?null:(string)$e['client_document_id'])===$r->clientDocumentId;
    }
}
