<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Upms\{ApiError,BusinessCommand,Database,Identity,MoneyAccountSummary,SimpleV1};
use Illuminate\Http\Request;

final class Uat6ReportController
{
    public function __invoke(Request $request,Database $db,Identity $identity,BusinessCommand $commands):mixed
    {
        return $db->readTransaction(function()use($request,$db,$commands){
            [$user]=$commands->operator($request->attributes->get('upms.session'),['accounts','sales_dispatch']);
            if(str_ends_with($request->path(),'/money-summary')){
                if(!in_array('money.accounts.view',$user['permissions'],true))throw new ApiError(403,'MONEY_PERMISSION_REQUIRED');
                return response()->json((new MoneyAccountSummary($db))->report($request->query()));
            }
            $id=$request->route('id');if(!is_string($id)||!preg_match('/^[1-9][0-9]*$/D',$id))throw new ApiError(400,'INVALID_INPUT');
            if(array_diff(array_keys($request->query()),['ledgerType']))throw new ApiError(400,'INVALID_INPUT');
            $ledger=(new SimpleV1($db))->ledger($id,$request->query());$n=\App\Upms\Exact::cents($ledger['closing'],signed:true,zero:true);
            if(!in_array('administrator',$user['roles'],true)&&$ledger['party']['kind']==='VENDOR'&&!in_array('accounts',$user['roles'],true))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
            $label=$n->isZero()?'Settled':($ledger['party']['kind']==='CLIENT'?($n->isNegative()?'Client advance / payable':'Receivable'):($n->isNegative()?'Payable':'Vendor advance / receivable'));
            return response()->json(['partyId'=>$id,'ledgerType'=>$ledger['ledgerType'],'verified'=>$ledger['verified'],'balance'=>$ledger['closing'],'label'=>$label,'currency'=>'PKR']);
        });
    }
}
