<?php

declare(strict_types=1);
namespace Tests\Unit;
use App\Upms\{MoneyAccountCreation,ApiError,Database,Integrity};
use Tests\TestCase;
final class MoneyAccountCreationTest extends TestCase
{
    public function test_only_existing_types_and_trimmed_names_are_accepted(): void
    {
        foreach (['CASH_HOLDER','BANK','CHEQUE_CUSTODY'] as $type) { self::assertSame(['name'=>'Test account','type'=>$type],MoneyAccountCreation::input((object)['name'=>'  Test account  ','type'=>$type])); }
        foreach ([['name'=>'','type'=>'BANK'],['name'=>'X','type'=>'CASH'],['name'=>str_repeat('x',151),'type'=>'BANK'],['name'=>'X','type'=>'BANK','amount'=>'0'],['name'=>"X\nY",'type'=>'BANK']] as $p) {
            try { MoneyAccountCreation::input((object)$p);self::fail('Invalid creation accepted'); } catch(ApiError $e) { self::assertSame(400,$e->status); }
        }
    }
    public function test_non_admin_is_denied_before_any_database_operation(): void
    {
        config(['upms.money_account_creation_enabled'=>true]);
        try { MoneyAccountCreation::create(new Database,(object)['name'=>'Denied','type'=>'BANK'],['roles'=>['read_only']],'unused','unused');self::fail('Unauthorized creation'); } catch(ApiError $e) { self::assertSame(403,$e->status); }
    }
    public function test_only_the_insert_rule_changes_and_original_hash_remains_pinned(): void
    {
        config(['upms.money_account_creation_enabled'=>false]);$base=\App\Upms\MoneyGuards::plan('money_rt_123');$hash=\App\Upms\MoneyGuards::hash('money_rt_123');
        config(['upms.money_account_creation_enabled'=>true]);$effective=\App\Upms\MoneyGuards::plan('money_rt_123');self::assertSame($hash,\App\Upms\MoneyGuards::hash('money_rt_123'));self::assertCount(count($base),$effective);self::assertSame(MoneyAccountCreation::guard('money_rt_123'),$effective['upms32_money_accounts_insert']['body']);
        unset($base['upms32_money_accounts_insert'],$effective['upms32_money_accounts_insert']);self::assertSame($base,$effective);
    }
    public function test_creation_can_be_paused_without_disabling_readiness_support(): void
    {
        config(['upms.money_account_creation_enabled'=>true,'upms.money_account_creation_writes_enabled'=>false]);self::assertTrue(MoneyAccountCreation::enabled());self::assertFalse(MoneyAccountCreation::available());
        try { MoneyAccountCreation::create(new Database,(object)['name'=>'Paused','type'=>'BANK'],['roles'=>['administrator']],'unused','unused');self::fail('Paused creation'); } catch(ApiError $e) { self::assertSame(503,$e->status); }
    }
    public function test_creation_receipts_require_one_matching_actor_request_and_identity(): void
    {
        $key='12345678-1234-4234-8234-123456789abc';$r=(object)['id'=>'5','created'=>true,'openingVerified'=>false];$c=['key'=>$key,'actor_id'=>'1','fingerprint'=>str_repeat('a',64),'result'=>json_encode($r)];
        $audit=[['action'=>'money.account.created','reference'=>'MA-CREATE:5','actor_id'=>'1','reason'=>json_encode(['id'=>'5','key'=>$key])]];
        self::assertTrue(MoneyAccountCreation::validReceipt($r,$c,$audit));self::assertFalse(MoneyAccountCreation::validReceipt($r,$c,[]));self::assertFalse(MoneyAccountCreation::validReceipt($r,$c,[$audit[0],$audit[0]]));self::assertFalse(MoneyAccountCreation::validReceipt($r,[...$c,'actor_id'=>'2'],$audit));self::assertFalse(MoneyAccountCreation::validReceipt((object)[...get_object_vars($r),'openingVerified'=>true],$c,$audit));
        self::assertSame([],Integrity::inspect([],[$c],[['id'=>'1']],[],[],$audit)['findings']);
        self::assertSame('COMMAND_ACCOUNT_CREATION_INVALID',Integrity::inspect([],[$c],[['id'=>'1']],[],[],[])['findings'][0]['code']);
    }
}
