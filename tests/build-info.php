<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/Service/OdtInvoiceRenderer.php';
require_once __DIR__ . '/../lib/Service/BuildInfoService.php';

$dir = sys_get_temp_dir() . '/shire-build-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
function buildCheck(bool $ok): void {
    if (!$ok) throw new RuntimeException('Build information assertion failed');
}
try {
    file_put_contents($dir . '/info.xml', '<info><version>0.6.1</version></info>');
    $service = new \OCA\ShiRE\Service\BuildInfoService($dir);
    buildCheck($service->info()['version'] === '0.6.1');
    buildCheck($service->info()['commit'] === null);
    $build = ['commit' => str_repeat('a', 40), 'commitDate' => '2026-12-20T14:35:00+01:00', 'modified' => false];
    foreach ([false, true] as $modified) {
        $build['modified'] = $modified;
        file_put_contents($dir . '/build.json', json_encode($build));
        $info = $service->info();
        buildCheck($info['commit'] === $build['commit'] && $info['modified'] === $modified);
        buildCheck($info['commitDate'] === '20.12.2026 13:35:00 UTC');
    }
    foreach (['{', '{}', json_encode(array_replace($build, ['commit' => '<script>'])),
        json_encode(array_replace($build, ['commitDate' => 'tomorrow']))] as $invalid) {
        file_put_contents($dir . '/build.json', $invalid);
        buildCheck($service->info()['commit'] === null);
    }
    echo "Build information: version, missing/invalid metadata, commit, UTC date and local changes passed.\n";
} finally {
    @unlink($dir . '/build.json');
    unlink($dir . '/info.xml');
    rmdir($dir);
}
