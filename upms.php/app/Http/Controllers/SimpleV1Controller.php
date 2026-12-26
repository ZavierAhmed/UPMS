<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Upms\ApiError;
use App\Upms\Database;
use App\Upms\Identity;
use App\Upms\OperatorPolicy;
use App\Upms\SimpleV1;
use Illuminate\Http\Request;

final class SimpleV1Controller
{
    public function __invoke(Request $request, Database $db, Identity $identity, SimpleV1 $service): mixed
    {
        $result = $db->readTransaction(function () use ($request, $db, $identity, $service): array {
            $user = $identity->authorize($request->attributes->get('upms.session'), 'portal.access');
            $control = $db->one('SELECT * FROM v1_control WHERE id=1');
            if ($user['passwordChangeRequired'] ?? false) {
                throw new ApiError(403, 'PASSWORD_CHANGE_REQUIRED');
            }
            $admin=in_array('administrator',$user['roles'],true);
            if (($admin&&!OperatorPolicy::permits($user,$control??[],config('upms.designated_operators'),(string)config('upms.database')))||(!$admin&&!\App\Upms\Uat6Access::permits($user,['inventory','sales_dispatch','accounts']))) {
                throw new ApiError(403, 'V1_OPERATOR_ONLY');
            }
            $path = substr($request->path(), strlen('api/v1/management/simple-v1/'));
            if(!$admin&&$path==='overview'&&!in_array('accounts',$user['roles'],true))return ['restricted'=>true];
            if(!$admin&&in_array($path,['hafta','register','reconciliation'],true))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
            if(!$admin&&$path==='outstanding'&&!in_array('accounts',$user['roles'],true))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
            if (\App\Upms\ChequeSchema::enabled() && (str_starts_with($path,'ledgers/') || in_array($path,['register','overview','outstanding'],true))) {
                \App\Upms\ChequeSchema::ready($db);
                if (!\App\Upms\ChequeReconciliation::run((new \App\Upms\Cheques($db))->data())['matched']) { throw new ApiError(409,'CHEQUE_RECONCILIATION_REQUIRED'); }
            }
            $id = $request->route('id');
            if ($id !== null && !preg_match('/^[1-9][0-9]*$/D', $id)) {
                throw new ApiError(400, 'INVALID_INPUT');
            }
            $answer = match (true) {
                $path === 'state' => $service->state($control, $user),
                $path === 'stock-report' => \App\Upms\StockReport::assemble($service->items(),$request->query()),
                $path === 'outstanding' => (new \App\Upms\OutstandingBalances($db))->generate($request->query()),
                $path === 'items' => ['records' => $service->items()],
                $path === 'stock-readiness' => (new \App\Upms\StockReadiness($db))->query($request->query()),
                $path === 'parties' => ['records' => $service->parties($request->query('kind'))],
                $path === 'documents' => ['records' => $service->documents($request->query('kind'))],
                str_starts_with($path, 'documents/') => $service->detail($id),
                str_starts_with($path, 'ledgers/') => $service->ledger($id, $request->query()),
                $path === 'overview' => $service->overview(),
                $path === 'movements' => ['records' => $service->movements()],
                $path === 'hafta' => (new \App\Upms\HaftaReport($db))->generate($request->query()),
                $path === 'register' => $service->register($request->query()),
                $path === 'reconciliation' => $service->reconciliation(),
                default => throw new ApiError(404, 'NOT_FOUND'),
            };
            if(!$admin&&$path==='documents')$answer['records']=array_values(array_filter($answer['records'],fn($d)=>in_array($d['kind'],\App\Upms\Uat6Access::readableKinds($user),true)));
            if(!$admin&&str_starts_with($path,'documents/')&&!in_array($answer['kind'],\App\Upms\Uat6Access::readableKinds($user),true))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
            if(!$admin&&str_starts_with($path,'ledgers/')&&!in_array('accounts',$user['roles'],true)&&!($answer['party']['kind']==='CLIENT'&&in_array('sales_dispatch',$user['roles'],true)))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
            if(!$admin&&$path==='documents')$answer['records']=array_map(fn($d)=>\App\Upms\Uat6Access::documentView($d,$user),$answer['records']);
            if(!$admin&&str_starts_with($path,'documents/'))$answer=\App\Upms\Uat6Access::documentView($answer,$user);
            if (config('upms.employee_hafta_enabled', false) && !in_array('money.accounts.view', $user['permissions'], true) && !empty($answer['moneyMovement'])) {
                unset($answer['moneyMovement']);
                $answer['moneyMovementRedacted'] = true;
            }
            return $answer;
        });
        return response()->json($result);
    }
}
