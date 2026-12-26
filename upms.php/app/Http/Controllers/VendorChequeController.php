<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Upms\{ApiError,BusinessCommand,Cheques,Database,Uat6Schema,Uat6VendorCheques};
use Illuminate\Http\Request;

final class VendorChequeController
{
    public function __invoke(Request $r,Database $db,BusinessCommand $commands,Uat6VendorCheques $service):mixed
    {
        if($r->isMethod('GET'))return$db->readTransaction(function()use($r,$commands,$db,$service){[$user]=$commands->operator($r->attributes->get('upms.session'),['accounts']);Cheques::permit($user,'view');Uat6Schema::ready($db);return response()->json($service->listing());});
        $input=json_decode($r->getContent(),false,64,JSON_THROW_ON_ERROR);if(!is_object($input))throw new ApiError(400,'VENDOR_CHEQUE_INPUT_INVALID');$id=$r->route('id');if($id!==null&&!preg_match('/^[1-9][0-9]*$/D',$id))throw new ApiError(400,'INVALID_INPUT');$action=$r->route('operation');
        $result=$commands->run($r->attributes->get('upms.session'),$r->header('idempotency-key'),'uat6.vendor-cheque.'.($action??'register').':'.($id??''),$input,fn($user,$control)=>$id?$service->transition($id,strtoupper($action),$input,$user,$control,$commands):$service->register($input,$user),fn()=>Uat6Schema::ready($db),moduleRoles:['accounts']);return response()->json($result,$id?200:201);
    }
}
