<?php
declare(strict_types=1);
namespace App\Upms;

/** Existing role names, with explicit module scope; effective dates never grant permissions. */
final class Uat6Access
{
    public const GRANTS=[
        'inventory'=>['uat6.stock.post','uat6.stock.scrap'],
        'sales_dispatch'=>['uat6.sales.post','uat6.documents.generate'],
        'accounts'=>['uat6.payments.post','uat6.documents.generate','uat6.vendor-cheques.manage','uat6.money-summary.view','money.accounts.view'],
    ];
    public static function permissions():array {return array_values(array_unique(array_filter(array_merge(...array_values(self::GRANTS)),fn($p)=>str_starts_with($p,'uat6.'))));}
    public static function capability(string $kind):?string
    {
        return match($kind){'STOCK_OPENING','PRODUCTION','PURCHASE'=>'uat6.stock.post','STOCK_SCRAP'=>'uat6.stock.scrap','CHALLAN','CHALLAN_RETURN'=>'uat6.sales.post','CLIENT_PAYMENT','VENDOR_PAYMENT'=>'uat6.payments.post','BILL','QUOTATION'=>'uat6.documents.generate',default=>null};
    }
    public static function roles(string $kind):?array
    {
        return match($kind){
            'STOCK_OPENING','PRODUCTION','PURCHASE','STOCK_SCRAP'=>['inventory'],
            'CHALLAN','CHALLAN_RETURN'=>['sales_dispatch'],
            'CLIENT_PAYMENT','VENDOR_PAYMENT'=>['accounts'],
            'BILL','QUOTATION'=>['sales_dispatch','accounts'],
            default=>null,
        };
    }
    public static function permits(array $user,?array $roles):bool
    {
        if(!Uat6Schema::enabled()||$roles===null||array_diff($roles,array_keys(self::GRANTS)))return false;
        foreach(array_intersect($user['roles'],$roles)as$role)if(array_intersect($user['permissions'],array_filter(self::GRANTS[$role],fn($p)=>str_starts_with($p,'uat6.'))))return true;return false;
    }
    public static function requireKind(array $user,string $kind):void
    {
        if(in_array('administrator',$user['roles'],true))return;$cap=self::capability($kind);if(!$cap||!in_array($cap,$user['permissions'],true)||!self::permits($user,self::roles($kind)))throw new ApiError(403,'MODULE_PERMISSION_REQUIRED');
    }
    public static function readableKinds(array $user):array
    {
        $kinds=[];foreach($user['roles']as$role)$kinds=[...$kinds,...match($role){'inventory'=>['STOCK_OPENING','PRODUCTION','PURCHASE','STOCK_SCRAP','STOCK_CORRECTION'],'sales_dispatch'=>['CHALLAN','CHALLAN_RETURN','CLIENT_OPENING','CLIENT_PAYMENT','CLIENT_CHEQUE_RETURN'],'accounts'=>['CHALLAN','CHALLAN_RETURN','PURCHASE','CLIENT_OPENING','VENDOR_OPENING','CLIENT_PAYMENT','VENDOR_PAYMENT','CLIENT_CHEQUE_RETURN','VENDOR_CHEQUE_RETURN','FINANCIAL_REFUND','PAYMENT_REVERSAL','OPENING_CORRECTION'],default=>[]}];return array_unique($kinds);
    }
    public static function documentView(array $document,array $user):array
    {
        if(!in_array('employee_labor.view',$user['permissions'],true)){
            unset($document['productionLaborEvidence']);
            foreach(['productionEmployeeId','productionEmployeeSnapshot','laborVersion','laborAllocation']as$key)unset($document['payload'][$key]);
            foreach($document['payload']['lines']??[]as$i=>$line){unset($document['payload']['lines'][$i]['laborRate'],$document['payload']['lines'][$i]['laborZeroConfirmed']);}
        }
        return$document;
    }
}
