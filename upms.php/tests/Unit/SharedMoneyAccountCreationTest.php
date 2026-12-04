<?php
namespace Tests\Unit;
use App\Upms\{MoneyAccountCreation,MoneyGuards,SharedMoneyAccountCreation,SharedHostingStaging};
use Tests\TestCase;
use PDO;
final class SharedMoneyAccountCreationTest extends TestCase
{
    public function test_php_driver_changes_only_the_account_insert_guard():void
    {
        config(['upms.money_account_creation_enabled'=>false]);$base=MoneyGuards::plan('upms_r5');$hash=MoneyGuards::hash('upms_r5');
        config(['upms.money_account_creation_enabled'=>true,'upms.money_account_creation_driver'=>'php']);$effective=MoneyGuards::plan('upms_r5');
        self::assertSame(SharedMoneyAccountCreation::guard('upms_r5'),MoneyAccountCreation::guard('upms_r5'));self::assertSame($hash,MoneyGuards::hash('upms_r5'));self::assertSame($effective['upms32_money_accounts_insert']['body'],MoneyAccountCreation::guard('upms_r5'));
        unset($base['upms32_money_accounts_insert'],$effective['upms32_money_accounts_insert']);self::assertSame($base,$effective);
        self::assertStringNotContainsString('upms_money_account_capability',MoneyAccountCreation::guard('upms_r5'));self::assertStringContainsString('signature',MoneyAccountCreation::guard('upms_r5'));
    }
    public function test_php_driver_requires_a_private_pinned_proof_before_accessing_database():void
    {
        config(['upms.money_account_creation_enabled'=>true,'upms.money_account_creation_driver'=>'php','upms.money_account_creation_evidence'=>'missing-proof']);$pdo=$this->createMock(PDO::class);$pdo->expects(self::never())->method('query');
        $this->expectExceptionMessage('ACCOUNT_CREATION_PROOF_REQUIRED');MoneyAccountCreation::verify($pdo);
    }
    public function test_migrated_staging_authorization_never_accepts_production():void
    {
        $file=tempnam(sys_get_temp_dir(),'uat5b-proof-');file_put_contents($file,'{}');$pdo=$this->createMock(PDO::class);$pdo->expects(self::never())->method('query');
        try{SharedHostingStaging::authorization($pdo,['schema'=>'upms_v2','sharedHostingMigrationFile'=>$file,'sharedHostingMigrationSha256'=>hash_file('sha256',$file)],[]);self::fail('Production accepted staging authorization');}catch(\RuntimeException $e){self::assertSame('SHARED_STAGING_MIGRATION_AUTHORIZATION_REJECTED',$e->getMessage());}finally{unlink($file);}
    }
}
