<?php
declare(strict_types=1);
namespace App\Upms;

use PDO;

/** Explicit UAT-5B patch transition: current connection identity and historical evidence are both pinned. */
final class StagingIdentityTransition
{
    private static ?\WeakMap $connections = null;

    public static function fingerprint(array $identity): string
    {
        return hash('sha256', json_encode(array_map('strval', [
            'schema_name'=>$identity['schema_name'], 'server_id'=>$identity['server_id'],
            'server_hostname'=>$identity['server_hostname'], 'version'=>$identity['version'],
        ]), JSON_THROW_ON_ERROR));
    }

    public static function validate(array $profile, array $actual, array $transition, array $evidence): string
    {
        $old=['schema_name'=>'upms_stage_5','server_id'=>'1',
            'server_hostname'=>'sg2plzcpnl508885.prod.sin2.secureserver.net','version'=>'10.11.19-MariaDB-cll-lve'];
        $new=array_replace($old,['version'=>'10.11.20-MariaDB-cll-lve']);
        $valid=($profile['schema']??null)==='upms_stage_5'
            && ($profile['account']??null)==='upms_r5@localhost'
            && ($profile['user']??null)==='upms_r5'
            && ($profile['origin']??null)==='https://app.unique-plastic.com'
            && ($profile['transport']??null)==='unix_socket'
            && ($profile['serverVersion']??null)===$new['version']
            && ($profile['serverId']??null)==='1'
            && ($profile['serverHostname']??null)===$new['server_hostname']
            && ($profile['mode']??null)==='approved-production-runtime'
            && ($profile['hostedStagingUatApproved']??false)===true
            && ($profile['sharedHostingMigrationApproved']??false)===true
            && ($transition['format']??null)==='UPMS_UAT5B_EXACT_PATCH_TRANSITION_V1'
            && ($transition['oldIdentity']??null)===$old
            && ($transition['newIdentity']??null)===$new
            && $actual===$new
            && ($transition['account']??null)===$profile['account']
            && ($transition['reference']??null)===($profile['reference']??null)
            && ($transition['releaseSha']??null)===($profile['releaseSha']??null)
            && ($transition['expiresUtc']??null)===($profile['hostedStagingUatExpiresUtc']??null)
            && strtotime($transition['expiresUtc']??'')>time()
            && ($transition['oldTargetHash']??null)===self::fingerprint($old)
            && ($transition['newTargetHash']??null)===self::fingerprint($new);
        foreach (['migrationReceiptSha256','cumulativeEvidenceSha256','migrationAuthorizationSha256','accountEvidenceSha256'] as $pin) {
            $valid=$valid&&isset($transition[$pin],$evidence[$pin])&&hash_equals($transition[$pin],$evidence[$pin]);
        }
        $historical=self::fingerprint($old);
        foreach (['receiptTarget','cumulativeTarget','migrationTarget','accountTarget'] as $key) {
            $valid=$valid&&($evidence[$key]??null)===$historical;
        }
        if (!$valid) {throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_REJECTED');}
        return $historical;
    }

    private static function privateJson(string $path, string $root, string $pin): array
    {
        $real=realpath($path);
        if (!$real||is_link($path)||dirname($real)!==$root||!is_file($real)
            ||(PHP_OS_FAMILY!=='Windows'&&(fileperms($real)&0077))
            ||!preg_match('/^[a-f0-9]{64}$/D',$pin)||!hash_equals($pin,hash_file('sha256',$real))) {
            throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_FILE_REJECTED');
        }
        return json_decode(file_get_contents($real),true,64,JSON_THROW_ON_ERROR);
    }

    public static function bind(PDO $pdo,array $profile,array $target): void
    {
        if (!isset($profile['identityTransitionFile'])&&!isset($profile['identityTransitionSha256'])) {return;}
        $root=realpath($profile['privateRoot']);
        if ($root!=='/home/tsn6az96j3v7/upms-private/uat5b/stage5') {
            throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_SCOPE_REJECTED');
        }
        $t=self::privateJson($profile['identityTransitionFile']??'',$root,$profile['identityTransitionSha256']??'');
        $proof=self::privateJson($profile['cumulativeEvidenceFile'],$root,$profile['cumulativeEvidenceSha256']);
        $migration=self::privateJson($profile['sharedHostingMigrationFile'],$root,$profile['sharedHostingMigrationSha256']);
        $account=self::privateJson($root.'/account-creation.json',$root,$t['accountEvidenceSha256']??'');
        $receipt=$pdo->query('SELECT * FROM upms_production_migrations WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$receipt) {throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_RECEIPT_REQUIRED');}
        $receiptHash=hash('sha256',BusinessCommand::canonical((object)array_map('strval',$receipt)));
        $actual=['schema_name'=>(string)$target['schema_name'],'server_id'=>(string)$target['server_id'],
            'server_hostname'=>(string)$target['server_hostname'],'version'=>(string)$target['version']];
        $historical=self::validate($profile,$actual,$t,[
            'migrationReceiptSha256'=>$receiptHash,'cumulativeEvidenceSha256'=>hash_file('sha256',$profile['cumulativeEvidenceFile']),
            'migrationAuthorizationSha256'=>hash_file('sha256',$profile['sharedHostingMigrationFile']),
            'accountEvidenceSha256'=>hash_file('sha256',$root.'/account-creation.json'),
            'receiptTarget'=>$receipt['target_hash'],'cumulativeTarget'=>$proof['targetHash'],
            'migrationTarget'=>$migration['targetHash'],'accountTarget'=>$account['targetHash'],
        ]);
        if (($target['account']??'')!==$profile['account']) {throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_ACCOUNT_REJECTED');}
        self::$connections??=new \WeakMap();
        self::$connections[$pdo]=['historical'=>$historical,'current'=>$actual,'account'=>$profile['account'],'expires'=>strtotime($t['expiresUtc'])];
    }

    public static function historicalTarget(PDO $pdo): ?string
    {
        if (!isset(self::$connections[$pdo])) {return null;}
        $binding=self::$connections[$pdo];
        $row=$pdo->query('SELECT DATABASE() schema_name,@@server_id server_id,@@hostname server_hostname,VERSION() version,CURRENT_USER() account')->fetch(PDO::FETCH_ASSOC);
        $account=$row['account'];unset($row['account']);$row=array_map('strval',$row);
        if ($row!==$binding['current']||$account!==$binding['account']||time()>=$binding['expires']) {
            throw new ApiError(503,'STAGING_IDENTITY_TRANSITION_CONNECTION_CHANGED');
        }
        return $binding['historical'];
    }
}
