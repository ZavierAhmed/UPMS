<?php

declare(strict_types=1);
namespace Tests\Unit;
use App\Upms\{NonStockPurchase,V1Input,ApiError};
use Tests\TestCase;
final class NonStockPurchaseTest extends TestCase
{
    public function test_exact_credit_partial_full_and_discount_preserve_free_text(): void
    {
        config(['upms.money_accounts_enabled'=>true]);
        foreach (['0.00','8000.00','20000.00'] as $paid) {
            $p=V1Input::document((object)['kind'=>'PURCHASE','nonStock'=>true,'date'=>'2026-12-02','nonStockLines'=>[(object)['description'=>'Machine spare parts','quantity'=>'2','rate'=>'10000.00']],'paymentAmount'=>$paid]);
            $r=NonStockPurchase::prepare($p);self::assertSame('20000.00',$r['purchaseSummary']['total']);self::assertSame($paid,$r['paymentAmount']);self::assertSame([],$r['lines']);self::assertSame($paid!=='0.00',$r['paidImmediately']);
            self::assertSame($r,NonStockPurchase::prepare($r));
        }
        $p['paymentAmount']='8000.00';$p['discountMode']='FIXED';$p['discountValue']='100';$r=NonStockPurchase::prepare($p);self::assertSame('19900.00',$r['purchaseSummary']['total']);self::assertSame('20000.00',$r['nonStockLines'][0]['amount']);
    }
    public function test_overpayment_is_rejected(): void
    {
        config(['upms.money_accounts_enabled'=>true]);$this->expectException(ApiError::class);
        NonStockPurchase::prepare(['kind'=>'PURCHASE','nonStock'=>true,'lines'=>[],'nonStockLines'=>[['description'=>'Tools','quantity'=>'1','rate'=>'1']],'discountMode'=>'NONE','discountValue'=>'0','paymentAmount'=>'2']);
    }
}
