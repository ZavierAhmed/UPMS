<?php

declare(strict_types=1);

namespace App\Upms;

/** Explicit private production configuration, independent of synthetic DB variables. */
final class ProductionProfile
{
    public static function managementOriginAllowed(array $c): bool
    {
        return ($c['origin']??'') === 'https://app.unique-plastic.com'
            || (($c['origin']??'') === 'https://p43-app.unique-plastic.com'
                && ($c['schema']??'') === 'upms_stage_43'
                && ($c['hostedStagingOriginApproved']??false) === true);
    }
    public static function load(string $path, string $mode = 'approved-production-runtime'): array
    {
        $real = realpath($path);
        if (!$real || is_link($path) || !is_file($real) || (PHP_OS_FAMILY !== 'Windows' && (fileperms($real) & 0077))) {
            throw new ApiError(503, 'PRODUCTION_PROFILE_REJECTED');
        }
        try {
            $c = json_decode(@file_get_contents($real), true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new ApiError(503, 'PRODUCTION_PROFILE_REJECTED');
        }
        self::validate($c, $mode);
        $private = realpath($c['privateRoot']);
        if (!$private || is_link($c['privateRoot']) || (PHP_OS_FAMILY !== 'Windows' && (fileperms($private) & 0077))) {
            throw new ApiError(503, 'PRODUCTION_PRIVATE_ROOT_REJECTED');
        }
        foreach (array_filter([$real, $private, $c['passwordFile'], $c['caFile'] ?? null, $c['approvalFile'] ?? null, $c['credentialsFile'] ?? null, isset($c['credentialsFile']) ? $c['credentialsFile'].'.handoff' : null, $c['receiptFile'] ?? null, $c['crudRiskApprovalFile'] ?? null, $c['guardEvidenceFile'] ?? null, $c['cumulativeEvidenceFile'] ?? null, $c['activationApprovalFile'] ?? null, $c['recoveryEvidenceFile'] ?? null, $c['sharedHostingMigrationFile'] ?? null]) as $candidate) {
            $file = realpath($candidate);
            if (!$file && in_array($candidate, [$c['credentialsFile'] ?? null, isset($c['credentialsFile']) ? $c['credentialsFile'].'.handoff' : null, $c['receiptFile'] ?? null], true) && realpath(dirname($candidate))) {
                $file = realpath(dirname($candidate)).DIRECTORY_SEPARATOR.basename($candidate);
            }
            if (!$file || is_link($candidate) || ($file !== $private && !str_starts_with($file, $private.DIRECTORY_SEPARATOR)) || (PHP_OS_FAMILY !== 'Windows' && (file_exists($file) && (fileperms($file) & 0077)))) {
                throw new ApiError(503, 'PRODUCTION_PRIVATE_PATH_REJECTED');
            }
            foreach ([$c['publicRoot'], $c['managementRoot']] as $webRoot) {
                $web = realpath($webRoot);
                if (!$web || $file === $web || str_starts_with($file, $web.DIRECTORY_SEPARATOR)) {
                    throw new ApiError(503, 'PRODUCTION_WEB_PATH_REJECTED');
                }
            }
        }
        if (isset($c['identityTransitionFile']) || isset($c['identityTransitionSha256'])) {
            $transition = $c['identityTransitionFile'] ?? '';
            if ($c['schema'] !== 'upms_stage_5' || !is_string($transition)
                || is_link($transition) || !is_file($transition)
                || realpath(dirname($transition)) !== $private
                || realpath($transition) !== $private.DIRECTORY_SEPARATOR.basename($transition)
                || (PHP_OS_FAMILY !== 'Windows' && (fileperms($transition) & 0077))
                || !preg_match('/^[a-f0-9]{64}$/D', $c['identityTransitionSha256'] ?? '')
                || !hash_equals($c['identityTransitionSha256'], hash_file('sha256', $transition))) {
                throw new ApiError(503, 'STAGING_IDENTITY_TRANSITION_FILE_REJECTED');
            }
        }
        $secret = @file_get_contents($c['passwordFile']);
        if ($secret === false) {
            throw new ApiError(503, 'PRODUCTION_PASSWORD_FILE_UNREADABLE');
        }
        if (str_contains($secret, "\0") || str_starts_with($secret, "\xEF\xBB\xBF") || str_starts_with($secret, "\xFF\xFE") || str_starts_with($secret, "\xFE\xFF")) {
            throw new ApiError(503, 'PRODUCTION_PASSWORD_ENCODING_REJECTED');
        }
        $c['password'] = rtrim($secret, "\r\n");
        if ($c['password'] === '') {
            throw new ApiError(503, 'PRODUCTION_PASSWORD_REQUIRED');
        }
        return $c;
    }

    public static function validate(mixed $c, string $mode = 'approved-production-runtime'): void
    {
        $readOnly = $mode === 'read-only-transport-verification';
        $inspection = is_array($c) && ($c['schemaContract']??'') === CumulativeProduction::CONTRACT
            && ($c['readinessInspectionApproved']??false) === true && $mode === 'approved-production-runtime';
        $cumulative = is_array($c) && ($c['schemaContract']??'') === CumulativeProduction::CONTRACT
            && (Uat6Release::isProductionTarget($c) || preg_match('/^(?:upms_v2|upms_stage_[0-9]+(?:_restore)?)$/D',$c['schema']??''));
        $emptyInitialization = $cumulative && $mode === 'one-time-clean-initialization'
            && ($c['cumulativeCleanApproved']??false) === true && ($c['emptyTargetInitializationApproved']??false) === true;
        $recoveryVerification = $cumulative && $mode === 'cumulative-recovery-verification'
            && ($c['cumulativeRecoveryApproved']??false) === true;
        $migratedStaging = $cumulative && ($c['schema']??'') === 'upms_stage_5'
            && $mode === 'approved-production-runtime' && ($c['sharedHostingMigrationApproved']??false) === true
            && isset($c['sharedHostingMigrationFile'],$c['sharedHostingMigrationSha256']);
        if ($mode === 'cumulative-recovery-verification' && !$recoveryVerification) {
            throw new ApiError(503,'CUMULATIVE_RECOVERY_SCOPE_REJECTED');
        }
        $approved = is_array($c) && ($readOnly ? ($c['readOnlyMetadataApproved'] ?? false) === true : (($c['hostingVerified'] ?? false) === true && (($c['backupRestoreVerified'] ?? false) === true || $inspection || $emptyInitialization || $recoveryVerification || $migratedStaging || LegacyRecoveryWaiver::valid($c))));
        if (!is_array($c) || !$approved || ($c['enabled'] ?? false) !== true || ($c['mode'] ?? '') !== $mode || !in_array($mode, ['approved-production-runtime','one-time-production-maintenance','one-time-clean-initialization','reviewed-clean-activation','read-only-transport-verification','one-time-sql-import-finalization','cumulative-recovery-verification'], true)) {
            throw new ApiError(503, 'PRODUCTION_PROFILE_DISABLED');
        }
        foreach (['privateRoot', 'publicRoot', 'managementRoot', 'schema', 'user', 'account', 'passwordFile', 'serverVersion', 'serverId', 'origin', 'reference'] as $key) {
            if (!is_string($c[$key] ?? null) || $c[$key] === '') {
                throw new ApiError(503, 'PRODUCTION_PROFILE_INCOMPLETE');
            }
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $c['schema']) || str_starts_with($c['schema'], 'upms_test_')

            || !preg_match('/^10\.11\.\d+-MariaDB/', $c['serverVersion']) || !ctype_digit($c['serverId'])
            || !self::managementOriginAllowed($c) || !preg_match('/^[a-zA-Z0-9_-]{12,64}$/D', $c['reference'])
            || ($mode === 'approved-production-runtime' && !is_array($c['operators'] ?? null))) {
            throw new ApiError(503, 'PRODUCTION_TARGET_REJECTED');
        }
        if (substr_count($c['account'], '@') !== 1 || explode('@', $c['account'], 2)[0] !== $c['user'] || preg_match('/\s/', $c['account'])) {
            throw new ApiError(503, 'PRODUCTION_ACCOUNT_PIN_REJECTED');
        }
        ProductionConnection::transport($c);
        if ($mode !== 'approved-production-runtime') {
            return;
        }
        if (($c['schemaContract'] ?? '') === CumulativeProduction::CONTRACT) {
            if ((!Uat6Release::isProductionTarget($c) && !preg_match('/^(?:upms_v2|upms_stage_[0-9]+)$/D',$c['schema']))
                || !preg_match('/^[a-f0-9]{40}$/D',$c['releaseSha']??'')
                || !is_string($c['cumulativeEvidenceFile']??null)
                || !preg_match('/^[a-f0-9]{64}$/D',$c['cumulativeEvidenceSha256']??'')) {
                throw new ApiError(503,'CUMULATIVE_PROFILE_REJECTED');
            }
            OperatorPolicy::permits(['username'=>'admin','id'=>$c['operators']['admin']??''],
                ['operator_id'=>$c['operators']['admin']??null],
                ['schema'=>$c['schema'],'users'=>$c['operators']],$c['schema']);
            return;
        }
        $privilegePolicy = $c['privilegePolicy'] ?? RuntimePrivileges::STRICT;
        if (!in_array($privilegePolicy, [RuntimePrivileges::STRICT, RuntimePrivileges::GODADDY], true)
            || ($privilegePolicy === RuntimePrivileges::GODADDY && ($c['schema'] !== 'upms_v1' || $c['account'] !== 'upms_runtime84@localhost' || !is_string($c['crudRiskApprovalFile'] ?? null) || !is_string($c['guardEvidenceFile'] ?? null)))) {
            throw new ApiError(503, 'PRODUCTION_PRIVILEGE_POLICY_REJECTED');
        }
        // Validate exact designated names/IDs before any connection attempt.
        OperatorPolicy::permits(['username' => 'admin', 'id' => $c['operators']['admin'] ?? ''], ['operator_id' => $c['operators']['admin'] ?? null], ['schema' => $c['schema'], 'users' => $c['operators']], $c['schema']);
    }
}
