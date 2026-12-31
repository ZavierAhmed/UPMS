<?php
declare(strict_types=1);
namespace App\Upms;
use RuntimeException;

/** Pins the reviewed overlay while retaining the historical release manifest unchanged. */
final class Uat6Release
{
    public const FORMAT='UPMS_UAT6_RELEASE_OVERLAY_V1';
    public const PRODUCTION_SCHEMA = 'upms_v3';
    public const PRODUCTION_FORMAT = 'UPMS_UAT6_PRODUCTION_RELEASE_V1';

    public static function isProductionTarget(array $profile): bool
    {
        return ($profile['schema'] ?? null) === self::PRODUCTION_SCHEMA
            && ($profile['origin'] ?? null) === 'https://app.unique-plastic.com'
            && ($profile['schemaContract'] ?? null) === CumulativeProduction::CONTRACT
            && !isset($profile['sharedHostingMigrationFile'])
            && !isset($profile['hostedStagingUatApproved']);
    }

    public static function verifyProduction(array $profile): void
    {
        ProductionRelease::verify($profile);
        $path = dirname(__DIR__, 4).'/RELEASE.json';
        $manifest = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        if (!self::isProductionTarget($profile)
            || ($manifest['format'] ?? null) !== self::PRODUCTION_FORMAT
            || ($manifest['schema'] ?? null) !== self::PRODUCTION_SCHEMA
            || ($manifest['origin'] ?? null) !== $profile['origin']
            || ($manifest['planHash'] ?? null) !== Uat6Schema::hash()) {
            throw new RuntimeException('UAT6_PRODUCTION_RELEASE_REJECTED');
        }
    }

    public static function verify(array $profile):void
    {
        if (self::isProductionTarget($profile)) {
            self::verifyProduction($profile);
            if (config('upms.uat6_release_manifest') !== dirname(__DIR__, 4).'/RELEASE.json'
                || config('upms.uat6_release_manifest_sha256') !== $profile['releaseManifestSha256']) {
                throw new RuntimeException('UAT6_PRODUCTION_MANIFEST_BINDING_REJECTED');
            }
            return;
        }
        $root=dirname(__DIR__,4);$path=config('upms.uat6_release_manifest');$pin=config('upms.uat6_release_manifest_sha256');
        if(!is_string($path)||realpath($path)!==$root.'/UAT6-OVERLAY.json'||is_link($path)||!is_string($pin)||!is_file($path)||!hash_equals($pin,hash_file('sha256',$path)))throw new RuntimeException('UAT6_RELEASE_MANIFEST_REJECTED');
        $overlay=json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);$base=$root.'/RELEASE.json';if(($overlay['format']??'')!==self::FORMAT||($overlay['stagingOnly']??false)!==true||($profile['schema']??'')!=='upms_stage_5'||($overlay['historicalManifestSha256']??'')!==($profile['releaseManifestSha256']??'')||($overlay['historicalReleaseSha']??'')!==($profile['releaseSha']??'')||($overlay['historicalProfileSha256']??'')!==hash_file('sha256',config('upms.production_profile'))||hash_file('sha256',$base)!==($overlay['baseManifestSha256']??'')||!is_array($overlay['files']??null))throw new RuntimeException('UAT6_RELEASE_BASE_REJECTED');
        $original=json_decode(file_get_contents($base),true,64,JSON_THROW_ON_ERROR);$identityPath=$root.'/IDENTITY-TRANSITION.json';$identity=json_decode(file_get_contents($identityPath),true,64,JSON_THROW_ON_ERROR);
        if(($original['sourceCommit']??'')!==($overlay['baseSourceCommit']??'')||hash_file('sha256',$identityPath)!==($overlay['identityOverlaySha256']??'')||($identity['baseManifestSha256']??'')!==$overlay['baseManifestSha256']||($identity['profileSha256']??'')!==$overlay['historicalProfileSha256']||($identity['transitionSha256']??'')!==($profile['identityTransitionSha256']??''))throw new RuntimeException('UAT6_RELEASE_HISTORICAL_SOURCE_REJECTED');
        foreach([...($original['files']??[]),...$overlay['files']]as$relative=>$hash){$file=$root.'/'.$relative;$real=realpath($file);if(!is_string($relative)||str_contains($relative,'..')||!$real||!str_starts_with($real,$root.DIRECTORY_SEPARATOR)||is_link($file)||!is_file($file)||!is_string($hash)||!hash_equals($hash,hash_file('sha256',$real)))throw new RuntimeException('UAT6_RELEASE_FILE_REJECTED');}
    }
}
