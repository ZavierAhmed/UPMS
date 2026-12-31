<?php

declare(strict_types=1);

use App\Upms\CleanInitialization;
use App\Upms\ProductionConnection;
use App\Upms\ProductionProfile;
use App\Upms\Uat6Release;
use App\Upms\Uat6Schema;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
require dirname(__DIR__).'/vendor/autoload.php';

try {
    if ($argc !== 4) {
        throw new RuntimeException('UAT6_PRODUCTION_MIGRATION_PROFILES_REQUIRED');
    }
    $app = require dirname(__DIR__).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $installer = ProductionProfile::load($argv[1], 'one-time-production-maintenance');
    $definer = ProductionProfile::load($argv[2], 'cumulative-recovery-verification');
    $runtime = ProductionProfile::load($argv[3]);
    foreach ([$installer, $definer, $runtime] as $profile) {
        Uat6Release::verifyProduction($profile);
        if ($profile['privateRoot'] !== $runtime['privateRoot']) {
            throw new RuntimeException('UAT6_PRODUCTION_PRIVATE_ROOT_MISMATCH');
        }
    }
    $evidencePath = $runtime['privateRoot'].'/uat6-schema.json';
    if (file_exists($evidencePath) || is_link($evidencePath)) {
        throw new RuntimeException('UAT6_PRODUCTION_MIGRATION_EVIDENCE_EXISTS');
    }
    $result = Uat6Schema::migrate(ProductionConnection::connect($installer),
        ProductionConnection::connect($definer), $runtime['user'], 'up', $runtime);
    $result['releaseManifestSha256'] = $runtime['releaseManifestSha256'];
    CleanInitialization::privateReceipt($evidencePath, $result, true);
    echo json_encode(['passed' => true, 'sha256' => hash_file('sha256', $evidencePath)], JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $error) {
    $code = preg_match('/^[A-Z][A-Z_0-9]{5,90}$/D', $error->getMessage())
        ? $error->getMessage() : 'UAT6_PRODUCTION_MIGRATION_FAILED';
    fwrite(STDERR, $code.PHP_EOL);
    exit(1);
}
