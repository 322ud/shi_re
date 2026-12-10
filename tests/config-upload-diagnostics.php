<?php
declare(strict_types=1);
namespace OCP { interface IRequest {} }
namespace OCP\Files\Storage { interface IStorage {} }
namespace Psr\Log { interface LoggerInterface {} }
namespace OCA\ShiRE\Service {
    function register_shutdown_function($callback): void { $GLOBALS['callbacks'][] = $callback; }
    function http_response_code(): int { return $GLOBALS['status']; }
}
namespace {
    require __DIR__ . '/../lib/Service/ConfigUploadDiagnostics.php';
    function check($condition, $message): void { if (!$condition) throw new \RuntimeException($message); }
    $request = new class implements \OCP\IRequest {
        public string $method = 'PUT';
        public string $uri = '/nextcloud/remote.php/dav/files/frank/ShiRE/Config/private.xml';
        public function getMethod() { return $this->method; }
        public function getRequestUri() { return $this->uri; }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public array $entries = [];
        public function warning($message, $context) { $this->entries[] = [$message, $context]; }
    };
    $storage = new class implements \OCP\Files\Storage\IStorage {
        public bool $exists = false;
        public function getCache() { return new class { public function getId($path) { return $path === '' ? 311 : -1; } }; }
        public function is_dir($path) { return true; }
        public function isCreatable($path) { return true; }
        public function file_exists($path) { return $this->exists; }
    };
    $GLOBALS['callbacks'] = []; $GLOBALS['status'] = 404;
    $diagnostics = new \OCA\ShiRE\Service\ConfigUploadDiagnostics($request, $logger);
    $diagnostics->observe('frank', $storage);
    $diagnostics->observe('frank', $storage);
    check(count($GLOBALS['callbacks']) === 1, 'Only one observer per request');
    $storage->exists = true;
    $GLOBALS['callbacks'][0]();
    $entry = $logger->entries[0][1];
    check(!$entry['before']['file_exists'] && $entry['after']['file_exists'] && $entry['after']['cached_file_id'] === -1, 'Distinguish written file from missing cache entry');
    check(!str_contains(json_encode($logger->entries), 'private.xml'), 'Do not log filenames');
    $GLOBALS['status'] = 201;
    $GLOBALS['callbacks'][0]();
    check(count($logger->entries) === 1, 'Successful upload is silent');
    foreach (['/remote.php/dav/files/other/ShiRE/Config/a.xml', '/remote.php/dav/files/frank/ShiRE/Archiv/a.xml'] as $uri) {
        $request->uri = $uri;
        (new \OCA\ShiRE\Service\ConfigUploadDiagnostics($request, $logger))->observe('frank', $storage);
    }
    check(count($GLOBALS['callbacks']) === 1, 'Ignore other users and archive');
    $request->uri = '/remote.php/dav/files/frank/ShiRE/Config/a.xml';
    (new \OCA\ShiRE\Service\ConfigUploadDiagnostics($request, $logger))->observe('frank', null);
    $GLOBALS['status'] = 404; $GLOBALS['callbacks'][1]();
    check($logger->entries[1][1]['before']['mount_available'] === false, 'Missing Config source is reported');
    echo "Config upload diagnostics tests passed.\n";
}
