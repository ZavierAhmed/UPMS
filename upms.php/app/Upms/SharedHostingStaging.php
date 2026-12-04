<?php
declare(strict_types=1);
namespace App\Upms;
use PDO;

/** Target-specific migrated staging authorization; never a production recovery waiver. */
final class SharedHostingStaging
{
    public static function authorization(PDO $pdo,array $profile,array $scope): void
    {
        $p=CumulativeProduction::privateEvidence($profile,'sharedHostingMigration');
        if (($profile['schema']??'')!=='upms_stage_5'||$pdo->query('SELECT DATABASE()')->fetchColumn()!=='upms_stage_5'||$pdo->query('SELECT CURRENT_USER()')->fetchColumn()!=='upms_r5@localhost'
            ||($profile['origin']??'')!=='https://app.unique-plastic.com'||($profile['hostedStagingUatApproved']??false)!==true
            ||($p['status']??'')!=='UAT5B_VERIFIED_STAGING_MIGRATION'||($p['sourceSchema']??'')!=='upms_stage_43'||($p['targetSchema']??'')!=='upms_stage_5'
            ||($p['targetHash']??'')!==$scope['targetHash']||($p['reference']??'')!==$scope['reference']||($p['release']??'')!==$scope['release']
            ||($p['sourceAuthorizationExpiresUtc']??'')!==($profile['hostedStagingUatExpiresUtc']??null)||strtotime($p['sourceAuthorizationExpiresUtc']??'')<=time()
            ||($p['businessRowsIdentical']??false)!==true||($p['financialReconciliation']??false)!==true||($p['guardsVerified']??false)!==true||($p['backupAuthenticated']??false)!==true
            ||!preg_match('/^[a-f0-9]{64}$/D',$p['sourceSnapshotSha256']??'')||!preg_match('/^[a-f0-9]{64}$/D',$p['targetSnapshotSha256']??'')||!preg_match('/^[a-f0-9]{64}$/D',$p['sourceAuthorizationSha256']??'')
            ||!MoneyAccountCreation::enabled()||!SharedMoneyAccountCreation::enabled()) { throw new \RuntimeException('SHARED_STAGING_MIGRATION_AUTHORIZATION_REJECTED'); }
    }
}
