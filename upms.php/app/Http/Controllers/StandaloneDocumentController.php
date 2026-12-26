<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Upms\{BusinessCommand,Database,StandaloneDocuments,Uat6Schema};
use Illuminate\Http\Request;

final class StandaloneDocumentController
{
    public function __invoke(Request $r,Database $db,BusinessCommand $commands,StandaloneDocuments $documents):mixed
    {
        $roles=['sales_dispatch','accounts'];
        if($r->isMethod('POST')){$input=json_decode($r->getContent(),false,64,JSON_THROW_ON_ERROR);if(!is_object($input))throw new \App\Upms\ApiError(400,'DOCUMENT_INPUT_INVALID');$result=$commands->run($r->attributes->get('upms.session'),$r->header('idempotency-key'),'uat6.document.create',$input,fn($user)=>$documents->create($input,$user),fn()=>Uat6Schema::ready($db),moduleRoles:$roles);return response()->json($result,201);}
        return$db->readTransaction(function()use($r,$db,$commands,$documents,$roles){$commands->operator($r->attributes->get('upms.session'),$roles);Uat6Schema::ready($db);
            if($hash=$r->route('hash'))return response(file_get_contents($documents->signaturePath($hash)),200,['Content-Type'=>'image/png','Cache-Control'=>'no-store','Content-Disposition'=>'inline']);
            return response()->json($r->route('id')?$documents->detail($r->route('id')):$documents->history($r->query()));
        });
    }
}
