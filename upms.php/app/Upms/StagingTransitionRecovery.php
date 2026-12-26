<?php
declare(strict_types=1);
namespace App\Upms;
use RuntimeException;

/** Offline staging backup consumer; never grants an online runtime authorization. */
final class StagingTransitionRecovery
{
    public const FORMAT='UPMS_UAT6_PREUPGRADE_EXACT_TRANSITION_BACKUP_V1';
    public static function validate(array $s):array
    {
        $schema=CumulativeProduction::schema();$t=$s['historicalTransition']??[];$proof=$s['currentIdentityProof']??[];
        if(($s['format']??'')!==self::FORMAT||array_keys($s['tables']??[])!==array_keys($schema['tables'])||($s['guards']??[])!==$schema['guards']||($proof['planHash']??'')!==CumulativeInitialization::hash()||($proof['tables']??0)!==47||($proof['guards']??0)!==133||($proof['accounts']['runtime']??'')!=='upms_r5@localhost')throw new RuntimeException('STAGING_TRANSITION_BACKUP_MANIFEST_REJECTED');
        if(($t['format']??'')!=='UPMS_UAT5B_EXACT_PATCH_TRANSITION_V1'||($t['account']??'')!=='upms_r5@localhost'||($t['oldIdentity']['schema_name']??'')!=='upms_stage_5'||($t['newIdentity']['schema_name']??'')!=='upms_stage_5'||($t['oldIdentity']['version']??'')!=='10.11.19-MariaDB-cll-lve'||($t['newIdentity']['version']??'')!=='10.11.20-MariaDB-cll-lve'||StagingIdentityTransition::fingerprint($t['oldIdentity'])!==($t['oldTargetHash']??'')||StagingIdentityTransition::fingerprint($t['newIdentity'])!==($t['newTargetHash']??'')||$proof['targetHash']!==$t['newTargetHash']||hash('sha256',json_encode($t,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))!==($s['transitionSha256']??'')||strtotime($s['createdUtc']??'')>strtotime($t['expiresUtc']??''))throw new RuntimeException('STAGING_TRANSITION_BACKUP_IDENTITY_REJECTED');
        foreach($schema['tables']as$name=>$ddl)if(($s['tables'][$name]['ddl']??'')!==$ddl||!is_array($s['tables'][$name]['rows']??null))throw new RuntimeException('STAGING_TRANSITION_BACKUP_DEFINITION_REJECTED');
        $receipts=$s['tables']['upms_production_migrations']['rows'];if(count($receipts)!==1||$receipts[0]['plan_hash']!==$proof['planHash']||$receipts[0]['target_hash']!==$t['oldTargetHash']||hash('sha256',BusinessCommand::canonical((object)array_map('strval',$receipts[0])))!==$t['migrationReceiptSha256'])throw new RuntimeException('STAGING_TRANSITION_BACKUP_RECEIPT_REJECTED');
        $evidence=ChequeRecovery::evidence($s,true);if(!$evidence['matched'])throw new RuntimeException('STAGING_TRANSITION_BACKUP_RECONCILIATION_REJECTED');return$evidence;
    }
    public static function decrypt(string $cipher,string $keypair):array {$s=ExpenseRecovery::decrypt($cipher,$keypair);self::validate($s);return$s;}
}
